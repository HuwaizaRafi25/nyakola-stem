@extends('layouts.app')

{{-- Ringkasan modul, satu bentuk untuk semua modul: Cek awal → bab/topik → studio → Evaluasi → Ujian Ketuntasan.
     Modul topik (asal paket) menampilkan topik sebagai bab, dengan status materi, misi, dan latihan per topik. --}}
@section('content')
@use('App\Support\Curriculum')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
    $isStudent = $user && $user->isStudent();
    $stage = $progress?->stage();
    $goals = $module->learning_goals_json ?? [];
    $readMins = $module->chapters->sum('reading_minutes');
    $lastRead = (int) ($progress?->last_chapter_order ?? 0);
    $readCount = $progress ? $module->chapters->filter(fn ($c) => $c->order_index <= $lastRead)->count() : 0;
    $isMicrohydro = (($module->simulation_config_json['diagram_style'] ?? '') === 'microhydro_schematic')
        || str_contains(strtolower($module->slug), 'mikrohidro');
    $paham = in_array($stage, ['paham', 'tuntas', 'kokoh'], true);
    $recallDue = \App\Services\LearningJourney::recallDue($progress);
    $isTopic = $isTopicModule ?? false;
    $unit = $isTopic ? 'topik' : 'bab';
    $count = $module->chapters->count();
    $topicDone = $isTopic ? collect($topicStatus)->where('done', true)->count() : 0;
    $hasVideos = ! empty($module->video_choreography_json) || ! empty($module->video_url);

    $rows = [
        ['label' => 'Cek awal', 'note' => $cekCount.' soal singkat sebelum belajar. Tidak dinilai, hanya memetakan yang sudah kamu tahu.', 'done' => $progress?->pre_score !== null, 'url' => $progress?->pre_score !== null ? route('learn.diagnostic', $module->slug) : null, 'cta' => 'Ulangi'],
        $isTopic
            ? ['label' => 'Belajar '.$count.' topik', 'note' => 'Di setiap topik: materi, studio (Uji A dan B, bandingkan, misi mandiri, refleksi), lalu latihan singkat. Topik berikutnya terbuka setelah misi dan latihannya selesai. Sekitar '.$readMins.' menit baca, bisa dicicil.', 'done' => $count > 0 && $topicDone >= $count, 'chapters' => true]
            : ['label' => 'Baca '.$count.' bab', 'note' => 'Dari contoh sehari-hari, cara kerjanya, membaca grafik, sampai contoh hitungan. Sekitar '.$readMins.' menit, bisa dicicil.', 'done' => $count > 0 && $readCount >= $count, 'chapters' => true],
    ];
    if (! $isTopic) {
        $rows[] = ['label' => 'Studio dan misi', 'note' => 'Tonton penjelasan mentor yang menggerakkan studio, lalu ambil alih kendali dan selesaikan misi lapangan dengan angkamu sendiri.', 'done' => (bool) $progress?->mission_completed, 'url' => $isOpen ? route('learn.simulation', $module->slug) : null, 'cta' => 'Buka studio'];
    }
    $evalIdx = count($rows);
    $rows = array_merge($rows, [
        ['label' => 'Evaluasi → Paham', 'note' => $isTopic
                ? 'Soal akhir dari semua topik, terbuka setelah misi dan latihan di semua topik selesai. Status Paham jika skor minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan semua misi berhasil.'
                : 'Soal akhir modul. Status Paham jika skor minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan misi studio sudah berhasil.',
            'done' => $paham, 'url' => $evaluationOpen ? route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']) : null, 'cta' => $progress?->post_score !== null ? 'Ulangi evaluasi' : 'Mulai evaluasi'],
        ['label' => 'Ujian Ketuntasan → Tuntas', 'note' => \App\Services\AssessmentService::MASTERY_SIZE.' soal diacak dari bank soal, termasuk uraian. Lulus jika benar minimal '.Curriculum::PASS_SCORE.'% dan tidak ada jawaban keliru yang kamu yakini penuh.', 'done' => (bool) $progress?->mastered_at, 'url' => $paham && $bank >= \App\Services\AssessmentService::MIN_MASTERY_BANK ? route('assess.start', [$module->slug, 'mastery']) : null, 'cta' => $progress?->mastered_at ? 'Ulangi ujian' : 'Mulai ujian'],
        ['label' => 'Uji ingatan → Kokoh', 'note' => 'Minimal '.Curriculum::DURABLE_GAP_DAYS.' hari setelah Tuntas, ujian lagi dengan soal lain. Lulus berarti pemahamanmu kokoh.'.($stage === 'tuntas' && ! $recallDue ? ' Terbuka '.$progress->mastered_at->copy()->addDays(Curriculum::DURABLE_GAP_DAYS)->translatedFormat('l, j F').'.' : ''), 'done' => (bool) $progress?->durable_at, 'url' => $recallDue ? route('assess.start', [$module->slug, 'mastery']) : null, 'cta' => 'Mulai uji ingatan'],
    ]);
    // Setelah Paham, langkahnya selalu ujian, walau masih ada bab yang belum dibaca. Sama dengan LearningJourney.
    $currentIdx = $isStudent ? collect($rows)->search(fn ($r, $i) => ! $r['done'] && (! $paham || $i > $evalIdx)) : null;
    $progressLine = match (true) {
        ! $isOpen => $cekCount.' soal singkat, tidak dinilai. Setelah itu '.($isTopic ? 'Topik I' : 'semua bab').' terbuka.',
        $isTopic => $topicDone.' dari '.$count.' topik selesai · '.(int) $progress?->missions_passed.' misi berhasil',
        default => $readCount.' dari '.$count.' bab dibaca'.($progress?->mission_completed ? ' · misi studio berhasil' : ''),
    };
@endphp
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-10">
    @if($isPreview)
        <div class="p-4 rounded-2xl bg-nyakola-forest text-nyakola-cream text-sm flex flex-wrap items-center justify-between gap-3">
            <span>Kamu melihat halaman ini sebagai {{ $user->isAdmin() ? 'admin' : 'mentor' }}. Progres tidak dicatat.</span>
            <span class="flex flex-wrap gap-2">
                @if($canManage)
                    <a href="{{ $module->manageUrl() }}" class="px-4 py-2 rounded-full bg-nyakola-cream text-nyakola-forest text-xs font-bold hover:bg-nyakola-mint transition">{{ $isTopic ? 'Buka di Studio Modul' : 'Kelola bab & bank soal' }}</a>
                @endif
                <a href="{{ $isTopic ? route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]) : route('learn.simulation', $module->slug) }}" class="px-4 py-2 rounded-full bg-white/15 text-white text-xs font-bold">Pratinjau studio</a>
            </span>
        </div>
    @endif

    {{-- Dua kolom mengalir sendiri-sendiri. Di layar kecil kartu aksi naik tepat di bawah pembuka. --}}
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] gap-8 lg:gap-12 items-start">
        <div class="contents lg:flex lg:flex-col lg:gap-10 min-w-0">
        <header class="order-1 space-y-5">
            {{-- Navbar sudah menandai Modul, jadi di sini cukup satu tautan ke modul lain di kelas dan rumpun yang sama. --}}
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">
                {{ $module->code }} · <a href="{{ route('modules.index', ['kelas' => $module->grade, 'rumpun' => $module->strand]) }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-nyakola-forest">{{ $module->placementLabel() }}</a>
            </p>
            <h1 class="font-display font-extrabold text-4xl sm:text-5xl text-nyakola-forest leading-[1.05] hc-ink">{{ $module->title }}</h1>
            <p class="text-base sm:text-lg text-nyakola-forest/75 leading-relaxed hc-muted">{{ $module->subtitle }}</p>
            <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-nyakola-forest/75">
                <div><dt class="sr-only">{{ $isTopic ? 'Topik' : 'Bab' }}</dt><dd><strong class="text-nyakola-forest">{{ $count }} {{ $unit }}</strong> · ±{{ $readMins }} menit baca</dd></div>
                <div><dt class="sr-only">Studio</dt><dd><strong class="text-nyakola-forest">{{ $isTopic ? 'Studio dan misi di setiap topik' : 'Studio' }}{{ $hasVideos ? ' + video pengiring' : '' }}</strong></dd></div>
                @if($bank > 0)
                    <div><dt class="sr-only">Bank soal</dt><dd><strong class="text-nyakola-forest">{{ $bank }} soal</strong> di bank ujian</dd></div>
                @endif
            </dl>
            @if(count($goals))
                <section aria-labelledby="goals-title" class="space-y-4 pt-4">
                    <h2 id="goals-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Setelah modul ini, kamu bisa</h2>
                    <ul class="space-y-3">
                        @foreach($goals as $g)
                            <li class="flex gap-3 text-nyakola-forest/85 leading-relaxed">
                                <svg class="w-5 h-5 mt-0.5 shrink-0 text-nyakola-fresh" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>{{ $g }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @elseif($module->summary)
                <p class="text-sm text-nyakola-forest/70 leading-relaxed hc-muted">{{ $module->summary }}</p>
            @endif
        </header>
        <div class="order-3 space-y-10">
            @include('learn.partials.overview-flow', ['topicStatus' => $topicStatus ?? []])

            @if($isMicrohydro)
                <section class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-4 hc-panel">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Alur energi air menjadi listrik desa</h2>
                    <div class="rounded-2xl overflow-hidden border border-nyakola-forest/10 bg-[#FDF4E3]">
                        <x-nyakola-art name="microhydro-diagram" alt="Diagram pembangkit listrik tenaga mikrohidro" class="w-full h-auto" />
                    </div>
                    <p class="text-sm text-nyakola-forest/70 hc-muted">Ikuti air dari intake, bak penenang, pipa pesat, turbin, sampai generator sebelum mengujinya di studio.</p>
                </section>
            @endif

            @if($prevInStrand || $nextInStrand)
                <nav aria-label="Modul {{ $module->strandLabel() }} lainnya" class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-6 border-t border-nyakola-forest/10">
                    @foreach([['← Sebelumnya', $prevInStrand, ''], ['Berikutnya →', $nextInStrand, 'sm:text-right sm:col-start-2']] as [$navWord, $navModule, $navSide])
                        @if($navModule)
                            <a href="{{ route('learn.overview', $navModule->slug) }}" class="min-w-0 rounded-2xl bg-white border border-nyakola-forest/10 px-4 py-3 hover:border-nyakola-forest transition hc-panel {{ $navSide }}">
                                <span class="block text-xs font-bold text-nyakola-fresh hc-ink">{{ $navWord }} di {{ $module->strandLabel() }}</span>
                                <span class="block mt-0.5 text-sm font-bold text-nyakola-forest leading-snug hc-ink">{{ $navModule->code }} · {{ $navModule->title }}</span>
                            </a>
                        @endif
                    @endforeach
                </nav>
            @endif
        </div>
        </div>

        <aside class="contents lg:flex lg:flex-col lg:gap-6 min-w-0">
            <div class="order-2">
                @include('learn.partials.overview-action', [
                    'previewUrl' => route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChapterOrder]),
                    'previewCta' => $isTopic ? 'Pratinjau topik pertama' : 'Pratinjau bab pertama',
                    'guestUrl' => $guestStep ? $guestStep['url'] : ($isOpen ? route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChapterOrder]) : route('learn.diagnostic', $module->slug)),
                    'guestCta' => $guestStep ? $guestStep['cta'] : ($isOpen ? 'Lanjut membaca '.$unit : 'Coba sekarang, tanpa daftar'),
                    'guestNote' => $isTopic ? 'Progresmu diingat sementara di perangkat ini.' : 'Cek awalmu diingat di perangkat ini.',
                ])
            </div>
            <div class="order-4 space-y-6">
            @include('learn.partials.overview-practice', ['bankTotal' => $bank, 'topics' => $isTopic ? $module->topicTitles() : [], 'practiceOpen' => $isOpen])
            @include('learn.partials.overview-history')
            @include('learn.partials.overview-forum')

            @if($relatedModules->count() > 0)
                <section class="rounded-[2rem] nyakola-surface-mint p-6 space-y-3">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Modul lain di kelas {{ $module->grade }}</h2>
                    <div class="space-y-2">
                        @foreach($relatedModules as $rel)
                            <a href="{{ route('learn.overview', $rel->slug) }}" class="flex items-center gap-3 p-3 rounded-2xl bg-white hover:bg-nyakola-cream border border-nyakola-forest/10 transition hc-panel">
                                <span class="w-14 h-10 rounded-xl overflow-hidden relative shrink-0"><x-module-art :module="$rel" class="absolute inset-0 w-full h-full" /></span>
                                <span class="min-w-0">
                                    <span class="block text-[11px] font-bold text-nyakola-fresh">{{ $rel->code }}</span>
                                    <span class="block text-sm font-bold text-nyakola-forest leading-snug truncate hc-ink">{{ $rel->title }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
            </div>
        </aside>
    </div>
</div>
@endsection
