@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    $firstName = \Illuminate\Support\Str::of($user->name)->before(' ');
    $stageOrder = ['mulai' => 1, 'paham' => 2, 'tuntas' => 3, 'kokoh' => 4];
    $currentStage = $stepProgress?->stage();
    $roman = ['I', 'II', 'III', 'IV', 'V'];
@endphp
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-10 lg:py-14 space-y-10" x-data="{ grade: {{ (int) ($user->grade ?: 10) }} }">

    {{-- Siapa aku di sini, dan bisa diubah kapan saja --}}
    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div class="space-y-1">
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Halo, {{ $firstName }}.</h1>
            <p class="text-sm text-nyakola-forest/70 hc-muted">
                Kelas {{ $user->grade }} · fokus {{ Curriculum::strandLabel($user->focus_strand) }} · target {{ $week['target'] }} hari belajar sepekan
                <a href="{{ route('onboarding.show') }}" class="ml-1 font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">Ubah</a>
            </p>
        </div>
        <a href="{{ route('emails.index') }}" class="self-start sm:self-auto inline-flex items-center gap-2 px-4 py-2 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
            <svg class="w-4 h-4 text-nyakola-fresh" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
            Rapor & surat ({{ $unreadEmails }})
        </a>
    </header>

    @if($user->hasPendingMentorRequest())
        <div class="p-5 rounded-3xl bg-nyakola-yellow/25 border border-nyakola-yellow/70 text-sm text-nyakola-forest">
            Pengajuanmu sebagai <strong>mentor</strong> sedang ditinjau admin. Sementara itu kamu bisa belajar seperti siswa lainnya.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-8 space-y-8">

            {{-- SATU langkah utama --}}
            <section aria-labelledby="next-step-title" class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-7 sm:p-9 shadow-xl relative overflow-hidden">
                <div class="relative z-10 space-y-5">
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
                    <div class="space-y-2 max-w-2xl">
                        <h2 id="next-step-title" class="font-display font-extrabold text-2xl sm:text-3xl text-white leading-snug">{{ $step['title'] }}</h2>
                        <p class="text-sm sm:text-base text-nyakola-mint/90 leading-relaxed">{{ $step['detail'] }}</p>
                    </div>

                    @if($stepModule)
                        <ol class="flex flex-wrap gap-2 text-[11px] font-bold" aria-label="Tangga penguasaan {{ $stepModule->code }}">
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
                        @if($stepModule && $stepModule->isPackage() && in_array($step['kind'], ['learn', 'exam'], true))
                            <a href="{{ route('assess.start', [$stepModule->slug, 'drill']) }}" class="inline-flex items-center px-5 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-sm font-semibold transition">Latihan Asah 10 soal</a>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Yang perlu diperkuat --}}
            @if($reviewItems->isNotEmpty())
                <section aria-labelledby="review-title" class="rounded-[2rem] bg-white border border-nyakola-coral/30 p-6 sm:p-7 space-y-4">
                    <div class="space-y-1">
                        <h2 id="review-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Yakin, tapi ternyata keliru</h2>
                        <p class="text-sm text-nyakola-forest/70 hc-muted">Soal berikut kamu jawab dengan sangat yakin, padahal jawabannya salah. Ini yang paling berharga untuk dibereskan, karena keyakinan yang keliru biasanya tidak disadari.</p>
                    </div>
                    <ul class="space-y-2.5">
                        @foreach($reviewItems as $item)
                            <li class="p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div class="min-w-0">
                                    <span class="text-[11px] font-bold text-nyakola-fresh">{{ $item->module->code ?? '' }}{{ $item->topic_index !== null ? ' · Topik '.($roman[$item->topic_index] ?? $item->topic_index + 1) : '' }}</span>
                                    <p class="text-sm text-nyakola-forest line-clamp-2 hc-ink">{{ \Illuminate\Support\Str::limit(strip_tags($item->stem), 160) }}</p>
                                </div>
                                @if($item->module)
                                    <a href="{{ route('assess.start', [$item->module->slug, 'drill']) }}{{ $item->topic_index !== null ? '?topik='.($item->topic_index + 1) : '' }}" class="shrink-0 text-xs font-bold text-nyakola-forest px-4 py-2 rounded-full bg-nyakola-mint hover:bg-nyakola-yellow transition">Latih topik ini</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Peta kurikulum --}}
            <section aria-labelledby="map-title" class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div>
                        <h2 id="map-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Peta belajarmu</h2>
                        <p class="text-sm text-nyakola-forest/65 hc-muted">Setiap modul punya empat anak tangga: Mulai, Paham, Tuntas, Kokoh.</p>
                    </div>
                    <div class="inline-flex p-1 rounded-full bg-nyakola-forest/5" role="tablist" aria-label="Pilih kelas">
                        @foreach(array_keys(Curriculum::GRADES) as $g)
                            <button type="button" role="tab" :aria-selected="grade === {{ $g }}" @click="grade = {{ $g }}"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition"
                                :class="grade === {{ $g }} ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest'">Kelas {{ $g }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach(array_keys(Curriculum::GRADES) as $g)
                    <div x-show="grade === {{ $g }}" @if($g !== (int) ($user->grade ?: 10)) x-cloak @endif class="space-y-6">
                        @forelse(($grades[$g] ?? collect())->sortBy(fn ($m, $strand) => ($strand === $user->focus_strand ? '0' : '1').$strand) as $strand => $mods)
                            <div class="space-y-2.5">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-nyakola-forest/60 hc-muted">
                                    {{ Curriculum::strandLabel($strand) }}
                                    <span class="normal-case tracking-normal font-semibold">· {{ $mods->where('status', 'published')->count() }} dari {{ $mods->count() }} modul siap</span>
                                </h3>
                                @php $readyMods = $mods->where('status', 'published'); $soonMods = $mods->where('status', '!=', 'published'); @endphp
                                @if($readyMods->isNotEmpty())
                                <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
                                    @foreach($readyMods as $m)
                                        @php
                                            $p = $progressMap[$m->id] ?? null;
                                            $stage = $p?->stage();
                                            $pct = $p && $p->topics_total ? (int) round($p->topics_done / $p->topics_total * 100) : null;
                                        @endphp
                                        <a href="{{ route('learn.overview', $m->slug) }}" class="group rounded-2xl p-4 border transition flex flex-col gap-2 bg-white {{ $stage ? 'border-nyakola-fresh/40 hover:border-nyakola-forest' : 'border-nyakola-forest/10 hover:border-nyakola-forest/40' }}">
                                            <span class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-bold text-nyakola-fresh">{{ $m->code }}</span>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ match($stage) { 'kokoh' => 'bg-nyakola-forest text-nyakola-yellow', 'tuntas' => 'bg-nyakola-fresh text-white', 'paham' => 'bg-nyakola-mint text-nyakola-forest', 'mulai' => 'bg-nyakola-yellow/40 text-nyakola-forest', default => 'bg-nyakola-forest/5 text-nyakola-forest/60' } }}">
                                                    {{ $stage ? Curriculum::stageMeta($stage)['label'] : 'Belum dimulai' }}
                                                </span>
                                            </span>
                                            <span class="font-display font-bold text-nyakola-forest leading-snug group-hover:underline underline-offset-4 hc-ink">{{ $m->title }}</span>
                                            @if($stage === 'mulai' && $pct !== null)
                                                <span class="h-1.5 rounded-full bg-nyakola-mint overflow-hidden" aria-label="{{ $pct }}% topik selesai"><span class="block h-full bg-nyakola-fresh" style="width: {{ $pct }}%"></span></span>
                                            @endif
                                        </a>
                                    @endforeach
                                </div>
                                @endif
                                @if($soonMods->isNotEmpty())
                                    <p class="text-xs leading-relaxed text-nyakola-forest/55 hc-muted">
                                        <span class="font-semibold text-nyakola-forest/70">Sedang disusun:</span>
                                        {{ $soonMods->map(fn ($m) => $m->title)->join(' · ') }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-nyakola-forest/60">Peta kelas ini belum tersedia.</p>
                        @endforelse
                    </div>
                @endforeach
            </section>
        </div>

        <aside class="lg:col-span-4 space-y-6">
            {{-- Ritme pekan ini --}}
            <section aria-labelledby="week-title" class="nyakola-surface rounded-[2rem] p-6 space-y-4">
                <div class="flex items-baseline justify-between">
                    <h2 id="week-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Pekan ini</h2>
                    <span class="text-sm font-bold {{ $week['reached'] ? 'text-nyakola-fresh' : 'text-nyakola-forest' }}">{{ $week['count'] }}/{{ $week['target'] }} hari</span>
                </div>
                <ol class="grid grid-cols-7 gap-1.5" aria-label="Hari belajar pekan ini">
                    @foreach($week['days'] as $d)
                        <li class="flex flex-col items-center gap-1">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-bold
                                {{ $d['active'] ? 'bg-nyakola-fresh text-white' : ($d['future'] ? 'bg-nyakola-forest/5 text-nyakola-forest/30' : 'bg-nyakola-forest/10 text-nyakola-forest/50') }}
                                {{ $d['today'] ? 'ring-2 ring-offset-2 ring-nyakola-yellow' : '' }}"
                                title="{{ $d['label'] }}{{ $d['active'] ? ' · belajar' : '' }}">{{ $d['active'] ? '✓' : '' }}</span>
                            <span class="text-[10px] font-semibold text-nyakola-forest/60">{{ $d['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
                <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">
                    @if($week['reached'])
                        Target pekan ini sudah tercapai. Hari tambahan tetap tercatat.
                    @else
                        {{ $week['target'] - $week['count'] }} hari lagi untuk mencapai targetmu. Hari dihitung saat kamu menyelesaikan langkah belajar, bukan sekadar membuka halaman.
                    @endif
                    @if($week['weeks_kept'] > 0)
                        <span class="block mt-1 font-semibold text-nyakola-forest">{{ $week['weeks_kept'] }} pekan berturut-turut target terjaga.</span>
                    @endif
                </p>
            </section>

            {{-- Ketepatan keyakinan --}}
            <section aria-labelledby="calib-title" class="nyakola-surface rounded-[2rem] p-6 space-y-3">
                <h2 id="calib-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Ketepatan keyakinan</h2>
                @if($calibration)
                    <p class="font-display font-extrabold text-4xl text-nyakola-forest hc-ink">{{ $calibration['matched_pct'] }}%</p>
                    <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">
                        Dari {{ $calibration['total'] }} jawaban terakhir, sekian persen rasa yakinmu sesuai kenyataan: yakin saat benar, ragu saat memang belum tahu.
                        @if($calibration['overconfident'] > 0)
                            Ada {{ $calibration['overconfident'] }} jawaban yang kamu yakini padahal keliru. Itu yang paling perlu diperiksa.
                        @endif
                    </p>
                @else
                    <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">Setiap menjawab soal, kamu juga memilih seberapa yakin. Setelah beberapa latihan, angka di sini menunjukkan seberapa jujur rasa yakinmu dengan kenyataan. Ini sama pentingnya dengan skor.</p>
                @endif
            </section>

            {{-- Ringkasan --}}
            <section aria-label="Ringkasan" class="grid grid-cols-3 gap-3">
                @foreach([['n' => $stats['active'], 'l' => 'Berjalan'], ['n' => $stats['mastered'], 'l' => 'Tuntas'], ['n' => $stats['durable'], 'l' => 'Kokoh']] as $s)
                    <div class="rounded-2xl bg-white border border-nyakola-forest/10 p-4 text-center hc-panel">
                        <span class="font-display font-extrabold text-2xl text-nyakola-forest block hc-ink">{{ $s['n'] }}</span>
                        <span class="block text-[11px] leading-tight text-nyakola-forest/65 hc-muted">{{ $s['l'] }}</span>
                    </div>
                @endforeach
            </section>

            {{-- Balai Karsa --}}
            <section aria-labelledby="forum-title" class="nyakola-surface-mint rounded-[2rem] p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 id="forum-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Balai Karsa</h2>
                    <a href="{{ route('forum.index') }}" class="text-xs font-bold text-nyakola-fresh hover:underline">Buka</a>
                </div>
                <p class="text-xs text-nyakola-forest/70 hc-muted">Tempat bertanya dan membantu. Menjelaskan ke teman adalah cara paling jujur menguji pemahaman sendiri.</p>
                <div class="space-y-2.5">
                    @forelse($recentThreads as $th)
                        <a href="{{ route('forum.show', $th->slug) }}" class="block p-3.5 rounded-2xl bg-nyakola-paper hover:bg-nyakola-cream border border-nyakola-forest/10 transition hc-panel">
                            <span class="text-[11px] font-bold text-nyakola-fresh">{{ $th->category->name ?? 'Komunitas' }}</span>
                            <p class="text-xs font-bold text-nyakola-forest leading-snug line-clamp-2 hc-ink">{{ $th->title }}</p>
                        </a>
                    @empty
                        <p class="text-xs text-nyakola-forest/60">Belum ada diskusi.</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
