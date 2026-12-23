@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    $authUser = $user ?? auth()->user();
    $isStaff = $authUser && $authUser->isStaff();
    $isStudent = $authUser && $authUser->isStudent();
    $meta = fn ($m) => [
        'text' => mb_strtolower($m->code.' '.$m->title.' '.($m->subtitle ?? '').' '.($m->summary ?? '').' '.implode(' ', $m->topicTitles())),
        'grade' => (int) $m->grade,
        'strand' => (string) $m->strand,
    ];
    $roman = ['I', 'II', 'III', 'IV', 'V'];
    $roadmapByGrade = $roadmapModules->groupBy(fn ($m) => (int) $m->grade);
@endphp
<div
    x-data="{
        grade: {{ $initialGrade }},
        strand: @js($initialStrand),
        q: '',
        published: @js($publishedModules->map($meta)->values()),
        roadmap: @js($roadmapModules->map(fn ($m) => ['text' => mb_strtolower($m->code.' '.$m->title), 'grade' => (int) $m->grade, 'strand' => (string) $m->strand])->values()),
        ok(m) {
            const q = this.q.trim().toLowerCase();
            return (!this.grade || m.grade === this.grade) && (!this.strand || m.strand === this.strand) && (q === '' || m.text.includes(q));
        },
        get publishedCount() { return this.published.filter(m => this.ok(m)).length },
        get elsewhereCount() { return this.grade ? this.published.filter(m => m.grade !== this.grade && (!this.strand || m.strand === this.strand)).length : 0 },
        get roadmapCount() { return this.roadmap.filter(m => this.ok(m)).length },
        reset() { this.grade = 0; this.strand = ''; this.q = ''; },
        sync() {
            const u = new URL(location.href);
            this.grade ? u.searchParams.set('kelas', this.grade) : u.searchParams.delete('kelas');
            this.strand ? u.searchParams.set('rumpun', this.strand) : u.searchParams.delete('rumpun');
            history.replaceState(null, '', u);
        }
    }"
    x-init="$watch('grade', () => sync()); $watch('strand', () => sync())"
    class="max-w-7xl mx-auto px-5 sm:px-8 py-10 lg:py-14 space-y-10"
