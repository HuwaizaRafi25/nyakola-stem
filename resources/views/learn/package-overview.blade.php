@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    $roman = ['I', 'II', 'III', 'IV', 'V'];
    $topics = $module->topicTitles();
    $goals = $module->learning_goals_json ?? [];
    $isStudent = $user && $user->isStudent();
    $diagDone = ! empty($state['diag']['done']) || ! empty($state['opened']['diag']);
    $topicState = fn ($k) => $state['topics'][$k] ?? [];
    $playerUrl = route('learn.player', $module->slug);
    $mins = $module->estimated_minutes ?: 90;

    $rows = [];
    $rows[] = ['label' => 'Cek awal', 'note' => '5 soal singkat sebelum belajar. Tidak dinilai, hanya memetakan yang sudah kamu tahu.', 'done' => $diagDone, 'url' => $diagDone ? $playerUrl.'?tahap=cek' : null, 'cta' => 'Ulangi'];
    foreach ($topics as $k => $t) {
        $ts = $topicState($k);
        $rows[] = ['label' => 'Topik '.($roman[$k] ?? $k + 1).' · '.$t, 'note' => $module->topics_json[$k]['summary'] ?? 'Materi, percobaan di studio, misi mandiri, dan 5 soal latihan.', 'done' => ! empty($ts['missionPassed']) && ! empty($ts['learnDone'])];
    }
    $rows[] = ['label' => 'Evaluasi → Paham', 'note' => '10 soal baru dari ketiga topik. Status Paham jika skor minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan ketiga misi berhasil.', 'done' => (bool) $progress?->module_passed];
    $rows[] = ['label' => 'Ujian Ketuntasan → Tuntas', 'note' => \App\Services\AssessmentService::MASTERY_SIZE.' soal yang diacak dari bank soal, termasuk soal uraian. Lulus jika benar minimal '.Curriculum::PASS_SCORE.'% dan tidak ada jawaban keliru yang kamu yakini penuh. Setiap percobaan mendapat soal yang berbeda.', 'done' => (bool) $progress?->mastered_at];
    $rows[] = ['label' => 'Uji ingatan → Kokoh', 'note' => 'Minimal '.Curriculum::DURABLE_GAP_DAYS.' hari setelah tuntas, ujian lagi dengan soal lain. Lulus berarti pemahamanmu kokoh.', 'done' => (bool) $progress?->durable_at];

    $progressLine = $diagDone
        ? ($progress->topics_done.' dari '.count($topics).' topik selesai · '.$progress->missions_passed.' misi berhasil')
        : '5 soal singkat, tidak dinilai. Setelah itu semua topik terbuka.';
@endphp
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-10">
    @if($isPreviewMode)
        <div class="p-4 rounded-2xl bg-nyakola-forest text-nyakola-cream text-sm flex flex-wrap items-center justify-between gap-3">
            <span>Kamu melihat halaman ini sebagai {{ $user->isAdmin() ? 'admin' : 'mentor' }}. Progres tidak dicatat.</span>
            @if($canManageModule)
                <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-4 py-2 rounded-full bg-nyakola-yellow text-nyakola-forest text-xs font-bold">Kelola modul & bank soal</a>
            @endif
        </div>
    @endif

    {{-- Dua kolom mengalir sendiri-sendiri. Di layar kecil kartu aksi naik tepat di bawah pembuka. --}}
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] gap-8 lg:gap-12 items-start">
        <div class="contents lg:flex lg:flex-col lg:gap-10 min-w-0">
        <header class="order-1 space-y-5">
            <nav aria-label="Lokasi" class="text-xs font-semibold text-nyakola-forest/60 flex flex-wrap items-center gap-1.5">
                <a href="{{ route('modules.index') }}" class="hover:text-nyakola-forest">Modul</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('modules.index', ['kelas' => $module->grade, 'rumpun' => $module->strand]) }}" class="hover:text-nyakola-forest">{{ $module->placementLabel() }}</a>
                <span aria-hidden="true">/</span>
                <span class="text-nyakola-forest">{{ $module->code }}</span>
            </nav>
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
        </header>
        <div class="order-3">
            @include('learn.partials.overview-flow', ['isOpen' => $diagDone, 'lastRead' => 0])
        </div>
        </div>

        <aside class="contents lg:flex lg:flex-col lg:gap-6 min-w-0">
            <div class="order-2">
                @include('learn.partials.overview-action', [
                    'isPreview' => $isPreviewMode,
                    'previewUrl' => $playerUrl,
                    'previewCta' => 'Pratinjau modul',
                    'guestUrl' => $playerUrl,
                    'guestCta' => 'Coba sekarang, tanpa daftar',
                    'guestNote' => 'Progresmu tersimpan di perangkat ini.',
                ])
            </div>
            <div class="order-4 space-y-6">
                @include('learn.partials.overview-practice', ['bankTotal' => $bank['total']])
                @include('learn.partials.overview-forum')
                @include('learn.partials.overview-history')
            </div>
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
