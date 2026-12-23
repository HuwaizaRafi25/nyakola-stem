@extends('layouts.app')

@section('content')
@php
    $me = auth()->user();
    $cover = $thread->coverUrl();
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
    $canMark = $me && ($me->id === $thread->user_id || $me->isMentor() || $me->isAdmin());
    $canSummarize = $me && $thread->replies->count() >= 3 && \App\Services\NyakolaSystemService::hasGeminiKey();
@endphp
<div class="max-w-4xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">
    <nav class="flex flex-wrap items-center gap-2 text-xs font-semibold text-nyakola-forest/65" aria-label="Lokasi">
        <a href="{{ route('forum.index') }}" class="hover:text-nyakola-forest">Balai Karsa</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('forum.index', ['tema' => $thread->category->slug ?? '']) }}" class="text-nyakola-fresh font-bold">{{ $thread->category->name ?? 'Umum' }}</a>
    </nav>

    <article class="nyakola-surface rounded-[2rem] overflow-hidden">
        @if($cover)
            <img src="{{ $cover }}" alt="Sampul diskusi" class="w-full max-h-80 object-cover bg-nyakola-mint">
        @endif
        <div class="p-7 sm:p-9 space-y-5">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest">{{ $thread->category->name ?? 'Umum' }}</span>
                @if($thread->is_solved)<span class="px-3 py-1 rounded-full bg-nyakola-fresh text-white">✓ Terjawab</span>@endif
                @if($thread->is_locked)<span class="px-3 py-1 rounded-full bg-nyakola-yellow/40 text-nyakola-forest">Dikunci</span>@endif
                <span class="ml-auto font-semibold text-nyakola-forest/55">{{ $thread->created_at->translatedFormat('j F Y, H.i') }}</span>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">{{ $thread->title }}</h1>
            <div class="text-sm sm:text-base text-nyakola-forest/85 leading-[1.85] whitespace-pre-line hc-ink">{{ $thread->body }}</div>

            @if($thread->module)
                <a href="{{ route('learn.overview', $thread->module->slug) }}" class="flex items-center gap-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest/30 p-3 transition hc-panel">
                    <span class="w-20 h-12 rounded-xl overflow-hidden shrink-0 relative"><x-module-art :module="$thread->module" class="absolute inset-0 w-full h-full" /></span>
                    <span class="min-w-0">
                        <span class="text-[11px] font-bold text-nyakola-fresh">Dari modul {{ $thread->module->code }}</span>
                        <span class="block text-sm font-bold text-nyakola-forest truncate">{{ $thread->module->title }}</span>
                    </span>
                </a>
            @endif

            <div class="pt-5 border-t border-nyakola-forest/10 flex flex-wrap items-center justify-between gap-4">
                <span class="flex items-center gap-2 text-xs text-nyakola-forest/70">
                    <img src="{{ $avatarFile($thread->user->avatar_code ?? null) }}" alt="" class="w-7 h-7 rounded-full bg-nyakola-mint object-cover">
                    <strong class="text-nyakola-forest">{{ $thread->user->name ?? 'Anggota' }}</strong>
                    @if($thread->user?->institution)<span>· {{ $thread->user->institution }}</span>@endif
                </span>
                <div class="flex items-center gap-2.5">
                    @if($canSummarize)
                        <form action="{{ route('forum.summarize', $thread->slug) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-nyakola-mint hover:bg-nyakola-leaf/30 text-nyakola-forest text-xs font-bold transition">{{ $thread->ai_summary_text ? 'Perbarui ringkasan' : 'Ringkas diskusi' }}</button>
                        </form>
                    @endif
                    @auth
                        <form action="{{ route('forum.upvote', $thread->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 hover:border-nyakola-forest text-nyakola-forest text-xs font-bold" title="Tandai bahwa kamu juga ingin tahu jawabannya">Aku juga ingin tahu · {{ $thread->upvotes }}</button>
                        </form>
                    @else
                        <span class="text-xs font-bold text-nyakola-forest/60">{{ $thread->upvotes }} orang juga ingin tahu</span>
                    @endauth
                </div>
            </div>
        </div>
    </article>

    @if($thread->ai_summary_text)
        <aside class="nyakola-surface-mint rounded-3xl p-6 border-l-4 border-nyakola-fresh flex items-start gap-4">
            <x-nyakola-art name="aru-observing" alt="" class="w-12 h-12 shrink-0 hidden sm:block" />
            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ringkasan diskusi (dibuat AI, periksa kembali)</span>
                <p class="text-sm text-nyakola-forest leading-relaxed">{{ $thread->ai_summary_text }}</p>
            </div>
        </aside>
    @endif

    <section class="space-y-4" aria-labelledby="replies-title">
        <h2 id="replies-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">{{ $thread->replies->count() }} jawaban</h2>

        @forelse($thread->replies as $reply)
            <div id="balasan-{{ $reply->id }}" class="rounded-3xl p-6 space-y-3 scroll-mt-24 {{ $reply->is_best_answer ? 'bg-nyakola-mint/80 border-2 border-nyakola-fresh' : 'nyakola-surface' }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <img src="{{ $avatarFile($reply->user->avatar_code ?? null) }}" alt="" class="w-7 h-7 rounded-full bg-nyakola-mint object-cover">
                        <span class="font-bold text-sm text-nyakola-forest">{{ $reply->user->name ?? 'Anggota' }}</span>
                        @if($reply->user && $reply->user->isMentor())
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold">Mentor</span>
                        @elseif($reply->user && $reply->user->isAdmin())
                            <span class="px-2 py-0.5 rounded-full bg-nyakola-fresh text-white text-[10px] font-bold">Admin</span>
                        @endif
                        @if($reply->is_best_answer)<span class="px-2 py-0.5 rounded-full bg-nyakola-fresh text-white text-[10px] font-bold">Jawaban terbaik</span>@endif
                        @if($reply->is_mentor_verified && ! ($reply->user && $reply->user->isMentor()))<span class="px-2 py-0.5 rounded-full bg-nyakola-forest/10 text-nyakola-forest text-[10px] font-bold">Diperiksa mentor</span>@endif
                        <span class="text-xs text-nyakola-forest/50">{{ $reply->created_at->diffForHumans() }}</span>
                    </div>
                    @if($canMark && ! $reply->is_best_answer && $reply->user_id !== $thread->user_id)
                        <form action="{{ route('forum.best-reply', $reply->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">Pilih sebagai jawaban terbaik</button>
                        </form>
                    @endif
                </div>
                <p class="text-sm sm:text-base text-nyakola-forest/85 leading-relaxed whitespace-pre-line">{{ $reply->body }}</p>
            </div>
        @empty
            <p class="text-sm text-nyakola-forest/70">Belum ada jawaban. Kalau kamu tahu sebagian jawabannya, tulis saja. Penjelasan sebagian pun membantu.</p>
        @endforelse
    </section>

    <section class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-4">
        <h3 class="font-display font-bold text-lg text-nyakola-forest">Tulis jawaban</h3>
        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-nyakola-coral/10 border border-nyakola-coral/30 text-nyakola-forest text-xs font-semibold">{{ $errors->first() }}</div>
        @endif
        @if($thread->is_locked)
            <p class="text-sm text-nyakola-forest bg-nyakola-yellow/25 p-4 rounded-2xl">Diskusi ini sudah dikunci admin.</p>
        @elseif($me)
            <form action="{{ route('forum.reply', $thread->slug) }}" method="POST" class="space-y-3">
                @csrf
                <textarea name="body" rows="4" required minlength="6" maxlength="2000" placeholder="Jelaskan dengan bahasamu sendiri. Kalau ada langkah hitungan, tulis urutannya." class="nyakola-input">{{ old('body') }}</textarea>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-[11px] text-nyakola-forest/55">Menjelaskan ke orang lain adalah cara terbaik menguji pemahamanmu sendiri.</p>
                    <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary text-sm">Kirim jawaban</button>
                </div>
            </form>
        @else
            <p class="text-sm text-nyakola-forest/75"><a href="{{ route('login') }}" class="font-bold text-nyakola-fresh underline">Masuk</a> untuk menjawab.</p>
        @endif
    </section>
</div>
@endsection
