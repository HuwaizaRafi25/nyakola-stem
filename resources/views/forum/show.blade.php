@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('forum.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Kembali ke Balai Karsa</span>
        </a>
        <nav class="flex items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted">
            <a href="{{ route('forum.index') }}" class="hover:text-nyakola-forest">Balai Karsa</a>
            <span>/</span>
            <a href="{{ route('forum.index', ['tema' => $thread->category->slug ?? '']) }}" class="text-nyakola-fresh font-bold">{{ $thread->category->name ?? 'Umum' }}</a>
        </nav>
    </div>

    <article class="nyakola-surface rounded-[2.25rem] p-7 sm:p-10 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">{{ $thread->category->name ?? 'Umum' }}</span>
                @if($thread->is_solved)
                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-900 text-xs font-bold">Terpecahkan</span>
                @endif
                @if($thread->is_locked)
                    <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-bold">Topik Dikunci</span>
                @endif
            </div>
            <div class="flex items-center gap-3">
                <span class="text-xs text-nyakola-forest/60 hc-muted">{{ $thread->created_at->translatedFormat('d F Y, H:i') }} WIB</span>
                <x-nyakola-art :name="$thread->is_locked ? 'aru-surprised' : ($thread->is_solved ? 'aru-proud' : 'aru-reading')" alt="Aru menyimak diskusi" class="w-9 h-9" />
            </div>
        </div>

        <h1 class="font-display font-extrabold text-2xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">
            {{ $thread->title }}
        </h1>

        <div class="text-sm sm:text-base text-nyakola-forest/85 leading-[1.85] whitespace-pre-line hc-ink">
            {{ $thread->body }}
        </div>

        <div class="pt-6 border-t border-nyakola-forest/10 flex flex-wrap items-center justify-between gap-4">
            <div class="text-xs text-nyakola-forest/70 hc-muted">
                Ditulis oleh <strong class="text-nyakola-forest hc-ink">{{ $thread->user->name ?? 'Anggota' }}</strong> ({{ $thread->user->institution ?? '' }})
            </div>
            <div class="flex items-center gap-2.5">
                @auth
                    <form action="{{ route('forum.summarize', $thread->slug) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-full bg-nyakola-mint hover:bg-nyakola-leaf/30 text-nyakola-forest text-xs font-bold transition">
                            Ringkas dengan AI
                        </button>
                    </form>
                    <form action="{{ route('forum.upvote', $thread->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-4 py-2 rounded-full nyakola-btn-primary text-xs">
                            Dukung Topik ({{ $thread->upvotes }})
                        </button>
                    </form>
                @else
                    <span class="px-4 py-2 rounded-full bg-nyakola-mint/70 text-nyakola-forest text-xs font-bold">{{ $thread->upvotes }} Dukungan</span>
                @endauth
            </div>
        </div>
    </article>

    @if($thread->ai_summary_text)
        <aside class="nyakola-surface-mint rounded-3xl p-6 sm:p-7 border-l-4 border-nyakola-fresh flex items-start gap-4">
            <x-nyakola-art name="aru-observing" alt="Aru merangkum" class="w-12 h-12 shrink-0 hidden sm:block" />
            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Ringkasan Diskusi AI</span>
                <p class="text-sm text-nyakola-forest leading-relaxed hc-ink">{{ $thread->ai_summary_text }}</p>
            </div>
        </aside>
    @endif

    <section class="space-y-5">
        <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Tanggapan Komunitas ({{ $thread->replies->count() }})</h2>

        @forelse($thread->replies as $reply)
            <div class="rounded-3xl p-6 sm:p-7 space-y-3 {{ $reply->is_best_answer ? 'bg-nyakola-mint/85 border-2 border-nyakola-fresh' : 'nyakola-surface' }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-display font-bold text-sm text-nyakola-forest hc-ink">{{ $reply->user->name ?? 'Anggota' }}</span>
                        @if($reply->user && $reply->user->isMentor())
                            <span class="px-2.5 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold uppercase">Mentor</span>
                        @elseif($reply->user && $reply->user->isAdmin())
                            <span class="px-2.5 py-0.5 rounded-full bg-nyakola-fresh text-white text-[10px] font-bold uppercase">Admin</span>
                        @endif
                        @if($reply->is_best_answer)
                            <span class="px-2.5 py-0.5 rounded-full bg-nyakola-fresh text-white text-[10px] font-bold uppercase">Jawaban Terbaik</span>
                        @endif
                        <span class="text-xs text-nyakola-forest/55 hc-muted">{{ $reply->created_at->diffForHumans() }}</span>
                    </div>

                    @auth
                        @if(!$reply->is_best_answer && (auth()->id() === $thread->user_id || auth()->user()->isMentor() || auth()->user()->isAdmin()))
                            <form action="{{ route('forum.best-reply', $reply->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="text-xs font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4">
                                    Tandai Jawaban Terbaik
                                </button>
                            </form>
                        @endif
                    @endauth
                </div>
                <p class="text-sm sm:text-base text-nyakola-forest/85 leading-relaxed whitespace-pre-line hc-ink">{{ $reply->body }}</p>
            </div>
        @empty
            <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada balasan. Bagikan sudut pandang atau solusi terbaikmu di bawah.</p>
        @endforelse
    </section>

    <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-4">
        <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tulis Balasan</h3>
        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif
        @if($thread->is_locked)
            <p class="text-sm text-amber-900 bg-amber-50 p-4 rounded-2xl border border-amber-200">Topik diskusi ini telah dikunci oleh Administrator.</p>
        @elseif(auth()->check())
            <form action="{{ route('forum.reply', $thread->slug) }}" method="POST" class="space-y-4">
                @csrf
                <textarea name="body" rows="4" required minlength="6" placeholder="Tuliskan penjelasan, referensi, atau pengalaman lapanganmu..." class="w-full p-4 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">{{ old('body') }}</textarea>
                <div class="flex justify-end">
                    <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">Kirim Balasan</button>
                </div>
            </form>
        @else
            <p class="text-sm text-nyakola-forest/75 hc-muted">
                Silakan <a href="{{ route('login') }}" class="font-bold text-nyakola-fresh underline">masuk terlebih dahulu</a> untuk membalas diskusi ini.
            </p>
        @endif
    </section>
</div>
@endsection
