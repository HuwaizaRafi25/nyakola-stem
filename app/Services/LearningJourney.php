<?php

namespace App\Services;

use App\Models\AssessmentAttempt;
use App\Models\LearningDay;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserTopicMastery;
use App\Support\Curriculum;
use App\Support\DiagnosticGate;
use App\Support\LearnerProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menjawab tiga pertanyaan siswa setiap kali membuka NYAKOLA:
 * "Aku sedang belajar apa?", "Apa langkahku sekarang?", dan "Sudah sejauh mana aku?".
 */
class LearningJourney
{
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

        $progress = $this->progressMap($user);
        $open = AssessmentAttempt::with('module')
            ->where('user_id', $user->id)->where('kind', 'mastery')->where('status', 'in_progress')
            ->latest()->first();
        if ($open && $open->module && DiagnosticGate::examOpen($user, $progress->get($open->module_id))) {
            return $this->step('exam_resume', 'Lanjutkan Ujian Ketuntasan '.$open->module->code, 'Jawabanmu tersimpan. Teruskan dari soal yang belum kamu isi.', 'Lanjutkan ujian', route('assess.show', $open), $open->module);
        }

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
            if ($m && self::recallDue($p)) {
                return $this->recallStep($m, $p);
            }
        }

        return null;
    }

    /** Uji ingatan terbuka beberapa hari setelah Tuntas, sampai statusnya Kokoh. */
    public static function recallDue(?UserModuleProgress $p): bool
    {
        return $p !== null && $p->mastered_at && ! $p->durable_at && $p->mastered_at->lte(now()->subDays(Curriculum::DURABLE_GAP_DAYS));
    }

    private function recallStep(Module $m, UserModuleProgress $p): array
    {
        return $this->step('recall', 'Uji ingatan: '.$m->title, 'Sudah '.(int) $p->mastered_at->diffInDays(now()).' hari sejak kamu tuntas. Ujian dengan soal lain akan menunjukkan apakah pemahamanmu masih kokoh.', 'Mulai uji ingatan', route('assess.start', [$m->slug, 'mastery']), $m);
    }

    /**
     * Arahan di halaman hasil Evaluasi, dihitung setelah progres siswa tersimpan.
     *
     * @param  int|null  $weakTopic  indeks topik dengan jawaban keliru terbanyak
     * @return array{passed:bool, title:string, message:string, primary:array{label:string,url:string}, secondary:?array{label:string,url:string}}
     */
    public function afterEvaluation(Module $module, UserModuleProgress $p, int $score, bool $critical, ?int $weakTopic): array
    {
        $link = fn (string $label, string $url) => compact('label', 'url');
        $overview = $link('Kembali ke ringkasan modul', route('learn.overview', $module->slug));
        $good = $score >= 70 && ! $critical;
        $stage = $p->stage();

        if ($stage !== 'mulai') {
            $label = Curriculum::stageMeta($stage)['label'];
            $exam = $stage === 'paham' && AssessmentService::examReady($module);

            return [
                'passed' => true,
                'title' => $good ? 'Statusmu '.$label : 'Statusmu tetap '.$label,
                'message' => ($good ? '' : 'Mengulang Evaluasi tidak menurunkan status, tetapi baca lagi pembahasan soal yang keliru. ')
                    .($exam ? 'Langkah berikutnya: Ujian Ketuntasan, soal acak dari bank soal untuk meraih status Tuntas.' : 'Lihat langkah berikutnya di ringkasan modul.'),
                'primary' => $exam ? $link('Ujian Ketuntasan →', route('assess.start', [$module->slug, 'mastery'])) : $overview,
                'secondary' => $exam ? $overview : null,
            ];
        }

        $missionLeft = ! $module->isPackage() && ! $p->mission_completed;
        if ($good && $missionLeft) {
            return [
                'passed' => false,
                'title' => 'Tinggal misi studio',
                'message' => 'Evaluasimu sudah memenuhi syarat. Status Paham diraih setelah misi di studio berhasil, tanpa mengulang Evaluasi.',
                'primary' => $link('Buka studio →', route('learn.simulation', $module->slug)),
                'secondary' => $overview,
            ];
        }

        $why = collect([
            $score < 70 ? 'skormu '.$score.'% dari minimal 70%' : null,
            $critical ? 'masih ada jawaban yang yakin tapi keliru' : null,
            $missionLeft ? 'misi studio belum berhasil' : null,
        ])->filter()->join(', ', ', dan ');
        $canDrill = QuestionItem::where('module_id', $module->id)->where('review_status', 'verified')->exists();
        $topic = $weakTopic === null ? '' : ' '.($module->isPackage() ? TopicFlow::topicLabel($weakTopic) : 'Bab '.($weakTopic + 1));

        return [
            'passed' => false,
            'title' => 'Belum Paham, dan bisa diulang',
            'message' => ucfirst($why).'. '.($canDrill ? 'Perkuat'.($topic ?: ' bagian yang keliru').' lewat Latihan Asah, lalu ulangi Evaluasi.' : 'Baca pembahasannya, lalu ulangi Evaluasi.'),
            'primary' => $link('Ulangi evaluasi', route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir'])),
            'secondary' => $canDrill
                ? $link('Latihan Asah'.$topic, route('assess.start', [$module->slug, 'drill']).($weakTopic === null ? '' : '?topik='.($weakTopic + 1)))
                : $overview,
        ];
    }

    /**
     * Topik yang jadwal latihan ulangnya (dari penguasaan per topik) sudah tiba, atau null.
     * Topik yang pernah diyakini keliru dan yang penguasaannya terendah didahulukan.
     * Hanya untuk kartu "Diuji ulang" di dasbor, bukan langkah utama, supaya modul yang sedang dikerjakan tidak terputus.
     *
     * @param  Collection<int, Module>  $modules  modul terbit, dikunci dengan id
     */
    public function dueTopicReview(User $user, Collection $modules): ?array
    {
        $adaptive = app(AdaptiveMasteryService::class);
        $due = UserTopicMastery::where('user_id', $user->id)
            ->whereIn('module_id', $modules->keys())
            ->where('next_review_at', '<=', now())
            ->get()
            ->sortBy(fn (UserTopicMastery $m) => ($adaptive->needsWork($m) ? 0 : 1) + $m->mastery_score)
            ->first();
        if (! $due) {
            return null;
        }

        $module = $modules[$due->module_id];
        $module->loadMissing('chapters'); // judul topik modul bab berasal dari babnya
        // Penamaan sama dengan dasbor: topik paket dengan angka Romawi, bab dengan angka biasa.
        $label = $module->isPackage()
            ? 'Topik '.(['I', 'II', 'III', 'IV', 'V'][$due->topic_index] ?? $due->topic_index + 1)
            : 'Bab '.($due->topic_index + 1);
        $name = $module->topicTitles()[$due->topic_index] ?? null;
        $detail = $module->title.', '.$label.($name ? " ({$name})" : '').', sudah waktunya dilatih lagi. '
            .($adaptive->needsWork($due)
                ? 'Bagian ini masih perlu diperkuat, jadi latihan dengan pembahasan langsung paling membantu sekarang.'
                : 'Mengulang sebelum lupa membuat pemahaman lebih melekat.');

        return $this->step('topic-review', $label.' · '.$module->code, $detail, 'Latih '.lcfirst($label).' →',
            route('assess.start', [$module->slug, 'drill']).'?topik='.($due->topic_index + 1), $module);
    }

    /** Langkah berikutnya di dalam satu modul. */
    public function moduleStep(Module $module, ?UserModuleProgress $p): array
    {
        $learnUrl = route('learn.overview', $module->slug);

        if (! $p) {
            return $this->step('start', $module->code.' · Cek awal', 'Beberapa soal singkat untuk memetakan yang sudah kamu tahu. Tidak dinilai.', 'Mulai cek awal', route('learn.diagnostic', $module->slug), $module);
        }

        if (self::recallDue($p)) {
            return $this->recallStep($module, $p);
        }
        if ($p->mastered_at) {
            [$title, $detail] = $p->durable_at
                ? [$module->code.' sudah Kokoh', 'Pemahamanmu sudah teruji dua kali. Latihan Asah menjaganya tetap segar.']
                : ['Uji ingatan terbuka '.$p->mastered_at->copy()->addDays(Curriculum::DURABLE_GAP_DAYS)->translatedFormat('l, j F'), 'Kamu sudah Tuntas. Sambil menunggu, jaga ingatanmu lewat Latihan Asah.'];

            return $this->step('done', $title, $detail, 'Buka Latihan Asah', route('assess.start', [$module->slug, 'drill']), $module);
        }

        if (($p->module_passed || $p->mastery_level === 'nyakola_tuntas') && ! AssessmentService::examReady($module)) {
            return $this->step('done', $module->code.' sudah Paham', 'Ulangi bagian yang kamu ragukan, atau lanjut ke modul berikutnya.', 'Tinjau ulang modul', $learnUrl, $module);
        }

        if ($p->module_passed || $p->mastery_level === 'nyakola_tuntas') {
            return $this->step('exam', 'Ujian Ketuntasan '.$module->code, 'Kamu sudah Paham modul ini. Buktikan dengan soal acak dari bank soal, termasuk soal uraian.', 'Mulai Ujian Ketuntasan', route('assess.start', [$module->slug, 'mastery']), $module);
        }

        if ($module->isPackage()) {
            $flow = app(TopicFlow::class);
            $state = $flow->normalise(json_decode((string) $p->package_state_json, true) ?: [], $flow->topicCount($module));

            return $this->topicStep($module, $state, $p->pre_score !== null);
        }

        // Modul native (bab): cek awal → baca semua bab → misi studio → Evaluasi.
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

        return $this->step('learn', $module->code.' · Evaluasi', $p->post_score === null ? 'Bab dan misi selesai. Kerjakan Evaluasi untuk status Paham.' : 'Evaluasimu belum memenuhi syarat Paham. Baca lagi bab yang berkaitan dengan soal yang keliru, lalu ulangi.', $p->post_score === null ? 'Mulai evaluasi' : 'Ulangi evaluasi', route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']), $module);
    }

    /**
     * Langkah berikutnya untuk tamu di modul topik yang Cek awalnya sudah selesai, dari progres sementara di sesinya.
     */
    public function guestTopicStep(Module $module): array
    {
        return $this->topicStep($module, app(TopicFlow::class)->state($module, null), true);
    }

    /**
     * Modul topik: Cek awal → per topik (baca → studio sampai misi dan refleksi → latihan topik) → Evaluasi.
     * Urutannya sama dengan gerbang di TopicFlow, jadi tombol ini tidak pernah mengarah ke langkah yang terkunci.
     */
    private function topicStep(Module $module, array $state, bool $cekDone): array
    {
        $flow = app(TopicFlow::class);
        if (empty($state['diag']['done']) && ! $cekDone) {
            return $this->step('learn', $module->code.' · Cek awal', 'Beberapa soal singkat untuk memetakan yang sudah kamu tahu. Tidak dinilai.', 'Mulai cek awal', route('learn.diagnostic', $module->slug), $module);
        }

        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI'];
        $titles = $module->topicTitles();
        foreach ($state['topics'] as $k => $t) {
            $n = $k + 1;
            $label = $module->code.' · Topik '.($roman[$k] ?? $n).': '.($titles[$k] ?? '');
            if (empty($t['learnDone'])) {
                return $this->step('learn', $label, 'Baca materinya dulu, lalu buktikan di studio.', 'Baca topik ini', route('learn.chapter', [$module->slug, $n]), $module);
            }
            if (empty($t['missionPassed']) || empty($t['refChecked'])) {
                $what = match (true) {
                    empty($t['trialA']) || empty($t['trialB']) => 'Jalankan Uji A dan Uji B di studio.',
                    empty($t['cmpChecked']) => 'Bandingkan hasil kedua uji di studio.',
                    empty($t['missionPassed']) => 'Selesaikan misi mandiri di studio.',
                    default => 'Jawab refleksi singkat setelah misi.',
                };

                return $this->step('learn', $label, $what, 'Buka studio', route('learn.simulation', ['slug' => $module->slug, 'topik' => $n]), $module);
            }
            $quiz = $flow->quizItems($module, $k);
            $checked = (array) ($t['quizChecked'] ?? []);
            if ($quiz->contains(fn ($q) => empty($checked[$q->external_id]))) {
                return $this->step('learn', $label, 'Kerjakan latihan topik ini untuk memastikan kamu paham.', 'Kerjakan latihan', route('learn.chapter', [$module->slug, $n]).'#latihan', $module);
            }
        }

        $evaluation = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
        if (empty($state['post']['done'])) {
            return $this->step('learn', $module->code.' · Evaluasi', 'Semua topik selesai. Kerjakan Evaluasi untuk status Paham.', 'Mulai evaluasi', $evaluation, $module);
        }

        return $this->step('learn', $module->code.' · Evaluasi', 'Evaluasimu belum memenuhi syarat Paham. Baca lagi topik yang berkaitan dengan soal yang keliru, lalu ulangi.', 'Ulangi evaluasi', $evaluation, $module);
    }

    private function step(string $kind, string $title, string $detail, string $cta, string $url, ?Module $module = null): array
    {
        return compact('kind', 'title', 'detail', 'cta', 'url', 'module');
    }
}
