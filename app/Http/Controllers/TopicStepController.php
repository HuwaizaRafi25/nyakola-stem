<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\TopicFlow;
use App\Services\TopicStepRefused;
use App\Support\Confidence;
use App\Support\DiagnosticGate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Langkah belajar modul topik yang ditulis server: membaca topik dan latihan topik.
 * Staf melihat dan mencoba semuanya tanpa menghasilkan progres atau tetes.
 */
class TopicStepController extends Controller
{
    public const QUIZ_LOCKED = 'Latihan ini terbuka setelah misi mandiri dan refleksi topik ini selesai di studio.';

    public function __construct(private TopicFlow $flow) {}

    public function read(string $slug, int $topik)
    {
        [$module, $k] = $this->resolve($slug, $topik);
        /** @var User $user */
        $user = Auth::user();

        if (! $user->isStaff()) {
            if (! $this->gateOpen($module, $user)) {
                return redirect()->route('learn.diagnostic', $module->slug)->with('status', DiagnosticGate::MESSAGE);
            }
            $this->flow->read($module, $user, $k);
        }

        return redirect()->route('learn.simulation', ['slug' => $module->slug, 'topik' => $topik]);
    }

    public function quiz(Request $request, string $slug, int $topik, QuestionItem $item)
    {
        [$module, $k] = $this->resolve($slug, $topik);
        abort_unless(
            $item->module_id === $module->id && $item->source === 'package' && $item->origin_phase === 'latihan' && (int) $item->topic_index === $k,
            404
        );

        $data = $request->validate([
            'answer' => ['required', 'string', Rule::in(collect($item->options_json ?? [])->pluck('key')->map(fn ($key) => (string) $key)->all())],
            'confidence' => ['required', Rule::in(Confidence::LEVELS)],
        ]);

        /** @var User $user */
        $user = Auth::user();
        if ($user->isStaff()) {
            return response()->json(TopicFlow::grade($item, $data['answer'], $data['confidence']));
        }

        if (! $this->gateOpen($module, $user) || ! TopicFlow::quizOpen($this->flow->topicState($module, $user, $k))) {
            return response()->json(['message' => self::QUIZ_LOCKED], 409);
        }

        return response()->json($this->flow->quiz($module, $user, $k, $item, $data['answer'], $data['confidence']));
    }

    public function predict(Request $request, string $slug, int $topik)
    {
        $choice = (int) $request->validate(['choice' => ['required', 'integer', 'min:0']])['choice'];

        return $this->step($slug, $topik, fn (Module $m, ?User $u, int $k) => $this->flow->predict($m, $u, $k, $choice));
    }

    public function trial(Request $request, string $slug, int $topik, string $which)
    {
        $summary = (array) $request->validate(['summary' => ['present', 'array', 'max:8']])['summary'];

        return $this->step($slug, $topik, fn (Module $m, ?User $u, int $k) => $this->flow->trial($m, $u, $k, $which, $summary));
    }

    public function compare(Request $request, string $slug, int $topik)
    {
        $choice = (int) $request->validate(['choice' => ['required', 'integer', 'min:0']])['choice'];

        return $this->step($slug, $topik, fn (Module $m, ?User $u, int $k) => $this->flow->compare($m, $u, $k, $choice));
    }

    public function mission(Request $request, string $slug, int $topik)
    {
        $data = $request->validate(['value' => ['present'], 'device_ok' => ['sometimes', 'boolean']]);

        return $this->step($slug, $topik, fn (Module $m, ?User $u, int $k) => $this->flow->mission($m, $u, $k, $data['value'], (bool) ($data['device_ok'] ?? false)));
    }

    public function reflect(Request $request, string $slug, int $topik)
    {
        $choice = (int) $request->validate(['choice' => ['required', 'integer', 'min:0']])['choice'];

        return $this->step($slug, $topik, fn (Module $m, ?User $u, int $k) => $this->flow->reflect($m, $u, $k, $choice));
    }

    /** Satu langkah studio: gerbang Cek awal untuk siswa, urutan dijaga TopicFlow, staf dan tamu tidak menulis. */
    private function step(string $slug, int $topik, \Closure $run)
    {
        [$module, $k] = $this->resolve($slug, $topik);
        /** @var User|null $user */
        $user = Auth::user();
        if (TopicFlow::writes($user) && ! $this->gateOpen($module, $user)) {
            return response()->json(['message' => DiagnosticGate::MESSAGE], 409);
        }

        try {
            return response()->json($run($module, $user, $k));
        } catch (TopicStepRefused $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /** @return array{0: Module, 1: int} modul topik yang boleh dibuka dan indeks topiknya (mulai 0) */
    private function resolve(string $slug, int $topik): array
    {
        $module = Module::with('chapters')->where('slug', $slug)->where('delivery', 'package')->firstOrFail();
        abort_unless($module->isOpenTo(Auth::user()), 404);
        abort_unless($topik >= 1 && $topik <= $this->flow->topicCount($module), 404);

        return [$module, $topik - 1];
    }

    private function gateOpen(Module $module, User $user): bool
    {
        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first();

        return DiagnosticGate::isOpen($module, $user, $progress);
    }
}
