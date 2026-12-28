@extends('layouts.app')
@use('App\Support\Curriculum')

@section('content')
@component('auth.partials.shell', [
    'mascot' => 'aru-teaching',
    'sideTitle' => 'Bantu siswa Indonesia paham STEM',
    'sidePoints' => [
        'Susun modul di Studio Modul, dengan bantuan AI dan daftar periksa yang jelas.',
        'Lihat konsep yang paling sering membuat siswa keliru.',
        'Jawab dan periksa pertanyaan siswa di Balai Karsa.',
        'Admin meninjau setiap pengajuan. Akun mentormu dibuat setelah disetujui.',
    ],
])
    <div class="space-y-2">
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest leading-tight hc-ink">Gabung sebagai mentor</h1>
        <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">Untuk guru, dosen, dan praktisi STEM yang ingin mendampingi siswa. Mau belajar sebagai siswa? <a href="{{ route('register') }}" class="font-bold text-nyakola-fresh underline underline-offset-4 hover:text-nyakola-forest">Daftar di sini</a>.</p>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 text-nyakola-forest text-sm hc-panel hc-ink space-y-1" role="alert">
            @foreach(array_unique($errors->all()) as $err)<p>{{ $err }}</p>@endforeach
        </div>
    @endif

    <form action="{{ route('mentor-apply.store') }}" method="POST" class="space-y-5">
        @csrf
        <div class="space-y-1.5">
            <label for="name" class="block text-sm font-bold text-nyakola-forest hc-ink">Nama lengkap <x-field-mark /></label>
            <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="120" class="nyakola-input">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="email" class="block text-sm font-bold text-nyakola-forest hc-ink">Email <x-field-mark /></label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="190" class="nyakola-input">
            </div>
            <div class="space-y-1.5">
                <label for="institution" class="block text-sm font-bold text-nyakola-forest hc-ink">Sekolah atau instansi asal <x-field-mark /></label>
                <input id="institution" name="institution" value="{{ old('institution') }}" autocomplete="organization" required maxlength="120" class="nyakola-input">
            </div>
        </div>
        <fieldset class="space-y-2">
            <legend class="text-sm font-bold text-nyakola-forest hc-ink">Bidang yang kamu kuasai <x-field-mark /> <span class="font-normal text-nyakola-forest/60 hc-muted">boleh lebih dari satu</span></legend>
            @include('mentor-apply.strands', ['selected' => (array) old('strands', [])])
        </fieldset>
        <div class="space-y-1.5">
            <label for="experience" class="block text-sm font-bold text-nyakola-forest hc-ink">Pengalaman mengajar <x-field-mark /></label>
            <textarea id="experience" name="experience" rows="4" required minlength="20" maxlength="2000" class="nyakola-input" aria-describedby="experience-hint">{{ old('experience') }}</textarea>
            <p id="experience-hint" class="text-xs text-nyakola-forest/60 hc-muted">Mata pelajaran, jenjang, dan berapa lama. Beberapa kalimat sudah cukup.</p>
        </div>
        <div class="space-y-1.5">
            <label for="portfolio_url" class="block text-sm font-bold text-nyakola-forest hc-ink">Tautan CV, LinkedIn, atau portofolio <x-field-mark /></label>
            <input id="portfolio_url" type="url" name="portfolio_url" value="{{ old('portfolio_url') }}" required maxlength="255" placeholder="https://" class="nyakola-input" aria-describedby="portfolio-hint">
            <p id="portfolio-hint" class="text-xs text-nyakola-forest/60 hc-muted">Wajib untuk verifikasi admin. Bisa berupa tautan Google Drive CV, LinkedIn, atau portofolio mengajar.</p>
        </div>
        <div class="space-y-1.5">
            <label for="reason" class="block text-sm font-bold text-nyakola-forest hc-ink">Mengapa kamu ingin bergabung? <x-field-mark /></label>
            <textarea id="reason" name="reason" rows="3" required minlength="20" maxlength="1000" class="nyakola-input">{{ old('reason') }}</textarea>
        </div>
        <p class="text-xs text-nyakola-forest/65 leading-relaxed hc-muted">Data ini hanya dipakai admin untuk meninjau pengajuanmu. Lihat <a href="{{ route('privasi') }}" target="_blank" rel="noopener" class="font-bold text-nyakola-fresh underline underline-offset-2">Kebijakan privasi</a>.</p>
        <button type="submit" class="w-full py-3.5 rounded-full nyakola-btn-primary text-sm">Kirim pengajuan</button>
    </form>
@endcomponent
@endsection
