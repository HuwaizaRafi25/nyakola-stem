@extends('layouts.app', ['title' => 'Masuk · NYAKOLA'])

@section('content')
@component('auth.partials.shell', [
    'mascot' => 'raka-ready',
    'sideTitle' => 'Lanjutkan dari langkah terakhirmu',
    'sidePoints' => [
        'Dasbor langsung menunjukkan satu langkah berikutnya, tidak perlu mencari.',
        'Runtut harianmu, tetes yang terkumpul, dan lencana tersimpan di akunmu.',
        'Progres modul tersimpan otomatis. Pindah perangkat pun tidak hilang.',
    ],
])
    <div class="space-y-2">
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">Masuk</h1>
        <p class="text-sm text-nyakola-forest/75 hc-muted">Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-nyakola-fresh underline underline-offset-4 hover:text-nyakola-forest">Daftar gratis</a></p>
    </div>

    @if(session('status'))
        <div class="p-4 rounded-2xl bg-nyakola-mint border border-nyakola-fresh/25 text-nyakola-forest text-sm">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm hc-panel hc-ink" role="alert">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
        @csrf
        <div class="space-y-1.5">
            <label for="email" class="block text-sm font-bold text-nyakola-forest hc-ink">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                   class="nyakola-input">
        </div>
        <div class="space-y-1.5">
            <div class="flex items-baseline justify-between gap-3">
                <label for="password" class="block text-sm font-bold text-nyakola-forest hc-ink">Kata sandi</label>
                <a href="{{ route('password.request') }}" class="inline-flex items-center min-h-11 text-xs font-semibold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">Lupa kata sandi?</a>
            </div>
            <x-password-input id="password" autocomplete="current-password" required />
        </div>
        <label class="inline-flex items-center gap-3 min-h-11 text-sm text-nyakola-forest/80 cursor-pointer hc-muted">
            <input type="checkbox" name="remember" value="1" class="w-5 h-5 accent-nyakola-forest rounded">
            <span>Ingat aku di perangkat ini</span>
        </label>
        <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">Masuk</button>
    </form>
    <p class="text-sm text-nyakola-forest/75 hc-muted">Ingin bergabung sebagai mentor? <a href="{{ route('mentor-apply.create') }}" class="inline-flex items-center min-h-11 font-bold text-nyakola-fresh underline underline-offset-4 hover:text-nyakola-forest">Ajukan di sini →</a></p>
@endcomponent
@endsection
