@extends('layouts.app')

@section('content')
@php
    $me = auth()->user();
    $s = $session;
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
    $count = $s->participants->count();
    $full = $count >= $s->capacity;
    $cancelled = $s->status === 'cancelled';
    $over = $s->isOver();
    $open = $s->isOpen();
    $topics = $s->module ? $s->module->topicTitles() : [];
    $isAdmin = $me && $me->isAdmin();
@endphp
<div class="max-w-5xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">
    <a href="{{ route('sessions.index') }}" class="text-sm font-bold text-nyakola-fresh hover:text-nyakola-forest">← Ruang Bersama</a>

    <div class="grid lg:grid-cols-3 gap-8 items-start">
        <article class="lg:col-span-2 space-y-6">
            <header class="space-y-3">
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <span class="px-2.5 py-0.5 rounded-full {{ $s->kind === 'mentor' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-sky/15 text-nyakola-sky' }}">{{ \App\Models\StudySession::KINDS[$s->kind] }}</span>
                    @if($cancelled)<span class="px-2.5 py-0.5 rounded-full bg-nyakola-coral/15 text-nyakola-coral">Dibatalkan</span>
                    @elseif($open)<span class="px-2.5 py-0.5 rounded-full bg-nyakola-sky text-white">Sedang berlangsung</span>
                    @elseif($over)<span class="px-2.5 py-0.5 rounded-full bg-nyakola-forest/10 text-nyakola-forest/70">Sudah selesai</span>@endif
                </div>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">{{ $s->title }}</h1>
                <p class="text-sm text-nyakola-forest/70">
                    {{ $s->starts_at->translatedFormat('l, j F Y') }} · {{ $s->starts_at->format('H.i') }}–{{ $s->endsAt()->format('H.i') }} WIB
                </p>
            </header>

            @if($s->module)
                <a href="{{ route('learn.overview', $s->module->slug) }}" class="flex items-center gap-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest/30 p-3 transition hc-panel">
                    <span class="w-24 h-14 rounded-xl overflow-hidden shrink-0 relative"><x-module-art :module="$s->module" class="absolute inset-0 w-full h-full" /></span>
                    <span class="min-w-0">
                        <span class="text-[11px] font-bold text-nyakola-fresh">{{ $s->module->code }}{{ $s->topic_index !== null && isset($topics[$s->topic_index]) ? ' · Topik '.($s->topic_index + 1) : '' }}</span>
                        <span class="block font-bold text-nyakola-forest">{{ $s->topic_index !== null && isset($topics[$s->topic_index]) ? $topics[$s->topic_index] : $s->module->title }}</span>
                        <span class="block text-xs text-nyakola-forest/60">Pelajari bagian ini dulu supaya sesi lebih bermakna.</span>
                    </span>
                </a>
            @endif

            <section class="nyakola-surface rounded-[2rem] p-6 sm:p-7 space-y-3">
                <h2 class="font-display font-bold text-lg text-nyakola-forest">Agenda</h2>
                <div class="text-sm text-nyakola-forest/85 leading-relaxed whitespace-pre-line">{{ $s->agenda }}</div>
            </section>

            {{-- Ringkasan --}}
            @if($s->summary)
                <section class="rounded-[2rem] bg-nyakola-mint/60 border border-nyakola-fresh/20 p-6 sm:p-7 space-y-3">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest">Ringkasan sesi</h2>
                    <div class="text-sm text-nyakola-forest/85 leading-relaxed whitespace-pre-line">{{ $s->summary }}</div>
                </section>
            @endif
            @if(($isHost || $isAdmin) && ! $cancelled && now()->gte($s->starts_at))
                <form method="POST" action="{{ route('sessions.summary', $s) }}" class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-3 hc-panel">
                    @csrf
                    <label for="summary" class="font-display font-bold text-lg text-nyakola-forest">{{ $s->summary ? 'Perbarui ringkasan' : 'Tulis ringkasan sesi' }}</label>
                    <p class="text-xs text-nyakola-forest/65">Apa yang dibahas, kesimpulannya, dan pertanyaan yang masih terbuka. Ringkasan dikirim ke peserta dan bisa dibaca siapa saja yang berhalangan hadir.</p>
                    <textarea id="summary" name="summary" rows="6" minlength="40" maxlength="4000" required class="nyakola-input">{{ old('summary', $s->summary) }}</textarea>
                    @error('summary')<p class="text-xs text-nyakola-coral">{{ $message }}</p>@enderror
                    <button type="submit" class="px-6 py-3 rounded-full nyakola-btn-primary text-sm">Simpan ringkasan</button>
                </form>
            @endif
        </article>

        <aside class="space-y-5 lg:sticky lg:top-24">
            {{-- Aksi utama --}}
            <section class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <img src="{{ $avatarFile($s->host->avatar_code ?? null) }}" alt="" class="w-11 h-11 rounded-xl bg-nyakola-mint object-cover">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Tuan rumah</p>
                        <p class="font-bold text-white">{{ $s->host->name ?? '-' }}</p>
                    </div>
                </div>
                <p class="text-sm text-nyakola-mint/85">{{ $count }} dari {{ $s->capacity }} tempat terisi.</p>

                @if($cancelled)
                    <p class="text-sm text-nyakola-cream/90">Sesi ini dibatalkan oleh tuan rumah.</p>
                @elseif($over)
                    <p class="text-sm text-nyakola-cream/90">Sesi sudah selesai.{{ $s->summary ? ' Ringkasannya ada di halaman ini.' : '' }}</p>
                @elseif(! $me)
                    <a href="{{ route('login') }}" class="block text-center px-6 py-3 rounded-full nyakola-btn-primary text-sm">Masuk untuk ikut</a>
                @else
                    @if($open)
                        <a href="{{ route('sessions.enter', $s) }}" target="_blank" rel="noopener" class="block text-center px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">Masuk ruang video</a>
                        <p class="text-[11px] text-nyakola-mint/70">Ruang video terbuka di tab baru. Halaman ini tetap terbuka untuk melihat agenda.</p>
                    @else
                        <p class="text-sm text-nyakola-cream/90">Tombol masuk ruang aktif mulai {{ $s->starts_at->copy()->subMinutes(10)->format('H.i') }}, 10 menit sebelum sesi.</p>
                    @endif
                    @if(! $isHost)
                        <form method="POST" action="{{ route('sessions.toggle', $s) }}">
                            @csrf
                            @if($isParticipant)
                                <button type="submit" class="w-full px-6 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white text-sm font-semibold">Batal ikut</button>
                            @elseif($full)
                                <p class="text-sm text-nyakola-yellow">Sesi sudah penuh.</p>
                            @else
                                <button type="submit" class="w-full px-6 py-3 rounded-full {{ $open ? 'bg-white/10 hover:bg-white/20 text-white font-semibold' : 'nyakola-btn-primary' }} text-sm">Ikut sesi ini</button>
                            @endif
                        </form>
                    @endif
                @endif
            </section>

            @if($me && ! $cancelled)
                <section class="nyakola-surface rounded-[2rem] p-5 space-y-3" x-data="{ copied: false }">
                    <p class="text-sm font-bold text-nyakola-forest">Ajak teman</p>
                    <div class="flex gap-2">
                        <button type="button" class="flex-1 px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:border-nyakola-forest"
                            @click="navigator.clipboard.writeText(@js(route('sessions.show', $s))).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Tersalin' : 'Salin tautan'">Salin tautan</button>
                        <a href="https://wa.me/?text={{ urlencode('Ikut belajar bareng di NYAKOLA: '.$s->title.' — '.route('sessions.show', $s)) }}" target="_blank" rel="noopener" class="flex-1 text-center px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:border-nyakola-forest">WhatsApp</a>
                    </div>
                </section>
            @endif

            <section class="nyakola-surface rounded-[2rem] p-5 space-y-3">
                <p class="text-sm font-bold text-nyakola-forest">Peserta</p>
                <ul class="flex flex-wrap gap-2">
                    @foreach($s->participants as $p)
                        <li class="flex items-center gap-1.5 text-xs text-nyakola-forest/80 bg-white rounded-full pl-1 pr-3 py-1 border border-nyakola-forest/10" title="{{ $p->pivot->joined_at ? 'Hadir' : 'Terdaftar' }}">
                            <img src="{{ $avatarFile($p->avatar_code) }}" alt="" class="w-6 h-6 rounded-full bg-nyakola-mint object-cover">
                            {{ $p->firstName() }}@if($p->pivot->joined_at) <span class="text-nyakola-fresh">✓</span>@endif
                        </li>
                    @endforeach
                </ul>
            </section>

            @if(($isHost || $isAdmin) && ! $cancelled && ! $over)
                <form method="POST" action="{{ route('sessions.cancel', $s) }}" onsubmit="return confirm('Batalkan sesi ini? Semua peserta akan diberi tahu.')">
                    @csrf
                    <button type="submit" class="text-xs font-bold text-nyakola-coral hover:underline">Batalkan sesi</button>
                </form>
            @endif
            @if($me && ! $isHost)
                <details class="text-xs text-nyakola-forest/70">
                    <summary class="cursor-pointer font-bold">Laporkan sesi ini</summary>
                    <form method="POST" action="{{ route('sessions.report', $s) }}" class="mt-2 space-y-2">
                        @csrf
                        <textarea name="reason" rows="3" minlength="10" maxlength="1000" required class="nyakola-input text-xs" placeholder="Ceritakan singkat apa yang terjadi."></textarea>
                        <button type="submit" class="px-4 py-2 rounded-full bg-nyakola-coral text-white font-bold">Kirim laporan ke admin</button>
                    </form>
                </details>
            @endif
        </aside>
    </div>
</div>
@endsection
