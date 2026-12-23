@auth
    <section aria-labelledby="forum-title" class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-3 hc-panel">
        <h2 id="forum-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Balai Karsa</h2>
        <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">Ada bagian yang belum jelas? Tanyakan ke teman dan mentor.</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('forum.index', ['tanya' => $module->slug]) }}" class="px-4 py-2 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">Tanya di Balai Karsa</a>
            @unless($module->isPackage())
                <a href="{{ route('learn.discussion', $module->slug) }}" class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 text-nyakola-forest text-xs font-bold hc-panel">Buka diskusi modul</a>
            @endunless
        </div>
    </section>
@endauth
