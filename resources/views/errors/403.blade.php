@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto px-5 py-24 text-center space-y-6">
    <div class="w-36 h-36 mx-auto">
        <x-nyakola-art name="bara-surprised" alt="Bara si Badak terkejut" class="w-full h-full" />
    </div>
    <p class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">Akses Terbatas • 403</p>
    <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
        Ruang Ini Khusus Peran Tertentu
    </h1>
    <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
        {{ $exception->getMessage() ?: 'Akun yang sedang aktif tidak memiliki wewenang untuk membuka halaman ini.' }}
    </p>
    <div class="pt-4">
        <a href="{{ url('/') }}" class="inline-flex items-center px-6 py-3 rounded-full nyakola-btn-primary text-sm">
            Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
