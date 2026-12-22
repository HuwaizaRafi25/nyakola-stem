@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-5">
    <div>
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Kembali ke Beranda</span>
        </a>
    </div>

    <div class="nyakola-book-spread rounded-[2rem] overflow-hidden grid grid-cols-1 lg:grid-cols-12 relative">
        {{-- Center Book Spine Shadow on Desktop (aligned at 6/12 = 50%) --}}
        <div class="hidden lg:block pointer-events-none absolute inset-y-0 left-1/2 -translate-x-1/2 w-10 nyakola-book-spine z-10"></div>

        {{-- LEFT PAGE: Sign-In Notebook Page --}}
        <div class="lg:col-span-6 p-8 sm:p-12 flex flex-col justify-between space-y-8 relative bg-nyakola-paper hc-panel">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-[11px] font-bold uppercase tracking-wider">
                        Halaman 01 • Buku Catatan Belajar
                    </span>
                    <div class="nyakola-logo-pill px-2 py-1 rounded-lg bg-white border border-nyakola-forest/10 inline-flex items-center">
                        <x-nyakola-art name="logo-mark" alt="Ikon NYAKOLA" class="w-5 h-5" />
                    </div>
                </div>

                <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">
                    Buka Kembali Perjalanan Belajarmu
                </h1>
                <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                    Masuk untuk menyimpan jejak bab, hasil pemetaan keyakinan (CBM), eksperimen 3D, dan diskusi Balai Karsa.
                </p>
            </div>

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                @csrf
                <div class="space-y-1.5">
                    <label for="email" class="block text-xs font-bold text-nyakola-forest hc-ink">Alamat Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@sekolah.sch.id"
                        required
                        class="w-full px-4 py-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                    >
                </div>

                <div class="space-y-1.5">
                    <label for="password" class="block text-xs font-bold text-nyakola-forest hc-ink">Kata Sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="Masukkan kata sandimu"
                        required
                        class="w-full px-4 py-3.5 rounded-2xl bg-nyakola-cream/65 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                    >
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-nyakola-forest/75 cursor-pointer hc-muted">
                        <input type="checkbox" name="remember" value="1" class="w-4 h-4 accent-nyakola-forest rounded">
                        <span>Tetap masuk di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">
                    Masuk ke Ruang Belajar
                </button>
            </form>

            <div class="pt-4 border-t border-nyakola-forest/10 flex flex-wrap items-center justify-between gap-2 text-xs text-nyakola-forest/75 hc-muted">
                <span>Pelajar baru di NYAKOLA?</span>
                <a href="{{ route('register') }}" class="font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">
                    Buka Halaman Pendaftaran →
                </a>
            </div>
        </div>

        {{-- RIGHT PAGE: Illustrated Judge Bookmarks & Persona Cards --}}
        <div class="lg:col-span-6 p-8 sm:p-12 bg-nyakola-mint/55 border-t lg:border-t-0 lg:border-l border-nyakola-forest/10 flex flex-col justify-between space-y-7 hc-panel">
            @if(config('nyakola.demo_login_enabled', true))
                <div class="flex items-start gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-nyakola-paper p-2 border border-nyakola-forest/10 shadow-sm shrink-0">
                        <x-nyakola-art name="raka-digital" alt="Raka si Komodo dengan Laptop" class="w-full h-full" />
                    </div>
                    <div class="space-y-1">
                        <span class="px-2.5 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold uppercase tracking-wider">
                            Pembatas Buku Penguji
                        </span>
                        <h2 class="font-display font-extrabold text-xl sm:text-2xl text-nyakola-forest hc-ink">
                            Coba 4 Peran Secara Instan
                        </h2>
                        <p class="text-xs text-nyakola-forest/75 leading-relaxed hc-muted">
                            Pilih salah satu kartu di bawah ini untuk menguji pengalaman Pelajar, Mentor Pendidik, hingga Administrator tanpa mengisi formulir.
                        </p>
                    </div>
                </div>

                <div class="space-y-3">
                    <form action="{{ route('auth.demo', 'siswa_baru') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-3.5 rounded-2xl bg-nyakola-paper hover:bg-nyakola-yellow/35 border border-nyakola-forest/12 transition flex items-center justify-between gap-3 shadow-sm hc-panel">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-nyakola-mint p-1 shrink-0 flex items-center justify-center">
                                    <x-nyakola-art name="raka-ready" alt="Galih Pelajar Pemula" class="w-full h-full" />
                                </span>
                                <div>
                                    <span class="block text-sm font-bold text-nyakola-forest hc-ink">Galih Pratama — Pelajar Pemula</span>
                                    <span class="block text-xs text-nyakola-forest/70 hc-muted">Mulai alur panduan &amp; cek awal dari nol</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-nyakola-forest text-nyakola-yellow text-[11px] font-bold shrink-0">Buka</span>
                        </button>
                    </form>

                    <form action="{{ route('auth.demo', 'siswa_aktif') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-3.5 rounded-2xl bg-nyakola-paper hover:bg-nyakola-yellow/35 border-2 border-nyakola-fresh/40 transition flex items-center justify-between gap-3 shadow-sm hc-panel">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-nyakola-cream p-1 shrink-0 flex items-center justify-center">
                                    <x-nyakola-art name="bara-happy" alt="Nadia Pelajar Aktif" class="w-full h-full" />
                                </span>
                                <div>
                                    <span class="block text-sm font-bold text-nyakola-forest hc-ink">Nadia Suryani — Pelajar Aktif</span>
                                    <span class="block text-xs text-nyakola-forest/70 hc-muted">Riwayat progres, diskusi &amp; rapor email terisi</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-nyakola-yellow text-nyakola-forest text-[11px] font-extrabold shrink-0">Buka</span>
                        </button>
                    </form>

                    <form action="{{ route('auth.demo', 'mentor') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-3.5 rounded-2xl bg-nyakola-paper hover:bg-nyakola-yellow/35 border border-nyakola-forest/12 transition flex items-center justify-between gap-3 shadow-sm hc-panel">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-nyakola-mint p-1 shrink-0 flex items-center justify-center">
                                    <x-nyakola-art name="aru-teaching" alt="Ir. Hendra Mentor" class="w-full h-full" />
                                </span>
                                <div>
                                    <span class="block text-sm font-bold text-nyakola-forest hc-ink">Ir. Hendra Wijaya — Mentor Pendidik</span>
                                    <span class="block text-xs text-nyakola-forest/70 hc-muted">Studio modul, peta miskonsepsi &amp; ekspor CSV</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-nyakola-forest text-nyakola-yellow text-[11px] font-bold shrink-0">Buka</span>
                        </button>
                    </form>

                    <form action="{{ route('auth.demo', 'admin') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full text-left px-4 py-3.5 rounded-2xl bg-nyakola-paper hover:bg-nyakola-yellow/35 border border-nyakola-forest/12 transition flex items-center justify-between gap-3 shadow-sm hc-panel">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-nyakola-cream p-1 shrink-0 flex items-center justify-center">
                                    <x-nyakola-art name="bara-digital" alt="Administrator Nyakola" class="w-full h-full" />
                                </span>
                                <div>
                                    <span class="block text-sm font-bold text-nyakola-forest hc-ink">Administrator Nyakola</span>
                                    <span class="block text-xs text-nyakola-forest/70 hc-muted">Kurasi modul, RBAC, &amp; audit activity log</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-nyakola-forest text-nyakola-yellow text-[11px] font-bold shrink-0">Buka</span>
                        </button>
                    </form>
                </div>

                <div class="pt-4 border-t border-nyakola-forest/10 text-xs text-nyakola-forest/70 hc-muted">
                    Kotak Surat rapor otomatis tersedia secara privat setelah kamu masuk ke akun masing-masing.
                </div>
            @else
                <div class="space-y-5 my-auto">
                    <div class="w-24 h-24 rounded-3xl bg-nyakola-paper p-3 border border-nyakola-forest/10 shadow-sm">
                        <x-nyakola-art name="raka-ready" alt="Raka menyambut" class="w-full h-full" />
                    </div>
                    <h2 class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">
                        Ruang Belajar STEM Terbuka Nusantara
                    </h2>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                        Setiap akun menyimpan peta pemahaman CBM, catatan eksperimen laboratorium 3D, dan rapor belajar otomatis di Kotak Surat pribadimu.
                    </p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
