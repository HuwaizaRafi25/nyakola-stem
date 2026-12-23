@extends('layouts.app')
@php $title ??= 'Studio Mentor · NYAKOLA'; @endphp

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-12" x-data="{ newModOpen: @json($errors->any()) }">
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-b border-nyakola-forest/10 pb-10">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-nyakola-cream border border-nyakola-forest/10 p-2 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="aru-teaching" alt="Aru Mendampingi Mentor" class="w-full h-full" />
            </div>
            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Ruang Pendidik & Kreator Kurikulum</span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
                    Studio Mentor · {{ $user->name }}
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
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Benar tapi ragu</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['lucky_guess'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Perlu latihan agar yakin</span>
        </div>
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-800">Salah dan ragu</span>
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
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Studio Kurikulum</span>
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Modul yang Kamu Ampu & Ajukan</h2>
                    <p class="text-xs text-nyakola-forest/60 mt-1">Modul baru disusun sebagai paket interaktif lewat Studio Modul. Butuh simulasi satu rumus sederhana?
                        <button type="button" @click="newModOpen = true" class="font-bold underline underline-offset-4">Pakai format lama</button>.</p>
                </div>

                <div class="space-y-4">
                    @forelse($myModules as $mod)
                        @php $canManageMod = $user->isAdmin() || $mod->author_id === $user->id; @endphp
                        <div class="p-5 rounded-2xl bg-nyakola-cream/75 border {{ $mod->status === 'pending_review' ? 'border-nyakola-yellow border-2' : 'border-nyakola-forest/10' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4 hc-panel">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-nyakola-fresh">{{ $mod->code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $mod->status === 'published' ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-yellow text-nyakola-forest' }}">
                                        {{ $mod->status === 'published' ? 'Terbit' : ($mod->status === 'pending_review' ? 'Menunggu Kurasi Admin' : 'Draf') }}
                                    </span>
                                    <span class="text-[11px] text-nyakola-forest/60 hc-muted">{{ $mod->placementLabel() }} · {{ $mod->isPackage() ? 'Paket interaktif' : $mod->chapters_count.' bab · format lama' }}</span>
                                </div>
                                <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">{{ $mod->title }}</h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('learn.overview', $mod->slug) }}" class="px-3.5 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition">
                                    Pratinjau Modul
                                </a>
                                @if($canManageMod)
                                    @if($mod->isPackage() || $mod->status === 'draft')
                                        <a href="{{ route('mentor.studio.show', $mod) }}" class="px-4 py-2 rounded-full nyakola-btn-secondary text-xs">Buka Studio</a>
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
                                        <a href="{{ route('mentor.studio.show', $rm) }}" class="px-3.5 py-1.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-yellow transition shrink-0">Buka Studio</a>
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
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Prioritas Pembahasan Kelas</span>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Miskonsepsi yang paling sering muncul</h2>
                        <p class="text-xs text-nyakola-forest/70 mt-1 hc-muted">Dari cek awal dan evaluasi modul Solar Cell dan BESS, diurutkan dari yang paling sering.</p>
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
            <section class="nyakola-surface-mint rounded-[2rem] p-7 space-y-5">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Moderasi Akademik</span>
                    <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Verifikasi Ilmiah Ruang Karsa</h2>
                    <p class="text-xs text-nyakola-forest/75 mt-1 hc-muted">Pelajar otomatis menerima email apresiasi saat tanggapannya diverifikasi.</p>
                </div>

                <div class="space-y-3">
                    @foreach($discussions as $disc)
                        <div class="p-4 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 space-y-2.5 hc-panel">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-nyakola-forest block hc-ink">{{ $disc->user->name ?? 'Pelajar' }}</span>
                                    <span class="text-[11px] text-nyakola-fresh">{{ $disc->module->code ?? '-' }} • {{ $disc->created_at->diffForHumans() }}</span>
                                </div>
                                <form action="{{ route('mentor.discussions.verify', $disc->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-full text-[11px] font-bold transition {{ $disc->is_mentor_verified ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-mint text-nyakola-forest hover:bg-nyakola-yellow' }}">
                                        {{ $disc->is_mentor_verified ? 'Terverifikasi' : 'Verifikasi' }}
                                    </button>
                                </form>
                            </div>
                            <p class="text-xs text-nyakola-forest/80 leading-relaxed hc-muted">{{ $disc->body }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="nyakola-surface rounded-[2rem] p-7 space-y-4">
                <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Kemajuan Pelajar Terkini</h2>
                @php
                    $recentProgress = $students->flatMap(fn ($stu) => $stu->moduleProgress->map(fn ($mp) => ['stu' => $stu, 'mp' => $mp]))
                        ->filter(fn ($r) => $r['mp']->module)
                        ->sortByDesc(fn ($r) => $r['mp']->updated_at)
                        ->take(12)->values();
                @endphp
                <div class="space-y-2.5 text-xs">
                    @forelse($recentProgress as $r)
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
                        <p class="text-nyakola-forest/70 hc-muted">Belum ada siswa yang mulai belajar.</p>
                    @endforelse
                </div>
            </section>
        </aside>
    </div>

    <div x-show="newModOpen" x-cloak x-transition @keydown.window.escape="newModOpen = false" role="dialog" aria-modal="true" class="fixed inset-0 z-[60] bg-nyakola-forest/65 flex items-center justify-center p-5 overflow-y-auto">
        <div @click.outside="newModOpen = false" class="max-w-2xl w-full rounded-[2rem] nyakola-surface p-7 sm:p-9 my-8 space-y-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Authoring Tanpa Koding</span>
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Ajukan Modul &amp; Simulasi Interaktif Baru</h2>
                </div>
                <button type="button" @click="newModOpen = false" class="text-xs font-bold text-nyakola-forest/65 hover:text-nyakola-forest">Tutup</button>
            </div>

            @if($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold space-y-1">
                    <p class="font-bold">Pengajuan belum tersimpan, periksa kolom berikut:</p>
                    @foreach($errors->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('mentor.modules.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="font-bold block mb-1">Kode Modul</label>
                        <input type="text" name="code" value="{{ old('code') }}" required maxlength="20" placeholder="EBT-07" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="font-bold block mb-1">Judul Modul (min. 6 karakter)</label>
                        <input type="text" name="title" value="{{ old('title') }}" required minlength="6" maxlength="160" placeholder="Biogas Biodigester Peternakan Desa" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold block mb-1">Kategori Rumpun STEM</label>
                        <input type="text" name="category" value="{{ old('category', 'Energi Terbarukan') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Mesin Simulasi</label>
                        <select name="engine_type" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15 font-bold">
                            <option value="interactive_diagram" {{ old('engine_type', 'interactive_diagram') === 'interactive_diagram' ? 'selected' : '' }}>Diagram Interaktif + Rumus Dinamis</option>
                            <option value="solar_pv_3d" {{ old('engine_type') === 'solar_pv_3d' ? 'selected' : '' }}>Preset 3D Fotovoltaik (Variasi Kasus)</option>
                            <option value="battery_ess_3d" {{ old('engine_type') === 'battery_ess_3d' ? 'selected' : '' }}>Preset 3D Penyimpanan Baterai</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="font-bold block mb-1">Subjudul Singkat</label>
                    <input type="text" name="subtitle" value="{{ old('subtitle') }}" required placeholder="Konsep kunci yang dibahas dalam modul ini" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                </div>

                <div>
                    <label class="font-bold block mb-1">Kasus Misteri Lapangan (min. 12 karakter)</label>
                    <textarea name="mystery_hook" rows="2" required minlength="12" placeholder="Mengapa fenomena lapangan ini bisa terjadi?" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">{{ old('mystery_hook') }}</textarea>
                </div>

                <div>
                    <label class="font-bold block mb-1">Ringkasan Modul (min. 15 karakter)</label>
                    <textarea name="summary" rows="2" required minlength="15" placeholder="Ringkasan capaian belajar bagi pelajar..." class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">{{ old('summary') }}</textarea>
                </div>

                <div class="p-4 rounded-2xl bg-nyakola-mint/55 border border-nyakola-fresh/20 space-y-3">
                    <span class="font-bold text-nyakola-forest block uppercase tracking-wider text-[11px]">Konfigurasi Rumus Simulasi Dinamis (Aman Tanpa Eval)</span>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="var1_key" value="{{ old('var1_key', 'Q') }}" placeholder="Simbol 1" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                        <input type="text" name="var1_label" value="{{ old('var1_label', 'Debit Masukan') }}" placeholder="Label 1" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="var1_unit" value="{{ old('var1_unit', 'L/s') }}" placeholder="Satuan" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="var2_key" value="{{ old('var2_key', 'H') }}" placeholder="Simbol 2" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                        <input type="text" name="var2_label" value="{{ old('var2_label', 'Tinggi Jatuhan') }}" placeholder="Label 2" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="var2_unit" value="{{ old('var2_unit', 'm') }}" placeholder="Satuan" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="output_label" value="{{ old('output_label', 'Daya Listrik') }}" placeholder="Label Output" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="output_unit" value="{{ old('output_unit', 'Watt') }}" placeholder="Satuan Output" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="output_formula" value="{{ old('output_formula', '9.81 * Q * H * 0.75') }}" placeholder="Rumus" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="mission_title" value="{{ old('mission_title', 'Misi Energi Dusun Mandiri') }}" placeholder="Judul Misi" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="number" name="mission_target" value="{{ old('mission_target', '8000') }}" placeholder="Target Output Minimal" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-3">
                    <button type="button" @click="newModOpen = false" class="px-5 py-2.5 rounded-full font-bold text-nyakola-forest">Batal</button>
                    <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary">Ajukan &amp; Kelola Bab</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
