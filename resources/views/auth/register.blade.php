@extends('layouts.app', ['title' => 'Daftar · NYAKOLA'])

@section('content')
@component('auth.partials.shell', [
    'mascot' => 'aru-happy',
    'sideTitle' => 'Satu akun, satu perjalanan belajar',
    'sidePoints' => [
        'Gratis, tanpa iklan, tanpa batas modul.',
        'Setelah daftar, kami tanya beberapa hal singkat supaya langkah pertamamu pas.',
        'Kamu bisa belajar sendiri, bareng teman di Ruang Bersama, atau bertanya di Balai Karsa.',
    ],
])
    <div class="space-y-2">
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">Buat akun</h1>
        <p class="text-sm text-nyakola-forest/75 hc-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-bold text-nyakola-fresh underline underline-offset-4 hover:text-nyakola-forest">Masuk</a></p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm space-y-1" role="alert">
            @foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach
        </div>
    @endif

    <form action="{{ route('register.submit') }}" method="POST" class="space-y-5" x-data="{ role: @js(old('role', 'student')) }">
        @csrf
        <fieldset class="space-y-2">
            <legend class="text-sm font-bold text-nyakola-forest hc-ink mb-2">Aku mendaftar sebagai</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="cursor-pointer rounded-2xl border-2 p-4 transition"
                       :class="role === 'student' ? 'border-nyakola-fresh bg-nyakola-mint/60' : 'border-nyakola-forest/10 hover:border-nyakola-forest/25'">
                    <input type="radio" name="role" value="student" x-model="role" class="sr-only">
                    <span class="block font-bold text-sm text-nyakola-forest">Pelajar</span>
                    <span class="block text-xs text-nyakola-forest/70 mt-1">SMA, SMK, MA, atau siapa saja yang ingin paham STEM.</span>
                </label>
                <label class="cursor-pointer rounded-2xl border-2 p-4 transition"
                       :class="role === 'mentor' ? 'border-nyakola-fresh bg-nyakola-mint/60' : 'border-nyakola-forest/10 hover:border-nyakola-forest/25'">
                    <input type="radio" name="role" value="mentor" x-model="role" class="sr-only">
                    <span class="block font-bold text-sm text-nyakola-forest">Guru atau mentor</span>
                    <span class="block text-xs text-nyakola-forest/70 mt-1">Menyusun modul dan memandu sesi. Diverifikasi admin.</span>
                </label>
            </div>
        </fieldset>

        <div class="space-y-1.5">
            <label for="name" class="block text-sm font-bold text-nyakola-forest hc-ink">Nama panggilan</label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="nickname" required maxlength="120" class="nyakola-input">
            <p class="text-xs text-nyakola-forest/60">Nama ini terlihat oleh teman di Balai Karsa dan Papan Pekan.</p>
        </div>
        <div class="space-y-1.5">
            <label for="email" class="block text-sm font-bold text-nyakola-forest hc-ink">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="nyakola-input">
            <p class="text-xs text-nyakola-forest/60">Dipakai untuk masuk dan memulihkan kata sandi.</p>
        </div>
        <div class="space-y-1.5" x-show="role === 'mentor'" x-cloak>
            <label for="institution" class="block text-sm font-bold text-nyakola-forest hc-ink">Sekolah atau lembaga tempatmu mengajar</label>
            <input id="institution" name="institution" value="{{ old('institution') }}" maxlength="120" class="nyakola-input" :required="role === 'mentor'">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-bold text-nyakola-forest hc-ink">Kata sandi</label>
                <input id="password" type="password" name="password" autocomplete="new-password" required minlength="8" class="nyakola-input">
                <p class="text-xs text-nyakola-forest/60">Minimal 8 karakter.</p>
            </div>
            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-bold text-nyakola-forest hc-ink">Ulangi kata sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required class="nyakola-input">
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">Buat akun</button>
    </form>
@endcomponent
@endsection
