@extends('layouts.app', ['title' => 'Kata sandi baru · NYAKOLA'])

@section('content')
@component('auth.partials.shell', [
    'mascot' => 'bara-ready',
    'sideTitle' => 'Satu langkah lagi',
    'sidePoints' => [$invite ? 'Setelah kata sandi tersimpan, kamu langsung masuk ke Ruang mentor.' : 'Setelah kata sandi diganti, kamu langsung masuk dan kembali ke dasbor.'],
])
    <div class="space-y-2">
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">{{ $invite ? 'Buat kata sandi pertamamu' : 'Buat kata sandi baru' }}</h1>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm hc-panel hc-ink" role="alert">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('password.update') }}" method="POST" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if($invite)<input type="hidden" name="undangan" value="1">@endif
        <div class="space-y-1.5">
            <label for="email" class="block text-sm font-bold text-nyakola-forest hc-ink">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required class="nyakola-input">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-nyakola-forest hc-ink">Kata sandi baru</label>
                <x-password-input id="password" autocomplete="new-password" required minlength="8" />
            </div>
            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-bold text-nyakola-forest hc-ink">Ulangi</label>
                <x-password-input id="password_confirmation" autocomplete="new-password" required />
            </div>
        </div>
        <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">Simpan dan masuk</button>
    </form>
@endcomponent
@endsection
