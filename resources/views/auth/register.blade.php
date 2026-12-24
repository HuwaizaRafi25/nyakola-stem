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
        <div class="p-4 rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm hc-panel hc-ink space-y-1" role="alert">
            @foreach($errors->all() as $err)<p>{{ $err }}</p>@endforeach
        </div>
    @endif

    <form action="{{ route('register.submit') }}" method="POST" class="space-y-5" x-data="{ role: @js(old('role', 'student')), pw: '', pw2: '' }">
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
                <x-password-input id="password" autocomplete="new-password" required minlength="8" x-model="pw" aria-describedby="password-hint" />
                <p id="password-hint" class="text-xs text-nyakola-forest/60 hc-muted" :class="pw.length >= 8 && 'text-nyakola-fresh! font-semibold'">
                    <span x-show="pw.length >= 8" style="display:none" aria-hidden="true">✓ </span>Minimal 8 karakter.
                </p>
            </div>
            <div class="space-y-1.5">
                <label for="password_confirmation" class="block text-sm font-bold text-nyakola-forest hc-ink">Ulangi kata sandi</label>
                <x-password-input id="password_confirmation" autocomplete="new-password" required x-model="pw2" aria-describedby="password-match" />
                <p id="password-match" class="text-xs font-semibold" aria-live="polite">
                    <span x-show="pw2 && pw2 === pw" style="display:none" class="text-nyakola-fresh">✓ Sudah sama.</span>
                    <span x-show="pw2 && pw2 !== pw && pw2.length >= pw.length" style="display:none" class="text-nyakola-coral">Belum sama dengan kata sandi di sebelahnya.</span>
                </p>
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="flex items-start gap-3 cursor-pointer min-h-11 py-1">
                <input type="checkbox" name="consent" value="1" required @checked(old('consent')) class="mt-0.5 w-5 h-5 shrink-0 accent-[#123F30]">
                <span class="text-sm text-nyakola-forest/85 leading-relaxed hc-ink">Aku sudah membaca <a href="{{ route('privasi') }}" target="_blank" rel="noopener" class="font-bold text-nyakola-fresh underline underline-offset-2">Kebijakan privasi</a>. Kalau umurku di bawah 18 tahun, orang tua atau waliku sudah mengizinkan aku mendaftar.</span>
            </label>
            @error('consent')<p class="text-xs font-semibold text-nyakola-coral">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">Buat akun</button>
    </form>
@endcomponent
@endsection
