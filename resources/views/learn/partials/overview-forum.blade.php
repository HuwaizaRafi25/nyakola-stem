@auth
    <section aria-labelledby="forum-title" class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-4 hc-panel">
        <div class="space-y-1">
            <h2 id="forum-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Balai Karsa & teman belajar</h2>
            <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">Ada bagian yang masih bikin ragu? Diskusikan bareng teman dan mentor.</p>
        </div>

        @if(($modulePeerCount ?? 0) > 0)
            <div class="flex items-center gap-2.5 p-3 rounded-2xl bg-nyakola-mint/50 border border-nyakola-fresh/15 hc-panel">
                @if(($modulePeers ?? collect())->isNotEmpty())
                    <span class="flex -space-x-2 shrink-0">
                        @foreach($modulePeers as $peer)
                            <a href="{{ route('profile.public', $peer) }}" title="{{ $peer->name }}{{ $peer->institution ? ' · '.$peer->institution : '' }}" class="inline-block rounded-full ring-2 ring-white hover:z-10">
                                <img src="{{ $peer->avatarUrl() }}" alt="{{ $peer->firstName() }}" class="w-7 h-7 rounded-full object-cover bg-nyakola-mint">
                            </a>
                        @endforeach
                    </span>
                @endif
                <span class="text-xs font-semibold text-nyakola-forest hc-ink">{{ $modulePeerCount }} pelajar lain juga sedang menekuni modul ini.</span>
            </div>
        @endif

        @if(($moduleThreads ?? collect())->isNotEmpty())
            <div class="space-y-2">
                @foreach($moduleThreads as $th)
                    <a href="{{ route('forum.show', $th->slug) }}" class="block p-3 rounded-2xl bg-nyakola-cream/70 hover:bg-nyakola-mint/40 border border-nyakola-forest/10 transition hc-panel">
                        <span class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-nyakola-fresh">
                            <span>{{ $th->replies_count }} jawaban</span>
                            @include('forum.partials.status', ['thread' => $th])
                        </span>
                        <span class="mt-0.5 block text-xs font-bold text-nyakola-forest line-clamp-2 hc-ink">{{ $th->title }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('forum.index', ['tanya' => $module->slug]) }}" class="inline-flex items-center min-h-10 px-4 py-2 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold hover:bg-nyakola-yellow transition">Tanya di Balai Karsa</a>
            <a href="{{ route('forum.index', ['modul' => $module->slug]) }}" class="inline-flex items-center min-h-10 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest text-xs font-bold hover:border-nyakola-forest transition hc-panel">Lihat pertanyaan modul ini</a>
        </div>
    </section>
@endauth
