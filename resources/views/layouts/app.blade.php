<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#123F30">
    <meta name="description" content="NYAKOLA — Platform Pembelajaran STEM Adaptif Gratis & Laboratorium Virtual 3D Interaktif untuk Pelajar Indonesia.">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $title ?? 'NYAKOLA — Platform Pembelajaran STEM Inklusif Nusantara' }}">
    <meta property="og:description" content="Kuasai logika STEM dari fenomena nyata hingga simulasi lab 3D gratis dengan deteksi miskonsepsi CBM dan Bara Socratic AI.">
    <meta property="og:image" content="{{ asset('images/nyakola/og-cover.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <title>{{ $title ?? 'NYAKOLA — Platform Pembelajaran STEM Inklusif Nusantara' }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/nyakola/icon-192.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    @if(request()->routeIs('home'))
        <link rel="preload" as="image" href="{{ asset('images/nyakola/footer-eco-nusantara.webp') }}" type="image/webp">
    @endif

    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @else
        <link rel="preconnect" href="https://cdn.tailwindcss.com">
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
    @endif

    <link rel="stylesheet" href="{{ asset('css/nyakola.css') }}?v={{ filemtime(public_path('css/nyakola.css')) }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    @stack('styles')
</head>
<body
    x-data="nyakolaShell()"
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
        $demoLoginEnabled = config('nyakola.demo_login_enabled', true);
        $workspaceUrl = $authUser
            ? ($authUser->isAdmin() ? route('admin.dashboard') : ($authUser->isMentor() ? route('mentor.dashboard') : route('dashboard')))
            : route('login');
    @endphp

    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-nyakola-yellow focus:text-nyakola-forest focus:font-bold">
        Lewati ke konten utama
    </a>

    <div class="fixed top-24 inset-x-4 sm:inset-x-auto sm:right-5 z-[70] space-y-3 pointer-events-none sm:max-w-sm sm:w-full">
        <template x-for="toast in toasts" :key="toast.id">
            <div
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                :class="toast.type === 'error'
                    ? 'bg-rose-950 text-rose-50 border-rose-400/50'
                    : 'bg-nyakola-forest text-nyakola-cream border-nyakola-yellow/40'"
                class="pointer-events-auto rounded-2xl px-5 py-4 shadow-2xl border flex items-start gap-3.5"
            >
                <div
                    :class="toast.type === 'error' ? 'bg-rose-500/20 text-rose-300' : 'bg-nyakola-yellow/15 text-nyakola-yellow'"
                    class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 mt-0.5"
                >
                    <svg x-show="toast.type !== 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <svg x-show="toast.type === 'error'" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-display font-bold text-sm" :class="toast.type === 'error' ? 'text-rose-200' : 'text-nyakola-yellow'" x-text="toast.title"></p>
                    <p class="text-xs opacity-90 mt-0.5 leading-relaxed" x-text="toast.message"></p>
                </div>
                <button type="button" @click="dismissToast(toast.id)" class="opacity-65 hover:opacity-100 p-1" aria-label="Tutup notifikasi">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </template>
    </div>

    @if(!$isStudioRoute)
        <header class="sticky top-0 z-40 bg-nyakola-paper/95 border-b border-nyakola-forest/10 shadow-sm hc-panel">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 h-20 flex items-center justify-between gap-6">
                <a href="{{ $authUser ? $workspaceUrl : url('/') }}" class="flex items-center gap-2.5 group focus:outline-none">
                    <div class="nyakola-logo-pill px-2.5 py-1.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/10 shadow-sm group-hover:scale-[1.03] transition-transform flex items-center">
                        @if(file_exists(public_path('images/nyakola/logo_nyakola_full.webp')))
                            <img src="{{ asset('images/nyakola/logo_nyakola_full.webp') }}?v={{ filemtime(public_path('images/nyakola/logo_nyakola_full.webp')) }}" alt="NYAKOLA" class="h-7 sm:h-8 w-auto object-contain select-none">
                        @else
                            <span class="font-display font-extrabold text-xl tracking-tight text-nyakola-forest leading-none hc-ink">NYAKOLA</span>
                        @endif
                    </div>
                    @auth
                        <span class="hidden sm:inline-block px-2.5 py-1 rounded-full bg-nyakola-mint/80 text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest hc-panel hc-ink">
                            {{ $authUser->isAdmin() ? 'Panel Administrator' : ($authUser->isMentor() ? 'Studio Mentor' : 'Ruang Belajar') }}
                        </span>
                    @endauth
                </a>

                <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                    @auth
                        @if($authUser->isAdmin())
                            @php $adminTab = request('tab', 'ringkasan'); @endphp
                            <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-full text-sm font-semibold transition {{ request()->is('admin') && $adminTab === 'ringkasan' ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Ringkasan &amp; Kurasi
                            </a>
                            <a href="{{ route('admin.dashboard', ['tab' => 'modul']) }}" class="px-3.5 py-2 rounded-full text-sm font-semibold transition {{ request()->is('admin') && $adminTab === 'modul' ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Manajemen Modul
                            </a>
                            <a href="{{ route('mentor.dashboard') }}" class="px-3.5 py-2 rounded-full text-sm font-semibold transition {{ request()->is('mentor*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Studio Mentor
                            </a>
                            <a href="{{ route('modules.index') }}" class="px-3.5 py-2 rounded-full text-sm font-semibold transition {{ request()->is('modul*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Katalog
                            </a>
                            <a href="{{ route('forum.index') }}" class="px-3.5 py-2 rounded-full text-sm font-semibold transition {{ request()->is('balai-karsa*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Balai Karsa
                            </a>
                            <a href="{{ route('emails.index') }}" class="px-3.5 py-2 rounded-full text-sm font-semibold transition {{ request()->is('kotak-surat*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Kotak Surat
                            </a>
                        @elseif($authUser->isMentor())
                            <a href="{{ route('mentor.dashboard') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('mentor*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Studio Mentor
                            </a>
                            <a href="{{ route('modules.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('modul*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                                Katalog &amp; Pratinjau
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
                                x-cloak
                                @click.outside="openProfile = false"
                                x-transition
                                class="absolute right-0 mt-3 w-60 rounded-2xl nyakola-surface p-2 z-50 space-y-1"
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

            <div x-show="mobileMenuOpen" x-cloak x-transition class="md:hidden border-t border-nyakola-forest/10 bg-nyakola-paper px-5 py-4 space-y-2 hc-panel">
                @auth
                    <div class="px-4 py-2 rounded-xl bg-nyakola-mint/50 mb-2">
                        <p class="text-xs font-bold text-nyakola-forest hc-ink">{{ $authUser->name }}</p>
                        <p class="text-[11px] text-nyakola-fresh uppercase font-semibold">{{ $authUser->role }}</p>
                    </div>
                    @if($authUser->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Ringkasan &amp; Kurasi</a>
                        <a href="{{ route('admin.dashboard', ['tab' => 'modul']) }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Manajemen Modul</a>
                        <a href="{{ route('mentor.dashboard') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Studio Mentor</a>
                        <a href="{{ route('modules.index') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Katalog &amp; Pratinjau</a>
                    @elseif($authUser->isMentor())
                        <a href="{{ route('mentor.dashboard') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Studio Mentor</a>
                        <a href="{{ route('modules.index') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Katalog &amp; Pratinjau</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Dasbor Saya</a>
                        <a href="{{ route('modules.index') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Modul STEM</a>
                    @endif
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
        <footer id="nyakola-footer-vista" class="scroll-mt-20 mt-16 border-t border-nyakola-forest/10 bg-[#FCF7EA] text-nyakola-forest relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-5 sm:px-8 pt-10 pb-3 relative z-20">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-6 border-b border-nyakola-forest/10">
                    <div class="md:col-span-5 space-y-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="nyakola-logo-pill px-3 py-1.5 rounded-xl bg-white border border-nyakola-forest/10 shadow-sm inline-flex items-center">
                                @if(file_exists(public_path('images/nyakola/logo_nyakola_full.webp')))
                                    <img src="{{ asset('images/nyakola/logo_nyakola_full.webp') }}?v={{ filemtime(public_path('images/nyakola/logo_nyakola_full.webp')) }}" alt="NYAKOLA" loading="lazy" class="h-8 w-auto object-contain select-none">
                                @else
                                    <span class="font-display font-extrabold text-xl tracking-tight text-nyakola-forest leading-none">NYAKOLA</span>
                                @endif
                            </div>
                            <span class="text-xs text-nyakola-fresh font-bold hc-ink">Platform Pembelajaran STEM Inklusif</span>
                        </div>
                        <p class="text-xs sm:text-sm text-nyakola-forest/75 leading-relaxed max-w-md hc-muted">
                            Platform belajar STEM gratis berbasis sains pedagogis modern dan laboratorium virtual interaktif, dengan salah satu jalur modul unggulan Energi Terbarukan hasil semangat vokasi Polman Bandung – RESD.
                        </p>
                    </div>

                    <div class="md:col-span-2 space-y-2.5">
                        <h4 class="font-display font-bold text-sm text-nyakola-forest hc-ink">Navigasi</h4>
                        <ul class="space-y-1.5 text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                            <li><a href="{{ url('/') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Beranda</a></li>
                            <li><a href="{{ url('/modul') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Katalog STEM</a></li>
                            <li><a href="{{ url('/balai-karsa') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Balai Karsa</a></li>
                            <li><a href="{{ url('/tentang') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Landasan Riset</a></li>
                        </ul>
                    </div>

                    <div class="md:col-span-2 space-y-2.5">
                        <h4 class="font-display font-bold text-sm text-nyakola-forest hc-ink">Rumpun STEM</h4>
                        <ul class="space-y-1.5 text-xs sm:text-sm text-nyakola-forest/75 hc-muted">
                            <li><a href="{{ url('/modul/solar-cell-photovoltaic') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Fotovoltaik 3D</a></li>
                            <li><a href="{{ url('/modul/battery-energy-storage') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Penyimpanan Baterai</a></li>
                            <li><a href="{{ url('/modul') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Matematika Terapan</a></li>
                            <li><a href="{{ url('/modul') }}" class="hover:text-nyakola-fresh font-medium transition hc-muted">Mekatronika &amp; Fluida</a></li>
                        </ul>
                    </div>

                    <div class="md:col-span-3 space-y-2.5">
                        <h4 class="font-display font-bold text-sm text-nyakola-forest hc-ink">Falsafah &amp; SDG 4</h4>
                        <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">
                            <em>Ing Ngarsa Sung Tuladha</em> — Raka, <em>Ing Madya Mangun Karsa</em> — Aru, <em>Tut Wuri Handayani</em> — Bara. Pendidikan berkualitas yang adil untuk seluruh pelajar Indonesia.
                        </p>
                    </div>
                </div>

                <div class="pt-3.5 pb-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-nyakola-forest/65 font-medium hc-muted">
                    <span>NYAKOLA — HORIZON 2026 Web Development (SDG 4 • STEM Inklusif)</span>
                    <span>Cikaracak ninggang batu, laun-laun jadi legok.</span>
                </div>

                @if($isLanding)
                    <div id="nyakola-landing-vista-entry" class="scroll-mt-[84px] mt-1 mb-1 rounded-2xl bg-white/95 border border-nyakola-forest/15 shadow-md px-5 py-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3 hc-panel">
                        <div class="flex flex-wrap items-center gap-3 min-w-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-[10px] font-extrabold uppercase tracking-wider shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-nyakola-coral"></span>
                                SDG 4 • STEM Inklusif
                            </span>
                            <p class="text-xs sm:text-sm font-bold text-nyakola-forest truncate hc-ink">
                                Visi NYAKOLA: Laboratorium STEM Gratis dari Ruang Belajar Desa Hingga Teknologi Masa Depan
                            </p>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <a href="{{ route('modules.index') }}" class="inline-flex items-center px-4 py-2 rounded-full bg-nyakola-mint hover:bg-nyakola-forest hover:text-white text-nyakola-forest text-xs font-bold transition">
                                Katalog STEM
                            </a>
                            <a href="#nyakola-hero-top" class="inline-flex items-center gap-2 px-5 py-2 rounded-full nyakola-btn-primary text-xs sm:text-sm shadow">
                                <span>Naik ke Atas &amp; Mulai Belajar ↑</span>
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            {{-- 60fps Layered Eco-Nusantara Panorama: Static Raster Base + Lightweight Kinetic SVG Overlay --}}
            <div class="nyakola-vista-stage relative w-full aspect-[1600/660] max-h-[730px] -mt-3 overflow-hidden select-none">
                <div class="nyakola-footer-feather pointer-events-none absolute top-0 inset-x-0 h-14 sm:h-20 bg-gradient-to-b from-[#FCF7EA] via-[#FCF7EA]/50 to-transparent z-20"></div>

                {{-- Static Raster Layer (Exact 1:1 coordinate lock with kinetic SVG, isolated GPU layer) --}}
                <svg viewBox="0 130 1600 660" fill="none" xmlns="http://www.w3.org/2000/svg"
                     class="absolute inset-0 w-full h-full block pointer-events-none"
                     style="transform: translateZ(0);"
                     preserveAspectRatio="xMidYMax slice" aria-hidden="true">
                    <image href="{{ asset('images/nyakola/footer-eco-nusantara.webp') }}" x="0" y="0" width="1600" height="900" preserveAspectRatio="xMidYMid slice"/>
                </svg>

                {{-- Lightweight Kinetic Overlay (auto-paused off-screen via IntersectionObserver) --}}
                <svg viewBox="0 130 1600 660" fill="none" xmlns="http://www.w3.org/2000/svg" class="relative z-10 w-full h-full block" preserveAspectRatio="xMidYMax slice">
                    <defs>
                        <radialGradient id="nyakolaSunGlow" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(1108 240) scale(165)">
                            <stop offset="0%" stop-color="#FED13A" stop-opacity="0.55"/>
                            <stop offset="55%" stop-color="#FED13A" stop-opacity="0.16"/>
                            <stop offset="100%" stop-color="#FED13A" stop-opacity="0"/>
                        </radialGradient>
                        <linearGradient id="nyakolaPvGlass" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#103766"/>
                            <stop offset="55%" stop-color="#1A4F8F"/>
                            <stop offset="100%" stop-color="#0E294D"/>
                        </linearGradient>
                        <linearGradient id="nyakolaGlintGrad" x1="0" y1="0" x2="1" y2="0">
                            <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0"/>
                            <stop offset="50%" stop-color="#FEF08A" stop-opacity="0.62"/>
                            <stop offset="100%" stop-color="#FFFFFF" stop-opacity="0"/>
                        </linearGradient>
                    </defs>

                    <circle cx="1108" cy="240" r="165" fill="url(#nyakolaSunGlow)"/>
                    <g opacity="0.28">
                        <line x1="1108" y1="240" x2="1220" y2="645" stroke="#FED13A" stroke-width="3" class="nyakola-flow-dash"/>
                        <line x1="1108" y1="240" x2="1340" y2="635" stroke="#FED13A" stroke-width="2.5" class="nyakola-flow-dash"/>
                    </g>

                    {{-- PLTB: 3 Kinetic Wind Turbines --}}
                    <g transform="translate(268, 342)">
                        <ellipse cx="0" cy="64" rx="14" ry="4" fill="#123F30" fill-opacity="0.22"/>
                        <path d="M-2.8 64 L-1.4 0 L1.4 0 L2.8 64 Z" fill="#F8FAFC" stroke="#475569" stroke-opacity="0.45" stroke-width="0.8"/>
                        <g class="nyakola-spin-blade">
                            <circle cx="0" cy="0" r="34" fill="transparent"/>
                            <path d="M0 0 L-2.4 -33 C-1 -34 1 -34 2 -33 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.45" stroke-width="0.7"/>
                            <path d="M0 0 L29 16 C29.5 17.5 28 19 26.5 19.5 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.45" stroke-width="0.7"/>
                            <path d="M0 0 L-27 19.5 C-29 18.5 -29.5 17 -28.5 15.5 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.45" stroke-width="0.7"/>
                            <circle cx="0" cy="0" r="3.4" fill="#FED13A" stroke="#123F30" stroke-opacity="0.65" stroke-width="0.9"/>
                        </g>
                    </g>

                    <g transform="translate(348, 276)">
                        <ellipse cx="0" cy="112" rx="20" ry="5.5" fill="#123F30" fill-opacity="0.25"/>
                        <path d="M-4.2 112 L-1.8 0 L1.8 0 L4.2 112 Z" fill="#FFFDF8" stroke="#475569" stroke-opacity="0.45" stroke-width="0.9"/>
                        <g class="nyakola-spin-blade">
                            <circle cx="0" cy="0" r="54" fill="transparent"/>
                            <path d="M0 0 L-3.8 -52 C-2 -54 2 -54 3.4 -52 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.5" stroke-width="0.8"/>
                            <path d="M0 0 L46 26 C47 28 45 30 43 31 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.5" stroke-width="0.8"/>
                            <path d="M0 0 L-43 31 C-45 29.5 -46.5 27.5 -45 25.5 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.5" stroke-width="0.8"/>
                            <circle cx="0" cy="0" r="5.2" fill="#FED13A" stroke="#123F30" stroke-opacity="0.7" stroke-width="1.1"/>
                        </g>
                    </g>

                    <g transform="translate(456, 322)">
                        <ellipse cx="0" cy="90" rx="17" ry="4.8" fill="#123F30" fill-opacity="0.24"/>
                        <path d="M-3.6 90 L-1.6 0 L1.6 0 L3.6 90 Z" fill="#F8FAFC" stroke="#475569" stroke-opacity="0.45" stroke-width="0.8"/>
                        <g class="nyakola-spin-blade">
                            <circle cx="0" cy="0" r="42" fill="transparent"/>
                            <path d="M0 0 L-2.8 -40 C-1.4 -42 1.4 -42 2.6 -40 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.45" stroke-width="0.7"/>
                            <path d="M0 0 L36 20 C36.6 21.8 35.4 23.5 33.6 24 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.45" stroke-width="0.7"/>
                            <path d="M0 0 L-33.6 24 C-35.4 23 -36.4 21.5 -35.2 19.5 Z" fill="#FFFDF8" stroke="#334155" stroke-opacity="0.45" stroke-width="0.7"/>
                            <circle cx="0" cy="0" r="4" fill="#FED13A" stroke="#123F30" stroke-opacity="0.65" stroke-width="1"/>
                        </g>
                    </g>

                    {{-- PLTA: Rotating Wooden Micro-Hydro Waterwheel --}}
                    <g transform="translate(746, 616)">
                        <line x1="0" y1="0" x2="26" y2="-6" stroke="#5C3A21" stroke-width="6" stroke-linecap="round"/>
                        <ellipse cx="0" cy="24" rx="28" ry="7" fill="#E0F2FE" fill-opacity="0.62"/>
                        <g class="nyakola-spin-wheel">
                            <circle cx="0" cy="0" r="27" fill="transparent"/>
                            <circle cx="0" cy="0" r="23" stroke="#854D27" stroke-width="5.2" fill="#123F30" fill-opacity="0.18"/>
                            <circle cx="0" cy="0" r="23" stroke="#FED13A" stroke-width="2" stroke-dasharray="6 7" fill="none"/>
                            <line x1="-23" y1="0" x2="23" y2="0" stroke="#FDF4E3" stroke-width="2.8"/>
                            <line x1="0" y1="-23" x2="0" y2="23" stroke="#FDF4E3" stroke-width="2.8"/>
                            <line x1="-16" y1="-16" x2="16" y2="16" stroke="#FDF4E3" stroke-width="2.2"/>
                            <line x1="-16" y1="16" x2="16" y2="-16" stroke="#FDF4E3" stroke-width="2.2"/>
                            <circle cx="0" cy="0" r="4.8" fill="#FED13A" stroke="#5C3A21" stroke-width="1.3"/>
                        </g>
                    </g>

                    {{-- PLTS: Dual Solar PV Arrays --}}
                    <g>
                        <polygon points="1138,692 1248,680 1258,702 1144,712" fill="#123F30" fill-opacity="0.22"/>
                        <polygon points="1264,680 1375,668 1385,690 1270,700" fill="#123F30" fill-opacity="0.22"/>
                        <line x1="1165" y1="680" x2="1165" y2="706" stroke="#1E293B" stroke-width="4" stroke-linecap="round"/>
                        <line x1="1225" y1="674" x2="1225" y2="700" stroke="#1E293B" stroke-width="4" stroke-linecap="round"/>
                        <line x1="1290" y1="668" x2="1290" y2="694" stroke="#1E293B" stroke-width="4" stroke-linecap="round"/>
                        <line x1="1352" y1="662" x2="1352" y2="688" stroke="#1E293B" stroke-width="4" stroke-linecap="round"/>

                        <polygon points="1165,626 1270,616 1245,676 1135,688" fill="url(#nyakolaPvGlass)" stroke="#FFFDF8" stroke-width="2.5" stroke-linejoin="round"/>
                        <polygon points="1165,626 1270,616 1245,676 1135,688" fill="url(#nyakolaGlintGrad)" class="nyakola-solar-glint"/>
                        <line x1="1200" y1="622" x2="1172" y2="684" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="1.3"/>
                        <line x1="1235" y1="619" x2="1208" y2="680" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="1.3"/>
                        <line x1="1150" y1="656" x2="1257" y2="646" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="1.3"/>

                        <polygon points="1290,614 1396,604 1372,664 1262,676" fill="url(#nyakolaPvGlass)" stroke="#FFFDF8" stroke-width="2.5" stroke-linejoin="round"/>
                        <polygon points="1290,614 1396,604 1372,664 1262,676" fill="url(#nyakolaGlintGrad)" class="nyakola-solar-glint"/>
                        <line x1="1325" y1="610" x2="1298" y2="672" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="1.3"/>
                        <line x1="1361" y1="607" x2="1335" y2="668" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="1.3"/>
                        <line x1="1276" y1="644" x2="1384" y2="634" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="1.3"/>

                        {{-- Energy Flow Pulses from PLTS & PLTA toward Village School --}}
                        <path d="M1230 622 C1238 600 1246 584 1255 568" stroke="#FED13A" stroke-width="2.8" fill="none" class="nyakola-flow-dash"/>
                        <path d="M755 607 C815 597 870 591 925 587" stroke="#FED13A" stroke-width="2.5" fill="none" class="nyakola-flow-dash"/>
                    </g>

                    {{-- Tiga Sahabat Companions --}}
                    <g>
                        <ellipse cx="972" cy="726" rx="38" ry="9.5" fill="#123F30" fill-opacity="0.28"/>
                        <image href="{{ asset('images/nyakola/raka_ready.webp') }}" x="920" y="630" width="106" height="106"/>
                    </g>
                    <g>
                        <ellipse cx="1065" cy="720" rx="32" ry="8.5" fill="#123F30" fill-opacity="0.25"/>
                        <image href="{{ asset('images/nyakola/aru_ready.webp') }}" x="1020" y="630" width="92" height="92"/>
                    </g>
                    <g>
                        <ellipse cx="1474" cy="696" rx="40" ry="10" fill="#123F30" fill-opacity="0.28"/>
                        <image href="{{ asset('images/nyakola/bara_main.webp') }}" x="1420" y="588" width="110" height="110"/>
                    </g>
                </svg>
            </div>
        </footer>

        {{-- Unified Left-Edge Utility Dock: Accessibility + Optional Judge Mode (no backdrop-blur over animated footer) --}}
        <div class="fixed bottom-3 left-3 z-40 flex items-center gap-1.5 opacity-95 hover:opacity-100 transition" x-data="{ openA11y: false, openJudge: false }">
            <div class="relative">
                <div
                    x-show="openA11y"
                    x-cloak
                    @click.outside="openA11y = false"
                    x-transition
                    class="absolute bottom-14 left-0 w-72 rounded-3xl nyakola-surface p-5 z-50 space-y-4 shadow-2xl"
                >
                    <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-3">
                        <span class="font-display font-bold text-sm text-nyakola-forest hc-ink">Aksesibilitas &amp; Suara</span>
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
                            <input type="checkbox" x-model="prefs.reducedMotion" @change="savePrefs(); syncMotionRuntime()" class="w-4 h-4 accent-nyakola-forest rounded">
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
                    class="h-10 px-3.5 rounded-full bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/20 shadow-lg hover:bg-nyakola-mint flex items-center gap-2 text-xs font-bold transition hc-panel"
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

            @if($demoLoginEnabled)
                <div class="relative">
                    <div
                        x-show="openJudge"
                        x-cloak
                        @click.outside="openJudge = false"
                        x-transition
                        class="absolute bottom-14 left-0 w-64 rounded-2xl bg-nyakola-forest text-nyakola-cream p-4 shadow-2xl border border-nyakola-yellow/40 space-y-2.5"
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
                            @auth
                                <a href="{{ route('emails.index') }}" class="block px-3 py-2 rounded-xl bg-nyakola-fresh/30 hover:bg-nyakola-fresh text-white font-semibold transition">Kotak Surat Saya</a>
                            @endauth
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="openJudge = !openJudge; openA11y = false"
                        class="h-10 px-3.5 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold shadow-lg border border-nyakola-yellow/40 hover:scale-105 transition inline-flex items-center gap-2"
                    >
                        <span class="w-2 h-2 rounded-full bg-nyakola-yellow"></span>
                        <span>Mode Penguji</span>
                    </button>
                </div>
            @endif
        </div>
    @endif

    {{-- Global Accessible Confirmation Modal --}}
    <div
        x-show="confirmDialog.open"
        x-cloak
        x-transition
        @keydown.window.escape="confirmDialog.open = false"
        role="dialog"
        aria-modal="true"
        class="fixed inset-0 z-[75] bg-nyakola-forest/65 flex items-center justify-center p-5"
    >
        <div @click.outside="confirmDialog.open = false" class="max-w-md w-full rounded-[2rem] nyakola-surface p-6 sm:p-8 space-y-5 shadow-2xl border border-nyakola-forest/15">
            <div class="space-y-1.5">
                <span class="text-[11px] font-extrabold uppercase tracking-widest text-nyakola-coral">Konfirmasi Tindakan</span>
                <h3 class="font-display font-extrabold text-xl text-nyakola-forest hc-ink" x-text="confirmDialog.title"></h3>
                <p class="text-xs sm:text-sm text-nyakola-forest/80 leading-relaxed hc-muted" x-text="confirmDialog.message"></p>
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" @click="confirmDialog.open = false" class="px-5 py-2.5 rounded-full bg-nyakola-mint/70 hover:bg-nyakola-mint text-nyakola-forest text-xs font-bold transition">
                    Batal
                </button>
                <button type="button" @click="submitConfirm()" class="px-5 py-2.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow transition">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    <script>
        function nyakolaShell() {
            return {
                mobileMenuOpen: false,
                isSpeaking: false,
                toasts: [],
                confirmDialog: {
                    open: false,
                    title: '',
                    message: '',
                    targetForm: null,
                },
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

                    window.nyakolaToast = (title, message, type = 'info') => {
                        const id = Date.now() + Math.random();
                        this.toasts.push({ id, title, message, type });
                        setTimeout(() => this.dismissToast(id), type === 'error' ? 5600 : 4200);
                    };

                    window.addEventListener('nyakola-stop-speech', () => {
                        this.isSpeaking = false;
                    });

                    @if(session('status'))
                        setTimeout(() => {
                            window.nyakolaToast('Informasi', @js(session('status')), 'info');
                        }, 180);
                    @endif

                    @if($errors->any())
                        setTimeout(() => {
                            window.nyakolaToast('Periksa Masukan', @js($errors->first()), 'error');
                        }, 220);
                    @endif
                },
                openConfirm(event, title, message) {
                    this.confirmDialog = {
                        open: true,
                        title: title || 'Konfirmasi Hapus',
                        message: message || 'Yakin ingin melanjutkan tindakan ini?',
                        targetForm: event.target,
                    };
                },
                submitConfirm() {
                    const form = this.confirmDialog.targetForm;
                    this.confirmDialog.open = false;
                    if (form) form.submit();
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
                syncMotionRuntime() {
                    if (typeof window.nyakolaSyncMotion === 'function') {
                        window.nyakolaSyncMotion(this.prefs.reducedMotion);
                    }
                },
                resetA11y() {
                    this.prefs = { fontScale: 1, highContrast: false, dyslexia: false, reducedMotion: false };
                    document.documentElement.style.setProperty('--font-scale', 1);
                    this.savePrefs();
                    this.syncMotionRuntime();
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
    @if(!$isStudioRoute)
    <script>
        (function () {
            function isMotionDisabled(forceFlag) {
                if (typeof forceFlag === 'boolean') return forceFlag || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                try {
                    const saved = JSON.parse(localStorage.getItem('nyakola_a11y') || '{}');
                    return Boolean(saved.reducedMotion) || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                } catch (e) {
                    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                }
            }

            function initLightweightReveals() {
                const nodes = document.querySelectorAll('[data-aos]');
                if (!nodes.length) return;
                if (isMotionDisabled() || !('IntersectionObserver' in window)) {
                    nodes.forEach((el) => el.classList.add('nyakola-in-view'));
                    return;
                }
                document.documentElement.classList.add('nyakola-aos-ready');
                const io = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('nyakola-in-view');
                            io.unobserve(entry.target);
                        }
                    });
                }, { rootMargin: '0px 0px -30px 0px', threshold: 0.05 });
                nodes.forEach((el) => io.observe(el));
            }

            function initFooterVisibilityPause() {
                const footer = document.getElementById('nyakola-footer-vista');
                if (!footer || !('IntersectionObserver' in window)) return;
                const io = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        footer.classList.toggle('vista-paused', !entry.isIntersecting);
                    });
                }, { rootMargin: '120px 0px' });
                io.observe(footer);
            }

            window.nyakolaSyncMotion = (reduced) => {
                if (isMotionDisabled(reduced)) {
                    document.querySelectorAll('[data-aos]').forEach((el) => el.classList.add('nyakola-in-view'));
                }
            };

            document.addEventListener('DOMContentLoaded', () => {
                initLightweightReveals();
                initFooterVisibilityPause();

                document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
                    anchor.addEventListener('click', (e) => {
                        const href = anchor.getAttribute('href');
                        if (!href || href === '#') return;
                        const target = document.querySelector(href);
                        if (target) {
                            e.preventDefault();
                            target.scrollIntoView({ behavior: isMotionDisabled() ? 'auto' : 'smooth', block: 'start' });
                        }
                    });
                });
            });
        })();
    </script>
    @endif
    @stack('scripts')
</body>
</html>
