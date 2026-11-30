<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'NYAKOLA — Platform Pembelajaran STEM Inklusif Nusantara' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
    <script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        nyakola: {
                            forest: '#123F30',
                            fresh: '#398B60',
                            leaf: '#68AC7B',
                            yellow: '#FED13A',
                            cream: '#FDF4E3',
                            paper: '#FFFDF8',
                            mint: '#E9F2DF',
                            coral: '#E66858',
                            ink: '#123F30',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/nyakola.css') }}?v={{ filemtime(public_path('css/nyakola.css')) }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    @stack('styles')
</head>
<body
    x-data="nyakolaShell()"
    x-init="init()"
    :class="{
        'high-contrast': prefs.highContrast,
        'dyslexia-mode': prefs.dyslexia,
        'reduced-motion': prefs.reducedMotion
    }"
    class="min-h-screen flex flex-col nyakola-paper-canvas antialiased selection:bg-nyakola-yellow selection:text-nyakola-forest"
>
    @php
        $isStudioRoute = request()->routeIs('learn.simulation');
        $isLanding = request()->routeIs('home');
        $authUser = auth()->user();
        $workspaceUrl = $authUser
            ? ($authUser->isAdmin() ? route('admin.dashboard') : ($authUser->isMentor() ? route('mentor.dashboard') : route('dashboard')))
            : route('login');
    @endphp

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-nyakola-yellow focus:text-nyakola-forest focus:font-bold">
        Lewati ke konten utama
    </a>

    <div class="fixed top-24 right-5 z-50 space-y-3 pointer-events-none max-w-sm w-full">
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="pointer-events-auto rounded-2xl bg-nyakola-forest text-nyakola-cream px-5 py-4 shadow-2xl border border-nyakola-yellow/40 flex items-start gap-3.5"
            >
                <div class="w-8 h-8 rounded-full bg-nyakola-yellow/15 text-nyakola-yellow flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-display font-bold text-sm text-nyakola-yellow" x-text="toast.title"></p>
                    <p class="text-xs text-nyakola-mint/90 mt-0.5 leading-relaxed" x-text="toast.message"></p>
                </div>
                <button type="button" @click="dismissToast(toast.id)" class="text-nyakola-mint/60 hover:text-white p-1" aria-label="Tutup notifikasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </template>
    </div>

    @if(!$isStudioRoute)
        <header class="sticky top-0 z-40 bg-nyakola-paper/90 backdrop-blur-md border-b border-nyakola-forest/10 hc-panel">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 h-20 flex items-center justify-between gap-6">
                <a href="{{ $authUser ? $workspaceUrl : url('/') }}" class="flex items-center gap-3 group focus:outline-none">
                    <div class="w-10 h-10 rounded-xl bg-nyakola-forest flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                            <path d="M18 5C21 10 22.5 13 18 17C13.5 13 15 10 18 5Z" fill="#FED13A"/>
                            <path d="M8.5 18.5L18 22.5L27.5 18.5V27L18 31L8.5 27V18.5Z" stroke="#E9F2DF" stroke-width="2.2" stroke-linejoin="round"/>
                            <path d="M18 22.5V31" stroke="#FED13A" stroke-width="2"/>
                        </svg>
                    </div>
                    <div>
                        <span class="font-display font-extrabold text-xl tracking-tight text-nyakola-forest block leading-none hc-ink">NYAKOLA</span>
                        @auth
                            <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-fresh">
                                {{ $authUser->isAdmin() ? 'Panel Administrator' : ($authUser->isMentor() ? 'Studio Mentor' : 'Ruang Belajar') }}
                            </span>
                        @endauth
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                    @auth
                        @if($authUser->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('admin') && !request('tab') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Ringkasan & Kurasi
                            </a>
                            <a href="{{ route('admin.dashboard', ['tab' => 'modul']) }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request('tab') === 'modul' ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Manajemen Modul
                            </a>
                            <a href="{{ route('mentor.dashboard') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('mentor*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Studio Mentor
                            </a>
                            <a href="{{ route('forum.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('balai-karsa*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Balai Karsa
                            </a>
                            <a href="{{ route('emails.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('kotak-surat*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Kotak Surat
                            </a>
                        @elseif($authUser->isMentor())
                            <a href="{{ route('mentor.dashboard') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('mentor*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Studio Mentor
                            </a>
                            <a href="{{ route('modules.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('modul*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Katalog & Pratinjau
                            </a>
                            <a href="{{ route('forum.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('balai-karsa*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Balai Karsa
                            </a>
                            <a href="{{ route('emails.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('kotak-surat*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Kotak Surat
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('dashboard') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Dasbor Saya
                            </a>
                            <a href="{{ route('modules.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('modul*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Modul STEM
                            </a>
                            <a href="{{ route('forum.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('balai-karsa*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Balai Karsa
                            </a>
                            <a href="{{ route('emails.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('kotak-surat*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Kotak Surat
                            </a>
                        @endif
                    @else
                        <a href="{{ url('/') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('/') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                            Beranda
                        </a>
                        <a href="{{ url('/modul') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('modul*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                            Katalog STEM
                        </a>
                        <a href="{{ url('/balai-karsa') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('balai-karsa*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                            Balai Karsa
                        </a>
                        <a href="{{ url('/tentang') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('tentang') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                            Tentang
                        </a>
                    @endauth
                </nav>

                <div class="flex items-center gap-2.5">
                    @auth
                        <div class="relative hidden sm:block" x-data="{ openProfile: false }">
                            <button
                                type="button"
                                @click="openProfile = !openProfile"
                                class="inline-flex items-center gap-2.5 pl-2.5 pr-4 py-1.5 rounded-full bg-nyakola-mint/90 hover:bg-nyakola-mint border border-nyakola-forest/15 text-nyakola-forest text-xs font-bold transition hc-panel"
                            >
                                <span class="w-7 h-7 rounded-full bg-nyakola-paper p-0.5 flex items-center justify-center overflow-hidden border border-nyakola-forest/15">
                                    <x-nyakola-art :name="$authUser->avatar_code ?: 'bara-badak'" alt="Avatar" class="w-full h-full" />
                                </span>
                                <span class="max-w-[120px] truncate">{{ $authUser->name }}</span>
                                <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>
                            </button>

                            <div
                                x-show="openProfile"
                                @click.outside="openProfile = false"
                                x-transition
                                class="absolute right-0 mt-3 w-60 rounded-2xl nyakola-surface p-2 z-50 space-y-1"
                                style="display: none;"
                            >
                                <div class="px-3.5 py-2.5 border-b border-nyakola-forest/10">
                                    <p class="text-xs font-bold text-nyakola-forest truncate hc-ink">{{ $authUser->name }}</p>
                                    <p class="text-[11px] text-nyakola-fresh uppercase font-semibold">{{ $authUser->role }} • {{ $authUser->institution }}</p>
                                </div>
                                <a href="{{ $workspaceUrl }}" class="block px-3.5 py-2 rounded-xl text-xs font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">
                                    Ruang Kerja Saya
                                </a>
                                <a href="{{ url('/') }}" class="block px-3.5 py-2 rounded-xl text-xs font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">
                                    Beranda Publik
                                </a>
                                <a href="{{ route('emails.index') }}" class="block px-3.5 py-2 rounded-xl text-xs font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">
                                    Kotak Surat Email
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-2 rounded-xl text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center px-4 py-2 rounded-full text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint/70 transition hc-ink">
                            Daftar
                        </a>
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center px-6 py-2.5 rounded-full nyakola-btn-primary text-sm">
                            Masuk
                        </a>
                    @endauth

                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        class="md:hidden w-10 h-10 rounded-full flex items-center justify-center text-nyakola-forest border border-nyakola-forest/15 hc-ink"
                        aria-label="Buka menu navigasi"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h16"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div x-show="mobileMenuOpen" x-transition class="md:hidden border-t border-nyakola-forest/10 bg-nyakola-paper px-5 py-4 space-y-2 hc-panel" style="display: none;">
                @auth
                    <div class="px-4 py-2 rounded-xl bg-nyakola-mint/50 mb-2">
                        <p class="text-xs font-bold text-nyakola-forest hc-ink">{{ $authUser->name }}</p>
                        <p class="text-[11px] text-nyakola-fresh uppercase font-semibold">{{ $authUser->role }}</p>
                    </div>
                    <a href="{{ $workspaceUrl }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Ruang Kerja Saya</a>
                    <a href="{{ route('modules.index') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Katalog STEM</a>
                    <a href="{{ route('forum.index') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Balai Karsa</a>
                    <a href="{{ route('emails.index') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Kotak Surat</a>
                    <div class="pt-2 border-t border-nyakola-forest/10">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full text-center py-2.5 rounded-xl bg-rose-50 text-rose-800 font-bold text-sm">
                                Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <a href="{{ url('/') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Beranda</a>
                    <a href="{{ url('/modul') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Katalog STEM</a>
                    <a href="{{ url('/balai-karsa') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Balai Karsa</a>
                    <a href="{{ url('/tentang') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Tentang</a>
                    <div class="pt-2 border-t border-nyakola-forest/10 grid grid-cols-2 gap-2">
                        <a href="{{ route('register') }}" class="block text-center py-3 rounded-xl bg-nyakola-mint text-nyakola-forest font-bold text-sm">Daftar</a>
                        <a href="{{ route('login') }}" class="block text-center py-3 rounded-xl nyakola-btn-primary text-sm">Masuk</a>
                    </div>
                @endauth
            </div>
        </header>
    @endif

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    @if(!$isStudioRoute)
        <footer id="nyakola-footer-vista" class="bg-nyakola-forest text-nyakola-cream mt-20 relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 pt-10 pb-6 relative z-10">
                @if($isLanding)
                    <div class="mb-8 rounded-[2rem] bg-white/[0.06] border border-nyakola-yellow/35 p-5 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                        <div class="space-y-1.5 max-w-2xl">
                            <span class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.2em] text-nyakola-yellow">
                                <span class="w-2 h-2 rounded-full bg-nyakola-yellow animate-pulse"></span>
                                Visi Besar NYAKOLA • SDG 4 Pendidikan STEM Inklusif
                            </span>
                            <h2 class="font-display font-extrabold text-xl sm:text-3xl text-white leading-snug">
                                Dari Ruang Belajar Desa Hingga Teknologi Masa Depan Indonesia
                            </h2>
                            <p class="text-xs sm:text-sm text-nyakola-mint/85 leading-relaxed">
                                NYAKOLA hadir menjawab kesenjangan literasi STEM di Indonesia agar setiap pelajar—tanpa terhalang biaya atau ketiadaan alat lab fisik—bisa memahami sains secara visual, mulai dari matematika terapan hingga simulasi energi bersih Nusantara.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 shrink-0">
                            <a href="#nyakola-hero-top" class="inline-flex items-center gap-2.5 px-6 py-3 rounded-full nyakola-btn-primary text-sm shadow-xl">
                                <span>Naik ke Atas & Mulai Belajar</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                                </svg>
                            </a>
                            <a href="{{ route('modules.index') }}" class="inline-flex items-center px-5 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-semibold transition">
                                Katalog Modul
                            </a>
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-12 gap-10 pb-10 border-b border-nyakola-mint/15">
                    <div class="md:col-span-5 space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-nyakola-yellow text-nyakola-forest flex items-center justify-center font-display font-extrabold text-lg">N</div>
                            <div>
                                <span class="font-display font-bold text-xl tracking-tight text-white block leading-none">NYAKOLA</span>
                                <span class="text-[11px] text-nyakola-yellow font-semibold">Platform Pembelajaran STEM Inklusif</span>
                            </div>
                        </div>
                        <p class="text-sm text-nyakola-mint/85 leading-relaxed max-w-md">
                            Platform belajar STEM gratis berbasis sains pedagogis modern dan laboratorium virtual interaktif, dengan salah satu jalur modul unggulan Energi Terbarukan hasil semangat vokasi Polman Bandung – RESD.
                        </p>
                    </div>

                    <div class="md:col-span-2 space-y-3">
                        <h4 class="font-display font-bold text-sm text-nyakola-yellow">Navigasi</h4>
                        <ul class="space-y-2 text-sm text-nyakola-mint/80">
                            <li><a href="{{ url('/') }}" class="hover:text-white transition">Beranda</a></li>
                            <li><a href="{{ url('/modul') }}" class="hover:text-white transition">Katalog STEM</a></li>
                            <li><a href="{{ url('/balai-karsa') }}" class="hover:text-white transition">Balai Karsa</a></li>
                            <li><a href="{{ url('/tentang') }}" class="hover:text-white transition">Landasan Riset</a></li>
                        </ul>
                    </div>

                    <div class="md:col-span-2 space-y-3">
                        <h4 class="font-display font-bold text-sm text-nyakola-yellow">Rumpun STEM</h4>
                        <ul class="space-y-2 text-sm text-nyakola-mint/80">
                            <li><a href="{{ url('/modul/solar-cell-photovoltaic') }}" class="hover:text-white transition">Fotovoltaik 3D</a></li>
                            <li><a href="{{ url('/modul/battery-energy-storage') }}" class="hover:text-white transition">Penyimpanan Baterai</a></li>
                            <li><a href="{{ url('/modul') }}" class="hover:text-white transition">Matematika Terapan</a></li>
                            <li><a href="{{ url('/modul') }}" class="hover:text-white transition">Mekatronika & Fluida</a></li>
                        </ul>
                    </div>

                    <div class="md:col-span-3 space-y-3">
                        <h4 class="font-display font-bold text-sm text-nyakola-yellow">Falsafah & SDG 4</h4>
                        <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                            <em>Ing Ngarsa Sung Tuladha</em> (Raka), <em>Ing Madya Mangun Karsa</em> (Aru), <em>Tut Wuri Handayani</em> (Bara). Pendidikan berkualitas yang adil dan setara untuk seluruh pelajar Indonesia.
                        </p>
                    </div>
                </div>

                <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-nyakola-mint/70">
                    <span>NYAKOLA — HORIZON 2026 Web Development (SDG 4 • STEM Inklusif)</span>
                    <span>Cikaracak ninggang batu, laun-laun jadi legok.</span>
                </div>
            </div>

            {{-- Panoramic Animated Eco-STEM Nusantara Footer Illustration (Figma Ponte/Wren Inspired) --}}
            <div class="relative w-full overflow-hidden border-t border-nyakola-mint/10 bg-gradient-to-b from-[#123F30] via-[#1B5841] to-[#0E3326]">
                @if($isLanding)
                    <div class="max-w-7xl mx-auto px-5 sm:px-8 relative">
                        <a href="#nyakola-hero-top" class="absolute top-3 right-5 sm:right-8 z-20 inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-nyakola-yellow text-nyakola-forest font-display font-bold text-xs shadow-xl hover:scale-105 transition">
                            <span>↑ Naik ke Hero &amp; Mulai Belajar</span>
                        </a>
                    </div>
                @endif
                <svg viewBox="0 0 1440 340" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-52 sm:h-64 lg:h-72 object-cover block" preserveAspectRatio="xMidYMax slice">
                    <defs>
                        <linearGradient id="skyGlow" x1="720" y1="0" x2="720" y2="260" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#123F30"/>
                            <stop offset="55%" stop-color="#296E50"/>
                            <stop offset="100%" stop-color="#68AC7B" stop-opacity="0.55"/>
                        </linearGradient>
                        <radialGradient id="sunAura" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(1140 82) scale(130)">
                            <stop offset="0%" stop-color="#FED13A" stop-opacity="0.85"/>
                            <stop offset="50%" stop-color="#FED13A" stop-opacity="0.22"/>
                            <stop offset="100%" stop-color="#FED13A" stop-opacity="0"/>
                        </radialGradient>
                        <linearGradient id="solarPanelGrad" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#103766"/>
                            <stop offset="100%" stop-color="#1E5CA8"/>
                        </linearGradient>
                    </defs>

                    <rect width="1440" height="340" fill="url(#skyGlow)"/>
                    <circle cx="1140" cy="82" r="130" fill="url(#sunAura)"/>
                    <circle cx="1140" cy="82" r="34" fill="#FED13A"/>

                    {{-- Drifting Clouds --}}
                    <g class="nyakola-cloud-drift" opacity="0.28">
                        <path d="M180 78 C200 62 232 64 246 76 C262 68 286 74 294 86 H168 C170 81 174 78 180 78 Z" fill="#FDF4E3"/>
                        <path d="M740 58 C762 40 798 44 812 58 C832 50 860 56 870 70 H728 C730 64 734 60 740 58 Z" fill="#FDF4E3"/>
                    </g>

                    {{-- Distant Nusantara Mountains --}}
                    <path d="M0 225 Q190 120 390 190 Q590 105 830 185 Q1070 110 1280 175 L1440 155 L1440 340 L0 340 Z" fill="#215B43"/>
                    <path d="M0 245 Q230 165 480 218 Q740 150 990 212 Q1210 170 1440 205 L1440 340 L0 340 Z" fill="#2F7955"/>

                    {{-- Spinning Wind Turbines on Hilltop --}}
                    <g transform="translate(220, 108)">
                        <rect x="-3" y="28" width="6" height="84" rx="3" fill="#FDF4E3"/>
                        <g class="nyakola-spin-blade">
                            <circle cx="0" cy="28" r="5" fill="#FED13A"/>
                            <path d="M0 28 L-4 -10 L3 -10 Z" fill="#FFFDF8"/>
                            <path d="M0 28 L34 45 L30 51 Z" fill="#FFFDF8"/>
                            <path d="M0 28 L-31 48 L-34 41 Z" fill="#FFFDF8"/>
                        </g>
                    </g>
                    <g transform="translate(310, 126) scale(0.8)">
                        <rect x="-3" y="28" width="6" height="84" rx="3" fill="#E9F2DF"/>
                        <g class="nyakola-spin-blade">
                            <circle cx="0" cy="28" r="5" fill="#FED13A"/>
                            <path d="M0 28 L-4 -10 L3 -10 Z" fill="#FFFDF8"/>
                            <path d="M0 28 L34 45 L30 51 Z" fill="#FFFDF8"/>
                            <path d="M0 28 L-31 48 L-34 41 Z" fill="#FFFDF8"/>
                        </g>
                    </g>

                    {{-- Lush Indonesian Rice Terraces (Terasering Sawah) --}}
                    <path d="M0 265 Q280 215 620 258 Q960 295 1440 232 L1440 340 L0 340 Z" fill="#398B60"/>
                    <path d="M0 288 Q360 250 740 285 Q1100 315 1440 268 L1440 340 L0 340 Z" fill="#4FA171"/>
                    <path d="M0 310 Q420 288 860 310 Q1180 326 1440 296 L1440 340 L0 340 Z" fill="#68AC7B"/>

                    {{-- Flowing River & Spinning PLTA Waterwheel (Kincir Cikaracak) --}}
                    <path d="M470 252 C505 274 525 298 510 340 L615 340 C600 296 560 272 512 248 Z" fill="#38BDF8" fill-opacity="0.55"/>
                    <path d="M500 258 C535 280 555 305 552 340" stroke="#E0F2FE" stroke-width="3" class="nyakola-flow-dash"/>

                    {{-- PLTA Generator House & Spinning Hydro Wheel --}}
                    <g transform="translate(555, 226)">
                        <rect x="26" y="18" width="54" height="36" rx="4" fill="#FDF4E3" stroke="#123F30" stroke-width="2.5"/>
                        <path d="M18 22 L53 0 L88 22 Z" fill="#854D27" stroke="#123F30" stroke-width="2.5" stroke-linejoin="round"/>
                        <rect x="46" y="34" width="14" height="20" rx="2" fill="#123F30"/>
                        {{-- Spinning Kincir Air PLTA --}}
                        <g transform="translate(10, 42)" class="nyakola-spin-wheel">
                            <circle cx="0" cy="0" r="22" stroke="#FED13A" stroke-width="4" fill="#123F30" fill-opacity="0.45"/>
                            <line x1="-22" y1="0" x2="22" y2="0" stroke="#FDF4E3" stroke-width="3"/>
                            <line x1="0" y1="-22" x2="0" y2="22" stroke="#FDF4E3" stroke-width="3"/>
                            <line x1="-15" y1="-15" x2="15" y2="15" stroke="#FDF4E3" stroke-width="2.5"/>
                            <line x1="-15" y1="15" x2="15" y2="-15" stroke="#FDF4E3" stroke-width="2.5"/>
                            <circle cx="0" cy="0" r="5" fill="#FED13A"/>
                        </g>
                    </g>

                    {{-- Nusantara Village School & Rumah Adat with Glowing Windows --}}
                    <g transform="translate(770, 218)">
                        <rect x="16" y="28" width="110" height="44" rx="4" fill="#FDF4E3" stroke="#123F30" stroke-width="2.5"/>
                        <path d="M4 32 Q71 -6 138 32 Z" fill="#9A5B32" stroke="#123F30" stroke-width="2.5" stroke-linejoin="round"/>
                        <rect x="30" y="40" width="20" height="18" rx="3" fill="#FED13A"/>
                        <rect x="62" y="42" width="18" height="30" rx="2" fill="#123F30"/>
                        <rect x="92" y="40" width="20" height="18" rx="3" fill="#FED13A"/>
                    </g>

                    {{-- Solar PV Array with Animated Sunlight Glint --}}
                    <g transform="translate(1030, 224)">
                        <line x1="34" y1="42" x2="34" y2="66" stroke="#123F30" stroke-width="4.5" stroke-linecap="round"/>
                        <line x1="126" y1="42" x2="126" y2="66" stroke="#123F30" stroke-width="4.5" stroke-linecap="round"/>
                        <line x1="218" y1="42" x2="218" y2="66" stroke="#123F30" stroke-width="4.5" stroke-linecap="round"/>
                        <g>
                            <polygon points="22,6 138,6 116,48 0,48" fill="url(#solarPanelGrad)" stroke="#FDF4E3" stroke-width="2.5" stroke-linejoin="round"/>
                            <polygon points="154,6 270,6 248,48 132,48" fill="url(#solarPanelGrad)" stroke="#FDF4E3" stroke-width="2.5" stroke-linejoin="round"/>
                            <line x1="60" y1="6" x2="38" y2="48" stroke="#E9F2DF" stroke-opacity="0.45" stroke-width="1.5"/>
                            <line x1="98" y1="6" x2="76" y2="48" stroke="#E9F2DF" stroke-opacity="0.45" stroke-width="1.5"/>
                            <line x1="192" y1="6" x2="170" y2="48" stroke="#E9F2DF" stroke-opacity="0.45" stroke-width="1.5"/>
                            <line x1="230" y1="6" x2="208" y2="48" stroke="#E9F2DF" stroke-opacity="0.45" stroke-width="1.5"/>
                            <line x1="11" y1="27" x2="127" y2="27" stroke="#E9F2DF" stroke-opacity="0.45" stroke-width="1.5"/>
                            <line x1="143" y1="27" x2="259" y2="27" stroke="#E9F2DF" stroke-opacity="0.45" stroke-width="1.5"/>
                            {{-- Animated Solar Glint Shimmer --}}
                            <rect x="28" y="8" width="24" height="38" fill="#FED13A" fill-opacity="0.38" class="nyakola-solar-glint"/>
                            <rect x="162" y="8" width="24" height="38" fill="#FED13A" fill-opacity="0.38" class="nyakola-solar-glint"/>
                        </g>
                        {{-- Animated Energy Transmission Line to Village --}}
                        <path d="M0 54 C-45 64 -90 64 -130 56" stroke="#FED13A" stroke-width="3" fill="none" class="nyakola-flow-dash"/>
                    </g>

                    {{-- Sunbeams onto Solar Array --}}
                    <g opacity="0.32">
                        <line x1="1135" y1="118" x2="1088" y2="224" stroke="#FED13A" stroke-width="2.5" class="nyakola-flow-dash"/>
                        <line x1="1152" y1="120" x2="1210" y2="224" stroke="#FED13A" stroke-width="2.5" class="nyakola-flow-dash"/>
                    </g>
                </svg>

                {{-- Mini Mascot Companions Standing in the Eco-Nusantara Vista --}}
                <div class="pointer-events-none max-w-7xl mx-auto px-6 relative -mt-14 sm:-mt-20 pb-2 flex items-end justify-between">
                    <div class="flex items-end gap-2">
                        <x-nyakola-art name="raka-ready" alt="Raka di alam Nusantara" class="w-14 h-14 sm:w-20 sm:h-20 drop-shadow-lg" />
                        <x-nyakola-art name="aru-happy" alt="Aru terbang ceria" class="w-14 h-14 sm:w-20 sm:h-20 drop-shadow-lg" />
                    </div>
                    <x-nyakola-art name="bara-main" alt="Bara menjaga energi bersih" class="w-14 h-14 sm:w-20 sm:h-20 drop-shadow-lg" />
                </div>
            </div>
        </footer>

        {{-- Unified Relocated Left-Edge Utility Dock: Accessibility + Judge Mode (outside navbar!) --}}
        <div class="fixed bottom-3 left-3 z-40 flex items-center gap-1.5 opacity-95 hover:opacity-100 transition" x-data="{ openA11y: false, openJudge: false }">
            {{-- Accessibility Popover --}}
            <div class="relative">
                <div
                    x-show="openA11y"
                    @click.outside="openA11y = false"
                    x-transition
                    class="absolute bottom-14 left-0 w-72 rounded-3xl nyakola-surface p-5 z-50 space-y-4 shadow-2xl"
                    style="display: none;"
                >
                    <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-3">
                        <span class="font-display font-bold text-sm text-nyakola-forest hc-ink">Aksesibilitas & Suara</span>
                        <button type="button" @click="resetA11y()" class="text-xs font-semibold text-nyakola-fresh hover:underline">Setel Ulang</button>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <span class="text-xs font-semibold text-nyakola-forest/75 hc-muted block mb-1.5">Ukuran Huruf</span>
                            <div class="grid grid-cols-3 gap-1.5">
                                <button type="button" @click="setFontScale(0.92)" :class="prefs.fontScale === 0.92 ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-1.5 rounded-lg text-xs font-bold transition">Kecil</button>
                                <button type="button" @click="setFontScale(1)" :class="prefs.fontScale === 1 ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-1.5 rounded-lg text-xs font-bold transition">Standar</button>
                                <button type="button" @click="setFontScale(1.12)" :class="prefs.fontScale === 1.12 ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-1.5 rounded-lg text-xs font-bold transition">Besar</button>
                            </div>
                        </div>

                        <label class="flex items-center justify-between py-1.5 cursor-pointer">
                            <span class="text-xs font-medium text-nyakola-forest hc-ink">Kontras Tinggi</span>
                            <input type="checkbox" x-model="prefs.highContrast" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                        </label>

                        <label class="flex items-center justify-between py-1.5 cursor-pointer">
                            <span class="text-xs font-medium text-nyakola-forest hc-ink">Spasi Ramah Disleksia</span>
                            <input type="checkbox" x-model="prefs.dyslexia" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                        </label>

                        <label class="flex items-center justify-between py-1.5 cursor-pointer">
                            <span class="text-xs font-medium text-nyakola-forest hc-ink">Kurangi Animasi Gerak</span>
                            <input type="checkbox" x-model="prefs.reducedMotion" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                        </label>

                        <button
                            type="button"
                            @click="speakPage()"
                            class="w-full py-2.5 px-4 rounded-xl nyakola-btn-primary text-xs flex items-center justify-center gap-2"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5zM15.54 8.46a5 5 0 010 7.07M19.07 4.93a10 10 0 010 14.14"/>
                            </svg>
                            <span x-text="isSpeaking ? 'Hentikan Narasi' : 'Bacakan Seluruh Halaman'"></span>
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openA11y = !openA11y; openJudge = false"
                    class="h-10 px-3.5 rounded-full bg-nyakola-paper/95 backdrop-blur-md text-nyakola-forest border border-nyakola-forest/20 shadow-lg hover:bg-nyakola-mint flex items-center gap-2 text-xs font-bold transition hc-panel"
                    aria-label="Pengaturan Aksesibilitas"
                    title="Aksesibilitas & Narasi Suara"
                >
                    <svg class="w-4 h-4 text-nyakola-fresh" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <circle cx="12" cy="4.5" r="2"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5h14M12 9.5v4.5m0 0l-3 5.5m3-5.5l3 5.5"/>
                    </svg>
                    <span class="hidden sm:inline">Aksesibilitas</span>
                </button>
            </div>

            {{-- Judge / Demo Switcher --}}
            <div class="relative">
                <div
                    x-show="openJudge"
                    @click.outside="openJudge = false"
                    x-transition
                    class="absolute bottom-14 left-0 w-64 rounded-2xl bg-nyakola-forest text-nyakola-cream p-4 shadow-2xl border border-nyakola-yellow/40 space-y-2.5"
                    style="display: none;"
                >
                    <div class="flex items-center justify-between border-b border-nyakola-mint/15 pb-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-yellow">Pintasan Peran Demo</span>
                        <button type="button" @click="openJudge = false" class="text-xs text-nyakola-mint/70 hover:text-white">Tutup</button>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <form action="{{ route('auth.demo', 'siswa_baru') }}" method="POST">@csrf<button type="submit" class="w-full text-left px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-nyakola-yellow hover:text-nyakola-forest font-semibold transition">Pelajar Pemula (Galih)</button></form>
                        <form action="{{ route('auth.demo', 'siswa_aktif') }}" method="POST">@csrf<button type="submit" class="w-full text-left px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-nyakola-yellow hover:text-nyakola-forest font-semibold transition">Pelajar Aktif (Nadia)</button></form>
                        <form action="{{ route('auth.demo', 'mentor') }}" method="POST">@csrf<button type="submit" class="w-full text-left px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-nyakola-yellow hover:text-nyakola-forest font-semibold transition">Mentor Pendidik (Hendra)</button></form>
                        <form action="{{ route('auth.demo', 'admin') }}" method="POST">@csrf<button type="submit" class="w-full text-left px-3 py-2 rounded-xl bg-white/[0.06] hover:bg-nyakola-yellow hover:text-nyakola-forest font-semibold transition">Administrator Sistem</button></form>
                        <a href="{{ route('emails.index') }}" class="block px-3 py-2 rounded-xl bg-nyakola-fresh/30 hover:bg-nyakola-fresh text-white font-semibold transition">Pratinjau Kotak Surat Email</a>
                    </div>
                </div>

                <button
                    type="button"
                    @click="openJudge = !openJudge; openA11y = false"
                    class="h-10 px-3.5 rounded-full bg-nyakola-forest/95 text-nyakola-cream text-xs font-bold shadow-lg border border-nyakola-yellow/40 hover:scale-105 transition inline-flex items-center gap-2"
                >
                    <span class="w-2 h-2 rounded-full bg-nyakola-yellow"></span>
                    <span>Mode Penguji</span>
                </button>
            </div>
        </div>
    @endif

    <script>
        function nyakolaShell() {
            return {
                mobileMenuOpen: false,
                isSpeaking: false,
                toasts: [],
                prefs: {
                    fontScale: 1,
                    highContrast: false,
                    dyslexia: false,
                    reducedMotion: false
                },
                init() {
                    const saved = localStorage.getItem('nyakola_a11y');
                    if (saved) {
                        try {
                            this.prefs = Object.assign(this.prefs, JSON.parse(saved));
                            document.documentElement.style.setProperty('--font-scale', this.prefs.fontScale);
                        } catch (e) {}
                    }

                    window.nyakolaToast = (title, message) => {
                        const id = Date.now() + Math.random();
                        this.toasts.push({ id, title, message });
                        setTimeout(() => this.dismissToast(id), 4200);
                    };

                    @if(session('status'))
                        setTimeout(() => {
                            window.nyakolaToast('Informasi', @js(session('status')));
                        }, 250);
                    @endif
                },
                dismissToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                },
                setFontScale(scale) {
                    this.prefs.fontScale = scale;
                    document.documentElement.style.setProperty('--font-scale', scale);
                    this.savePrefs();
                },
                savePrefs() {
                    localStorage.setItem('nyakola_a11y', JSON.stringify(this.prefs));
                },
                resetA11y() {
                    this.prefs = { fontScale: 1, highContrast: false, dyslexia: false, reducedMotion: false };
                    document.documentElement.style.setProperty('--font-scale', 1);
                    this.savePrefs();
                },
                speakPage() {
                    if (!('speechSynthesis' in window)) return;
                    if (this.isSpeaking) {
                        window.speechSynthesis.cancel();
                        this.isSpeaking = false;
                        return;
                    }
                    const mainEl = document.getElementById('main-content');
                    const rawText = (mainEl ? mainEl.innerText : 'Selamat datang di Nyakola.').replace(/\s+/g, ' ').trim();
                    const chunks = rawText.match(/[^.!?]{1,220}(?:[.!?]+|$)/g) || [rawText];
                    this.isSpeaking = true;
                    let idx = 0;

                    const speakNext = () => {
                        if (!this.isSpeaking || idx >= chunks.length) {
                            this.isSpeaking = false;
                            return;
                        }
                        const utter = new SpeechSynthesisUtterance(chunks[idx++]);
                        utter.lang = 'id-ID';
                        utter.rate = 0.96;
                        utter.onend = speakNext;
                        utter.onerror = () => { this.isSpeaking = false; };
                        window.speechSynthesis.speak(utter);
                    };

                    window.speechSynthesis.cancel();
                    speakNext();
                }
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
