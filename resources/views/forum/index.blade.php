@extends('layouts.app')
@php $title ??= 'Balai Karsa · NYAKOLA'; @endphp

@section('content')
@php
    $base = array_filter(['tema' => $activeCategorySlug, 'cari' => $search, 'modul' => $filterModule?->slug, 'belum-terjawab' => $unanswered ? 1 : null]);
    $link = fn (array $change) => route('forum.index', array_filter(array_merge($base, $change), fn ($v) => $v !== null && $v !== ''));
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
@endphp
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8"
    x-data="{ newThreadOpen: @json($errors->any() || (bool) $prefillModule), coverName: '' }">

    <nav class="flex gap-2 text-sm font-bold" aria-label="Balai Karsa">
        <a href="{{ route('forum.index') }}" aria-current="page" class="px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow">Tanya jawab</a>
        <a href="{{ route('sessions.index') }}" class="px-4 py-2 rounded-full text-nyakola-forest/70 hover:bg-nyakola-mint hover:text-nyakola-forest">Ruang Bersama</a>
    </nav>

    <header class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
        <div class="flex items-center gap-5">
            <x-nyakola-art name="aru-ready" alt="" class="w-16 h-16 sm:w-20 sm:h-20 shrink-0" />
            <div class="space-y-1.5">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Balai Karsa</h1>
                <p class="text-sm text-nyakola-forest/75 max-w-2xl leading-relaxed hc-muted">
                    Tanyakan bagian yang belum jelas, atau bantu jawab pertanyaan teman. Jawaban yang diperiksa mentor diberi tanda, dan penanya bisa memilih jawaban terbaik.
                </p>
            </div>
        </div>
        @auth
            <button type="button" @click="newThreadOpen = true" class="self-start lg:self-auto inline-flex items-center gap-2 px-6 py-3 rounded-full nyakola-btn-primary text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                Ajukan pertanyaan
            </button>
        @else
            <a href="{{ route('login') }}" class="self-start inline-flex items-center px-6 py-3 rounded-full nyakola-btn-primary text-sm">Masuk untuk bertanya</a>
        @endauth
    </header>

    @if($upcomingSessions->isNotEmpty())
        <section aria-label="Ruang Bersama terdekat" class="rounded-3xl bg-nyakola-sky/10 border border-nyakola-sky/25 p-4 sm:p-5 flex flex-col md:flex-row md:items-center gap-4">
            <p class="text-sm font-bold text-nyakola-forest shrink-0">Ruang Bersama terdekat</p>
            <div class="flex-1 grid sm:grid-cols-3 gap-2">
                @foreach($upcomingSessions as $s)
                    <a href="{{ route('sessions.show', $s) }}" class="rounded-2xl bg-white px-3.5 py-2.5 border border-nyakola-forest/10 hover:border-nyakola-sky transition">
                        <span class="block text-[11px] font-bold {{ $s->isOpen() ? 'text-nyakola-sky' : 'text-nyakola-forest/60' }}">{{ $s->isOpen() ? 'Sedang berlangsung' : $s->starts_at->translatedFormat('D, j M · H.i') }}</span>
                        <span class="block text-xs font-bold text-nyakola-forest line-clamp-1">{{ $s->title }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <aside class="lg:col-span-3 space-y-5">
            <form action="{{ route('forum.index') }}" method="GET" class="space-y-3">
                @foreach(array_diff_key($base, ['cari' => 1, 'modul' => 1]) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <label class="relative block">
                    <span class="sr-only">Cari diskusi</span>
                    <input type="search" name="cari" value="{{ $search }}" placeholder="Cari diskusi…" class="nyakola-input pr-9">
                </label>
                <label class="block space-y-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-forest/55">Modul</span>
                    <select name="modul" onchange="this.form.submit()" class="nyakola-input">
                        <option value="">Semua modul</option>
                        @foreach($modules as $m)
                            <option value="{{ $m->slug }}" @selected($filterModule?->id === $m->id)>{{ $m->code }} · {{ $m->title }}</option>
                        @endforeach
                    </select>
                </label>
            </form>

            <a href="{{ $link(['belum-terjawab' => $unanswered ? null : 1]) }}" class="flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-bold transition {{ $unanswered ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white border border-nyakola-forest/10 text-nyakola-forest hover:border-nyakola-forest/30' }}">
                <span class="w-2 h-2 rounded-full bg-nyakola-coral"></span> Belum ada yang menjawab
            </a>

            <div class="nyakola-surface rounded-3xl p-4 space-y-1">
                <span class="px-3 text-[11px] font-bold uppercase tracking-wider text-nyakola-forest/55 block mb-1.5">Tema</span>
                <a href="{{ $link(['tema' => null]) }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold transition {{ ! $activeCategorySlug ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest hover:bg-nyakola-mint' }}">Semua tema</a>
                @foreach($categories as $cat)
                    <a href="{{ $link(['tema' => $cat->slug]) }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-semibold transition {{ $activeCategorySlug === $cat->slug ? 'bg-nyakola-forest text-nyakola-yellow font-bold' : 'text-nyakola-forest hover:bg-nyakola-mint' }}" title="{{ $cat->description }}">
                        <span class="truncate">{{ $cat->name }}</span><span class="text-[11px] opacity-70">{{ $cat->threads_count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="rounded-3xl bg-nyakola-mint/50 p-5 text-xs text-nyakola-forest/75 space-y-2 leading-relaxed">
                <p class="font-bold text-nyakola-forest">Pertanyaan yang cepat dijawab</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li>Sebut modul dan topiknya.</li>
                    <li>Tulis apa yang sudah kamu coba dan di langkah mana kamu buntu.</li>
                    <li>Kalau ada angka atau gambar, sertakan.</li>
                </ul>
            </div>
        </aside>

        <section class="lg:col-span-9 space-y-4">
            @if($filterModule || $search !== '' || $unanswered || $activeCategorySlug)
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-nyakola-forest/60">Menampilkan:</span>
                    @if($filterModule)<a href="{{ $link(['modul' => null]) }}" class="px-3 py-1 rounded-full bg-nyakola-forest/5 font-bold text-nyakola-forest hover:bg-nyakola-forest/10">{{ $filterModule->code }} ✕</a>@endif
                    @if($search !== '')<a href="{{ $link(['cari' => null]) }}" class="px-3 py-1 rounded-full bg-nyakola-forest/5 font-bold text-nyakola-forest hover:bg-nyakola-forest/10">"{{ $search }}" ✕</a>@endif
                    @if($unanswered)<a href="{{ $link(['belum-terjawab' => null]) }}" class="px-3 py-1 rounded-full bg-nyakola-forest/5 font-bold text-nyakola-forest hover:bg-nyakola-forest/10">Belum terjawab ✕</a>@endif
                    @if($activeCategorySlug)<a href="{{ $link(['tema' => null]) }}" class="px-3 py-1 rounded-full bg-nyakola-forest/5 font-bold text-nyakola-forest hover:bg-nyakola-forest/10">{{ $categories->firstWhere('slug', $activeCategorySlug)->name ?? $activeCategorySlug }} ✕</a>@endif
                    <a href="{{ route('forum.index') }}" class="font-bold text-nyakola-fresh underline underline-offset-4">Hapus semua</a>
                </div>
            @endif

            @forelse($threads as $thread)
                @php $cover = $thread->coverUrl(); @endphp
                <article class="nyakola-surface rounded-3xl overflow-hidden hover:border-nyakola-fresh/35 transition flex flex-col sm:flex-row">
                    @if($cover)
                        <a href="{{ route('forum.show', $thread->slug) }}" class="sm:w-56 shrink-0 block bg-nyakola-mint" tabindex="-1" aria-hidden="true">
                            <img src="{{ $cover }}" alt="" loading="lazy" class="w-full h-40 sm:h-full object-cover">
                        </a>
                    @endif
                    <div class="p-6 flex-1 min-w-0 space-y-3">
                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                            <span class="px-2.5 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest">{{ $thread->category->name ?? 'Umum' }}</span>
                            @if($thread->module)<a href="{{ $link(['modul' => $thread->module->slug]) }}" class="px-2.5 py-0.5 rounded-full bg-nyakola-forest/5 text-nyakola-fresh hover:bg-nyakola-forest/10">{{ $thread->module->code }}</a>@endif
                            @if($thread->is_pinned)<span class="px-2.5 py-0.5 rounded-full bg-nyakola-forest text-nyakola-yellow">Disematkan</span>@endif
                            @if($thread->is_solved)<span class="px-2.5 py-0.5 rounded-full bg-nyakola-fresh text-white">✓ Terjawab</span>
                            @elseif($thread->replies_count === 0)<span class="px-2.5 py-0.5 rounded-full bg-nyakola-coral/15 text-nyakola-coral">Menunggu jawaban</span>@endif
                            <span class="ml-auto font-semibold text-nyakola-forest/50">{{ $thread->created_at->diffForHumans() }}</span>
                        </div>
                        <a href="{{ route('forum.show', $thread->slug) }}" class="block group space-y-1">
                            <h2 class="font-display font-bold text-lg sm:text-xl text-nyakola-forest group-hover:text-nyakola-fresh transition leading-snug hc-ink">{{ $thread->title }}</h2>
                            <p class="text-sm text-nyakola-forest/70 line-clamp-2 leading-relaxed hc-muted">{{ $thread->body }}</p>
                        </a>
                        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-nyakola-forest/60">
                            <span class="flex items-center gap-2">
                                <img src="{{ $avatarFile($thread->user->avatar_code ?? null) }}" alt="" class="w-5 h-5 rounded-full bg-nyakola-mint object-cover">
                                <strong class="text-nyakola-forest">{{ $thread->user->name ?? 'Anggota' }}</strong>
                                @if($thread->user && $thread->user->isMentor())<span class="px-1.5 rounded bg-nyakola-forest text-nyakola-yellow text-[10px] font-bold">Mentor</span>@endif
                            </span>
                            <span class="font-semibold">{{ $thread->replies_count }} balasan{{ $thread->upvotes ? " · ".$thread->upvotes." ingin tahu" : "" }}</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="nyakola-surface rounded-3xl p-12 text-center space-y-3">
                    <x-nyakola-art name="aru-curious" alt="" class="w-20 h-20 mx-auto" />
                    <p class="font-display font-bold text-lg text-nyakola-forest">Belum ada diskusi di sini</p>
                    <p class="text-sm text-nyakola-forest/70">Jadilah yang pertama bertanya. Pertanyaanmu kemungkinan juga dipikirkan teman lain.</p>
                    @auth<button type="button" @click="newThreadOpen = true" class="inline-flex px-6 py-3 rounded-full nyakola-btn-primary text-sm">Ajukan pertanyaan</button>@endauth
                </div>
            @endforelse

            <div class="pt-2">{{ $threads->links() }}</div>
        </section>
    </div>

    @auth
        <div x-show="newThreadOpen" x-cloak x-transition @keydown.window.escape="newThreadOpen = false" role="dialog" aria-modal="true" aria-labelledby="new-thread-title" class="fixed inset-0 z-[60] bg-nyakola-forest/65 flex items-center justify-center p-4 overflow-y-auto">
            <div @click.outside="newThreadOpen = false" class="max-w-xl w-full rounded-[2rem] nyakola-surface p-6 sm:p-8 space-y-5 my-8">
                <div class="flex items-center justify-between">
                    <h2 id="new-thread-title" class="font-display font-bold text-2xl text-nyakola-forest">Ajukan pertanyaan</h2>
                    <button type="button" @click="newThreadOpen = false" class="text-xs font-bold text-nyakola-forest/65 hover:text-nyakola-forest">Tutup</button>
                </div>

                @if($errors->any())
                    <div class="p-3.5 rounded-2xl bg-nyakola-coral/10 border border-nyakola-coral/30 text-nyakola-forest text-xs font-semibold space-y-0.5">
                        @foreach($errors->all() as $err)<p>• {{ $err }}</p>@endforeach
                    </div>
                @endif

                <form action="{{ route('forum.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid sm:grid-cols-2 gap-3">
                        <label class="block space-y-1.5">
                            <span class="text-xs font-bold text-nyakola-forest">Modul <span class="font-normal text-nyakola-forest/55">(opsional)</span></span>
                            <select name="module_id" class="nyakola-input">
                                <option value="">Tidak terkait modul</option>
                                @foreach($modules as $m)
                                    <option value="{{ $m->id }}" @selected((string) old('module_id', $prefillModule?->id) === (string) $m->id)>{{ $m->code }} · {{ $m->title }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block space-y-1.5">
                            <span class="text-xs font-bold text-nyakola-forest">Tema</span>
                            <select name="forum_category_id" required class="nyakola-input">
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected((string) old('forum_category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <label class="block space-y-1.5">
                        <span class="text-xs font-bold text-nyakola-forest">Pertanyaanmu dalam satu kalimat</span>
                        <input type="text" name="title" value="{{ old('title') }}" required minlength="8" maxlength="180" placeholder="Mis. Kenapa percepatan benda jatuh tidak bergantung massanya?" class="nyakola-input">
                    </label>
                    <label class="block space-y-1.5">
                        <span class="text-xs font-bold text-nyakola-forest">Ceritakan lebih lengkap</span>
                        <textarea name="body" rows="5" required minlength="15" maxlength="3000" placeholder="Apa yang sudah kamu coba? Di langkah mana kamu buntu?" class="nyakola-input">{{ old('body') }}</textarea>
                    </label>
                    <label class="block space-y-1.5">
                        <span class="text-xs font-bold text-nyakola-forest">Gambar sampul <span class="font-normal text-nyakola-forest/55">(opsional: foto soal, sketsa, atau percobaanmu; JPG/PNG/WebP, maks. 2 MB)</span></span>
                        <span class="flex items-center gap-3">
                            <span class="px-4 py-2 rounded-full bg-white border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest cursor-pointer hover:border-nyakola-forest">Pilih gambar</span>
                            <span class="text-xs text-nyakola-forest/60 truncate" x-text="coverName || 'Belum ada gambar'"></span>
                        </span>
                        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="coverName = $event.target.files[0]?.name || ''">
                    </label>
                    <div class="pt-1 flex justify-end gap-3">
                        <button type="button" @click="newThreadOpen = false" class="px-5 py-2.5 rounded-full text-xs font-bold text-nyakola-forest">Batal</button>
                        <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary text-sm">Kirim pertanyaan</button>
                    </div>
                </form>
            </div>
        </div>
    @endauth
</div>
@endsection
