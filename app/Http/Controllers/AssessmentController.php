<?php

namespace App\Http\Controllers;

use App\Models\AssessmentAttempt;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\AssessmentService;
use App\Services\QuestionGenerator;
use App\Support\Curriculum;
use App\Support\DiagnosticGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function __construct(
        private AssessmentService $service,
        private QuestionGenerator $generator,
    ) {}

    public function start(Request $request, string $slug, string $kind)
    {
        abort_unless(in_array($kind, ['drill', 'mastery'], true), 404);
        $module = $this->visibleModule($slug, $request->user());

        $module->loadMissing('chapters'); // judul topik modul bab berasal dari babnya
        $topic = $request->filled('topik') ? max(0, (int) $request->query('topik') - 1) : null;
        if ($topic !== null && $topic >= max(1, count($module->topicTitles()))) {
            $topic = null;
        }

        $verified = QuestionItem::where('module_id', $module->id)->where('review_status', 'verified')->count();
        if ($kind === 'mastery' && $verified < AssessmentService::MIN_MASTERY_BANK) {
            return redirect()->route('learn.overview', $module->slug)
                ->with('status', 'Bank soal modul ini belum cukup untuk Ujian Ketuntasan.');
        }

        if ($locked = $this->lockedRedirect($module, $request->user(), $kind)) {
            return $locked;
        }

        $attempt = $this->service->openAttempt($request->user(), $module, $kind, $kind === 'drill' ? $topic : null);

        return redirect()->route('assess.show', $attempt);
    }

    public function show(Request $request, AssessmentAttempt $attempt)
    {
        $this->authorizeOwner($request, $attempt);
        if ($attempt->isSubmitted()) {
            return redirect()->route('assess.result', $attempt);
        }

        $module = $attempt->module->loadMissing('chapters');
        $user = $request->user();
        if ($locked = $this->lockedRedirect($module, $user, $attempt->kind)) {
            return $locked;
        }
        $items = $this->service->clientItems($attempt);
        $formats = $attempt->kind === 'drill' && $user->isStudent() ? $this->service->preferredFormats($user) : null;
        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first();

        return view('assess.runner', [
            'attempt' => $attempt,
            'module' => $module,
            'items' => $items,
            'responses' => (object) ($attempt->responses_json ?? []),
            'isDrill' => $attempt->kind === 'drill',
            'aiAvailable' => $this->generator->available(),
            'needsMore' => $attempt->kind === 'drill' && count($items) < AssessmentService::DRILL_SIZE,
            'formats' => $formats,
            'progress' => $progress,
            'focusTopics' => $this->service->drillFocus($attempt),
            'topicTitle' => $attempt->topic_index !== null ? ($module->topicTitles()[$attempt->topic_index] ?? null) : null,
            'title' => ($attempt->kind === 'drill' ? 'Latihan Asah ' : 'Ujian Ketuntasan ').$module->code.' — NYAKOLA',
        ]);
    }

    public function respond(Request $request, AssessmentAttempt $attempt)
    {
        $this->authorizeOwner($request, $attempt);
        abort_if($attempt->isSubmitted(), 409, 'Sesi ini sudah dikirim.');

        $data = $request->validate([
            'item_id' => ['required', 'integer'],
            'answer' => ['nullable'],
            'confidence' => ['nullable', 'in:low,medium,high'],
            'time_ms' => ['nullable', 'integer', 'min:0'],
        ]);

        $this->assertItemInAttempt($attempt, (int) $data['item_id']);
        if (is_string($data['answer'] ?? null) && mb_strlen($data['answer']) > 4000) {
            $data['answer'] = mb_substr($data['answer'], 0, 4000);
        }
        if (is_array($data['answer'] ?? null)) {
            $data['answer'] = array_values(array_slice(array_map('strval', $data['answer']), 0, 8));
        }

        $payload = array_intersect_key($data, array_flip(['answer', 'confidence', 'time_ms']));
        $saved = $this->service->saveResponse($attempt, (int) $data['item_id'], $payload);

        return response()->json(['status' => 'ok', 'response' => $saved]);
    }

    public function check(Request $request, AssessmentAttempt $attempt, QuestionItem $item)
    {
        $this->authorizeOwner($request, $attempt);
        abort_unless($attempt->kind === 'drill', 403, 'Ujian Ketuntasan diperiksa setelah semua soal dikirim.');
        abort_if($attempt->isSubmitted(), 409);
        $this->assertItemInAttempt($attempt, $item->id);
        $attempt->refresh();
        if (! $this->service->isComplete(($attempt->responses_json ?? [])[$item->id] ?? [])) {
            return response()->json(['status' => 'incomplete', 'message' => 'Pilih jawaban dan tingkat keyakinanmu dulu.'], 422);
        }
        $this->allowSlowGrading();

        return response()->json(['status' => 'ok', 'feedback' => $this->service->checkOne($attempt, $item)]);
    }

    public function generate(Request $request, AssessmentAttempt $attempt)
    {
        $this->authorizeOwner($request, $attempt);
        abort_unless($attempt->kind === 'drill' && ! $attempt->isSubmitted(), 403);

        if (count($attempt->item_ids_json) >= 16) {
            return response()->json(['status' => 'full', 'items' => []]);
        }

        $user = $request->user();
        $formats = $user->isStudent() ? $this->service->preferredFormats($user)['order'] : ['mcq', 'short', 'multi'];
        $need = max(3, AssessmentService::DRILL_SIZE - count($attempt->item_ids_json));
        $new = $this->generator->generate($attempt->module, $attempt->topic_index, array_slice($formats, 0, 3), min(5, $need), $user);

        if (! $new) {
            return response()->json(['status' => 'unavailable', 'items' => []]);
        }

        $order = $attempt->item_ids_json;
        foreach ($new as $q) {
            $order[] = ['id' => $q->id, 'perm' => range(0, max(0, count($q->options_json ?? []) - 1))];
        }
        $attempt->update(['item_ids_json' => $order]);

        $client = collect($this->service->clientItems($attempt->fresh()))
            ->whereIn('id', collect($new)->pluck('id'))
            ->values();

        return response()->json(['status' => 'ok', 'items' => $client]);
    }

    public function submit(Request $request, AssessmentAttempt $attempt)
    {
        $this->authorizeOwner($request, $attempt);
        if (! $attempt->isSubmitted() && ($locked = $this->lockedRedirect($attempt->module, $request->user(), $attempt->kind))) {
            return $request->expectsJson()
                ? response()->json(['status' => 'locked', 'message' => $attempt->kind === 'mastery' ? DiagnosticGate::EXAM_LOCKED : DiagnosticGate::message($attempt->module)], 403)
                : $locked;
        }
        if (! $attempt->isSubmitted() && ($open = $this->service->incomplete($attempt))) {
            $message = 'Lengkapi dulu soal nomor '.implode(', ', $open).'. Setiap soal butuh jawaban dan tingkat keyakinan.';

            return $request->expectsJson()
                ? response()->json(['status' => 'incomplete', 'message' => $message, 'numbers' => array_values($open), 'item_ids' => array_keys($open)], 422)
                : redirect()->route('assess.show', $attempt)->with('status', $message);
        }
        $this->allowSlowGrading();
        $attempt = $this->service->submit($attempt);

        return $request->expectsJson()
            ? response()->json(['status' => 'ok', 'redirect' => route('assess.result', $attempt)])
            : redirect()->route('assess.result', $attempt);
    }

    public function result(Request $request, AssessmentAttempt $attempt)
    {
        $this->authorizeOwner($request, $attempt);
        if (! $attempt->isSubmitted()) {
            return redirect()->route('assess.show', $attempt);
        }

        $module = $attempt->module;
        $items = QuestionItem::whereIn('id', collect($attempt->item_ids_json)->pluck('id'))->get()->keyBy('id');
        $progress = UserModuleProgress::where('user_id', $attempt->user_id)->where('module_id', $module->id)->first();

        $previous = AssessmentAttempt::where('user_id', $attempt->user_id)
            ->where('module_id', $module->id)->where('kind', $attempt->kind)->where('status', 'submitted')
            ->where('id', '<', $attempt->id)->latest('id')->first();

        return view('assess.result', [
            'attempt' => $attempt,
            'module' => $module,
            'items' => $items,
            'progress' => $progress,
            'previous' => $previous,
            'passScore' => Curriculum::PASS_SCORE,
            'title' => 'Hasil '.($attempt->kind === 'drill' ? 'Latihan Asah ' : 'Ujian Ketuntasan ').$module->code.' — NYAKOLA',
        ]);
    }

    public function reflect(Request $request, AssessmentAttempt $attempt)
    {
        $this->authorizeOwner($request, $attempt);
        $data = $request->validate(['reflection' => ['required', 'string', 'min:10', 'max:1200']]);
        $attempt->update(['reflection' => $data['reflection']]);

        return back()->with('status', 'Catatan refleksimu tersimpan. Kamu bisa membacanya lagi sebelum ujian berikutnya.');
    }

    /** Gerbang server: Latihan Asah setelah Cek awal, Ujian Ketuntasan setelah Paham. Null bila sudah terbuka. */
    private function lockedRedirect(Module $module, User $user, string $kind): ?RedirectResponse
    {
        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first();
        if ($kind === 'mastery' && DiagnosticGate::examOpen($user, $progress)) {
            return null;
        }
        if (! DiagnosticGate::isOpen($module, $user, $progress)) {
            return redirect()->route('learn.diagnostic', $module->slug)->with('status', $kind === 'drill'
                ? 'Kerjakan Cek awal dulu. Setelah itu Latihan Asah modul ini terbuka.'
                : DiagnosticGate::message($module));
        }

        return $kind === 'mastery'
            ? redirect()->route('learn.overview', $module->slug)->with('status', DiagnosticGate::EXAM_LOCKED)
            : null;
    }

    /** Penilai uraian bisa butuh lebih dari batas waktu PHP bawaan. Di CLI (tes, artisan) tidak ada batas yang perlu diubah. */
    private function allowSlowGrading(): void
    {
        if (PHP_SAPI !== 'cli') {
            set_time_limit(90);
        }
    }

    private function visibleModule(string $slug, ?User $user): Module
    {
        $module = Module::where('slug', $slug)->firstOrFail();
        $visible = $module->status === 'published'
            || ($user && ($user->isAdmin() || ($user->isMentor() && $module->author_id === $user->id)));
        abort_unless($visible, 404);

        return $module;
    }

    private function authorizeOwner(Request $request, AssessmentAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403, 'Sesi ini milik pengguna lain.');
    }

    private function assertItemInAttempt(AssessmentAttempt $attempt, int $itemId): void
    {
        abort_unless(collect($attempt->item_ids_json)->pluck('id')->contains($itemId), 422, 'Soal tidak termasuk dalam sesi ini.');
    }
}
