<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\LearningDay;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Support\Curriculum;
use App\Support\LearnerProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menjawab tiga pertanyaan siswa setiap kali membuka NYAKOLA:
 * "Aku sedang belajar apa?", "Apa langkahku sekarang?", dan "Sudah sejauh mana aku?".
 */
class LearningJourney
{
    public function recordDay(User $user): void
    {
        if (! $user->isStudent()) {
            return;
        }

        $day = LearningDay::firstOrCreate(['user_id' => $user->id, 'day' => now()->toDateString()]);
        $day->increment('actions');
    }

    /** Tujuh hari pekan ini (Senin–Minggu) beserta apakah siswa belajar pada hari itu. */
    public function week(User $user): array
    {
        $start = now()->startOfWeek(Carbon::MONDAY);
        $active = LearningDay::where('user_id', $user->id)
            ->whereBetween('day', [$start->toDateString(), $start->copy()->addDays(6)->toDateString()])
            ->pluck('day')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        $labels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $days[] = [
                'label' => $labels[$i],
                'active' => in_array($date->toDateString(), $active, true),
                'today' => $date->isToday(),
                'future' => $date->isFuture() && ! $date->isToday(),
            ];
        }

        $count = count($active);
        $target = max(1, (int) ($user->weekly_target_days ?: 4));

