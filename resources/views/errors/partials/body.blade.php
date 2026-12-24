{{--
    Isi halaman galat. Satu pola untuk semua kode: maskot, apa yang terjadi, apa yang bisa dilakukan.
    Tombolnya forest, bukan kuning, karena navigasi tamu sudah memuat tombol kuning "Daftar gratis".
    Variabel: $code, $heading, $text, $mascot (nama x-nyakola-art), $mascotAlt, $retry (opsional, tampilkan "Coba lagi").
--}}
@php
    $u = auth()->user();
    $homeUrl = $u ? ($u->isAdmin() ? route('admin.dashboard') : ($u->isMentor() ? route('mentor.dashboard') : route('dashboard'))) : url('/');
    $homeLabel = $u ? 'Kembali ke dasbor' : 'Kembali ke beranda';
@endphp
<div class="max-w-xl mx-auto px-5 py-16 sm:py-24 flex flex-col items-center text-center gap-5">
    <div class="w-36 h-36 sm:w-44 sm:h-44 rounded-full bg-nyakola-mint/80 ring-1 ring-nyakola-fresh/15 p-4 hc-panel">
        <x-nyakola-art :name="$mascot" :alt="$mascotAlt" draggable="false" class="w-full h-full" />
    </div>
    <p class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh hc-muted">Galat {{ $code }}</p>
    <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight text-nyakola-forest text-balance hc-ink">{{ $heading }}</h1>
    <p class="text-base text-nyakola-forest/75 leading-relaxed text-pretty hc-muted">{{ $text }}</p>
    <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3 w-full sm:w-auto">
        @if(! empty($retry))
            <a href="{{ url()->current() }}" class="inline-flex justify-center items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm w-full sm:w-auto">Coba lagi</a>
            <a href="{{ $homeUrl }}" class="inline-flex justify-center items-center min-h-11 px-4 py-3 whitespace-nowrap rounded-full text-sm font-semibold text-nyakola-fresh hover:bg-nyakola-mint transition hc-ink">{{ $homeLabel }}</a>
        @else
            <a href="{{ $homeUrl }}" class="inline-flex justify-center items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm w-full sm:w-auto">{{ $homeLabel }}</a>
            <a href="{{ route('modules.index') }}" class="inline-flex justify-center items-center min-h-11 px-4 py-3 whitespace-nowrap rounded-full text-sm font-semibold text-nyakola-fresh hover:bg-nyakola-mint transition hc-ink">Lihat katalog modul →</a>
        @endif
    </div>
</div>
