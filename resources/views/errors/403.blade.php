@extends('layouts.app')

@section('content')
@php
    $u = auth()->user();
    $homeUrl = $u ? ($u->isAdmin() ? route('admin.dashboard') : ($u->isMentor() ? route('mentor.dashboard') : route('dashboard'))) : url('/');
    $homeLabel = $u ? 'Kembali ke Ruang Kerja Saya' : 'Kembali ke Beranda';
@endphp
<div class="max-w-2xl mx-auto px-5 py-24 text-center space-y-6">
    <div class="nyakola-logo-pill w-14 h-14 mx-auto rounded-2xl bg-white border border-nyakola-forest/10 p-2 shadow-sm flex items-center justify-center">
        <x-nyakola-art name="logo-mark" alt="NYAKOLA" class="w-full h-full" />
    </div>
    <div class="w-32 h-32 mx-auto">
        <x-nyakola-art name="bara-surprised" alt="Bara si Badak terkejut" class="w-full h-full" />
    </div>
    <p class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">Akses Terbatas • 403</p>
    <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
        Ruang Ini Khusus Peran Tertentu
    </h1>
    <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
        {{ $exception->getMessage() ?: 'Akun yang sedang aktif tidak memiliki wewenang untuk membuka halaman ini.' }}
    </p>
    <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
        <a href="{{ $homeUrl }}" class="inline-flex items-center px-6 py-3 rounded-full nyakola-btn-primary text-sm">
            ← {{ $homeLabel }}
        </a>
        <a href="{{ route('modules.index') }}" class="inline-flex items-center px-6 py-3 rounded-full nyakola-btn-secondary text-sm">
            Katalog STEM
        </a>
    </div>
</div>
@endsection
