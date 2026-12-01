@extends('layouts.app')

@section('content')
<div
    x-data="{
        selectedCategory: 'Semua',
        searchQuery: '',
        previewModule: null,
        matches(title, category) {
            const catOk = this.selectedCategory === 'Semua' || this.selectedCategory === category;
            const qOk = this.searchQuery.trim() === '' || title.toLowerCase().includes(this.searchQuery.toLowerCase());
            return catOk && qOk;
        }
    }"
    class="max-w-7xl mx-auto px-5 sm:px-8 py-14 lg:py-20 space-y-16"
>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
        <div class="lg:col-span-7 flex items-start gap-5">
            <div class="hidden sm:flex w-24 h-24 rounded-3xl bg-nyakola-mint/75 border border-nyakola-fresh/15 p-2 shrink-0 items-center justify-center">
                <x-nyakola-art name="raka-ready" alt="Raka siap menjelajahi modul" class="w-full h-full" />
            </div>
            <div class="space-y-4">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">SDG 4 • Katalog Pembelajaran STEM Inklusif</span>
                <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-nyakola-forest leading-tight hc-ink">
                    Pilih Rumpun STEM dan Pecahkan Kasus Nyatanya
                </h1>
                <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed max-w-2xl hc-muted">
                    Mulai dari jalur energi terbarukan hingga matematika terapan, mekatronika, dan sistem kendali—setiap modul dipandu Raka, Aru, dan Bara secara bertahap.
                </p>
            </div>
        </div>

        <div class="lg:col-span-5 flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-nyakola-forest/50 absolute left-4 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="7"/>
                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                </svg>
                <input
                    type="text"
                    x-model="searchQuery"
                    placeholder="Cari topik modul..."
                    class="w-full pl-11 pr-4 py-3 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel"
                >
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button
            type="button"
            @click="selectedCategory = 'Semua'"
            :class="selectedCategory === 'Semua' ? 'bg-nyakola-forest text-nyakola-cream' : 'bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint'"
            class="px-5 py-2 rounded-full text-xs font-bold transition"
        >
            Semua Rumpun
        </button>
        @foreach($categories as $cat)
            <button
                type="button"
                @click="selectedCategory = @js($cat)"
                :class="selectedCategory === @js($cat) ? 'bg-nyakola-forest text-nyakola-cream' : 'bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint'"
                class="px-5 py-2 rounded-full text-xs font-bold transition"
            >
                {{ $cat }}
            </button>
        @endforeach
    </div>

    <section class="space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-nyakola-forest/10 pb-4">
            <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Modul Siap Dipelajari</h2>
            @if($pendingCount > 0)
                <span class="text-xs font-semibold text-nyakola-fresh">
                    {{ $pendingCount }} modul baru kiriman Mentor sedang dalam antrean kurasi Admin
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            @foreach($publishedModules as $mod)
                <article
                    data-aos="fade-up"
                    data-aos-delay="{{ ($loop->index % 2) * 100 }}"
                    x-show="matches(@js($mod->title . ' ' . $mod->summary), @js($mod->category))"
                    class="nyakola-surface nyakola-card-lift rounded-[2rem] p-8 sm:p-9 flex flex-col justify-between space-y-7"
                >
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">
                                {{ $mod->code }} • {{ $mod->category }}
                            </span>
                            <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">
                                {{ $mod->chapters->count() }} Bab Materi
                            </span>
                        </div>

                        <h3 class="font-display font-extrabold text-2xl text-nyakola-forest leading-snug hc-ink">
                            {{ $mod->title }}
                        </h3>
                        <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                            {{ $mod->summary }}
                        </p>

                        @if($mod->chapters->count() > 0)
                            <div class="pt-2 space-y-2">
                                @foreach($mod->chapters->take(4) as $chap)
                                    <div class="flex items-center gap-3 text-xs text-nyakola-forest/80 hc-muted">
                                        <span class="w-5 h-5 rounded-full bg-nyakola-mint text-nyakola-forest font-bold text-[10px] flex items-center justify-center shrink-0">
                                            {{ $chap->order_index }}
                                        </span>
                                        <span class="truncate">{{ $chap->title }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-5 border-t border-nyakola-forest/10 flex items-center justify-between gap-4">
                        <span class="text-xs text-nyakola-forest/65 hc-muted">
                            Disusun oleh {{ $mod->author->name ?? 'Tim Kurikulum' }}
                        </span>
                        <a href="{{ url('/modul/' . $mod->slug) }}" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                            <span>Masuk Modul</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                            </svg>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="space-y-8 pt-6">
        <div class="flex items-center justify-between gap-4 border-b border-nyakola-forest/10 pb-4">
            <div class="space-y-2">
                <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Peta Jalan Rumpun STEM Lainnya</h2>
                <p class="text-sm text-nyakola-forest/75 hc-muted">
                    Kamu dapat meninjau rancangan silabus setiap modul mendatang dan memberikan dukungan prioritas pengembangan.
                </p>
            </div>
            <div class="hidden sm:block w-48 opacity-85 shrink-0">
                <x-nyakola-art name="sulur-flora" alt="Ornamen Sulur Flora" class="w-full h-auto" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
            @foreach($roadmapModules as $rm)
                <article
                    data-aos="fade-up"
                    data-aos-delay="{{ ($loop->index % 3) * 80 }}"
                    x-show="matches(@js($rm->title . ' ' . $rm->summary), @js($rm->category))"
                    class="nyakola-surface-mint nyakola-card-lift rounded-[2rem] p-7 flex flex-col justify-between space-y-6"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">{{ $rm->code }}</span>
                            <span class="px-3 py-1 rounded-full bg-nyakola-paper text-nyakola-forest/75 text-[11px] font-bold border border-nyakola-forest/10">
                                Dalam Pengembangan
                            </span>
                        </div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-nyakola-forest/60 hc-muted">{{ $rm->category }}</p>
                        <h3 class="font-display font-bold text-xl text-nyakola-forest leading-snug hc-ink">{{ $rm->title }}</h3>
                        <p class="text-xs sm:text-sm text-nyakola-forest/75 leading-relaxed hc-muted">{{ $rm->summary }}</p>
                    </div>

                    <div class="pt-4 border-t border-nyakola-forest/10 space-y-2.5">
                        <button
                            type="button"
                            @click="previewModule = @js([
                                'code' => $rm->code,
                                'title' => $rm->title,
                                'subtitle' => $rm->subtitle,
                                'category' => $rm->category,
                                'syllabus' => $rm->simulation_config_json['syllabus_preview'] ?? [],
                                'target' => $rm->simulation_config_json['target_kompetensi'] ?? ''
                            ])"
                            class="w-full py-2.5 px-4 rounded-xl bg-nyakola-paper hover:bg-nyakola-yellow text-nyakola-forest font-bold text-xs border border-nyakola-forest/10 transition"
                        >
                            Tinjau Rancangan Silabus
                        </button>

                        <form action="{{ route('modules.vote', $rm->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-nyakola-forest/10 hover:bg-nyakola-forest hover:text-nyakola-cream text-nyakola-forest font-semibold text-xs transition hc-ink">
                                Dukung Prioritas ({{ $rm->roadmap_votes }} Dukungan)
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <div
        x-show="previewModule !== null"
        x-transition
        @keydown.window.escape="previewModule = null"
        role="dialog"
        aria-modal="true"
        class="fixed inset-0 z-[60] bg-nyakola-forest/60 backdrop-blur-sm flex items-center justify-center p-5"
        style="display: none;"
    >
        <div @click.outside="previewModule = null" class="max-w-lg w-full rounded-[2rem] nyakola-surface p-7 sm:p-9 space-y-6">
            <template x-if="previewModule">
                <div class="space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh" x-text="previewModule.code + ' • Rancangan Silabus'"></span>
                        <button type="button" @click="previewModule = null" class="text-xs font-bold text-nyakola-forest/70 hover:text-nyakola-forest">Tutup</button>
                    </div>

                    <div class="space-y-1.5">
                        <h3 class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink" x-text="previewModule.title"></h3>
                        <p class="text-xs text-nyakola-forest/70 hc-muted" x-text="previewModule.subtitle"></p>
                    </div>

                    <div class="space-y-2.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-forest hc-ink block">Struktur Rencana Pembelajaran</span>
                        <template x-for="(item, idx) in previewModule.syllabus" :key="idx">
                            <div class="p-3.5 rounded-2xl bg-nyakola-mint/60 text-xs font-medium text-nyakola-forest hc-panel" x-text="item"></div>
                        </template>
                    </div>

                    <div class="p-4 rounded-2xl bg-nyakola-forest text-nyakola-cream text-xs space-y-1">
                        <span class="font-bold text-nyakola-yellow block">Target Kompetensi</span>
                        <p class="text-nyakola-mint/90 leading-relaxed" x-text="previewModule.target"></p>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
@endsection