        return [
            'days' => $days,
            'count' => $count,
            'target' => $target,
            'reached' => $count >= $target,
            'weeks_kept' => $this->weeksKept($user, $target),
        ];
    }

    /** Berapa pekan berturut-turut (sebelum pekan ini) target hari belajar tercapai. */
    private function weeksKept(User $user, int $target): int
    {
        $kept = 0;
        $cursor = now()->startOfWeek(Carbon::MONDAY)->subWeek();
        for ($i = 0; $i < 26; $i++) {
            $n = LearningDay::where('user_id', $user->id)
                ->whereBetween('day', [$cursor->toDateString(), $cursor->copy()->addDays(6)->toDateString()])
                ->count();
            if ($n < $target) {
                break;
            }
            $kept++;
            $cursor->subWeek();
        }

        return $kept;
    }

    /**
     * Ketepatan keyakinan: seberapa sering rasa yakin siswa sesuai dengan kenyataan.
     * Yakin dan benar, atau ragu dan memang salah, sama-sama tanda mengenal diri dengan jujur.
     * "Cukup yakin" ada di tengah, jadi bernilai setengah baik saat benar maupun salah.
     * Soal yang tidak dijawab tidak dihitung.
     */
    public function calibration(User $user): ?array
    {
        $rows = collect();

        AssessmentAttempt::where('user_id', $user->id)->where('status', 'submitted')->latest('submitted_at')->take(20)->get()
            ->each(function ($a) use (&$rows) {
                foreach (($a->result_json['items'] ?? []) as $item) {
                    if (isset($item['correct'], $item['confidence']) && ($item['answered'] ?? true)) {
                        $rows->push([(bool) $item['correct'], $item['confidence']]);
                    }
                }
            });

        if ($rows->count() < 8) {
            return null;
        }

        $matched = $rows->sum(fn ($r) => $r[1] === 'medium' ? 0.5 : (($r[1] === 'high') === $r[0] ? 1 : 0));
        $overconfident = $rows->filter(fn ($r) => ! $r[0] && $r[1] === 'high')->count();

        return [
            'total' => $rows->count(),
            'matched_pct' => (int) round($matched / $rows->count() * 100),
            'overconfident' => $overconfident,
        ];
    }

    /** @return Collection<int, UserModuleProgress> */
    public function progressMap(User $user): Collection
    {
        return UserModuleProgress::where('user_id', $user->id)->get()->keyBy('module_id');
    }

    /**
     * Satu langkah utama yang paling tepat untuk siswa sekarang.
     *
     * @return array{kind:string, title:string, detail:string, cta:string, url:string, module:?Module}
     */
    public function nextStep(User $user): array
    {
        if ($user->needsOnboarding()) {
            return $this->step('onboarding', 'Kenalan dulu, yuk', 'Lima pertanyaan singkat supaya langkah pertamamu pas.', 'Mulai', route('onboarding.show'));
        }

        $open = AssessmentAttempt::with('module')
            ->where('user_id', $user->id)->where('kind', 'mastery')->where('status', 'in_progress')
            ->latest()->first();
        if ($open && $open->module) {
            return $this->step('exam_resume', 'Lanjutkan Ujian Ketuntasan '.$open->module->code, 'Jawabanmu tersimpan. Teruskan dari soal yang belum kamu isi.', 'Lanjutkan ujian', route('assess.show', $open), $open->module);
        }

        $progress = $this->progressMap($user);
        $modules = Module::where('status', 'published')->orderBy('grade')->orderBy('order_index')->get()->keyBy('id');

        if ($recall = $this->dueRecall($progress, $modules)) {
            return $recall;
        }

        // Modul yang sudah lulus tetapi bank soalnya belum siap untuk Ujian Ketuntasan tidak ditawarkan sebagai langkah utama.
        $inProgress = $progress
            ->filter(fn ($p) => isset($modules[$p->module_id]) && ! $p->mastered_at)
            ->reject(fn ($p) => ($p->module_passed || $p->mastery_level === 'nyakola_tuntas') && ! AssessmentService::examReady($modules[$p->module_id]))
            ->sortByDesc(fn ($p) => optional($p->last_activity_at ?? $p->updated_at)->timestamp)
            ->first();

        if ($inProgress) {
            return $this->moduleStep($modules[$inProgress->module_id], $inProgress);
        }

        $candidates = $modules->reject(fn ($m) => isset($progress[$m->id]));
        // "Membangun ulang dasar": mulai dari modul rumpun fokus di jenjang bawahnya bila ada.
        $foundation = LearnerProfile::goal($user) === 'ulang' && $user->grade > 10
            ? $candidates->filter(fn ($m) => $m->grade < $user->grade && $m->strand === $user->focus_strand)->sortBy('grade')->first()
            : null;
        $pick = $foundation
            ?? $candidates->first(fn ($m) => $m->grade === $user->grade && $m->strand === $user->focus_strand)
            ?? $candidates->first(fn ($m) => $m->grade === $user->grade)
            ?? $candidates->first(fn ($m) => $m->strand === $user->focus_strand)
            ?? $candidates->first();

        if ($pick) {
            $why = $foundation ? 'Kamu ingin membangun ulang dasar, jadi kita mulai dari kelas '.$pick->grade.'. ' : '';

            return $this->step('start', 'Mulai '.$pick->code.' · '.$pick->title, $why.($pick->mystery_hook ?: $pick->summary), 'Mulai modul', route('learn.overview', $pick->slug), $pick);
        }

        return $this->step('help', 'Semua modul yang tersedia sudah kamu tuntaskan', 'Bantu teman yang sedang belajar di Balai Karsa. Menjelaskan adalah cara terbaik untuk menguji pemahaman sendiri.', 'Buka Balai Karsa', route('forum.index'));
    }

    /**
     * Uji ingatan yang sudah jatuh tempo, atau null bila belum ada.
     *
     * @param  Collection<int, UserModuleProgress>  $progress
     * @param  Collection<int, Module>  $modules  modul terbit, dikunci dengan id
     */
    public function dueRecall(Collection $progress, Collection $modules): ?array
    {
        foreach ($progress as $p) {
            $m = $modules[$p->module_id] ?? null;
            if ($m && $p->mastered_at && ! $p->durable_at && $p->mastered_at->lte(now()->subDays(Curriculum::DURABLE_GAP_DAYS))) {
                return $this->step('recall', 'Uji ingatan: '.$m->title, 'Sudah '.(int) $p->mastered_at->diffInDays(now()).' hari sejak kamu tuntas. Ujian dengan soal lain akan menunjukkan apakah pemahamanmu masih kokoh.', 'Mulai uji ingatan', route('assess.start', [$m->slug, 'mastery']), $m);
            }
        }

        return null;
    }

    /** Langkah berikutnya di dalam satu modul. */
    public function moduleStep(Module $module, ?UserModuleProgress $p): array
    {
        $learnUrl = $module->isPackage() ? route('learn.player', $module->slug) : route('learn.overview', $module->slug);

        if (! $p) {
            $startUrl = $module->isPackage() ? $learnUrl : route('learn.diagnostic', $module->slug);

            return $this->step('start', $module->code.' · Cek awal', 'Beberapa soal singkat untuk memetakan yang sudah kamu tahu. Tidak dinilai.', 'Mulai cek awal', $startUrl, $module);
        }

        if (($p->module_passed || $p->mastery_level === 'nyakola_tuntas') && ! AssessmentService::examReady($module)) {
            return $this->step('done', $module->code.' sudah Paham', 'Ulangi bagian yang kamu ragukan, atau lanjut ke modul berikutnya.', 'Tinjau ulang modul', $learnUrl, $module);
        }

        if ($p->module_passed || $p->mastery_level === 'nyakola_tuntas') {
            return $this->step('exam', 'Ujian Ketuntasan '.$module->code, 'Kamu sudah Paham modul ini. Buktikan dengan soal acak dari bank soal, termasuk soal uraian.', 'Mulai Ujian Ketuntasan', route('assess.start', [$module->slug, 'mastery']), $module);
        }

        if ($module->isPackage()) {
            $state = json_decode((string) $p->package_state_json, true) ?: [];
            $titles = $module->topicTitles();
            if (empty($state['diag']['done']) && empty($state['opened']['diag'])) {
                return $this->step('learn', $module->code.' · Cek awal', 'Lima soal singkat untuk memetakan yang sudah kamu tahu. Tidak dinilai.', 'Lanjutkan', $learnUrl, $module);
            }
            $roman = ['I', 'II', 'III', 'IV', 'V'];
            foreach ($titles as $k => $title) {
                $t = $state['topics'][$k] ?? [];
                if (empty($t['missionPassed']) || empty($t['learnDone'])) {
                    $what = empty($t['learnDone']) ? 'baca materinya' : (empty($t['trialA']) || empty($t['trialB']) ? 'Uji A dan Uji B di studio' : 'misi mandiri');

                    return $this->step('learn', $module->code.' · Topik '.($roman[$k] ?? $k + 1).': '.$title, 'Langkah berikutnya: '.$what.'.', 'Lanjutkan belajar', $learnUrl, $module);
                }
            }
            if (empty($state['post']['done'])) {
                return $this->step('learn', $module->code.' · Evaluasi', 'Ketiga topik sudah kamu jalani. Sepuluh soal baru menunggu.', 'Kerjakan evaluasi', $learnUrl, $module);
            }

            return $this->step('learn', $module->code.' · Perbaiki yang masih kurang', 'Evaluasimu belum memenuhi syarat Paham. Halaman Hasil di modul menunjukkan bagian yang perlu diulang.', 'Buka hasil', $learnUrl, $module);
        }

        // Modul bab (format lama): cek awal → baca semua bab → misi studio → evaluasi akhir.
        if ($p->pre_score === null) {
            return $this->step('learn', $module->code.' · Cek awal', 'Beberapa soal singkat untuk memetakan yang sudah kamu tahu. Tidak dinilai.', 'Mulai cek awal', route('learn.diagnostic', $module->slug), $module);
        }
        $chapters = $module->relationLoaded('chapters') ? $module->chapters : $module->chapters()->orderBy('order_index')->get();
        $next = $chapters->first(fn ($c) => $c->order_index > (int) $p->last_chapter_order);
        if ($next) {
            return $this->step('learn', $module->code.' · '.$next->title, 'Bab berikutnya yang belum kamu buka.', 'Baca bab ini', route('learn.chapter', [$module->slug, $next->order_index]), $module);
        }
        if (! $p->mission_completed) {
            return $this->step('learn', $module->code.' · Misi di studio', 'Semua bab sudah kamu baca. Tonton penjelasan mentor di studio, lalu selesaikan misinya sendiri.', 'Buka studio', route('learn.simulation', $module->slug), $module);
        }

        return $this->step('learn', $module->code.' · Evaluasi akhir', $p->post_score === null ? 'Bab dan misi selesai. Kerjakan evaluasi akhir untuk status Paham.' : 'Evaluasimu belum memenuhi syarat Paham. Baca lagi bab yang berkaitan dengan soal yang keliru, lalu ulangi.', 'Kerjakan evaluasi', route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']), $module);
    }

    private function step(string $kind, string $title, string $detail, string $cta, string $url, ?Module $module = null): array
    {
        return compact('kind', 'title', 'detail', 'cta', 'url', 'module');
    }
}
