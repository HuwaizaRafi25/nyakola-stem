@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-5 sm:px-8 py-14 lg:py-20">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-stretch">
        <div class="lg:col-span-6 nyakola-surface rounded-[2.25rem] p-8 sm:p-11 flex flex-col justify-between space-y-8">
            <div class="space-y-2">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Masuk ke Nyakola</span>
                <h1 class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">
                    Lanjutkan Perjalanan Belajarmu
                </h1>
                <p class="text-sm text-nyakola-forest/70 leading-relaxed hc-muted">
                    Masuk untuk menyimpan progres bab, hasil pemetaan pemahaman, dan diskusi di Balai Karsa.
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
                        class="w-full px-4 py-3.5 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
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
                        class="w-full px-4 py-3.5 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                    >
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-nyakola-forest/75 cursor-pointer hc-muted">
                        <input type="checkbox" name="remember" checked class="w-4 h-4 accent-nyakola-forest rounded">
                        <span>Tetap masuk di perangkat ini</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">
                    Masuk Sekarang
                </button>
            </form>

            <p class="text-xs text-center text-nyakola-forest/70 pt-2 border-t border-nyakola-forest/10 hc-muted">
                Belum memiliki akun?
                <a href="{{ route('register') }}" class="font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 ml-1">
                    Daftar dan sesuaikan profil belajarmu
                </a>
            </p>
        </div>

        <div class="lg:col-span-6 rounded-[2.25rem] bg-nyakola-forest text-nyakola-cream p-8 sm:p-11 flex flex-col justify-between space-y-8 relative overflow-hidden">
            <div class="pointer-events-none absolute -top-6 right-0 w-56 opacity-20">
                <x-nyakola-art name="mega-mendung" alt="Mega Mendung" class="w-full h-auto" />
            </div>

            <div class="space-y-4 relative z-10">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-nyakola-mint/15 p-2 shrink-0">
                        <x-nyakola-art name="raka-komodo" alt="Raka si Komodo" class="w-full h-full" />
                    </div>
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-nyakola-yellow">Akses Cepat Penguji</span>
                        <h2 class="font-display font-bold text-xl text-white">Coba Empat Peran Secara Instan</h2>
                    </div>
                </div>
                <p class="text-xs sm:text-sm text-nyakola-mint/80 leading-relaxed">
                    Untuk keperluan tinjauan dan penjurian, pilih salah satu akun demo di bawah ini tanpa perlu mengisi formulir pendaftaran.
                </p>
            </div>

            <div class="space-y-3 relative z-10">
                <form action="{{ route('auth.demo', 'siswa_baru') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-5 py-4 rounded-2xl bg-white/[0.06] hover:bg-white/[0.12] border border-nyakola-mint/15 transition flex items-center justify-between gap-4">
                        <div>
                            <span class="block text-sm font-bold text-white">Galih Pratama — Pelajar Pemula</span>
                            <span class="block text-xs text-nyakola-mint/75 mt-0.5">Mengalami alur panduan layar dan pemetaan awal dari nol</span>
                        </div>
                        <span class="text-xs font-bold text-nyakola-yellow shrink-0">Masuk</span>
                    </button>
                </form>

                <form action="{{ route('auth.demo', 'siswa_aktif') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-5 py-4 rounded-2xl bg-white/[0.08] hover:bg-white/[0.14] border border-nyakola-yellow/40 transition flex items-center justify-between gap-4">
                        <div>
                            <span class="block text-sm font-bold text-white">Nadia Suryani — Pelajar Aktif</span>
                            <span class="block text-xs text-nyakola-mint/75 mt-0.5">Memiliki riwayat progres, diskusi, dan rapor email terisi</span>
                        </div>
                        <span class="text-xs font-bold text-nyakola-yellow shrink-0">Masuk</span>
                    </button>
                </form>

                <form action="{{ route('auth.demo', 'mentor') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-5 py-4 rounded-2xl bg-white/[0.06] hover:bg-white/[0.12] border border-nyakola-mint/15 transition flex items-center justify-between gap-4">
                        <div>
                            <span class="block text-sm font-bold text-white">Ir. Hendra Wijaya — Mentor Pendidik</span>
                            <span class="block text-xs text-nyakola-mint/75 mt-0.5">Studio kreator modul, peta miskonsepsi, dan verifikasi diskusi</span>
                        </div>
                        <span class="text-xs font-bold text-nyakola-yellow shrink-0">Masuk</span>
                    </button>
                </form>

                <form action="{{ route('auth.demo', 'admin') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-5 py-4 rounded-2xl bg-white/[0.06] hover:bg-white/[0.12] border border-nyakola-mint/15 transition flex items-center justify-between gap-4">
                        <div>
                            <span class="block text-sm font-bold text-white">Administrator Nyakola</span>
                            <span class="block text-xs text-nyakola-mint/75 mt-0.5">Kurasi modul, manajemen penuh data, forum, dan log aktivitas</span>
                        </div>
                        <span class="text-xs font-bold text-nyakola-yellow shrink-0">Masuk</span>
                    </button>
                </form>
            </div>

            <div class="pt-4 border-t border-nyakola-mint/15 flex items-center justify-between text-xs relative z-10">
                <span class="text-nyakola-mint/70">Ingin melihat contoh email laporan?</span>
                <a href="{{ route('emails.index') }}" class="font-bold text-nyakola-yellow hover:underline">
                    Buka Kotak Surat
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