>
    <header class="space-y-3 max-w-3xl">
        @if($isStaff)
            <span class="inline-block px-3 py-1 rounded-full bg-nyakola-forest text-nyakola-yellow text-[11px] font-bold">Pratinjau sebagai {{ $authUser->isAdmin() ? 'admin' : 'mentor' }}</span>
        @endif
        <h1 class="font-display font-extrabold text-3xl sm:text-5xl text-nyakola-forest leading-tight hc-ink">Modul STEM SMA, disusun per kelas</h1>
        <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
            Setiap modul berisi tiga topik. Tiap topik punya materi, studio 3D untuk mencoba sendiri, dan misi yang harus kamu selesaikan. Modul dianggap tuntas kalau kamu lulus ujian dengan soal acak, bukan sekadar sampai di halaman terakhir.
        </p>
    </header>

    {{-- Penyaring --}}
    <div class="flex flex-col lg:flex-row lg:items-center gap-3 sticky top-[4.5rem] z-20 py-3 -mx-2 px-2 bg-[#F7F6EC]/95 backdrop-blur">
        <div class="inline-flex p-1 rounded-full bg-nyakola-forest/5 overflow-x-auto" role="group" aria-label="Kelas">
            <button type="button" @click="grade = 0" :aria-pressed="grade === 0" class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition" :class="grade === 0 ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest'">Semua kelas</button>
            @foreach(Curriculum::GRADES as $g => $gm)
                <button type="button" @click="grade = {{ $g }}" :aria-pressed="grade === {{ $g }}" class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition" :class="grade === {{ $g }} ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest'">Kelas {{ $g }}</button>
            @endforeach
        </div>
        <div class="inline-flex p-1 rounded-full bg-nyakola-forest/5 overflow-x-auto" role="group" aria-label="Rumpun">
            <button type="button" @click="strand = ''" :aria-pressed="strand === ''" class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition" :class="strand === '' ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest'">Semua rumpun</button>
            @foreach(Curriculum::STRANDS as $key => $sm)
                <button type="button" @click="strand = '{{ $key }}'" :aria-pressed="strand === '{{ $key }}'" title="{{ $sm['hint'] }}" class="px-4 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition" :class="strand === '{{ $key }}' ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest'">{{ $sm['label'] }}</button>
            @endforeach
        </div>
        <label class="relative flex-1 min-w-[14rem]">
            <span class="sr-only">Cari modul</span>
            <svg class="w-4 h-4 text-nyakola-forest/50 absolute left-4 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
            <input type="search" x-model="q" placeholder="Cari topik, mis. vektor, gaya, peluang…" class="w-full pl-11 pr-4 py-2.5 rounded-full bg-white border border-nyakola-forest/15 text-sm text-nyakola-forest focus:outline-none focus:border-nyakola-fresh hc-panel">
        </label>
    </div>

    {{-- Ajuan mentor (staf saja) --}}
    @if($isStaff && $pendingModules->isNotEmpty())
        <section class="space-y-4" aria-labelledby="pending-title">
            <h2 id="pending-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">{{ $authUser->isAdmin() ? 'Menunggu kurasi' : 'Modul ajuanmu' }} <span class="text-sm font-semibold text-nyakola-forest/60">· {{ $pendingModules->count() }}</span></h2>
            <div class="grid md:grid-cols-2 gap-4">
                @foreach($pendingModules as $pmod)
                    <article class="rounded-3xl bg-white border-2 border-nyakola-yellow/60 p-5 flex flex-col gap-3">
                        <div class="flex items-center justify-between gap-2 text-xs font-bold">
                            <span class="text-nyakola-fresh">{{ $pmod->code }} · {{ $pmod->placementLabel() }}</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-nyakola-yellow/35 text-nyakola-forest">{{ $pmod->status === 'pending_review' ? 'Menunggu kurasi' : 'Draf' }}</span>
                        </div>
                        <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">{{ $pmod->title }}</h3>
                        <p class="text-xs text-nyakola-forest/65">Oleh {{ $pmod->author->name ?? 'Mentor' }}</p>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <a href="{{ route('learn.overview', $pmod->slug) }}" class="px-4 py-2 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">Pratinjau</a>
                            @if($authUser->isAdmin() || $pmod->author_id === $authUser->id)
                                <a href="{{ route('mentor.modules.manage', $pmod->id) }}" class="px-4 py-2 rounded-full nyakola-btn-primary text-xs">Kelola</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Modul siap --}}
    <section class="space-y-5" aria-labelledby="ready-title">
        <div class="flex items-baseline justify-between gap-4">
            <h2 id="ready-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Siap dipelajari</h2>
            <span class="text-xs font-semibold text-nyakola-forest/60" x-text="publishedCount + ' modul'"></span>
        </div>

        <div x-show="publishedCount === 0" x-cloak class="rounded-3xl bg-white border border-nyakola-forest/10 p-8 text-center space-y-3">
            <p class="font-display font-bold text-lg text-nyakola-forest">Belum ada modul siap untuk pilihan ini.</p>
            <p class="text-sm text-nyakola-forest/65" x-show="roadmapCount > 0">Modulnya sedang disusun, lihat daftarnya di bawah.</p>
            <button type="button" @click="reset()" class="px-5 py-2.5 rounded-full nyakola-btn-primary text-xs">Tampilkan semua modul</button>
        </div>

        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($publishedModules as $i => $mod)
                @php
                    $p = $progressMap[$mod->id] ?? null;
                    $stage = $p?->stage();
                    $topics = $mod->topicTitles();
                @endphp
                <article x-show="ok(published[{{ $i }}])" class="rounded-[1.75rem] bg-white border border-nyakola-forest/10 hover:border-nyakola-forest/30 transition p-6 flex flex-col gap-4 hc-panel">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold text-nyakola-fresh">{{ $mod->code }} · {{ $mod->placementLabel() }}</span>
                        @if($stage)
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ in_array($stage, ['tuntas', 'kokoh']) ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint text-nyakola-forest' }}">{{ Curriculum::stageMeta($stage)['label'] }}</span>
                        @endif
                    </div>
                    <div class="space-y-1.5">
                        <h3 class="font-display font-extrabold text-xl text-nyakola-forest leading-snug hc-ink">
                            <a href="{{ route('learn.overview', $mod->slug) }}" class="hover:underline underline-offset-4">{{ $mod->title }}</a>
                        </h3>
                        <p class="text-sm text-nyakola-forest/70 leading-relaxed line-clamp-3 hc-muted">{{ $mod->mystery_hook ?: $mod->summary }}</p>
                    </div>
                    @if(count($topics))
                        <ol class="space-y-1.5 text-xs text-nyakola-forest/80">
                            @foreach(array_slice($topics, 0, 3) as $k => $t)
                                <li class="flex gap-2"><span class="font-bold text-nyakola-fresh w-5 shrink-0">{{ $roman[$k] ?? $k + 1 }}</span><span class="line-clamp-1">{{ $t }}</span></li>
                            @endforeach
                        </ol>
                    @endif
                    <div class="mt-auto pt-4 border-t border-nyakola-forest/10 flex items-center justify-between gap-3">
                        <span class="text-[11px] text-nyakola-forest/60">
                            {{ $mod->isPackage() ? 'Studio 3D · 3 misi' : 'Simulasi interaktif' }}@if($mod->estimated_minutes) · ±{{ $mod->estimated_minutes }} menit @endif
                        </span>
                        <a href="{{ route('learn.overview', $mod->slug) }}" class="shrink-0 inline-flex items-center gap-1.5 px-4 py-2 rounded-full {{ $stage ? 'nyakola-btn-primary' : 'nyakola-btn-secondary' }} text-xs">
                            {{ $isStaff ? 'Pratinjau' : ($stage ? 'Lanjutkan' : 'Lihat modul') }} <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <div x-show="elsewhereCount > 0" x-cloak class="-mt-4 rounded-2xl bg-nyakola-mint/60 border border-nyakola-fresh/20 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-sm text-nyakola-forest">
        <span>Ada <strong x-text="elsewhereCount"></strong> modul siap di kelas lain. Materi kelas sebelumnya sering menjadi fondasi yang dibutuhkan.</span>
        <button type="button" @click="grade = 0" class="shrink-0 px-4 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold">Tampilkan semua kelas</button>
    </div>

    {{-- Sedang disusun --}}
    <section class="space-y-5" aria-labelledby="roadmap-title" x-show="roadmapCount > 0">
        <div class="space-y-1">
            <h2 id="roadmap-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Sedang disusun</h2>
            <p class="text-sm text-nyakola-forest/65 hc-muted">Peta lengkap modul NYAKOLA. {{ $isStaff ? 'Angka di samping judul adalah jumlah siswa yang meminta modul itu diprioritaskan.' : 'Tandai yang paling kamu butuhkan, tim kami menyusun yang paling banyak diminta lebih dulu.' }}</p>
        </div>
        @php $offset = 0; @endphp
        @foreach($roadmapByGrade as $g => $mods)
            <div class="space-y-2" x-show="!grade || grade === {{ (int) $g }}">
                <h3 class="text-xs font-bold uppercase tracking-wider text-nyakola-forest/60">{{ $g ? 'Kelas '.$g : 'Lainnya' }}</h3>
                <ul class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
                    @foreach($mods as $rm)
                        @php $idx = $offset++; @endphp
                        <li x-show="ok(roadmap[{{ $idx }}])" class="rounded-2xl border border-dashed border-nyakola-forest/15 px-4 py-3 flex items-center justify-between gap-3">
                            <span class="min-w-0">
                                <span class="text-[11px] font-bold text-nyakola-forest/50">{{ $rm->code }} · {{ Curriculum::strandLabel($rm->strand) }}</span>
                                <span class="block text-sm font-semibold text-nyakola-forest/80 truncate" title="{{ $rm->title }}">{{ $rm->title }}</span>
                            </span>
                            @if($isStaff)
                                <span class="shrink-0 text-[11px] font-bold text-nyakola-forest/60" title="Permintaan siswa">{{ $rm->roadmap_votes }}</span>
                            @elseif($authUser)
                                <form action="{{ route('modules.vote', $rm->id) }}" method="POST" class="shrink-0">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-bold px-3 py-1.5 rounded-full bg-nyakola-forest/5 hover:bg-nyakola-forest hover:text-nyakola-yellow text-nyakola-forest transition" title="Minta modul ini diprioritaskan">Butuh{{ $rm->roadmap_votes ? ' · '.$rm->roadmap_votes : '' }}</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
</div>
@endsection
