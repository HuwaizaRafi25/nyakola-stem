@extends('layouts.app', ['title' => 'Lupa kata sandi · NYAKOLA'])

@section('content')
@component('auth.partials.shell', [
    'mascot' => 'bara-thinking',
    'sideTitle' => 'Tenang, progresmu aman',
    'sidePoints' => [
        'Semua langkah belajar, runtut, dan lencanamu tetap tersimpan.',
        'Tautan atur ulang berlaku 60 menit dan hanya bisa dipakai sekali.',
    ],
])
    <div class="space-y-2">
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">Lupa kata sandi</h1>
        <p class="text-sm text-nyakola-forest/75 hc-muted">Tulis email akunmu. Kami kirimkan tautan untuk membuat kata sandi baru.</p>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-nyakola-mint border border-nyakola-fresh/25 text-nyakola-forest text-sm" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm hc-panel hc-ink" role="alert">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('password.email') }}" method="POST" class="space-y-5">
        @csrf
        <div class="space-y-1.5">
            <label for="email" class="block text-sm font-bold text-nyakola-forest hc-ink">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus class="nyakola-input">
        </div>
        <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">Kirim tautan</button>
    </form>
    <p class="text-sm"><a href="{{ route('login') }}" class="font-semibold text-nyakola-fresh underline underline-offset-4 hover:text-nyakola-forest">Kembali ke halaman masuk</a></p>
@endcomponent
@endsection
