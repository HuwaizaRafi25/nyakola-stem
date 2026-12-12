@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-12" x-data="{ editProfileOpen: false }">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-6 border-b border-nyakola-forest/10 pb-10">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-nyakola-mint/80 border border-nyakola-fresh/15 p-2 shrink-0 flex items-center justify-center">
                <x-nyakola-art :name="$user->avatar_code ?: 'bara-badak'" alt="Sahabat Nyakola" class="w-full h-full" />
            </div>
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">{{ $circadian['phase'] }}</span>
                <h1 class="font-display font-extrabold text-2xl sm:text-4xl text-nyakola-forest hc-ink">
                    Wilujeng Sumping, {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 max-w-2xl hc-muted">
                    {{ $circadian['note'] }}
                </p>
            </div>
        </div>

        <div id="tour-dash-inbox" class="flex items-center gap-3 shrink-0">
            <button type="button" onclick="if (window.startNyakolaDashTour) window.startNyakolaDashTour(true)" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink" title="Panduan Ruang Belajar">
                <span>? Panduan</span>
            </button>
            <a href="{{ route('emails.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                <svg class="w-4 h-4 text-nyakola-fresh" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                <span>Kotak Surat ({{ $unreadEmails }})</span>
            </a>
        </div>
    </header>

    @if($user->hasPendingMentorRequest())
        <div class="p-5 rounded-3xl bg-nyakola-yellow/25 border border-nyakola-yellow/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-0.5">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-forest">Status Pengajuan Mentor</span>
                <p class="text-xs sm:text-sm text-nyakola-forest/85">Pengajuan peran <strong>Guru / Dosen Mentor</strong> kamu sedang ditinjau oleh Administrator. Sambil menunggu, kamu dapat menjelajahi modul STEM yang tersedia.</p>
            </div>
            <span class="px-3.5 py-1.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold shrink-0">Menunggu Verifikasi</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-8 space-y-10">
            @if($resumeModule)
                <section id="tour-dash-resume" class="rounded-[2.25rem] bg-nyakola-forest text-nyakola-cream p-8 sm:p-10 relative overflow-hidden shadow-xl">
                    <div class="pointer-events-none absolute -top-6 right-0 w-60 opacity-20">
                        <x-nyakola-art name="mega-mendung" alt="Mega Mendung" class="w-full h-auto" />
                    </div>

                    <div class="relative z-10 space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-yellow">
                                {{ $resumeProgress ? 'Lanjutkan Perjalanan Belajarmu' : 'Langkah Pertama yang Disarankan' }}
                            </span>
                            <div class="flex items-center gap-2.5">
                                <span class="px-3.5 py-1 rounded-full bg-white/10 text-nyakola-mint text-xs font-semibold">
                                    {{ $resumeModule->code }} • {{ $resumeModule->chapters->count() }} Bab
                                </span>
                                <span class="w-10 h-10 rounded-xl bg-nyakola-cream p-1 shadow-sm flex items-center justify-center">
                                    <x-nyakola-art :name="$resumeProgress ? 'raka-happy' : 'raka-ready'" alt="Raka si Komodo" class="w-full h-full" />
                                </span>
                            </div>
                        </div>

                        <div class="space-y-2.5 max-w-2xl">
                            <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-white leading-snug">
                                {{ $resumeModule->title }}
                            </h2>
                            <p class="text-sm text-nyakola-mint/85 leading-relaxed">
                                {{ $resumeModule->mystery_hook ?: $resumeModule->summary }}
                            </p>
                        </div>

                        @php
                            $resumeChapNum = $resumeProgress ? max(1, (int) $resumeProgress->last_chapter_order) : 1;
                            $resumeHref = $resumeProgress
                                ? route('learn.chapter', ['slug' => $resumeModule->slug, 'order' => $resumeChapNum])
                                : route('learn.overview', $resumeModule->slug);
                        @endphp
                        <div class="flex flex-wrap items-center gap-4 pt-2">
                            <a href="{{ $resumeHref }}" class="inline-flex items-center gap-2.5 px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                                <span>{{ $resumeProgress ? 'Lanjutkan di Bab ' . str_pad($resumeChapNum, 2, '0', STR_PAD_LEFT) : 'Mulai Modul Ini' }}</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                </svg>
                            </a>
                            <a href="{{ url('/modul/' . $resumeModule->slug . '/simulasi') }}" class="inline-flex items-center px-5 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-semibold transition">
                                Buka Studio Simulasi 3D
                            </a>
                        </div>
                    </div>
                </section>
            @endif

            <section id="tour-dash-modules" class="space-y-6">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Peta Modul STEM</h2>
                    <a href="{{ route('modules.index') }}" class="text-xs font-bold text-nyakola-fresh hover:text-nyakola-forest transition">
                        Lihat Katalog Lengkap
                    </a>
                </div>

                <div class="space-y-4">
                    @foreach($modules as $mod)
                        @php
                            $prog = $progressMap[$mod->id] ?? null;
                            $chapterTotal = max(1, $mod->chapters->count());
                            $chapterDone = $prog ? min($chapterTotal, $prog->last_chapter_order) : 0;
                            $percent = $prog && $prog->mastery_level === 'nyakola_tuntas'
                                ? 100
                                : ($prog ? (int) round(($chapterDone / $chapterTotal) * 75) : 0);

                            $statusText = match($prog->mastery_level ?? 'belum_mulai') {
                                'nyakola_tuntas' => 'Sudah Tuntas',
                                'paham_rentan' => 'Sedang Dipelajari',
                                'perlu_fondasi' => 'Perlu Penguatan Konsep',
                                default => 'Belum Dimulai',
                            };
                        @endphp
                        <article class="nyakola-surface rounded-3xl p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                            <div class="space-y-3 flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">{{ $mod->code }}</span>
                                    <span class="px-3 py-0.5 rounded-full text-[11px] font-bold {{ ($prog->mastery_level ?? '') === 'nyakola_tuntas' ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-cream text-nyakola-forest/80 border border-nyakola-forest/10' }}">
                                        {{ $statusText }}
                                    </span>
                                    @if($prog && $prog->mission_completed)
                                        <span class="text-[11px] font-bold text-nyakola-fresh">Misi Simulasi Selesai</span>
                                    @endif
                                </div>

                                <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">{{ $mod->title }}</h3>

                                <div class="space-y-1.5 max-w-md">
                                    <div class="flex items-center justify-between text-xs text-nyakola-forest/65 hc-muted">
                                        <span>Kemajuan belajar</span>
                                        <span class="font-bold text-nyakola-forest hc-ink">{{ $percent }}%</span>
                                    </div>
                                    <div class="w-full h-2 rounded-full bg-nyakola-mint overflow-hidden">
                                        <div class="h-full rounded-full bg-nyakola-fresh transition-all duration-500" style="width: {{ $percent }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="shrink-0">
                                <a href="{{ url('/modul/' . $mod->slug) }}" class="inline-flex items-center gap-2 px-6 py-3 rounded-full {{ $percent === 100 ? 'bg-nyakola-mint text-nyakola-forest hover:bg-nyakola-yellow' : 'nyakola-btn-secondary' }} text-xs font-bold transition">
                                    <span>{{ $percent === 100 ? 'Tinjau Ulang' : ($percent > 0 ? 'Lanjutkan' : 'Mulai') }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>

            @if($reviewItems->count() > 0)
                <section class="nyakola-surface-mint rounded-[2rem] p-7 sm:p-8 space-y-5">
                    <div class="flex items-start gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-nyakola-paper p-2 shrink-0 border border-nyakola-fresh/15">
                            <x-nyakola-art name="bara-observing" alt="Bara mengamati catatan miskonsepsi" class="w-full h-full" />
                        </div>
                        <div class="space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Catatan Pendampingan Bara</span>
                            <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Konsep yang Menarik untuk Kamu Uji Ulang di Simulasi</h2>
                            <p class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                                Salah dalam percobaan awal adalah bagian wajar dari belajar. Coba buktikan kembali konsep berikut secara visual di ruang simulasi:
                            </p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        @foreach($reviewItems as $item)
                            <div class="p-4 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                <div class="space-y-0.5">
                                    <span class="text-[11px] font-bold text-nyakola-fresh">{{ $item->module->code ?? 'Modul' }}</span>
                                    <p class="text-sm font-semibold text-nyakola-forest hc-ink">{{ $item->misconception_title }}</p>
                                </div>
                                @if($item->module)
                                    <a href="{{ url('/modul/' . $item->module->slug . '/simulasi') }}" class="text-xs font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 shrink-0">
                                        Buktikan di Simulasi
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="lg:col-span-4 space-y-7">
            <section class="nyakola-surface rounded-[2rem] p-7 space-y-6">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Ringkasan Perjalananmu</h3>
                    @if($completedModules > 0)
                        <x-nyakola-art name="raka-proud" alt="Raka bangga" class="w-10 h-10" />
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                        <span class="font-display font-extrabold text-2xl text-nyakola-forest block hc-ink">{{ $completedModules }}/{{ $modules->count() }}</span>
                        <span class="text-xs text-nyakola-forest/70 hc-muted">Modul Tuntas</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                        <span class="font-display font-extrabold text-2xl text-nyakola-forest block hc-ink">{{ $totalMinutes }} mnt</span>
                        <span class="text-xs text-nyakola-forest/70 hc-muted">Waktu Eksplorasi</span>
                    </div>
                    <div class="p-4 rounded-2xl bg-nyakola-mint/70 border border-nyakola-fresh/15 hc-panel col-span-2 flex items-center justify-between">
                        <div>
                            <span class="font-display font-extrabold text-xl text-nyakola-forest block hc-ink">{{ $masteredAnswers }} Konsep</span>
                            <span class="text-xs text-nyakola-forest/70 hc-muted">Terjawab tepat dengan keyakinan penuh</span>
                        </div>
                        <div class="w-9 h-9 rounded-full bg-nyakola-forest text-nyakola-yellow flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    </div>
                </div>
            </section>

            <section class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Preferensi Belajarmu</h3>
                    <button type="button" @click="editProfileOpen = true" class="text-xs font-bold text-nyakola-fresh hover:underline">
                        Ubah
                    </button>
                </div>

                @php
                    $exposureMap = [
                        'pemula_murni' => 'Pemula dari dasar (Panduan aktif)',
                        'pernah_teori' => 'Pernah mengenal teori di kelas',
                        'praktisi_vokasi' => 'Terbiasa praktik teknik / vokasi',
                    ];
                    $mathMap = [
                        'worked_example' => 'Contoh hitungan bertahap dulu',
                        'tantangan_rumus' => 'Eksplorasi variabel langsung',
                    ];
                    $goalMap = [
                        'konsep_dasar' => 'Memperkuat pemahaman konsep',
                        'proyek_vokasi' => 'Merancang proyek STEM nyata',
                    ];
                @endphp

                <dl class="space-y-3 text-xs">
                    <div class="pb-3 border-b border-nyakola-forest/10">
                        <dt class="text-nyakola-forest/60 hc-muted">Titik Awal</dt>
                        <dd class="font-semibold text-nyakola-forest mt-0.5 hc-ink">{{ $exposureMap[$profile['prior_exposure']] ?? '-' }}</dd>
                    </div>
                    <div class="pb-3 border-b border-nyakola-forest/10">
                        <dt class="text-nyakola-forest/60 hc-muted">Pendekatan Hitungan</dt>
                        <dd class="font-semibold text-nyakola-forest mt-0.5 hc-ink">{{ $mathMap[$profile['math_comfort']] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-nyakola-forest/60 hc-muted">Tujuan Belajar</dt>
                        <dd class="font-semibold text-nyakola-forest mt-0.5 hc-ink">{{ $goalMap[$profile['learning_goal']] ?? '-' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="nyakola-surface-mint rounded-[2rem] p-7 space-y-5">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <x-nyakola-art name="aru-curious" alt="Aru Balai Karsa" class="w-8 h-8" />
                        <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Hangat di Balai Karsa</h3>
                    </div>
                    <a href="{{ url('/balai-karsa') }}" class="text-xs font-bold text-nyakola-fresh hover:underline">Semua</a>
                </div>
                <div class="space-y-3">
                    @foreach($recentThreads as $th)
                        <a href="{{ url('/balai-karsa/' . $th->slug) }}" class="block p-4 rounded-2xl bg-nyakola-paper hover:bg-nyakola-cream border border-nyakola-forest/10 transition space-y-1 hc-panel">
                            <span class="text-[11px] font-bold text-nyakola-fresh">{{ $th->category->name ?? 'Komunitas' }}</span>
                            <p class="text-xs font-bold text-nyakola-forest leading-snug line-clamp-2 hc-ink">{{ $th->title }}</p>
                            <span class="text-[11px] text-nyakola-forest/60 block hc-muted">oleh {{ $th->user->name ?? 'Pelajar' }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        </aside>
    </div>

    <div x-show="editProfileOpen" x-cloak x-transition @keydown.window.escape="editProfileOpen = false" role="dialog" aria-modal="true" class="fixed inset-0 z-[60] bg-nyakola-forest/65 flex items-center justify-center p-5">
        <div @click.outside="editProfileOpen = false" class="max-w-lg w-full rounded-[2rem] nyakola-surface p-7 sm:p-9 space-y-6">
            <div class="flex items-center justify-between">
                <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Sesuaikan Cara Belajarmu</h3>
                <button type="button" @click="editProfileOpen = false" class="text-xs font-bold text-nyakola-forest/70">Tutup</button>
            </div>

            @if($errors->any())
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('dashboard.profile.update') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="space-y-1.5">
                    <label class="font-bold text-nyakola-forest block hc-ink">Pengalaman Awal Bidang STEM</label>
                    <select name="prior_exposure" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-nyakola-forest font-semibold hc-panel">
                        <option value="pemula_murni" {{ $profile['prior_exposure'] === 'pemula_murni' ? 'selected' : '' }}>Baru memulai dari dasar (Panduan layar aktif)</option>
                        <option value="pernah_teori" {{ $profile['prior_exposure'] === 'pernah_teori' ? 'selected' : '' }}>Pernah mengenal teori di kelas</option>
                        <option value="praktisi_vokasi" {{ $profile['prior_exposure'] === 'praktisi_vokasi' ? 'selected' : '' }}>Terbiasa praktik teknik / vokasi</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="font-bold text-nyakola-forest block hc-ink">Pendekatan Perhitungan</label>
                    <select name="math_comfort" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-nyakola-forest font-semibold hc-panel">
                        <option value="worked_example" {{ $profile['math_comfort'] === 'worked_example' ? 'selected' : '' }}>Lihat contoh hitungan bertahap dulu</option>
                        <option value="tantangan_rumus" {{ $profile['math_comfort'] === 'tantangan_rumus' ? 'selected' : '' }}>Langsung eksplorasi variabel persamaan</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="font-bold text-nyakola-forest block hc-ink">Tujuan Belajar Saat Ini</label>
                    <select name="learning_goal" class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-nyakola-forest font-semibold hc-panel">
                        <option value="konsep_dasar" {{ $profile['learning_goal'] === 'konsep_dasar' ? 'selected' : '' }}>Memperkuat pemahaman konsep</option>
                        <option value="proyek_vokasi" {{ $profile['learning_goal'] === 'proyek_vokasi' ? 'selected' : '' }}>Merancang proyek STEM nyata</option>
                    </select>
                </div>
                <div class="pt-3 flex justify-end gap-3">
                    <button type="button" @click="editProfileOpen = false" class="px-5 py-2.5 rounded-full text-nyakola-forest font-semibold">Batal</button>
                    <button type="submit" class="px-6 py-2.5 rounded-full nyakola-btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
    (function () {
        const tourKey = 'nyakola_tour_dashboard_v1_' + @json((string) ($user->id ?? 'guest'));
        window.startNyakolaDashTour = function (force = false) {
            if (typeof window.driver === 'undefined') return;
            if (!force && localStorage.getItem(tourKey)) return;
            if (!force && document.body.classList.contains('reduced-motion')) return;
            localStorage.setItem(tourKey, '1');
            const steps = [
                {
                    element: '#tour-dash-resume',
                    popover: {
                        title: 'Mulai atau Lanjutkan Belajar',
                        description: 'Kartu ini otomatis menunjuk modul dan bab terakhir yang paling pas untuk langkahmu hari ini.'
                    }
                },
                {
                    element: '#tour-dash-modules',
                    popover: {
                        title: 'Peta Kemajuan Modul STEM',
                        description: 'Pantau persentase tuntas tiap modul, hasil skor awal/akhir, dan buka simulasi 3D langsung.'
                    }
                },
                {
                    element: '#tour-dash-inbox',
                    popover: {
                        title: 'Kotak Surat & Rapor Memori',
                        description: 'Setiap selesai cek pemahaman atau mendapat balasan mentor, rapor belajar masuk ke Kotak Surat ini.'
                    }
                }
            ].filter((s) => document.querySelector(s.element));
            if (!steps.length) return;
            window.driver.js.driver({
                showProgress: true,
                nextBtnText: 'Lanjut',
                prevBtnText: 'Kembali',
                doneBtnText: 'Mulai Belajar',
                popoverClass: 'nyakola-tour-theme',
                steps,
            }).drive();
        };
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => window.startNyakolaDashTour(false), 700);
        });
    })();
</script>
@endpush
@endsection
