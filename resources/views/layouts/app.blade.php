<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'NYAKOLA — Belajar dari Alam, untuk Masa Depan' }}</title>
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
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="{{ asset('css/nyakola.css') }}">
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
    class="min-h-screen flex flex-col nyakola-watermark antialiased selection:bg-nyakola-yellow selection:text-nyakola-forest"
>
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

    <header class="sticky top-0 z-40 bg-nyakola-cream/90 backdrop-blur-md border-b border-nyakola-forest/10 hc-panel">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 h-20 flex items-center justify-between gap-6">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group focus:outline-none">
                <div class="w-10 h-10 rounded-xl bg-nyakola-forest flex items-center justify-center shadow-sm group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6" viewBox="0 0 36 36" fill="none">
                        <path d="M18 5C21 10 22.5 13 18 17C13.5 13 15 10 18 5Z" fill="#FED13A"/>
                        <path d="M8.5 18.5L18 22.5L27.5 18.5V27L18 31L8.5 27V18.5Z" stroke="#E9F2DF" stroke-width="2.2" stroke-linejoin="round"/>
                        <path d="M18 22.5V31" stroke="#FED13A" stroke-width="2"/>
                    </svg>
                </div>
                <span class="font-display font-extrabold text-xl tracking-tight text-nyakola-forest hc-ink">NYAKOLA</span>
            </a>

            <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                <a href="{{ url('/') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('/') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                    Beranda
                </a>
                <a href="{{ url('/modul') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('modul*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                    Modul
                </a>
                <a href="{{ url('/balai-karsa') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('balai-karsa*') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                    Balai Karsa
                </a>
                <a href="{{ url('/tentang') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition {{ request()->is('tentang') ? 'bg-nyakola-mint text-nyakola-forest' : 'text-nyakola-forest/75 hover:text-nyakola-forest hover:bg-nyakola-mint/50 hc-ink' }}">
                    Tentang
                </a>
            </nav>

            <div class="flex items-center gap-2.5">
                <div class="relative" x-data="{ openA11y: false }">
                    <button
                        type="button"
                        @click="openA11y = !openA11y"
                        class="w-10 h-10 rounded-full flex items-center justify-center text-nyakola-forest/80 hover:text-nyakola-forest hover:bg-nyakola-mint/80 border border-nyakola-forest/15 transition hc-ink"
                        aria-label="Pengaturan Aksesibilitas"
                        title="Aksesibilitas & Narasi Suara"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <circle cx="12" cy="4.5" r="2"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5h14M12 9.5v4.5m0 0l-3 5.5m3-5.5l3 5.5"/>
                        </svg>
                    </button>

                    <div
                        x-show="openA11y"
                        @click.outside="openA11y = false"
                        x-transition
                        class="absolute right-0 mt-3 w-72 rounded-3xl nyakola-surface p-5 z-50 space-y-4"
                        style="display: none;"
                    >
                        <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-3">
                            <span class="font-display font-bold text-sm text-nyakola-forest hc-ink">Aksesibilitas</span>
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
                                <span x-text="isSpeaking ? 'Hentikan Narasi' : 'Bacakan Halaman'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                @auth
    <div class="relative hidden sm:block" x-data="{ openProfile: false }">
        <button
            type="button"
            @click="openProfile = !openProfile"
            class="inline-flex items-center gap-2.5 pl-3.5 pr-4 py-2 rounded-full bg-nyakola-mint/90 hover:bg-nyakola-mint border border-nyakola-forest/15 text-nyakola-forest text-xs font-bold transition hc-panel"
        >
            <span class="w-6 h-6 rounded-full bg-nyakola-forest text-nyakola-yellow flex items-center justify-center font-display font-bold text-[11px]">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </span>
            <span class="max-w-[110px] truncate">{{ auth()->user()->name }}</span>
            <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
            </svg>
        </button>

        <div
            x-show="openProfile"
            @click.outside="openProfile = false"
            x-transition
            class="absolute right-0 mt-3 w-56 rounded-2xl nyakola-surface p-2 z-50 space-y-1"
            style="display: none;"
        >
            <div class="px-3.5 py-2.5 border-b border-nyakola-forest/10">
                <p class="text-xs font-bold text-nyakola-forest truncate hc-ink">{{ auth()->user()->name }}</p>
                <p class="text-[11px] text-nyakola-fresh uppercase font-semibold">{{ auth()->user()->role }}</p>
            </div>
            <a href="{{ auth()->user()->role === 'admin' ? url('/admin') : (auth()->user()->role === 'mentor' ? url('/mentor') : url('/dashboard')) }}" class="block px-3.5 py-2 rounded-xl text-xs font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">
                Ruang Kerja Saya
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
            <a href="{{ url('/') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Beranda</a>
            <a href="{{ url('/modul') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Modul</a>
            <a href="{{ url('/balai-karsa') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Balai Karsa</a>
            <a href="{{ url('/tentang') }}" class="block px-4 py-2.5 rounded-xl text-sm font-semibold text-nyakola-forest hover:bg-nyakola-mint hc-ink">Tentang</a>
            <div class="pt-2 border-t border-nyakola-forest/10">
                <a href="{{ url('/login') }}" class="block text-center py-3 rounded-xl nyakola-btn-primary text-sm">Masuk ke Nyakola</a>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-nyakola-forest text-nyakola-cream mt-24">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 py-16">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-12 pb-12 border-b border-nyakola-mint/15">
                <div class="md:col-span-5 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-nyakola-yellow text-nyakola-forest flex items-center justify-center font-display font-extrabold text-lg">N</div>
                        <span class="font-display font-bold text-xl tracking-tight text-white">NYAKOLA</span>
                    </div>
                    <p class="text-sm text-nyakola-mint/80 leading-relaxed max-w-md">
                        Ruang pembelajaran STEM adaptif dan laboratorium virtual Energi Terbarukan yang memadukan sains pedagogis, falsafah pendidikan Nusantara, serta akses terbuka bagi seluruh pelajar Indonesia.
                    </p>
                </div>

                <div class="md:col-span-3 space-y-3">
                    <h4 class="font-display font-bold text-sm text-nyakola-yellow">Navigasi</h4>
                    <ul class="space-y-2.5 text-sm text-nyakola-mint/80">
                        <li><a href="{{ url('/') }}" class="hover:text-white transition">Beranda</a></li>
                        <li><a href="{{ url('/modul') }}" class="hover:text-white transition">Katalog Modul STEM</a></li>
                        <li><a href="{{ url('/balai-karsa') }}" class="hover:text-white transition">Balai Karsa</a></li>
                        <li><a href="{{ url('/tentang') }}" class="hover:text-white transition">Landasan Riset</a></li>
                    </ul>
                </div>

                <div class="md:col-span-4 space-y-3">
                    <h4 class="font-display font-bold text-sm text-nyakola-yellow">Trilogi Pendidikan & Misi</h4>
                    <p class="text-sm text-nyakola-mint/80 leading-relaxed">
                        Ing Ngarsa Sung Tuladha, Ing Madya Mangun Karsa, Tut Wuri Handayani. Mendukung SDG 4 dan akselerasi Net Zero Emission 2060 bersama semangat vokasi Polman Bandung.
                    </p>
                </div>
            </div>

            <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-nyakola-mint/60">
                <span>NYAKOLA — HORIZON 2026 Web Development</span>
                <span>Cikaracak ninggang batu, laun-laun jadi legok.</span>
            </div>
        </div>
    <div class="fixed bottom-5 left-5 z-40" x-data="{ openJudge: false }">
        <div
            x-show="openJudge"
            @click.outside="openJudge = false"
            x-transition
            class="mb-2.5 w-64 rounded-2xl bg-nyakola-forest text-nyakola-cream p-4 shadow-2xl border border-nyakola-yellow/40 space-y-2.5"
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
            @click="openJudge = !openJudge"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-nyakola-forest/95 text-nyakola-cream text-xs font-bold shadow-lg border border-nyakola-yellow/40 hover:scale-105 transition"
        >
            <span class="w-2 h-2 rounded-full bg-nyakola-yellow"></span>
            <span>Mode Penguji</span>
        </button>
    </div>
    </footer>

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
                    const text = mainEl ? mainEl.innerText.slice(0, 1000) : 'Selamat datang di Nyakola.';
                    const utter = new SpeechSynthesisUtterance(text);
                    utter.lang = 'id-ID';
                    utter.rate = 0.96;
                    utter.onend = () => { this.isSpeaking = false; };
                    this.isSpeaking = true;
                    window.speechSynthesis.speak(utter);
                }
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
