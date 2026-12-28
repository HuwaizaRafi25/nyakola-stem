@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@use('App\Support\ModuleArt')
@php
    $stageOrder = ['mulai' => 1, 'paham' => 2, 'tuntas' => 3, 'kokoh' => 4];
    $currentStage = $stepProgress?->stage();
    $roman = ['I', 'II', 'III', 'IV', 'V'];
    $goal = max(1, (int) ($user->daily_goal ?: 40));
    $todayPct = min(100, (int) round($today / $goal * 100));
    $ringLen = 2 * M_PI * 42;
    $hour = (int) now()->format('G');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    $avatar = $user->avatarUrl();
@endphp
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">

    {{-- Sapaan --}}
    <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <img src="{{ $avatar }}" alt="" class="w-14 h-14 rounded-2xl object-cover bg-nyakola-mint">
            <div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">{{ $greet }}, {{ $user->firstName() }}.</h1>
                <p class="text-sm text-nyakola-forest/70 hc-muted">
                    Kelas {{ $user->grade }} · fokus {{ Curriculum::strandLabel($user->focus_strand) }} · target {{ $goal }} tetes sehari
                    <a href="{{ route('onboarding.show') }}" class="ml-1 inline-flex items-center min-h-11 font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">Ubah rencana</a>
                </p>
            </div>
        </div>
    </header>

    @if($user->hasPendingMentorRequest())
        <div class="p-5 rounded-3xl bg-nyakola-yellow/25 border border-nyakola-yellow/70 text-sm text-nyakola-forest">
            Pengajuanmu sebagai <strong>mentor</strong> sedang ditinjau admin. Sementara itu kamu bisa belajar seperti siswa lainnya.
        </div>
    @endif

    @if($streak['broken'])
        <div class="p-4 rounded-2xl bg-white border border-nyakola-forest/10 text-sm text-nyakola-forest/80 flex items-start gap-3">
            <x-runtut-icon :active="false" class="w-5 h-5 mt-0.5 shrink-0" />
            <p>Runtutmu terputus, dan itu wajar. Runtut terpanjangmu ({{ $streak['longest'] }} hari) tetap tercatat. Satu langkah hari ini sudah memulai runtut baru.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {{-- SATU langkah utama --}}
        <section aria-labelledby="next-step-title" class="lg:col-span-8 rounded-[2rem] bg-nyakola-forest text-nyakola-cream shadow-xl relative overflow-hidden flex flex-col sm:flex-row">
            @if($stepModule)
                {{-- Wadah memakai rasio kanvas ilustrasi (240:150) supaya grafisnya selalu utuh. --}}
                <div class="sm:w-2/5 shrink-0 flex items-center justify-center p-5 sm:p-6" style="background-color: {{ ModuleArt::background(ModuleArt::sceneFor($stepModule)) }}">
                    <div class="w-full max-w-[15rem] sm:max-w-none aspect-[8/5] rounded-2xl overflow-hidden">
                        <x-module-art :module="$stepModule" class="w-full h-full" />
                    </div>
                </div>
            @endif
            <div class="relative z-10 p-7 sm:p-8 space-y-4 flex-1">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-yellow">
                    {{ match($step['kind']) {
                        'recall' => 'Waktunya menguji ingatan',
                        'exam', 'exam_resume' => 'Satu langkah lagi menuju tuntas',
                        'start' => 'Langkah pertamamu',
                        'help' => 'Semua modul yang tersedia sudah tuntas',
                        'done' => 'Modul ini sudah kamu lulusi',
                        default => 'Lanjutkan dari terakhir kali',
                    } }}
                </p>
                <div class="space-y-2">
                    <h2 id="next-step-title" class="font-display font-extrabold text-2xl sm:text-[1.7rem] text-white leading-snug">{{ $step['title'] }}</h2>
                    <p class="text-sm text-nyakola-mint/90 leading-relaxed">{{ $step['detail'] }}</p>
                </div>

                @if($stepModule)
                    <ol class="flex flex-wrap gap-1.5 text-[11px] font-bold" aria-label="Tangga penguasaan {{ $stepModule->code }}">
                        @foreach(['mulai', 'paham', 'tuntas', 'kokoh'] as $st)
                            @php
                                $reached = $currentStage && $stageOrder[$st] < ($stageOrder[$currentStage] ?? 0) + ($currentStage === 'kokoh' ? 1 : 0);
                                $here = $currentStage === $st || (! $currentStage && $st === 'mulai');
                            @endphp
                            <li class="px-3 py-1 rounded-full {{ $here ? 'bg-nyakola-yellow text-nyakola-forest' : ($reached ? 'bg-white/20 text-white' : 'bg-white/5 text-white/50') }}">
                                {{ $reached ? '✓ ' : '' }}{{ Curriculum::stageMeta($st)['label'] }}
                            </li>
                        @endforeach
                    </ol>
                    @if($stepProgress && $stepProgress->topics_total)
                        <p class="text-xs text-nyakola-mint/80">{{ $stepProgress->topics_done }} dari {{ $stepProgress->topics_total }} topik selesai · {{ $stepProgress->missions_passed }} misi lulus</p>
                    @endif
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ $step['url'] }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                        {{ $step['cta'] }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                    </a>
                    @if($stepModule && $stepModule->isPackage() && $stepProgress?->pre_score !== null && in_array($step['kind'], ['learn', 'exam'], true))
                        <a href="{{ route('assess.start', [$stepModule->slug, 'drill']) }}" class="inline-flex items-center px-5 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-sm font-semibold transition">Latihan Asah 10 soal</a>
                    @endif
                </div>
                @if($companions > 0)
                    <div class="text-xs text-nyakola-mint/85 flex flex-wrap items-center gap-2.5 pt-1">
                        @if(($companionUsers ?? collect())->isNotEmpty())
                            <span class="flex -space-x-2 shrink-0">
                                @foreach($companionUsers as $peer)
                                    <a href="{{ route('profile.public', $peer) }}" title="{{ $peer->name }}{{ $peer->institution ? ' · '.$peer->institution : '' }}" class="inline-block rounded-full ring-2 ring-nyakola-forest hover:z-10 hover:scale-105 transition">
                                        <img src="{{ $peer->avatarUrl() }}" alt="{{ $peer->firstName() }}" class="w-7 h-7 rounded-full object-cover bg-nyakola-mint">
                                    </a>
                                @endforeach
                            </span>
                        @else
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.36-1.86M17 20H7m10 0v-2c0-.66-.13-1.28-.36-1.86M7 20H2v-2a3 3 0 015.36-1.86M7 20v-2c0-.66.13-1.28.36-1.86m0 0a5 5 0 019.28 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        @endif
                        <span>{{ $companions }} teman lain juga sedang menekuni modul ini.</span>
                    </div>
                @endif
            </div>
        </section>

        {{-- Hari ini: runtut + target tetes --}}
        <section aria-labelledby="today-title" class="lg:col-span-4 nyakola-surface rounded-[2rem] p-6 space-y-5">
            <h2 id="today-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Hari ini</h2>
            <div class="flex items-center gap-5">
                <div class="relative w-24 h-24 shrink-0">
                    <svg viewBox="0 0 100 100" class="nyakola-ring w-24 h-24" aria-hidden="true">
                        <circle cx="50" cy="50" r="42" fill="none" stroke="#DDEFE3" stroke-width="10"/>
                        <circle cx="50" cy="50" r="42" fill="none" stroke="#3B8EC9" stroke-width="10" stroke-linecap="round"
                            stroke-dasharray="{{ round($ringLen, 2) }}" stroke-dashoffset="{{ round($ringLen * (1 - $todayPct / 100), 2) }}"/>
                    </svg>
                    <span class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="font-display font-extrabold text-2xl text-nyakola-forest leading-none hc-ink">{{ $today }}</span>
                        <span class="text-[10px] font-bold text-nyakola-forest/60 hc-muted">dari {{ $goal }}</span>
                    </span>
                </div>
                <div class="space-y-1 text-sm">
                    <p class="font-bold text-nyakola-forest hc-ink flex items-center gap-1.5"><x-tetes-icon class="w-4 h-4" /> Tetes hari ini</p>
                    <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">
                        @if($today >= $goal)
                            Target hari ini tercapai. Yang kamu kerjakan setelah ini tetap tercatat.
                        @elseif($today > 0)
                            {{ $goal - $today }} tetes lagi. Satu topik selesai biasanya memberi 10–20 tetes.
                        @else
                            Tetes didapat dari langkah belajar nyata: menyelesaikan bacaan, mencoba studio, menjawab soal.
                        @endif
                    </p>
                </div>
            </div>

            <div class="rounded-2xl {{ $streak['today_done'] ? 'bg-nyakola-mint/70' : ($streak['at_risk'] ? 'bg-nyakola-yellow/30' : 'bg-nyakola-forest/5') }} p-4 space-y-2 hc-panel">
                <div class="flex items-center justify-between">
                    <p class="flex items-center gap-2 font-display font-bold text-nyakola-forest hc-ink">
                        <x-runtut-icon :active="$streak['today_done']" class="w-6 h-6" />
                        Runtut {{ $streak['current'] }} hari
                    </p>
                    <span class="text-[11px] font-bold text-nyakola-forest/60 hc-muted" title="Hari jeda menyelamatkan runtut saat kamu absen sehari. Didapat setiap 7 hari beruntun, maksimal 2.">
                        {{ $streak['freezes'] }} hari jeda
                    </span>
                </div>
                <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">
                    @if($streak['today_done'])
                        Runtut hari ini aman. Sampai jumpa besok.
                    @elseif($streak['at_risk'])
                        Satu langkah belajar hari ini menjaga runtutmu tetap tumbuh.
                        @if($streak['protected'] > 0) Kemarin kamu absen, dan hari jeda akan menutupinya. @endif
                    @else
                        Selesaikan satu langkah belajar untuk memulai runtut.
                    @endif
                </p>
                @if($streak['longest'] > $streak['current'])
                    <p class="text-[11px] text-nyakola-forest/55 hc-muted">Terpanjang: {{ $streak['longest'] }} hari</p>
                @endif
            </div>

            <ol class="grid grid-cols-7 gap-1" aria-label="Hari belajar pekan ini">
                @foreach($week['days'] as $d)
                    <li class="flex flex-col items-center gap-1">
                        <span class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold
                            {{ $d['active'] ? 'bg-nyakola-fresh text-white' : ($d['future'] ? 'bg-nyakola-forest/5 text-nyakola-forest/30' : 'bg-nyakola-forest/10 text-nyakola-forest/50') }}
                            {{ $d['today'] ? 'ring-2 ring-offset-1 ring-nyakola-yellow' : '' }}"
                            title="{{ $d['label'] }}{{ $d['active'] ? ' · belajar' : '' }}">{{ $d['active'] ? '✓' : '' }}</span>
                        <span class="text-[10px] font-semibold text-nyakola-forest/60 hc-muted">{{ $d['label'] }}</span>
                    </li>
                @endforeach
            </ol>
            <p class="text-[11px] text-nyakola-forest/60 hc-muted">Pekan ini {{ $weekTetes }} tetes · <a href="{{ route('board') }}" class="font-bold text-nyakola-fresh hover:underline">Papan Pekan</a></p>
        </section>
    </div>

    {{-- Hanya muncul saat ada uji ingatan atau latihan ulang topik yang jatuh tempo. Tanpa jadwal, tidak ada kartu di posisi ini. --}}
    @if($recall)
        <section aria-labelledby="recall-title" class="rounded-2xl bg-white border border-nyakola-forest/10 p-5 flex gap-4 hc-panel">
            <span class="w-10 h-10 shrink-0 rounded-xl bg-nyakola-mint flex items-center justify-center">
                <img src="{{ asset('images/nyakola/aru_teaching.webp') }}" alt="" class="w-9 h-9 object-contain">
            </span>
            <div class="space-y-1.5 min-w-0">
                <h2 id="recall-title" class="font-display font-bold text-nyakola-forest hc-ink">Diuji ulang supaya melekat</h2>
                <p class="text-sm text-nyakola-forest/70 leading-relaxed hc-muted">
                    @if($recall['kind'] === 'topic-review')
                        {{ $recall['detail'] }}
                    @else
                        {{ $recall['module']->title }} sudah waktunya diuji ulang dengan soal lain. Itu yang membuat pemahaman kokoh.
                    @endif
                </p>
                <a href="{{ $recall['url'] }}" class="inline-block text-xs font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 hc-ink">{{ $recall['cta'] }}</a>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-8 space-y-8">

            {{-- Yang perlu diperkuat --}}
            @if($reviewItems->isNotEmpty())
                <section aria-labelledby="review-title" class="rounded-[2rem] bg-white border border-nyakola-coral/30 p-6 sm:p-7 space-y-4">
                    <div class="space-y-1">
                        <h2 id="review-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Yakin, tapi ternyata keliru</h2>
                        <p class="text-sm text-nyakola-forest/70 hc-muted">Kamu menjawab soal-soal ini dengan sangat yakin, tapi jawabannya keliru. Keyakinan yang keliru biasanya tidak terasa, jadi ini yang paling berharga untuk dibereskan.</p>
                    </div>
                    <ul class="space-y-2.5">
                        @foreach($reviewItems as $item)
                            <li class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div class="min-w-0">
                                    <span class="text-[11px] font-bold text-nyakola-fresh">{{ $item->module->code ?? '' }}{{ $item->topic_index !== null ? ' · Topik '.($roman[$item->topic_index] ?? $item->topic_index + 1) : '' }}</span>
                                    <p class="text-sm text-nyakola-forest line-clamp-2 hc-ink">{{ \Illuminate\Support\Str::limit(\App\Support\SafeText::plain($item->stem), 160) }}</p>
                                </div>
                                @if($item->module)
                                    <a href="{{ route('assess.start', [$item->module->slug, 'drill']) }}{{ $item->topic_index !== null ? '?topik='.($item->topic_index + 1) : '' }}" class="shrink-0 text-xs font-bold text-nyakola-forest px-4 py-2 rounded-full bg-nyakola-mint hover:bg-nyakola-yellow transition">Latih topik ini</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Peta belajar: modul terbit di kelas siswa. Kelas lain lewat katalog. --}}
            <section aria-labelledby="map-title" class="space-y-5">
                <div>
                    <h2 id="map-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Peta belajarmu <span class="text-lg font-semibold text-nyakola-forest/65 hc-muted">· Kelas {{ $mapGrade }}</span></h2>
                    <p class="text-sm text-nyakola-forest/65 hc-muted">Setiap modul punya empat anak tangga: Mulai, Paham, Tuntas, Kokoh.</p>
                </div>

                @if($mapModules->isNotEmpty())
                    <div class="space-y-6">
                        @foreach($mapModules->groupBy('strand')->sortBy(fn ($m, $strand) => ($strand === $user->focus_strand ? '0' : '1').$strand) as $strand => $mods)
                            <div class="space-y-3">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-nyakola-forest/60 hc-muted">{{ Curriculum::strandLabel($strand) }}</h3>
                                <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
                                    @foreach($mods as $m)
                                        @include('dashboard.partials.map-card', ['m' => $m])
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada modul untuk kelas {{ $mapGrade }}. Kamu bisa mulai dari modul kelas lain.</p>
                @endif

                @if($foundationModules->isNotEmpty())
                    {{-- Kelasmu belum punya banyak modul. Modul kelas sebelumnya di rumpun pilihanmu menjadi fondasinya. --}}
                    <div class="space-y-3 pt-2">
                        <div>
                            <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Fondasi dari kelas sebelumnya</h3>
                            <p class="text-sm text-nyakola-forest/65 hc-muted">Modul kelas {{ $mapGrade }} masih sedikit. Modul ini dipakai lagi di kelasmu, jadi layak dikuasai dulu.</p>
                        </div>
                        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
                            @foreach($foundationModules as $m)
                                @include('dashboard.partials.map-card', ['m' => $m])
                            @endforeach
                        </div>
                    </div>
                @endif
                <p class="text-sm text-nyakola-forest/70 hc-muted">Ingin belajar kelas lain? <a href="{{ route('modules.index', ['kelas' => 0]) }}" class="font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 hc-ink">Lihat semua modul →</a></p>
            </section>
        </div>

        <aside class="lg:col-span-4 space-y-6">
            {{-- Teman sekelas pekan ini --}}
            @if(($classBoard['rows'] ?? collect())->isNotEmpty())
                <section aria-labelledby="peers-title" class="nyakola-surface rounded-[2rem] p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="peers-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Teman sekelas pekan ini</h2>
                        <a href="{{ route('board') }}" class="inline-flex items-center min-h-11 text-xs font-bold text-nyakola-fresh hover:underline">Papan Pekan</a>
                    </div>
                    <p class="text-xs text-nyakola-forest/70 hc-muted">Teman sekelas dari berbagai kota. Klik profil mereka untuk melihat modul yang sedang ditekuni.</p>
                    <ol class="space-y-2">
                        @foreach($classBoard['rows'] as $row)
                            @php $isMe = $row['user']->id === $user->id; @endphp
                            <li>
                                <a href="{{ $isMe ? route('profile.show') : route('profile.public', $row['user']) }}" class="flex items-center gap-3 p-2.5 rounded-2xl border transition hc-panel {{ $isMe ? 'bg-nyakola-mint/70 border-nyakola-fresh/40' : 'bg-white border-nyakola-forest/10 hover:border-nyakola-forest/30' }}">
                                    <span class="w-6 text-center font-display font-extrabold text-xs text-nyakola-forest/65">{{ $row['rank'] }}</span>
                                    <img src="{{ $row['user']->avatarUrl() }}" alt="" class="w-8 h-8 rounded-full bg-nyakola-mint object-cover shrink-0">
                                    <span class="flex-1 min-w-0">
                                        <span class="block text-xs font-bold text-nyakola-forest truncate hc-ink">{{ $row['user']->name }}{{ $isMe ? ' (Kamu)' : '' }}</span>
                                        @if($row['user']->institution)<span class="block text-[11px] text-nyakola-forest/60 truncate hc-muted">{{ $row['user']->institution }}</span>@endif
                                    </span>
                                    <span class="text-xs font-bold text-nyakola-sky shrink-0 flex items-center gap-1"><x-tetes-icon class="w-3.5 h-3.5" /> {{ $row['tetes'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            {{-- Ruang Bersama --}}
            <section aria-labelledby="sessions-title" class="rounded-[2rem] bg-nyakola-sky/10 border border-nyakola-sky/25 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="sessions-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Ruang Bersama</h2>
                    <a href="{{ route('sessions.index') }}" class="inline-flex items-center min-h-11 text-xs font-bold text-nyakola-fresh hover:underline">Semua sesi</a>
                </div>
                <p class="text-xs text-nyakola-forest/70 hc-muted">Belajar lewat panggilan video bersama mentor atau teman, dengan agenda yang jelas.</p>
                <div class="space-y-2.5">
                    @forelse($sessions as $s)
                        <a href="{{ route('sessions.show', $s) }}" class="block p-3.5 rounded-2xl bg-white hover:bg-nyakola-cream border border-nyakola-forest/10 transition hc-panel">
                            <span class="flex items-center justify-between gap-2 text-[11px] font-bold">
                                <span class="{{ $s->kind === 'mentor' ? 'text-nyakola-fresh' : 'text-nyakola-sky' }}">{{ $s->kind === 'mentor' ? 'Bersama mentor' : 'Sesi teman' }}</span>
                                <span class="text-nyakola-forest/60">{{ $s->isOpen() ? 'Sedang berlangsung' : $s->starts_at->translatedFormat('D, j M · H.i') }}</span>
                            </span>
                            <p class="text-sm font-bold text-nyakola-forest leading-snug line-clamp-2 hc-ink">{{ $s->title }}</p>
                            <span class="text-[11px] text-nyakola-forest/60">{{ $s->participants_count }} ikut{{ $s->module ? ' · '.$s->module->code : '' }}</span>
                        </a>
                    @empty
                        <p class="text-xs text-nyakola-forest/60 hc-muted">Belum ada sesi terjadwal dalam waktu dekat.</p>
                    @endforelse
                </div>
                <a href="{{ route('sessions.create') }}" class="inline-flex items-center min-h-11 text-xs font-bold px-5 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow hover:bg-nyakola-forest/90">Ajak teman belajar bareng</a>
            </section>

            {{-- Balai Karsa --}}
            <section aria-labelledby="forum-title" class="nyakola-surface-mint rounded-[2rem] p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="forum-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Balai Karsa</h2>
                    <a href="{{ route('forum.index') }}" class="inline-flex items-center min-h-11 text-xs font-bold text-nyakola-fresh hover:underline">Buka</a>
                </div>
                <p class="text-xs text-nyakola-forest/70 hc-muted">Tanyakan yang belum jelas, atau bantu jawab pertanyaan teman. Menjelaskan ke orang lain adalah cara paling jujur menguji pemahamanmu sendiri.</p>
                <div class="space-y-2.5">
                    @forelse($threads as $th)
                        <a href="{{ route('forum.show', $th->slug) }}" class="block p-3.5 rounded-2xl bg-nyakola-paper hover:bg-nyakola-cream border border-nyakola-forest/10 transition hc-panel">
                            <span class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[11px] font-bold text-nyakola-fresh">{{ $th->module->code ?? ($th->category->name ?? 'Umum') }} · {{ $th->replies_count }} balasan</span>
                                @include('forum.partials.status', ['thread' => $th])
                            </span>
                            <p class="mt-1 text-xs font-bold text-nyakola-forest leading-snug line-clamp-2 hc-ink">{{ $th->title }}</p>
                            @if($th->for_weak_topic)
                                <p class="mt-1 text-[11px] text-nyakola-forest/65 hc-muted">Dari modul yang topiknya sedang kamu perkuat.</p>
                            @endif
                        </a>
                    @empty
                        <p class="text-xs text-nyakola-forest/60 hc-muted">Belum ada diskusi. Jadilah yang pertama bertanya.</p>
                    @endforelse
                </div>
            </section>

            {{-- Ketepatan keyakinan: hanya bila jawabannya sudah cukup untuk dihitung --}}
            @if($calibration)
            <section aria-labelledby="calib-title" class="nyakola-surface rounded-[2rem] p-6 space-y-3">
                <h2 id="calib-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Ketepatan keyakinan</h2>
                <p class="font-display font-extrabold text-4xl text-nyakola-forest hc-ink">{{ $calibration['matched_pct'] }}%</p>
                <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">
                    Dari {{ $calibration['total'] }} jawaban terakhir, sebanyak ini rasa yakinmu sesuai kenyataan: yakin saat benar, ragu saat memang belum tahu.
                    @if($calibration['overconfident'] > 0)
                        Ada {{ $calibration['overconfident'] }} jawaban yang kamu yakini padahal keliru. Itu yang paling perlu diperiksa.
                    @endif
                </p>
            </section>
            @endif
        </aside>
    </div>
</div>
@endsection
