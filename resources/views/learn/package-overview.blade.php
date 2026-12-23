@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    $roman = ['I', 'II', 'III', 'IV', 'V'];
    $topics = $module->topicTitles();
    $goals = $module->learning_goals_json ?? [];
    $isStudent = $user && $user->isStudent();
    $stage = $progress?->stage();
    $stageOrder = ['mulai' => 1, 'paham' => 2, 'tuntas' => 3, 'kokoh' => 4];
    $diagDone = ! empty($state['diag']['done']);
    $postDone = ! empty($state['post']['done']);
    $topicState = fn ($k) => $state['topics'][$k] ?? [];
    $playerUrl = route('learn.player', $module->slug);
    $mins = $module->estimated_minutes ?: 90;
@endphp
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-10">
    <nav aria-label="Lokasi" class="text-xs font-semibold text-nyakola-forest/60 flex flex-wrap items-center gap-1.5">
        <a href="{{ route('modules.index') }}" class="hover:text-nyakola-forest">Modul</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('modules.index', ['kelas' => $module->grade, 'rumpun' => $module->strand]) }}" class="hover:text-nyakola-forest">{{ $module->placementLabel() }}</a>
        <span aria-hidden="true">/</span>
        <span class="text-nyakola-forest">{{ $module->code }}</span>
    </nav>

    @if($isPreviewMode)
        <div class="p-4 rounded-2xl bg-nyakola-forest text-nyakola-cream text-sm flex flex-wrap items-center justify-between gap-3">
            <span>Kamu melihat halaman ini sebagai {{ $user->isAdmin() ? 'admin' : 'mentor' }}. Progres tidak dicatat.</span>
            @if($canManageModule)
                <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-4 py-2 rounded-full bg-nyakola-yellow text-nyakola-forest text-xs font-bold">Kelola modul & bank soal</a>
            @endif
        </div>
    @endif

    {{-- Pembuka --}}
    <header class="grid lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 space-y-5">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">{{ $module->code }} · {{ $module->placementLabel() }}</p>
            <h1 class="font-display font-extrabold text-4xl sm:text-5xl text-nyakola-forest leading-[1.05] hc-ink">{{ $module->title }}</h1>
            <p class="text-base sm:text-lg text-nyakola-forest/75 leading-relaxed hc-muted">{{ $module->subtitle }}</p>
            <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-nyakola-forest/75">
                <div><dt class="sr-only">Durasi</dt><dd><strong class="text-nyakola-forest">±{{ $mins }} menit</strong>, bisa dicicil</dd></div>
                <div><dt class="sr-only">Topik</dt><dd><strong class="text-nyakola-forest">{{ count($topics) }} topik</strong> · {{ count($topics) }} misi</dd></div>
                @if($bank['total'] > 0)
                    <div><dt class="sr-only">Bank soal</dt><dd><strong class="text-nyakola-forest">{{ $bank['total'] }} soal</strong> di bank ujian</dd></div>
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
                    @if($module->summary)
                        <p class="text-sm text-nyakola-forest/65 leading-relaxed hc-muted">{{ $module->summary }}</p>
                    @endif
                </section>
            @endif
        </div>

        {{-- Kartu aksi --}}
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
                    @if($step['detail'] !== $module->mystery_hook)
                        <p class="text-xs text-nyakola-mint/85">{{ $step['detail'] }}</p>
                    @endif
                    <a href="{{ $step['url'] }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">{{ $step['cta'] }} <span aria-hidden="true">→</span></a>
                </div>
            @elseif($isPreviewMode)
                <a href="{{ $playerUrl }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Pratinjau modul seperti siswa</a>
            @else
                <div class="pt-4 border-t border-white/10 space-y-3">
                    <a href="{{ $playerUrl }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Coba sekarang, tanpa daftar <span aria-hidden="true">→</span></a>
                    <p class="text-xs text-nyakola-mint/80 text-center">
                        Progresmu tersimpan di perangkat ini.
                        <a href="{{ route('register') }}" class="font-bold text-nyakola-yellow underline underline-offset-4">Buat akun gratis</a>
                        supaya tersimpan permanen dan bisa ikut Ujian Ketuntasan.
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
                <ol class="relative border-l-2 border-nyakola-forest/10 ml-3 space-y-5">
                    @php
                        $rows = [];
                        $rows[] = ['label' => 'Cek awal', 'note' => '5 soal singkat sebelum belajar. Tidak dinilai, hanya memetakan yang sudah kamu tahu.', 'done' => $diagDone];
                        foreach ($topics as $k => $t) {
                            $ts = $topicState($k);
                            $rows[] = ['label' => 'Topik '.($roman[$k] ?? $k + 1).' · '.$t, 'note' => 'Baca materi (ada bacaan lebih dalam dan contoh soal), tebak dulu, uji A dan B di studio, bandingkan, selesaikan misi, lalu 5 soal latihan.', 'done' => ! empty($ts['missionPassed']) && ! empty($ts['learnDone'])];
                        }
                        $rows[] = ['label' => 'Evaluasi → Paham', 'note' => '10 soal baru dari ketiga topik. Status Paham jika skor minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan ketiga misi berhasil.', 'done' => (bool) $progress?->module_passed, 'tried' => $postDone];
                        $rows[] = ['label' => 'Ujian Ketuntasan → Tuntas', 'note' => \App\Services\AssessmentService::MASTERY_SIZE.' soal yang diacak dari bank soal, termasuk soal uraian. Lulus jika benar minimal '.Curriculum::PASS_SCORE.'% dan tidak ada jawaban keliru yang kamu yakini penuh. Setiap percobaan mendapat soal yang berbeda.', 'done' => (bool) $progress?->mastered_at];
                        $rows[] = ['label' => 'Uji ingatan → Kokoh', 'note' => 'Minimal '.Curriculum::DURABLE_GAP_DAYS.' hari setelah tuntas, ujian lagi dengan soal lain. Lulus berarti pemahamanmu kokoh.', 'done' => (bool) $progress?->durable_at];
                        $currentIdx = collect($rows)->search(fn ($r) => ! $r['done']);
                    @endphp
                    @foreach($rows as $i => $r)
                        @php $isCurrent = $progress && $i === $currentIdx; @endphp
                        <li class="pl-6 relative">
                            <span class="absolute -left-[11px] top-0.5 w-5 h-5 rounded-full border-2 flex items-center justify-center text-[10px] font-bold
                                {{ $r['done'] ? 'bg-nyakola-fresh border-nyakola-fresh text-white' : ($isCurrent ? 'bg-nyakola-yellow border-nyakola-forest text-nyakola-forest' : 'bg-[#F7F6EC] border-nyakola-forest/20 text-nyakola-forest/40') }}" aria-hidden="true">{{ $r['done'] ? '✓' : '' }}</span>
                            <p class="font-bold text-nyakola-forest {{ $isCurrent ? '' : '' }} hc-ink">
                                {{ $r['label'] }}
                                @if($r['done'])<span class="sr-only">(selesai)</span>@endif
                                @if($isCurrent)<span class="ml-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest align-middle">Kamu di sini</span>@endif
                            </p>
                            <p class="text-sm text-nyakola-forest/65 leading-relaxed hc-muted">{{ $r['note'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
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

            @if($isStudent)
                <section aria-labelledby="drill-title" class="rounded-[2rem] nyakola-surface-mint p-6 space-y-3">
                    <h2 id="drill-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Latihan Asah</h2>
                    <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">10 soal dengan pembahasan langsung setelah tiap jawaban. Tidak memengaruhi nilai. Soal yang pernah salah akan muncul lagi sampai kamu menguasainya.</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('assess.start', [$module->slug, 'drill']) }}" class="px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold">Semua topik</a>
                        @foreach($topics as $k => $t)
                            <a href="{{ route('assess.start', [$module->slug, 'drill']) }}?topik={{ $k + 1 }}" class="px-4 py-2 rounded-full bg-white text-nyakola-forest text-xs font-bold border border-nyakola-forest/10 hover:border-nyakola-forest" title="{{ $t }}">Topik {{ $roman[$k] ?? $k + 1 }}</a>
                        @endforeach
                    </div>
                </section>
            @endif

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
        </aside>
    </div>

    @if($prevModule || $nextModule)
        <nav aria-label="Modul lain di rumpun ini" class="grid sm:grid-cols-2 gap-4 pt-6 border-t border-nyakola-forest/10">
            <div>
                @if($prevModule)
                    <a href="{{ route('learn.overview', $prevModule->slug) }}" class="block rounded-2xl p-4 hover:bg-white transition">
                        <span class="text-xs text-nyakola-forest/60">← Sebelumnya · {{ $prevModule->code }}</span>
                        <span class="block font-display font-bold text-nyakola-forest">{{ $prevModule->title }}</span>
                    </a>
                @endif
            </div>
            <div class="sm:text-right">
                @if($nextModule)
                    <a href="{{ route('learn.overview', $nextModule->slug) }}" class="block rounded-2xl p-4 hover:bg-white transition">
                        <span class="text-xs text-nyakola-forest/60">Berikutnya · {{ $nextModule->code }} →</span>
                        <span class="block font-display font-bold text-nyakola-forest">{{ $nextModule->title }}</span>
                    </a>
                @endif
            </div>
        </nav>
    @endif
</div>
@endsection
