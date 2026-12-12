@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-12" x-data="{ newThreadOpen: @json($errors->any()) }">
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-b border-nyakola-forest/10 pb-10">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-nyakola-cream border border-nyakola-forest/10 p-2 shrink-0">
                <x-nyakola-art name="aru-ready" alt="Aru si Cendrawasih" class="w-full h-full" />
            </div>
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Ing Madya Mangun Karsa • Forum Terbuka</span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Balai Karsa</h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 max-w-2xl hc-muted">
                    Ruang dialog bebas bertema bagi pelajar, mahasiswa vokasi, dan pendidik untuk saling bertanya, berbagi proyek, dan mengusulkan modul baru.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @auth
                <button type="button" @click="newThreadOpen = true" class="inline-flex items-center gap-2 px-6 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                    </svg>
                    <span>Buka Topik Baru</span>
                </button>
            @else
                <a href="{{ route('login') }}" class="inline-flex items-center px-6 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                    Masuk untuk Membuat Topik
                </a>
            @endauth
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <aside class="lg:col-span-3 space-y-6">
            <form action="{{ route('forum.index') }}" method="GET" class="relative">
                @if($activeCategorySlug)
                    <input type="hidden" name="tema" value="{{ $activeCategorySlug }}">
                @endif
                <input
                    type="text"
                    name="cari"
                    value="{{ $search }}"
                    placeholder="Cari diskusi..."
                    class="w-full px-4 pr-9 py-3 rounded-2xl bg-nyakola-paper border border-nyakola-forest/15 text-xs text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                >
                @if($search !== '')
                    <a href="{{ route('forum.index', $activeCategorySlug ? ['tema' => $activeCategorySlug] : []) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-nyakola-forest/60 hover:text-nyakola-forest" aria-label="Hapus pencarian">✕</a>
                @endif
            </form>

            <div class="nyakola-surface rounded-3xl p-5 space-y-2">
                <span class="px-3 text-[11px] font-bold uppercase tracking-wider text-nyakola-forest/55 block mb-2 hc-muted">Kanal Tema</span>
                <a
                    href="{{ route('forum.index', $search !== '' ? ['cari' => $search] : []) }}"
                    class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-bold transition {{ !$activeCategorySlug ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest hover:bg-nyakola-mint hc-ink' }}"
                >
                    <span>Semua Tema</span>
                </a>
                @foreach($categories as $cat)
                    <a
                        href="{{ route('forum.index', array_filter(['tema' => $cat->slug, 'cari' => $search])) }}"
                        class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition {{ $activeCategorySlug === $cat->slug ? 'bg-nyakola-forest text-nyakola-yellow font-bold' : 'text-nyakola-forest hover:bg-nyakola-mint hc-ink' }}"
                    >
                        <span class="truncate">{{ $cat->name }}</span>
                        <span class="text-[11px] opacity-70">{{ $cat->threads_count }}</span>
                    </a>
                @endforeach
            </div>
        </aside>

        <section class="lg:col-span-9 space-y-4">
            @forelse($threads as $thread)
                <article class="nyakola-surface rounded-3xl p-6 sm:p-7 hover:border-nyakola-fresh/35 transition space-y-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-[11px] font-bold">
                                {{ $thread->category->name ?? 'Umum' }}
                            </span>
                            @if($thread->is_pinned)
                                <span class="px-2.5 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold uppercase">Disematkan</span>
                            @endif
                            @if($thread->is_solved)
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-900 text-[10px] font-bold uppercase">Terpecahkan</span>
                            @endif
                        </div>
                        <span class="text-xs text-nyakola-forest/55 hc-muted">{{ $thread->created_at->diffForHumans() }}</span>
                    </div>

                    <a href="{{ route('forum.show', $thread->slug) }}" class="block group space-y-1.5">
                        <h2 class="font-display font-bold text-xl text-nyakola-forest group-hover:text-nyakola-fresh transition hc-ink">
                            {{ $thread->title }}
                        </h2>
                        <p class="text-sm text-nyakola-forest/75 line-clamp-2 leading-relaxed hc-muted">
                            {{ $thread->body }}
                        </p>
                    </a>

                    <div class="pt-3 border-t border-nyakola-forest/10 flex flex-wrap items-center justify-between gap-3 text-xs text-nyakola-forest/65 hc-muted">
                        <span>oleh <strong class="text-nyakola-forest hc-ink">{{ $thread->user->name ?? 'Anggota' }}</strong> • {{ $thread->user->institution ?? '' }}</span>
                        <div class="flex items-center gap-4 font-semibold">
                            <span>{{ $thread->replies_count }} Balasan</span>
                            <span>{{ $thread->upvotes }} Dukungan</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="nyakola-surface rounded-3xl p-12 text-center space-y-3">
                    <div class="w-20 h-20 mx-auto">
                        <x-nyakola-art name="aru-curious" alt="Belum ada topik" class="w-full h-full" />
                    </div>
                    <p class="font-display font-bold text-lg text-nyakola-forest hc-ink">Belum Ada Topik pada Filter Ini</p>
                    <p class="text-sm text-nyakola-forest/70 hc-muted">Jadilah yang pertama membuka percakapan di kanal ini.</p>
                </div>
            @endforelse

            <div class="pt-4">
                {{ $threads->links() }}
            </div>
        </section>
    </div>

    @auth
        <div x-show="newThreadOpen" x-cloak x-transition @keydown.window.escape="newThreadOpen = false" role="dialog" aria-modal="true" class="fixed inset-0 z-[60] bg-nyakola-forest/65 flex items-center justify-center p-5">
            <div @click.outside="newThreadOpen = false" class="max-w-xl w-full rounded-[2rem] nyakola-surface p-7 sm:p-9 space-y-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <x-nyakola-art name="aru-digital" alt="Aru dengan laptop" class="w-10 h-10" />
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Buka Topik Diskusi Baru</h2>
                    </div>
                    <button type="button" @click="newThreadOpen = false" class="text-xs font-bold text-nyakola-forest/65">Tutup</button>
                </div>

                @if($errors->any())
                    <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold space-y-0.5">
                        @foreach($errors->all() as $err)
                            <p>• {{ $err }}</p>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('forum.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Pilih Tema Kanal</label>
                        <select name="forum_category_id" required class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm font-semibold text-nyakola-forest hc-panel">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) old('forum_category_id') === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Judul Topik (min. 8 karakter)</label>
                        <input type="text" name="title" value="{{ old('title') }}" required minlength="8" placeholder="Tulis pertanyaan atau gagasanmu dengan jelas..." class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest hc-panel">
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-nyakola-forest hc-ink">Uraian Lengkap (min. 15 karakter)</label>
                        <textarea name="body" rows="5" required minlength="15" placeholder="Jelaskan latar belakang, angka percobaan, atau konteks diskusinya..." class="w-full px-4 py-3 rounded-2xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-sm text-nyakola-forest hc-panel">{{ old('body') }}</textarea>
                    </div>
                    <div class="pt-2 flex justify-end gap-3">
                        <button type="button" @click="newThreadOpen = false" class="px-5 py-2.5 rounded-full text-xs font-bold text-nyakola-forest">Batal</button>
                        <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">Terbitkan Topik</button>
                    </div>
                </form>
            </div>
        </div>
    @endauth
</div>
@endsection
