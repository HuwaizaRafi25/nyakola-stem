@extends('layouts.app')

{{-- Ringkasan modul bab (format lama: cek awal → bab → studio → evaluasi). Bentuknya sengaja sama dengan
     learn/package-overview supaya siswa mengenali urutan yang sama di semua modul. --}}
@section('content')
@use('App\Support\Curriculum')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
    $isStudent = $user && $user->isStudent();
    $stage = $progress?->stage();
    $stageOrder = ['mulai' => 1, 'paham' => 2, 'tuntas' => 3, 'kokoh' => 4];
    $goals = $module->learning_goals_json ?? [];
    $readMins = $module->chapters->sum('reading_minutes');
    $lastRead = (int) ($progress?->last_chapter_order ?? 0);
    $readCount = $progress ? $module->chapters->filter(fn ($c) => $c->order_index <= $lastRead)->count() : 0;
    $isMicrohydro = (($module->simulation_config_json['diagram_style'] ?? '') === 'microhydro_schematic')
        || str_contains(strtolower($module->slug), 'mikrohidro');
    $paham = in_array($stage, ['paham', 'tuntas', 'kokoh'], true);

    $rows = [
        ['label' => 'Cek awal', 'note' => $module->diagnostic_questions_count.' soal singkat sebelum belajar. Tidak dinilai, hanya memetakan yang sudah kamu tahu.', 'done' => $progress?->pre_score !== null, 'url' => route('learn.diagnostic', $module->slug), 'cta' => $progress?->pre_score !== null ? 'Ulangi' : 'Mulai'],
        ['label' => 'Baca '.$module->chapters->count().' bab', 'note' => 'Dari contoh sehari-hari, cara kerjanya, membaca grafik, sampai contoh hitungan. Sekitar '.$readMins.' menit, bisa dicicil.', 'done' => $module->chapters->count() > 0 && $readCount >= $module->chapters->count(), 'chapters' => true],
        ['label' => 'Studio dan misi', 'note' => 'Tonton penjelasan mentor yang menggerakkan simulasi, lalu ambil alih kendali dan selesaikan misi lapangan dengan angkamu sendiri.', 'done' => (bool) $progress?->mission_completed, 'url' => route('learn.simulation', $module->slug), 'cta' => 'Buka studio'],
        ['label' => 'Evaluasi → Paham', 'note' => 'Soal akhir modul. Status Paham jika skor minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan misi studio sudah berhasil.', 'done' => $paham, 'url' => route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']), 'cta' => $progress?->post_score !== null ? 'Ulangi evaluasi' : 'Kerjakan'],
        ['label' => 'Ujian Ketuntasan → Tuntas', 'note' => \App\Services\AssessmentService::MASTERY_SIZE.' soal diacak dari bank soal, termasuk uraian. Lulus jika benar minimal '.Curriculum::PASS_SCORE.'% dan tidak ada jawaban keliru yang kamu yakini penuh.', 'done' => (bool) $progress?->mastered_at, 'url' => $isStudent && $bank >= \App\Services\AssessmentService::MIN_MASTERY_BANK ? route('assess.start', [$module->slug, 'mastery']) : null, 'cta' => 'Mulai ujian'],
        ['label' => 'Uji ingatan → Kokoh', 'note' => 'Minimal '.Curriculum::DURABLE_GAP_DAYS.' hari setelah Tuntas, ujian lagi dengan soal lain. Lulus berarti pemahamanmu kokoh.', 'done' => (bool) $progress?->durable_at],
    ];
    $currentIdx = collect($rows)->search(fn ($r) => ! $r['done']);
@endphp
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-10">
    <nav aria-label="Lokasi" class="text-xs font-semibold text-nyakola-forest/60 flex flex-wrap items-center gap-1.5">
        <a href="{{ route('modules.index') }}" class="hover:text-nyakola-forest">Modul</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('modules.index', ['kelas' => $module->grade, 'rumpun' => $module->strand]) }}" class="hover:text-nyakola-forest">{{ $module->placementLabel() }}</a>
        <span aria-hidden="true">/</span>
        <span class="text-nyakola-forest">{{ $module->code }}</span>
    </nav>

    @if($isPreview)
        <div class="p-4 rounded-2xl bg-nyakola-forest text-nyakola-cream text-sm flex flex-wrap items-center justify-between gap-3">
            <span>Kamu melihat halaman ini sebagai {{ $user->isAdmin() ? 'admin' : 'mentor' }}. Progres tidak dicatat.</span>
            <span class="flex flex-wrap gap-2">
                @if($canManage)
                    <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-4 py-2 rounded-full bg-nyakola-yellow text-nyakola-forest text-xs font-bold">Kelola bab & bank soal</a>
                @endif
                <a href="{{ route('learn.simulation', $module->slug) }}" class="px-4 py-2 rounded-full bg-white/15 text-white text-xs font-bold">Pratinjau studio</a>
            </span>
        </div>
    @endif

    <header class="grid lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 space-y-5">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">{{ $module->code }} · {{ $module->placementLabel() }}</p>
            <h1 class="font-display font-extrabold text-4xl sm:text-5xl text-nyakola-forest leading-[1.05] hc-ink">{{ $module->title }}</h1>
            <p class="text-base sm:text-lg text-nyakola-forest/75 leading-relaxed hc-muted">{{ $module->subtitle }}</p>
            <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-nyakola-forest/75">
                <div><dt class="sr-only">Bab</dt><dd><strong class="text-nyakola-forest">{{ $module->chapters->count() }} bab</strong> · ±{{ $readMins }} menit baca</dd></div>
                <div><dt class="sr-only">Studio</dt><dd><strong class="text-nyakola-forest">Studio + video mentor</strong></dd></div>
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
        </div>

        <aside class="lg:col-span-5 rounded-[2rem] bg-nyakola-forest text-nyakola-cream overflow-hidden shadow-xl">
            <div class="relative aspect-[16/7] bg-nyakola-mint">
                <x-module-art :module="$module" class="absolute inset-0 w-full h-full" />
            </div>
            <div class="p-7 space-y-5">
                @if($module->mystery_hook)
                    <p class="font-display text-xl leading-snug text-white">“{{ $module->mystery_hook }}”</p>
                    <p class="text-xs text-nyakola-mint/80">Pertanyaan ini akan terjawab sendiri selama kamu mengerjakan modul.</p>
                @endif

                @if($isStudent && $step)
                    <div class="pt-4 border-t border-white/10 space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Langkahmu sekarang</p>
                        <p class="text-sm text-white font-semibold">{{ $step['title'] }}</p>
                        <p class="text-xs text-nyakola-mint/85">{{ $step['detail'] }}</p>
                        <a href="{{ $step['url'] }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">{{ $step['cta'] }} <span aria-hidden="true">→</span></a>
                    </div>
                @elseif($isPreview)
                    <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChapterOrder]) }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Pratinjau bab pertama</a>
                @else
                    <div class="pt-4 border-t border-white/10 space-y-3">
                        <a href="{{ route('learn.diagnostic', $module->slug) }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Coba sekarang <span aria-hidden="true">→</span></a>
                        <p class="text-xs text-nyakola-mint/80 text-center">
                            <a href="{{ route('register') }}" class="font-bold text-nyakola-yellow underline underline-offset-4">Buat akun gratis</a>
                            supaya progresmu tersimpan dan kamu bisa ikut Ujian Ketuntasan.
                        </p>
                    </div>
                @endif
            </div>
        </aside>
    </header>

    <div class="grid lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-7 space-y-10">
            <section aria-labelledby="flow-title" class="space-y-4">
                <h2 id="flow-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Alur modul</h2>
                <ol class="relative border-l-2 border-nyakola-forest/10 ml-3 space-y-6">
                    @foreach($rows as $i => $r)
                        @php $isCurrent = $progress && $i === $currentIdx; @endphp
                        <li class="pl-6 relative">
                            <span class="absolute -left-[11px] top-0.5 w-5 h-5 rounded-full border-2 flex items-center justify-center text-[10px] font-bold
                                {{ $r['done'] ? 'bg-nyakola-fresh border-nyakola-fresh text-white' : ($isCurrent ? 'bg-nyakola-yellow border-nyakola-forest text-nyakola-forest' : 'bg-[#F7F6EC] border-nyakola-forest/20 text-nyakola-forest/40') }}" aria-hidden="true">{{ $r['done'] ? '✓' : '' }}</span>
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-nyakola-forest hc-ink">
                                        {{ $r['label'] }}
                                        @if($r['done'])<span class="sr-only">(selesai)</span>@endif
                                        @if($isCurrent)<span class="ml-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest align-middle">Kamu di sini</span>@endif
                                    </p>
                                    <p class="text-sm text-nyakola-forest/65 leading-relaxed hc-muted">{{ $r['note'] }}</p>
                                </div>
                                @if(! empty($r['url']) && ! $isPreview)
                                    <a href="{{ $r['url'] }}" class="shrink-0 px-4 py-2 rounded-full text-xs font-bold {{ $isCurrent ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-white border border-nyakola-forest/15 text-nyakola-forest hover:border-nyakola-forest' }}">{{ $r['cta'] }}</a>
                                @endif
                            </div>
                            @if(! empty($r['chapters']))
                                <ul class="mt-3 rounded-2xl bg-white border border-nyakola-forest/10 divide-y divide-nyakola-forest/10 hc-panel">
                                    @foreach($module->chapters as $chap)
                                        @php $visited = $progress && $lastRead >= $chap->order_index; @endphp
                                        <li>
                                            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $chap->order_index]) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-nyakola-mint/40 transition first:rounded-t-2xl last:rounded-b-2xl">
                                                <span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-bold {{ $visited ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-cream text-nyakola-forest' }}">{{ $visited ? '✓' : $loop->iteration }}</span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block text-sm font-semibold text-nyakola-forest leading-snug">{{ $chap->title }}</span>
                                                    <span class="block text-xs text-nyakola-forest/55">{{ $chap->reading_minutes }} menit baca</span>
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>

            @if($isMicrohydro)
                <section class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-4 hc-panel">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Alur energi air menjadi listrik desa</h2>
                    <div class="rounded-2xl overflow-hidden border border-nyakola-forest/10 bg-[#FDF4E3]">
                        <x-nyakola-art name="microhydro-diagram" alt="Diagram pembangkit listrik tenaga mikrohidro" class="w-full h-auto" />
                    </div>
                    <p class="text-sm text-nyakola-forest/70 hc-muted">Ikuti air dari intake, bak penenang, pipa pesat, turbin, sampai generator sebelum mengujinya di studio.</p>
                </section>
            @endif
        </div>

        <aside class="lg:col-span-5 space-y-6">
            <section aria-labelledby="ladder-title" class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-4 hc-panel">
                <h2 id="ladder-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tangga penguasaan</h2>
                <ol class="space-y-3">
                    @foreach(['mulai', 'paham', 'tuntas', 'kokoh'] as $st)
                        @php
                            $meta = Curriculum::stageMeta($st);
                            $reached = $stage && $stageOrder[$st] <= $stageOrder[$stage];
                        @endphp
                        <li class="flex gap-3">
                            <span class="w-7 h-7 rounded-full shrink-0 flex items-center justify-center text-xs font-bold {{ $reached ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-forest/5 text-nyakola-forest/50' }}">{{ $stageOrder[$st] }}</span>
                            <span>
                                <span class="block text-sm font-bold text-nyakola-forest hc-ink">{{ $meta['label'] }}{{ $stage === $st ? ' · posisimu' : '' }}</span>
                                <span class="block text-xs text-nyakola-forest/65 hc-muted">{{ $meta['note'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </section>

            @if($isStudent && $bank > 0)
                <section aria-labelledby="drill-title" class="rounded-[2rem] nyakola-surface-mint p-6 space-y-3">
                    <h2 id="drill-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Latihan Asah</h2>
                    <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">10 soal dengan pembahasan langsung setelah tiap jawaban. Tidak memengaruhi status. Soal yang pernah salah muncul lagi sampai kamu menguasainya.</p>
                    <a href="{{ route('assess.start', [$module->slug, 'drill']) }}" class="inline-flex px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold">Mulai latihan</a>
                </section>
            @endif

            <section class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-3 hc-panel">
                <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Diskusi modul</h2>
                <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">{{ $module->all_discussions_count }} tanggapan dari siswa dan mentor tentang kasus di modul ini.</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('learn.discussion', $module->slug) }}" class="px-4 py-2 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">Buka diskusi</a>
                    @auth
                        <a href="{{ route('forum.index', ['tanya' => $module->slug]) }}" class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 text-nyakola-forest text-xs font-bold">Tanya di Balai Karsa</a>
                    @endauth
                </div>
            </section>

            @if($attempts->isNotEmpty())
                <section aria-labelledby="hist-title" class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-3 hc-panel">
                    <h2 id="hist-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Riwayat</h2>
                    <ul class="divide-y divide-nyakola-forest/10">
                        @foreach($attempts as $a)
                            <li class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                <span>
                                    <span class="font-semibold text-nyakola-forest">{{ $a->kind === 'mastery' ? 'Ujian Ketuntasan' : 'Latihan Asah' }}</span>
                                    <span class="block text-xs text-nyakola-forest/60">{{ $a->submitted_at?->translatedFormat('j M Y') }}</span>
                                </span>
                                <a href="{{ route('assess.result', $a) }}" class="font-bold {{ ($a->result_json['passed'] ?? false) ? 'text-nyakola-fresh' : 'text-nyakola-forest' }}">{{ $a->score }}%</a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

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
        </aside>
    </div>
</div>
@endsection
