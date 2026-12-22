@extends('layouts.app')

@section('content')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
    $firstChap = $firstChapterOrder ?? 1;
    $backHref = $isPreview
        ? ($user && $user->isAdmin() ? route('admin.dashboard', ['tab' => 'modul']) : route('mentor.dashboard'))
        : route('modules.index');
    $backText = $isPreview
        ? ($user && $user->isAdmin() ? 'Kembali ke Panel Admin' : 'Kembali ke Studio Mentor')
        : 'Kembali ke Katalog Modul';
    $isMicrohydro = (($module->simulation_config_json['diagram_style'] ?? '') === 'microhydro_schematic')
        || str_contains(strtolower($module->slug), 'mikrohidro');
@endphp
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-10">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ $backHref }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← {{ $backText }}</span>
        </a>
        <nav class="flex items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted" aria-label="Breadcrumb">
            <a href="{{ route('modules.index') }}" class="hover:text-nyakola-forest transition">Katalog Modul</a>
            <span>/</span>
            <span class="text-nyakola-fresh font-bold">{{ $module->code }}</span>
        </nav>
    </div>

    @if($isPreview)
        <div class="p-4 sm:p-5 rounded-3xl bg-nyakola-yellow/25 border-2 border-nyakola-yellow/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-0.5">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-forest">Mode Pratinjau {{ $user->isAdmin() ? 'Administrator' : 'Mentor' }}</span>
                <p class="text-xs sm:text-sm text-nyakola-forest/85">Anda sedang meninjau modul ini sebagai pendidik. Kunjungan Anda tidak mencatat progres pelajar dan tidak mengubah analitik CBM kelas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($canManage)
                    <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-4 py-2 rounded-full nyakola-btn-primary text-xs">
                        Kelola Bab &amp; Soal
                    </a>
                @endif
                <a href="{{ route('learn.simulation', $module->slug) }}" class="px-4 py-2 rounded-full nyakola-btn-secondary text-xs">
                    Pratinjau Studio Lab
                </a>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-8 space-y-10">
            <section id="tour-mod-hero" class="rounded-[2.25rem] bg-nyakola-forest text-nyakola-cream p-8 sm:p-11 relative overflow-hidden shadow-xl">
                <div class="pointer-events-none absolute -top-6 right-0 w-64 opacity-20">
                    <x-nyakola-art name="mega-mendung" alt="Mega Mendung" class="w-full h-auto" />
                </div>

                <div class="relative z-10 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-yellow">
                            {{ $module->code }} • {{ $module->category }}
                        </span>
                        @if(!$isPreview)
                            <button
                                type="button"
                                onclick="startModuleOverviewTour()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-nyakola-cream text-xs font-semibold transition"
                            >
                                <svg class="w-3.5 h-3.5 text-nyakola-yellow" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" d="M12 8h.01M11 12h1v4h1"/>
                                </svg>
                                <span>Panduan Alur Modul</span>
                            </button>
                        @endif
                    </div>

                    <div class="space-y-3">
                        <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-white leading-tight">
                            {{ $module->title }}
                        </h1>
                        <p class="text-sm sm:text-base text-nyakola-mint/85 leading-relaxed">
                            {{ $module->subtitle }}
                        </p>
                    </div>

                    @if($module->mystery_hook)
                        <div class="p-6 rounded-3xl bg-white/[0.07] border border-nyakola-yellow/35 flex flex-col sm:flex-row items-start sm:items-center gap-5">
                            <div class="w-20 h-20 rounded-2xl bg-nyakola-cream p-1.5 shadow-md shrink-0">
                                <x-nyakola-art name="raka-observing" alt="Raka meneliti kasus lapangan" class="w-full h-full" />
                            </div>
                            <div class="space-y-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-yellow">Kasus Lapangan yang Akan Kamu Pecahkan</span>
                                <p class="text-sm font-medium text-white leading-relaxed">
                                    "{{ $module->mystery_hook }}"
                                </p>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        @if($isPreview)
                            @if($canManage)
                                <a href="{{ route('mentor.modules.manage', $module->id) }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                                    <span>Kelola Bab &amp; Soal Modul</span>
                                    <span>→</span>
                                </a>
                            @endif
                            <a href="{{ url('/modul/' . $module->slug . '/simulasi') }}" class="inline-flex items-center px-6 py-3.5 rounded-full bg-white/15 hover:bg-white/25 text-white text-sm font-semibold transition">
                                Pratinjau Studio Simulasi
                            </a>
                            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChap]) }}" class="inline-flex items-center px-5 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-semibold transition">
                                Pratinjau Bab Materi
                            </a>
                        @else
                            @if(!$progress || $progress->pre_score === null)
                                <a href="{{ route('learn.diagnostic', $module->slug) }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                                    <span>Mulai Langkah 1: Cek Pemahaman Awal</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </a>
                            @else
                                <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => max($firstChap, (int) $progress->last_chapter_order)]) }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                                    <span>Lanjutkan Membaca Bab {{ str_pad(max($firstChap, (int) $progress->last_chapter_order), 2, '0', STR_PAD_LEFT) }}</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </a>
                            @endif

                            <a href="{{ url('/modul/' . $module->slug . '/simulasi') }}" class="inline-flex items-center px-6 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-sm font-semibold transition">
                                Langsung ke Studio Simulasi
                            </a>
                        @endif
                    </div>
                </div>
            </section>

            <section class="space-y-6">
                <div class="space-y-1">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Peta Perjalanan Modul</span>
                    <h2 class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">Empat Tahap Belajar yang Runtut</h2>
                </div>

                <div id="tour-step-diagnostic" class="nyakola-surface rounded-3xl p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="flex items-start gap-4">
                        <span class="w-11 h-11 rounded-2xl bg-nyakola-mint p-1.5 flex items-center justify-center shrink-0">
                            <x-nyakola-art name="raka-curious" alt="Cek Pemahaman Awal" class="w-full h-full" />
                        </span>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5">
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">01 • Cek Pemahaman Awal</h3>
                                @if($progress && $progress->pre_score !== null)
                                    <span class="px-2.5 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest text-[11px] font-bold">
                                        Skor Awal: {{ $progress->pre_score }}%
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                                {{ $module->diagnostic_questions_count }} pertanyaan singkat satu per satu layar untuk mengenali titik awal belajarmu tanpa tekanan.
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('learn.diagnostic', $module->slug) }}" class="px-5 py-2.5 rounded-full bg-nyakola-mint hover:bg-nyakola-yellow text-nyakola-forest text-xs font-bold transition shrink-0 text-center">
                        {{ $isPreview ? 'Pratinjau Soal CBM' : ($progress && $progress->pre_score !== null ? 'Ulangi Cek Awal' : 'Mulai Cek Awal') }}
                    </a>
                </div>

                @if($isMicrohydro)
                    <div class="nyakola-surface rounded-3xl p-6 sm:p-7 space-y-4">
                        <div class="space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ilustrasi Skema Sistem PLTMH</span>
                            <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Alur Konversi Energi Air Menjadi Listrik Desa</h3>
                        </div>
                        <div class="rounded-2xl overflow-hidden border border-nyakola-forest/10 bg-[#FDF4E3]">
                            <x-nyakola-art name="microhydro-diagram" alt="Diagram Pembangkit Listrik Tenaga Mikrohidro" class="w-full h-auto" />
                        </div>
                        <p class="text-xs text-nyakola-forest/75 hc-muted">
                            Perhatikan alur air dari intake, bak penenang, pipa pesat (penstock), turbin, hingga generator yang menyalurkan listrik ke rumah warga sebelum kamu mengujinya di Diagram Lab Interaktif.
                        </p>
                    </div>
                @endif

                <div id="tour-step-chapters" class="nyakola-surface rounded-3xl p-6 sm:p-8 space-y-6">
                    <div class="flex items-start gap-4">
                        <span class="w-11 h-11 rounded-2xl bg-nyakola-mint p-1.5 flex items-center justify-center shrink-0">
                            <x-nyakola-art name="raka-reading" alt="Membaca Modul" class="w-full h-full" />
                        </span>
                        <div class="space-y-1">
                            <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">02 • Membaca Modul Bertahap ({{ $module->chapters->count() }} Bab)</h3>
                            <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                                Disusun perlahan dari analogi keseharian Nusantara, mekanisme fisis, analisis grafik, hingga contoh perhitungan nyata.
                            </p>
                        </div>
                    </div>

                    <div class="divide-y divide-nyakola-forest/10 border-t border-nyakola-forest/10">
                        @foreach($module->chapters as $chap)
                            @php
                                $visited = $progress && $progress->last_chapter_order >= $chap->order_index;
                            @endphp
                            <a href="{{ url('/modul/' . $module->slug . '/bab/' . $chap->order_index) }}" class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 group hover:bg-nyakola-mint/30 px-3 -mx-3 rounded-2xl transition">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">{{ $chap->badge_label }}</span>
                                        <span class="text-[11px] text-nyakola-forest/55 hc-muted">• {{ $chap->reading_minutes }} menit baca</span>
                                    </div>
                                    <h4 class="font-display font-bold text-base text-nyakola-forest group-hover:text-nyakola-fresh transition hc-ink">
                                        {{ $chap->title }}
                                    </h4>
                                </div>
                                <span class="text-xs font-bold shrink-0 {{ $visited ? 'text-nyakola-fresh' : 'text-nyakola-forest/65 hc-muted' }}">
                                    {{ $isPreview ? 'Pratinjau Bab' : ($visited ? 'Sudah Dibaca' : 'Baca Bab') }} →
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div id="tour-step-simulasi" class="nyakola-surface-mint rounded-3xl p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="flex items-start gap-4">
                        <span class="w-11 h-11 rounded-2xl bg-nyakola-cream p-1.5 flex items-center justify-center shrink-0 border border-nyakola-forest/10">
                            <x-nyakola-art name="bara-digital" alt="Studio Simulasi 3D" class="w-full h-full" />
                        </span>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5">
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">03 • Studio Simulasi Interaktif & Video Mentor</h3>
                                @if($progress && $progress->mission_completed)
                                    <span class="px-2.5 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[11px] font-bold">Misi Tuntas</span>
                                @endif
                            </div>
                            <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                                Saksikan penjelasan {{ $module->video_mentor_name }} yang menggerakkan simulasi otomatis, lalu kendalikan variabelnya untuk menuntaskan misi lapangan.
                            </p>
                        </div>
                    </div>
                    <a href="{{ url('/modul/' . $module->slug . '/simulasi') }}" class="px-6 py-3 rounded-full nyakola-btn-primary text-xs shrink-0 text-center">
                        {{ $isPreview ? 'Pratinjau Studio Simulasi' : 'Buka Studio Simulasi' }}
                    </a>
                </div>

                <div id="tour-step-karsa" class="nyakola-surface rounded-3xl p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                    <div class="flex items-start gap-4">
                        <span class="w-11 h-11 rounded-2xl bg-nyakola-mint p-1.5 flex items-center justify-center shrink-0">
                            <x-nyakola-art name="aru-happy" alt="Ruang Karsa" class="w-full h-full" />
                        </span>
                        <div class="space-y-1">
                            <div class="flex items-center gap-2.5">
                                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">04 • Ruang Karsa & Evaluasi Akhir</h3>
                                @if($progress && $progress->post_score !== null)
                                    <span class="px-2.5 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest text-[11px] font-bold">
                                        Skor Akhir: {{ $progress->post_score }}%
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                                Bertukar temuan bersama {{ $module->all_discussions_count }} tanggapan pelajar & mentor, lalu ukur kenaikan pemahamanmu.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ url('/modul/' . $module->slug . '/diskusi') }}" class="px-4 py-2.5 rounded-full bg-nyakola-mint hover:bg-nyakola-leaf/30 text-nyakola-forest text-xs font-bold transition">
                            {{ $isPreview ? 'Moderasi Ruang Karsa' : 'Ruang Karsa' }}
                        </a>
                        @if(!$isPreview)
                            <a href="{{ route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']) }}" class="px-4 py-2.5 rounded-full nyakola-btn-secondary text-xs">
                                Evaluasi Akhir
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <aside class="lg:col-span-4 space-y-6">
            <div class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Informasi Modul</h3>
                <dl class="space-y-3.5 text-xs">
                    <div class="flex justify-between gap-4 pb-3 border-b border-nyakola-forest/10">
                        <dt class="text-nyakola-forest/65 hc-muted">Penyusun Materi</dt>
                        <dd class="font-bold text-nyakola-forest text-right hc-ink">{{ $module->author->name ?? 'Tim Kurikulum' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 pb-3 border-b border-nyakola-forest/10">
                        <dt class="text-nyakola-forest/65 hc-muted">Total Estimasi Baca</dt>
                        <dd class="font-bold text-nyakola-forest hc-ink">{{ $module->chapters->sum('reading_minutes') }} menit</dd>
                    </div>
                    <div class="flex justify-between gap-4 pb-3 border-b border-nyakola-forest/10">
                        <dt class="text-nyakola-forest/65 hc-muted">Mesin Simulasi</dt>
                        <dd class="font-bold text-nyakola-fresh">
                            {{ $module->engine_type === 'solar_pv_3d' ? 'Studio 3D Fotovoltaik' : ($module->engine_type === 'battery_ess_3d' ? 'Studio 3D Penyimpanan Baterai' : 'Diagram & Rumus Interaktif') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-nyakola-forest/65 hc-muted">Akses Biaya</dt>
                        <dd class="font-bold text-nyakola-fresh">Gratis Sepenuhnya</dd>
                    </div>
                </dl>
            </div>

            @if($relatedModules->count() > 0)
                <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ekosistem STEM Terhubung</span>
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Modul Terhubung Lainnya</h3>
                    <div class="space-y-3">
                        @foreach($relatedModules as $rel)
                            <a href="{{ route('learn.overview', $rel->slug) }}" class="block p-4 rounded-2xl bg-nyakola-paper hover:bg-nyakola-cream border border-nyakola-forest/10 transition space-y-1 hc-panel">
                                <span class="text-[11px] font-bold text-nyakola-fresh">{{ $rel->code }}</span>
                                <p class="text-sm font-bold text-nyakola-forest leading-snug hc-ink">{{ $rel->title }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
    const overviewTourKey = 'nyakola_tour_overview_v1_' + @json((string) (auth()->id() ?? 'guest'));
    function startModuleOverviewTour(force = true) {
        if (typeof window.driver === 'undefined') return;
        if (!force && localStorage.getItem(overviewTourKey)) return;
        if (!force && document.body.classList.contains('reduced-motion')) return;
        localStorage.setItem(overviewTourKey, '1');
        const driverFn = window.driver.js.driver;
        const tour = driverFn({
            showProgress: true,
            nextBtnText: 'Lanjut',
            prevBtnText: 'Kembali',
            doneBtnText: 'Paham',
            popoverClass: 'nyakola-tour-theme',
            steps: [
                {
                    element: '#tour-mod-hero',
                    popover: {
                        title: 'Mulai dari Masalah Nyata',
                        description: 'Setiap modul di Nyakola diawali satu kasus nyata di lapangan. Kamu akan memecahkannya langkah demi langkah.'
                    }
                },
                {
                    element: '#tour-step-diagnostic',
                    popover: {
                        title: 'Tahap 1: Cek Pemahaman Awal',
                        description: 'Jawab 3 pertanyaan singkat satu per satu layar untuk mengetahui konsep mana yang sudah kuat dan mana yang masih perlu diuji.'
                    }
                },
                {
                    element: '#tour-step-chapters',
                    popover: {
                        title: 'Tahap 2: Bacaan Terstruktur',
                        description: 'Setiap bab disusun dalam halaman baca yang lega agar kamu memahami konsep sebelum menyentuh rumus.'
                    }
                },
                {
                    element: '#tour-step-simulasi',
                    popover: {
                        title: 'Tahap 3: Studio Simulasi & Video Mentor',
                        description: 'Lihat penjelasan video mentor yang menggerakkan simulasi otomatis, lalu ambil alih kendali untuk menuntaskan misi.'
                    }
                }
            ].filter((s) => document.querySelector(s.element))
        });
        tour.drive();
    }

    @if(!($isPreviewMode ?? false))
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(() => startModuleOverviewTour(false), 650);
    });
    @endif
</script>
@endpush
