@extends('layouts.app')

@section('content')
@php
    $me = auth()->user();
    $cover = $thread->coverUrl();
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
    $isMentor = (bool) $me?->isMentor();
    $canMark = $me && $me->id === $thread->user_id && ! $thread->is_locked;
    $canSummarize = $me && $thread->replies->count() >= 3 && \App\Services\NyakolaSystemService::hasGeminiKey();
@endphp
<div class="max-w-4xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">
    <nav class="flex flex-wrap items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted" aria-label="Lokasi">
        <a href="{{ route('forum.index') }}" class="hover:text-nyakola-forest">Balai Karsa</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('forum.index', ['tema' => $thread->category->slug ?? '']) }}" class="text-nyakola-fresh font-bold hc-ink">{{ $thread->category->name ?? 'Umum' }}</a>
    </nav>

    <article class="nyakola-surface rounded-[2rem] overflow-hidden">
        @if($cover)
            <img src="{{ $cover }}" alt="Gambar dari penanya" class="w-full max-h-[32rem] object-contain bg-nyakola-mint">
        @endif
        <div class="p-7 sm:p-9 space-y-5">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <p class="text-xs font-semibold text-nyakola-forest/65 hc-muted">{{ $thread->category->name ?? 'Umum' }}@if($thread->module) · {{ $thread->module->code }}@endif</p>
                <span class="flex flex-wrap items-center gap-1.5">
                    @include('forum.partials.status', ['thread' => $thread])
                    @if($thread->is_locked)<span class="px-2.5 py-0.5 rounded-full border border-nyakola-forest/20 text-[11px] font-bold text-nyakola-forest hc-panel">Dikunci</span>@endif
                </span>
                <span class="sm:ml-auto text-xs font-semibold text-nyakola-forest/65 hc-muted">{{ $thread->created_at->translatedFormat('j F Y, H.i') }}</span>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">{{ $thread->title }}</h1>
            <div class="text-sm sm:text-base text-nyakola-forest/85 leading-[1.85] whitespace-pre-line hc-ink">{{ $thread->body }}</div>

            @if($thread->module)
                <a href="{{ route('learn.overview', $thread->module->slug) }}" class="flex items-center gap-4 rounded-2xl bg-white border border-nyakola-forest/10 hover:border-nyakola-forest/30 p-3 transition hc-panel">
                    <span class="w-20 h-12 rounded-xl overflow-hidden shrink-0 relative"><x-module-art :module="$thread->module" class="absolute inset-0 w-full h-full" /></span>
                    <span class="min-w-0">
                        <span class="text-[11px] font-bold text-nyakola-fresh hc-muted">Dari modul {{ $thread->module->code }}</span>
                        <span class="block text-sm font-bold text-nyakola-forest truncate hc-ink">{{ $thread->module->title }}</span>
                    </span>
                </a>
            @endif

            <div class="pt-5 border-t border-nyakola-forest/10 flex flex-wrap items-center justify-between gap-4">
                @php $askerPublic = $me && $thread->user?->isStudent() && $thread->user?->leaderboard_visible; @endphp
                <span class="flex items-center gap-2.5 text-xs text-nyakola-forest/70 hc-muted">
                    @if($askerPublic)
                        <a href="{{ route('profile.public', $thread->user) }}" class="inline-flex items-center gap-2 hover:underline">
                            <img src="{{ $avatarFile($thread->user->avatar_code ?? null) }}" alt="" class="w-8 h-8 rounded-full bg-nyakola-mint object-cover">
                            <strong class="text-nyakola-forest hc-ink">{{ $thread->user->name }}</strong>
                        </a>
                    @else
                        <img src="{{ $avatarFile($thread->user->avatar_code ?? null) }}" alt="" class="w-8 h-8 rounded-full bg-nyakola-mint object-cover">
                        <strong class="text-nyakola-forest hc-ink">{{ $thread->user->name ?? 'Anggota' }}</strong>
                    @endif
                    @if($thread->user?->institution)<span>· {{ $thread->user->institution }}</span>@endif
                    @if($thread->user?->isStudent() && $thread->user?->grade)<span>· Kelas {{ $thread->user->grade }}</span>@endif
                </span>
                <div class="flex flex-wrap items-center gap-2.5">
                    @if($canSummarize)
                        <form action="{{ route('forum.summarize', $thread->slug) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-nyakola-mint hover:bg-nyakola-leaf/30 text-nyakola-forest text-xs font-bold transition">{{ $thread->ai_summary_text ? 'Perbarui ringkasan' : 'Ringkas diskusi' }}</button>
                        </form>
                    @endif
                    @if($isMentor)
                        <span class="text-xs font-bold text-nyakola-forest/70 hc-muted">{{ $thread->upvotes }} pelajar ingin tahu</span>
                        <form action="{{ route('forum.pin', $thread->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="pinned" value="{{ $thread->is_pinned ? 0 : 1 }}">
                            <button type="submit" class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/20 hover:border-nyakola-forest text-nyakola-forest text-xs font-bold transition hc-panel">{{ $thread->is_pinned ? 'Lepas sematan' : 'Sematkan' }}</button>
                        </form>
                    @elseif($me)
                        <form action="{{ route('forum.upvote', $thread->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 hover:border-nyakola-forest text-nyakola-forest text-xs font-bold hc-panel" title="Tandai bahwa kamu juga ingin tahu jawabannya">Aku juga ingin tahu · {{ $thread->upvotes }}</button>
                        </form>
                    @else
                        <span class="text-xs font-bold text-nyakola-forest/60 hc-muted">{{ $thread->upvotes }} orang juga ingin tahu</span>
                    @endif
                </div>
            </div>
        </div>
    </article>

    @if($thread->ai_summary_text)
        <aside class="nyakola-surface-mint rounded-3xl p-6 border-l-4 border-nyakola-fresh flex items-start gap-4">
            <x-nyakola-art name="aru-observing" alt="" class="w-12 h-12 shrink-0 hidden sm:block" />
            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh hc-muted">Ringkasan diskusi (dibuat AI, periksa kembali)</span>
                <p class="text-sm text-nyakola-forest leading-relaxed hc-ink">{{ $thread->ai_summary_text }}</p>
            </div>
        </aside>
    @endif

    <section class="space-y-4" aria-labelledby="replies-title">
        <h2 id="replies-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">{{ $thread->replies->count() }} jawaban</h2>

        @forelse($thread->replies as $reply)
            @php
                $byMentor = $reply->isByMentor();
                $replyPublic = $me && $reply->user?->isStudent() && $reply->user?->leaderboard_visible;
                $alreadyThanked = $me && \Illuminate\Support\Facades\Cache::has('helpful:reply:'.$reply->id.':'.$me->id);
            @endphp
            <div id="balasan-{{ $reply->id }}" class="rounded-3xl p-6 space-y-3 scroll-mt-24 hc-panel {{ $byMentor ? 'bg-nyakola-mint/60' : 'bg-nyakola-paper' }} {{ $reply->is_best_answer ? 'border-2 border-nyakola-fresh' : ($byMentor ? 'border border-nyakola-fresh/35' : 'border border-nyakola-forest/10') }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @if($replyPublic)
                            <a href="{{ route('profile.public', $reply->user) }}" class="inline-flex items-center gap-2 hover:underline">
                                <img src="{{ $avatarFile($reply->user->avatar_code ?? null) }}" alt="" class="w-8 h-8 rounded-full bg-nyakola-mint object-cover">
                                <span class="font-bold text-sm text-nyakola-forest hc-ink">{{ $reply->user->name }}</span>
                            </a>
                        @else
                            <img src="{{ $avatarFile($reply->user->avatar_code ?? null) }}" alt="" class="w-8 h-8 rounded-full bg-nyakola-mint object-cover">
                            <span class="font-bold text-sm text-nyakola-forest hc-ink">{{ $reply->user->name ?? 'Anggota' }}</span>
                        @endif
                        @if($byMentor)
                            <span class="px-2.5 py-0.5 rounded-full border border-transparent bg-nyakola-forest text-nyakola-yellow text-[11px] font-bold hc-panel">Dijawab mentor</span>
                        @else
                            @if($reply->user?->isAdmin())<span class="px-2.5 py-0.5 rounded-full border border-nyakola-forest/20 text-nyakola-forest text-[11px] font-bold hc-panel">Admin</span>@endif
                            @if($reply->is_mentor_verified)<span class="px-2.5 py-0.5 rounded-full border border-transparent bg-nyakola-forest text-nyakola-cream text-[11px] font-bold hc-panel">✓ Diperiksa mentor</span>@endif
                        @endif
                        @if($reply->is_best_answer)<span class="px-2.5 py-0.5 rounded-full border border-nyakola-fresh bg-nyakola-paper text-nyakola-forest text-[11px] font-bold hc-panel">Pilihan penanya</span>@endif
                        @if($reply->user?->institution)
                            <span class="text-xs text-nyakola-forest/55 hc-muted">· {{ $reply->user->institution }}</span>
                        @endif
                        <span class="text-xs text-nyakola-forest/65 hc-muted">· {{ $reply->created_at->diffForHumans() }}</span>
                    </div>
                    @if($canMark && ! $reply->is_best_answer && $reply->user_id !== $thread->user_id)
                        <form action="{{ route('forum.best-reply', $reply->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-nyakola-fresh hover:text-nyakola-forest underline underline-offset-4 hc-ink">Jadikan pilihan penanya</button>
                        </form>
                    @endif
                </div>
                <p class="text-sm sm:text-base text-nyakola-forest/85 leading-relaxed whitespace-pre-line hc-ink">{{ $reply->body }}</p>
                <div class="pt-1 flex flex-wrap items-center gap-2.5">
                    @if($me && $reply->user_id !== $me->id)
                        <form action="{{ route('forum.reply-helpful', $reply->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 min-h-9 px-3.5 py-1.5 rounded-full border text-xs font-bold transition hc-panel {{ $alreadyThanked ? 'bg-nyakola-mint border-nyakola-fresh text-nyakola-forest' : 'bg-white border-nyakola-forest/15 hover:border-nyakola-forest text-nyakola-forest' }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                                Terbantu{{ $reply->upvotes > 0 ? ' · '.$reply->upvotes : '' }}
                            </button>
                        </form>
                    @elseif($reply->upvotes > 0)
                        <span class="text-xs font-semibold text-nyakola-forest/65 hc-muted">{{ $reply->upvotes }} merasa terbantu</span>
                    @endif
                    @if($isMentor && ! $byMentor)
                        <form action="{{ route('forum.verify-reply', $reply->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="verified" value="{{ $reply->is_mentor_verified ? 0 : 1 }}">
                            <button type="submit" class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/20 hover:border-nyakola-forest text-nyakola-forest text-xs font-bold transition hc-panel">{{ $reply->is_mentor_verified ? 'Batalkan verifikasi' : 'Verifikasi jawaban' }}</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-nyakola-forest/70 hc-muted">{{ $isMentor ? 'Belum ada jawaban. Penjelasanmu akan menjadi yang pertama.' : 'Belum ada jawaban. Kalau kamu tahu sebagian jawabannya, tulis saja. Penjelasan sebagian pun membantu.' }}</p>
        @endforelse
    </section>

    <section class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-4">
        <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tulis jawaban</h3>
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
                    <p class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $isMentor ? 'Jawabanmu akan langsung ditandai sebagai penjelasan mentor.' : 'Menjelaskan ke orang lain adalah cara terbaik menguji pemahamanmu sendiri.' }}</p>
                    <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary text-sm">Kirim jawaban</button>
                </div>
            </form>
        @else
            <p class="text-sm text-nyakola-forest/75"><a href="{{ route('login') }}" class="font-bold text-nyakola-fresh underline">Masuk</a> untuk menjawab.</p>
        @endif
    </section>
</div>
@endsection
