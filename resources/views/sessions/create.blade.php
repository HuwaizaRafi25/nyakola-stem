@extends('layouts.app')

@section('content')
@php
    $topicsByModule = $modules->mapWithKeys(fn ($m) => [$m->id => $m->topicTitles()]);
@endphp
<div class="max-w-3xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">
    <a href="{{ route('sessions.index') }}" class="text-sm font-bold text-nyakola-fresh hover:text-nyakola-forest">← Ruang Bersama</a>
    <header class="space-y-2">
        <h1 class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $kind === 'mentor' ? 'Jadwalkan sesi mentor' : 'Buat sesi belajar bareng' }}</h1>
        <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
            {{ $kind === 'mentor'
                ? 'Pilih topik yang paling sering keliru di modul Anda. Sesi yang fokus pada satu topik jauh lebih berguna daripada sesi umum.'
                : 'Ajak teman membahas satu topik bersama. Sesi yang punya tujuan jelas lebih seru dan lebih cepat membuat paham.' }}
        </p>
    </header>

    <form method="POST" action="{{ route('sessions.store') }}" class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-6"
        x-data="{ module: @js((string) old('module_id', $preselect ?? '')), topics: @js($topicsByModule), topic: @js((string) old('topic_index', '')) }">
        @csrf
        <div class="space-y-1.5">
            <label for="title" class="text-sm font-bold text-nyakola-forest">Judul sesi</label>
            <input id="title" name="title" value="{{ old('title') }}" required minlength="6" maxlength="140" class="nyakola-input" placeholder="{{ $kind === 'mentor' ? 'Mis. Kenapa benda tetap bergerak tanpa gaya?' : 'Mis. Latihan soal vektor bareng' }}">
            @error('title')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div class="space-y-1.5">
                <label for="module_id" class="text-sm font-bold text-nyakola-forest">Modul <span class="font-normal text-nyakola-forest/55">(opsional)</span></label>
                <select id="module_id" name="module_id" x-model="module" @change="topic = ''" class="nyakola-input">
                    <option value="">Tidak terkait modul</option>
                    @foreach($modules as $m)
                        <option value="{{ $m->id }}">{{ $m->code }} · {{ $m->title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1.5" x-show="module && (topics[module] || []).length" x-cloak>
                <label for="topic_index" class="text-sm font-bold text-nyakola-forest">Topik</label>
                <select id="topic_index" name="topic_index" x-model="topic" class="nyakola-input">
                    <option value="">Seluruh modul</option>
                    <template x-for="(t, i) in (topics[module] || [])" :key="i">
                        <option :value="i" x-text="'Topik ' + (i + 1) + ': ' + t"></option>
                    </template>
                </select>
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="agenda" class="text-sm font-bold text-nyakola-forest">Agenda</label>
            <textarea id="agenda" name="agenda" rows="5" required minlength="20" maxlength="1500" class="nyakola-input" placeholder="Apa yang akan dibahas, urutannya, dan apa yang perlu disiapkan peserta. Mis.&#10;1. Bahas misi topik 2 bersama (15 menit)&#10;2. Saling menjelaskan soal yang keliru&#10;Siapkan: sudah membaca topik 2.">{{ old('agenda') }}</textarea>
            @error('agenda')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="space-y-1.5 col-span-2 sm:col-span-1">
                <label for="date" class="text-sm font-bold text-nyakola-forest">Tanggal</label>
                <input id="date" type="date" name="date" value="{{ old('date', now()->toDateString()) }}" min="{{ now()->toDateString() }}" max="{{ now()->addDays(30)->toDateString() }}" required class="nyakola-input">
                @error('date')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1.5 col-span-2 sm:col-span-1">
                <label for="time" class="text-sm font-bold text-nyakola-forest">Jam (WIB)</label>
                <input id="time" type="time" name="time" value="{{ old('time', '19:30') }}" required class="nyakola-input">
                @error('time')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
            </div>
            <div class="space-y-1.5">
                <label for="duration_minutes" class="text-sm font-bold text-nyakola-forest">Durasi</label>
                <select id="duration_minutes" name="duration_minutes" class="nyakola-input">
                    @foreach([30, 45, 60, 90] as $d)<option value="{{ $d }}" @selected((int) old('duration_minutes', 45) === $d)>{{ $d }} menit</option>@endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="capacity" class="text-sm font-bold text-nyakola-forest">Kuota</label>
                <input id="capacity" type="number" name="capacity" min="2" max="50" value="{{ old('capacity', $kind === 'mentor' ? 25 : 6) }}" required class="nyakola-input">
            </div>
        </div>

        <details class="rounded-2xl bg-white border border-nyakola-forest/10 p-4 text-sm" @if(old('external_url')) open @endif>
            <summary class="cursor-pointer font-bold text-nyakola-forest">Ruang video</summary>
            <div class="mt-3 space-y-3 text-nyakola-forest/75">
                <p>Secara bawaan NYAKOLA menyiapkan ruang Jitsi Meet yang gratis dan tidak perlu dipasang. Orang pertama yang masuk mungkin diminta masuk dengan akun Google, GitHub, atau Facebook untuk membuka ruang. Peserta lain bisa langsung bergabung.</p>
                <p>Kalau kamu lebih suka Google Meet atau Zoom, tempel tautannya di sini:</p>
                <input name="external_url" type="url" value="{{ old('external_url') }}" placeholder="https://meet.google.com/…" class="nyakola-input">
                @error('external_url')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
            </div>
        </details>

        @if($kind !== 'mentor')
            <p class="text-xs text-nyakola-forest/60">Agar ruang tetap aman dan nyaman: gunakan bahasa yang sopan, jangan membagikan nomor pribadi di agenda. Bila ada yang berperilaku tidak pantas, tekan <em>Laporkan</em> di halaman sesi.</p>
        @endif

        <button type="submit" class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">Jadwalkan sesi</button>
    </form>
</div>
@endsection
