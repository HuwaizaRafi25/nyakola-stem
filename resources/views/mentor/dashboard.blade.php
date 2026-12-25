@extends('layouts.app')
@php
    $title ??= 'Ruang mentor · NYAKOLA';
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-12">
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-b border-nyakola-forest/10 pb-10">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-nyakola-cream border border-nyakola-forest/10 p-2 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="aru-teaching" alt="Aru Mendampingi Mentor" class="w-full h-full" />
            </div>
            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Ruang mentor</span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
                    Halo, {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 max-w-2xl hc-muted">
                    {{ $user->institution }} • Susun modul, lihat bagian mana yang paling sering membuat siswa keliru, dan bantu mereka di Balai Karsa.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('mentor.export-cbm') }}" class="px-5 py-3 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Unduh rekap jawaban (.csv)
            </a>
            <a href="{{ route('forum.index') }}" class="px-5 py-3 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Jawab di Balai Karsa
            </a>
            <a href="{{ route('mentor.studio.create') }}" class="px-6 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                Susun modul baru
            </a>
        </div>
    </header>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">Benar dan yakin</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['mastery'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Jawaban benar dengan "Sangat yakin"</span>
        </div>
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-forest">Benar tapi ragu</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['lucky_guess'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Perlu latihan agar yakin</span>
        </div>
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-sky">Salah dan ragu</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['knowledge_gap'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Sadar belum tahu, wajar dipelajari</span>
        </div>
        <div class="rounded-3xl bg-nyakola-forest text-nyakola-cream p-6 space-y-1 shadow-md">
            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-yellow">Yakin tapi keliru</span>
            <p class="font-display font-extrabold text-3xl text-white">{{ $quadrants['critical_misconception'] }}</p>
            <span class="text-xs text-nyakola-mint/80">Prioritas dibahas: salah dengan "Sangat yakin"</span>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-7 space-y-10">
            <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Studio Modul</span>
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Modul yang kamu susun</h2>
                    <p class="text-xs text-nyakola-forest/60 mt-1">Modul baru disusun sebagai paket interaktif lewat Studio Modul, lalu diajukan ke admin untuk diterbitkan.</p>
                </div>

                <div class="space-y-4">
                    @forelse($myModules as $mod)
                        @php $canManageMod = ! $mod->isArchived() && ($user->isAdmin() || $mod->author_id === $user->id); @endphp
                        <div class="p-5 rounded-2xl bg-nyakola-cream/75 border {{ $mod->status === 'pending_review' ? 'border-nyakola-yellow border-2' : 'border-nyakola-forest/10' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4 hc-panel">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-nyakola-fresh">{{ $mod->curriculumCode() }}</span>
                                    @if($mod->isRevision())<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-nyakola-forest text-nyakola-cream hc-panel">Revisi</span>@endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $mod->status === 'published' ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-yellow text-nyakola-forest' }}">
                                        {{ $mod->isArchived() ? 'Arsip' : ($mod->status === 'published' ? 'Terbit' : ($mod->status === 'pending_review' ? 'Menunggu kurasi admin' : 'Draf')) }}
                                    </span>
                                    <span class="text-[11px] text-nyakola-forest/60 hc-muted">{{ $mod->placementLabel() }} · {{ $mod->isPackage() ? 'Paket interaktif' : $mod->chapters_count.' bab · format lama' }}</span>
                                </div>
                                <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">{{ $mod->title }}</h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('learn.overview', $mod->slug) }}" class="px-3.5 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition">
                                    Pratinjau
                                </a>
                                @if($canManageMod)
                                    @if($mod->isPackage() || $mod->status === 'draft' || $mod->editBlock($user))
                                        <a href="{{ route('mentor.studio.show', $mod) }}" class="px-4 py-2 rounded-full nyakola-btn-secondary text-xs">Buka di Studio</a>
                                    @else
                                        <a href="{{ route('mentor.modules.manage', $mod->id) }}" class="px-4 py-2 rounded-full nyakola-btn-secondary text-xs">Kelola bab &amp; soal</a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada modul. Pilih "Susun modul baru" untuk mengambil satu slot di peta kurikulum.</p>
                    @endforelse
                </div>

                @if(isset($roadmapModules) && $roadmapModules->isNotEmpty())
                    <div class="pt-4 border-t border-nyakola-forest/10 space-y-3" x-data="{ showRoadmap: false }">
                        <button type="button" @click="showRoadmap = !showRoadmap" class="text-xs font-bold text-nyakola-fresh hover:underline">
                            <span x-text="showRoadmap ? '▾ Sembunyikan' : '▸ Lihat'"></span> slot kurikulum yang belum disusun ({{ $roadmapModules->count() }})
                        </button>
                        <div x-show="showRoadmap" x-cloak class="space-y-2.5">
                            @foreach($roadmapModules as $rm)
                                @php $canManageRm = $user->isAdmin() || $rm->author_id === $user->id; @endphp
                                <div class="p-4 rounded-2xl bg-nyakola-mint/45 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hc-panel">
                                    <div>
                                        <span class="text-[11px] font-bold text-nyakola-fresh">{{ $rm->code }} · {{ $rm->placementLabel() }}</span>
                                        <h4 class="font-bold text-sm text-nyakola-forest hc-ink">{{ $rm->title }}</h4>
                                    </div>
                                    @if($rm->author_id === null)
                                        <a href="{{ route('mentor.studio.create', ['kode' => $rm->code]) }}" class="px-3.5 py-1.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-yellow transition shrink-0">Susun modul ini</a>
                                    @elseif($canManageRm)
                                        <a href="{{ route('mentor.studio.show', $rm) }}" class="px-3.5 py-1.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-yellow transition shrink-0">Buka di Studio</a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Prioritas pembahasan kelas</span>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Miskonsepsi yang paling sering muncul</h2>
                        <p class="text-xs text-nyakola-forest/70 mt-1 hc-muted">Dari cek awal dan evaluasi {{ $user->isAdmin() ? 'semua modul bab' : 'modul bab yang kamu susun' }}, diurutkan dari yang paling sering.</p>
                    </div>
                    <x-nyakola-art name="aru-surprised" alt="Temuan miskonsepsi kelas" class="w-11 h-11 shrink-0" />
                </div>

                <div class="space-y-3">
                    @forelse($misconceptionHeatmap as $item)
                        <div class="p-4 rounded-2xl bg-nyakola-cream/80 border-l-4 border-nyakola-forest flex items-start justify-between gap-4 hc-panel">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-nyakola-mint font-mono text-[11px] font-bold text-nyakola-forest">{{ $item['tag'] }}</span>
                                    <span class="text-xs font-semibold text-nyakola-fresh">{{ $item['module_code'] }}</span>
                                </div>
                                <p class="text-sm font-bold text-nyakola-forest hc-ink">{{ $item['title'] }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="px-3 py-1 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold block">{{ $item['total'] }} Kasus</span>
                                <span class="text-[11px] text-nyakola-forest/70 block mt-1 hc-muted">{{ $item['critical'] }} sangat yakin</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada catatan miskonsepsi di kelas.</p>
                    @endforelse
                </div>
            </section>

            <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Dari Ujian Ketuntasan dan Latihan Asah</span>
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Hasil ujian dan soal yang paling menjebak</h2>
                    <p class="text-xs text-nyakola-forest/70 mt-1 hc-muted">Soal yang sering dijawab salah dengan sangat yakin adalah bahan terbaik untuk dibahas di kelas atau di Ruang Bersama.</p>
                </div>

                @if($examByModule->isEmpty())
                    <p class="text-sm text-nyakola-forest/70 hc-muted">Belum ada siswa yang mengerjakan Ujian Ketuntasan. Data muncul di sini setelah ujian pertama dikirim.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-[11px] font-bold text-nyakola-forest/60">
                                    <th class="py-2 pr-3">Modul</th><th class="py-2 pr-3">Siswa</th><th class="py-2 pr-3">Tuntas</th><th class="py-2 pr-3">Percobaan</th><th class="py-2">Rata-rata skor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($examByModule as $row)
                                    <tr class="border-t border-nyakola-forest/10">
                                        <td class="py-2.5 pr-3 font-bold text-nyakola-forest">{{ $row['module']?->code }} <span class="font-normal text-nyakola-forest/70">{{ $row['module']?->title }}</span></td>
                                        <td class="py-2.5 pr-3">{{ $row['students'] }}</td>
                                        <td class="py-2.5 pr-3">{{ $row['passed'] }}</td>
                                        <td class="py-2.5 pr-3">{{ $row['attempts'] }}</td>
                                        <td class="py-2.5">{{ $row['avg'] }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($trickyItems->isNotEmpty())
                    <ol class="space-y-3">
                        @foreach($trickyItems as $t)
                            <li class="p-4 rounded-2xl bg-nyakola-cream/80 border-l-4 border-nyakola-coral space-y-1.5 hc-panel">
                                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                                    <span class="text-nyakola-fresh">{{ $t['item']->module?->code }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-nyakola-mint text-nyakola-forest">{{ $t['item']->typeLabel() }}</span>
                                    @if($t['item']->concept_tag)<span class="text-nyakola-forest/60">{{ $t['item']->concept_tag }}</span>@endif
                                </div>
                                <p class="text-sm text-nyakola-forest leading-relaxed line-clamp-3 hc-ink">{{ $t['item']->stem }}</p>
                                <p class="text-[11px] text-nyakola-forest/70 hc-muted">Salah {{ $t['wrong'] }} dari {{ $t['n'] }} jawaban · {{ $t['critical'] }} di antaranya sangat yakin</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <aside class="lg:col-span-5 space-y-8">
            <section class="nyakola-surface-mint rounded-[2rem] p-7 space-y-5 hc-panel">
                <div class="space-y-1">
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Perlu diperiksa mentor <span class="text-nyakola-forest/50">· {{ $threadsToCheckCount }}</span></h2>
                    <p class="text-sm text-nyakola-forest/75 hc-muted">Pertanyaan Balai Karsa yang belum dijawab atau diverifikasi mentor. Yang paling lama menunggu di atas.</p>
                </div>
                <ul class="space-y-2">
                    @forelse($threadsToCheck as $thread)
                        <li>
                            <a href="{{ route('forum.show', $thread->slug) }}" class="block p-4 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 hover:border-nyakola-fresh/40 transition hc-panel">
                                <span class="block text-xs font-bold text-nyakola-fresh hc-muted">{{ $thread->module->code ?? 'Umum' }} · {{ $thread->user->name ?? 'Pelajar' }} · {{ $thread->created_at->diffForHumans() }}</span>
                                <span class="block mt-1 font-semibold text-sm text-nyakola-forest leading-snug hc-ink">{{ $thread->title }}</span>
                                <span class="block mt-1 text-xs text-nyakola-forest/65 hc-muted">{{ $thread->replies_count > 0 ? $thread->replies_count.' jawaban, belum diverifikasi' : 'Menunggu jawaban' }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="text-sm text-nyakola-forest/70 hc-muted">Semua pertanyaan sudah diperiksa mentor.</li>
                    @endforelse
                </ul>
                @if($threadsToCheckCount > $threadsToCheck->count())
                    <a href="{{ route('forum.index', ['status' => 'perlu-diperiksa']) }}" class="inline-flex items-center min-h-11 text-sm font-bold text-nyakola-fresh hover:underline hc-ink">Lihat semua di Balai Karsa →</a>
                @endif
            </section>

            <section class="nyakola-surface rounded-[2rem] p-7 space-y-4">
                <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Kemajuan siswa terbaru</h2>
                @php
                    $recentRows = $recentProgress->filter(fn ($mp) => $mp->module && $mp->user)->map(fn ($mp) => ['stu' => $mp->user, 'mp' => $mp]);
                @endphp
                <div class="space-y-2.5 text-xs">
                    @forelse($recentRows as $r)
                        @php
                            $mp = $r['mp'];
                            $stageKey = $mp->stage();
                            $meta = \App\Support\Curriculum::stageMeta($stageKey);
                            $bits = array_filter([
                                $mp->pre_score !== null ? 'Cek awal '.(int) $mp->pre_score.'%' : null,
                                $mp->post_score !== null ? 'Evaluasi '.(int) $mp->post_score.'%' : null,
                                $mp->post_score !== null && $mp->cbm_mastery_index !== null ? 'skor keyakinan '.(int) round($mp->cbm_mastery_index) : null,
                            ]);
                        @endphp
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/70 flex items-center justify-between gap-3 hc-panel">
                            <div>
                                <span class="font-bold text-nyakola-forest block hc-ink">{{ $r['stu']->name }}</span>
                                <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $mp->module->code }} · {{ $bits ? implode(' · ', $bits) : 'baru mulai' }}</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ in_array($stageKey, ['tuntas', 'kokoh']) ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint text-nyakola-forest' }}">{{ $meta['label'] }}</span>
                        </div>
                    @empty
                        <p class="text-nyakola-forest/70 hc-muted">{{ $user->isAdmin() ? 'Belum ada siswa yang mulai belajar.' : 'Belum ada siswa yang mulai belajar di modul yang kamu susun.' }}</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
