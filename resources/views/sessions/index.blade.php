@extends('layouts.app')

@section('content')
@php
    $me = auth()->user();
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
    $groups = $upcoming->groupBy(fn ($s) => $s->starts_at->isToday() ? 'Hari ini' : ($s->starts_at->isTomorrow() ? 'Besok' : $s->starts_at->translatedFormat('l, j F')));
@endphp
<div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-10">
    <nav class="flex gap-2 text-sm font-bold" aria-label="Balai Karsa">
        <a href="{{ route('forum.index') }}" class="inline-flex items-center min-h-11 px-4 py-2 rounded-full text-nyakola-forest/70 hover:bg-nyakola-mint hover:text-nyakola-forest">Tanya jawab</a>
        <a href="{{ route('sessions.index') }}" aria-current="page" class="px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow">Ruang Bersama</a>
    </nav>

    <header class="grid lg:grid-cols-5 gap-8 items-center">
        <div class="lg:col-span-3 space-y-4">
            <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-nyakola-forest leading-tight hc-ink">Ruang Bersama</h1>
            <p class="text-base text-nyakola-forest/75 leading-relaxed hc-muted">
                Sesi belajar lewat panggilan video. Ada dua jenis: <strong class="text-nyakola-forest">sesi mentor</strong>, yang dipandu guru atau mentor untuk membahas topik yang sering keliru, dan <strong class="text-nyakola-forest">belajar bareng</strong>, yang kamu buat sendiri bersama teman. Setiap sesi punya agenda, dan ringkasannya disimpan untuk yang tidak sempat hadir.
            </p>
            <div class="flex flex-wrap gap-3">
                @auth
                    <a href="{{ route('sessions.create') }}" class="inline-flex px-6 py-3 rounded-full nyakola-btn-primary text-sm">{{ $me->isStaff() ? 'Jadwalkan sesi mentor' : 'Buat sesi belajar bareng' }}</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex px-6 py-3 rounded-full nyakola-btn-primary text-sm">Masuk untuk ikut sesi</a>
                @endauth
            </div>
        </div>
        <ol class="lg:col-span-2 rounded-[2rem] bg-nyakola-sky/10 border border-nyakola-sky/25 p-6 space-y-3 text-sm text-nyakola-forest/80">
            <li class="flex gap-3"><span class="w-6 h-6 rounded-full bg-nyakola-sky text-white text-xs font-bold flex items-center justify-center shrink-0">1</span><span><strong class="text-nyakola-forest">Pilih sesi</strong> lalu tekan <em>Ikut</em>. Pengingat dikirim ke Kotak Surat.</span></li>
            <li class="flex gap-3"><span class="w-6 h-6 rounded-full bg-nyakola-sky text-white text-xs font-bold flex items-center justify-center shrink-0">2</span><span><strong class="text-nyakola-forest">Siapkan</strong> yang tertulis di agenda, biasanya satu topik modul.</span></li>
            <li class="flex gap-3"><span class="w-6 h-6 rounded-full bg-nyakola-sky text-white text-xs font-bold flex items-center justify-center shrink-0">3</span><span><strong class="text-nyakola-forest">Masuk ruang</strong> mulai 10 menit sebelum sesi. Ruang video terbuka di tab baru.</span></li>
        </ol>
    </header>

    <section aria-labelledby="up-title" class="space-y-6">
        <h2 id="up-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Akan datang</h2>
        @forelse($groups as $label => $items)
            <div class="space-y-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-nyakola-forest/60">{{ $label }}</h3>
                <div class="grid md:grid-cols-2 gap-4">
                    @foreach($items as $s)
                        @php $joined = in_array($s->id, $joinedIds, true); $full = $s->participants_count >= $s->capacity; @endphp
                        <a href="{{ route('sessions.show', $s) }}" class="group rounded-[1.75rem] bg-white border {{ $s->isOpen() ? 'border-nyakola-sky' : 'border-nyakola-forest/10 hover:border-nyakola-forest/30' }} overflow-hidden flex transition hc-panel">
                            <span class="w-28 shrink-0 relative {{ $s->module ? '' : 'bg-nyakola-sky/15' }}">
                                @if($s->module)
                                    <x-module-art :module="$s->module" class="absolute inset-0 w-full h-full" />
                                @endif
                                <span class="absolute bottom-2 left-2 right-2 text-center rounded-xl bg-white/95 py-1">
                                    <span class="block font-display font-extrabold text-lg text-nyakola-forest leading-none">{{ $s->starts_at->format('H.i') }}</span>
                                    <span class="block text-[10px] text-nyakola-forest/60">{{ $s->duration_minutes }} menit</span>
                                </span>
                            </span>
                            <span class="p-5 flex-1 min-w-0 space-y-1.5">
                                <span class="flex items-center gap-2 text-[11px] font-bold">
                                    <span class="px-2 py-0.5 rounded-full {{ $s->kind === 'mentor' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-sky/15 text-nyakola-sky' }}">{{ \App\Models\StudySession::KINDS[$s->kind] }}</span>
                                    @if($s->isOpen())<span class="text-nyakola-sky">Sedang berlangsung</span>@endif
                                    @if($joined)<span class="text-nyakola-fresh">✓ Kamu ikut</span>@endif
                                </span>
                                <span class="block font-display font-bold text-nyakola-forest leading-snug group-hover:underline underline-offset-4">{{ $s->title }}</span>
                                <span class="flex items-center gap-2 text-xs text-nyakola-forest/60">
                                    <img src="{{ $avatarFile($s->host->avatar_code ?? null) }}" alt="" class="w-5 h-5 rounded-full bg-nyakola-mint object-cover">
                                    {{ $s->host->name ?? 'Tuan rumah' }} · {{ $s->participants_count }}/{{ $s->capacity }} {{ $full ? '· penuh' : '' }}
                                </span>
                                @if($s->module)<span class="block text-[11px] text-nyakola-fresh font-semibold">{{ $s->module->code }} · {{ $s->module->title }}</span>@endif
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-10 text-center space-y-3 hc-panel">
                <div class="flex justify-center -space-x-3" aria-hidden="true">
                    @foreach(['raka_curious', 'aru_happy', 'bara_thinking'] as $f)
                        <img src="{{ asset('images/nyakola/'.$f.'.webp') }}" alt="" class="w-14 h-14 rounded-full bg-nyakola-mint border-4 border-white object-cover">
                    @endforeach
                </div>
                <p class="font-display font-bold text-lg text-nyakola-forest">Belum ada sesi terjadwal</p>
                <p class="text-sm text-nyakola-forest/65 max-w-md mx-auto">Jadilah yang pertama. Pilih satu topik yang ingin kamu bahas, tentukan waktunya, lalu bagikan halamannya ke teman.</p>
                @auth<a href="{{ route('sessions.create') }}" class="inline-flex px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Buat sesi</a>@endauth
            </div>
        @endforelse
    </section>

    @if($past->isNotEmpty())
        <section aria-labelledby="past-title" class="space-y-4">
            <h2 id="past-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Ringkasan sesi yang sudah lewat</h2>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($past as $s)
                    <a href="{{ route('sessions.show', $s) }}" class="rounded-2xl bg-nyakola-mint/50 hover:bg-nyakola-mint p-5 space-y-2 transition">
                        <span class="text-[11px] font-bold text-nyakola-fresh">{{ $s->starts_at->translatedFormat('j M') }}{{ $s->module ? ' · '.$s->module->code : '' }}</span>
                        <span class="block font-bold text-nyakola-forest leading-snug">{{ $s->title }}</span>
                        <span class="block text-xs text-nyakola-forest/70 line-clamp-3">{{ $s->summary }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
