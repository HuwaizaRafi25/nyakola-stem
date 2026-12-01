@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-12" x-data="{ newModOpen: false }">
    <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-b border-nyakola-forest/10 pb-10">
        <div class="flex items-center gap-5">
            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-3xl bg-nyakola-cream border border-nyakola-forest/10 p-2 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="aru-teaching" alt="Aru Mendampingi Mentor" class="w-full h-full" />
            </div>
            <div class="space-y-1.5">
                <span class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Ruang Pendidik & Kreator Kurikulum</span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">
                    Studio Mentor — {{ $user->name }}
                </h1>
                <p class="text-xs sm:text-sm text-nyakola-forest/75 max-w-2xl hc-muted">
                    {{ $user->institution }} • Susun modul interaktif tanpa koding, pantau miskonsepsi kelas berbasis CBM, dan verifikasi penalaran ilmiah pelajar.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('mentor.export-cbm') }}" class="px-5 py-3 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Unduh Rekap CBM (.csv)
            </a>
            <a href="{{ route('forum.index') }}" class="px-5 py-3 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Jawab di Balai Karsa
            </a>
            <button type="button" @click="newModOpen = true" class="px-6 py-3 rounded-full nyakola-btn-primary text-xs sm:text-sm">
                Buat Modul Baru
            </button>
        </div>
    </header>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-5">
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh">Mastery Sejati</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['mastery'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Benar dengan keyakinan tinggi</span>
        </div>
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Paham Rentan</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['lucky_guess'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Benar namun masih ragu-ragu</span>
        </div>
        <div class="nyakola-surface rounded-3xl p-6 space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-800">Celah Pengetahuan</span>
            <p class="font-display font-extrabold text-3xl text-nyakola-forest hc-ink">{{ $quadrants['knowledge_gap'] }}</p>
            <span class="text-xs text-nyakola-forest/65 hc-muted">Salah dan sadar belum tahu</span>
        </div>
        <div class="rounded-3xl bg-nyakola-forest text-nyakola-cream p-6 space-y-1 shadow-md">
            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-yellow">Miskonsepsi Kritis</span>
            <p class="font-display font-extrabold text-3xl text-white">{{ $quadrants['critical_misconception'] }}</p>
            <span class="text-xs text-nyakola-mint/80">Salah tetapi sangat yakin</span>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-7 space-y-10">
            <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-6">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Studio Kurikulum</span>
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Modul yang Kamu Ampu & Ajukan</h2>
                </div>

                <div class="space-y-4">
                    @foreach($myModules as $mod)
                        <div class="p-5 rounded-2xl bg-nyakola-cream/75 border border-nyakola-forest/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hc-panel">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-nyakola-fresh">{{ $mod->code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $mod->status === 'published' ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-yellow text-nyakola-forest' }}">
                                        {{ $mod->status === 'published' ? 'Terbit' : ($mod->status === 'pending_review' ? 'Menunggu Review Admin' : $mod->status) }}
                                    </span>
                                    <span class="text-[11px] text-nyakola-forest/60 hc-muted">{{ $mod->chapters_count }} Bab • {{ $mod->diagnostic_questions_count }} Soal</span>
                                </div>
                                <h3 class="font-display font-bold text-base text-nyakola-forest hc-ink">{{ $mod->title }}</h3>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('learn.simulation', $mod->slug) }}" class="px-3.5 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition">
                                    Pratinjau Lab
                                </a>
                                <a href="{{ route('mentor.modules.manage', $mod->id) }}" class="px-4 py-2 rounded-full nyakola-btn-secondary text-xs">
                                    Kelola Bab & Soal
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="nyakola-surface rounded-[2rem] p-7 sm:p-8 space-y-5">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Prioritas Pembahasan Kelas</span>
                        <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Peta Panas Miskonsepsi (Heatmap)</h2>
                        <p class="text-xs text-nyakola-forest/70 mt-1 hc-muted">Diurutkan otomatis dari hasil diagnostik CBM seluruh pelajar.</p>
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
                <div class="space-y-2.5 text-xs">
                    @foreach($students as $stu)
                        @foreach($stu->moduleProgress as $mp)
                            <div class="p-3.5 rounded-2xl bg-nyakola-cream/70 flex items-center justify-between gap-3 hc-panel">
                                <div>
                                    <span class="font-bold text-nyakola-forest block hc-ink">{{ $stu->name }}</span>
                                    <span class="text-[11px] text-nyakola-forest/65 hc-muted">{{ $mp->module->code ?? '' }} • Indeks CBM {{ $mp->cbm_mastery_index }}%</span>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $mp->mission_completed ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-amber-100 text-amber-900' }}">
                                    {{ $mp->mission_completed ? 'Misi Tuntas' : 'Berjalan' }}
                                </span>
                            </div>
                        @endforeach
                    @endforeach
                </div>
            </section>
        </aside>
    </div>

    <div x-show="newModOpen" x-transition @keydown.window.escape="newModOpen = false" role="dialog" aria-modal="true" class="fixed inset-0 z-[60] bg-nyakola-forest/60 backdrop-blur-sm flex items-center justify-center p-5 overflow-y-auto" style="display: none;">
        <div @click.outside="newModOpen = false" class="max-w-2xl w-full rounded-[2rem] nyakola-surface p-7 sm:p-9 my-8 space-y-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Authoring Tanpa Koding</span>
                    <h2 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Ajukan Modul & Simulasi Interaktif Baru</h2>
                </div>
                <button type="button" @click="newModOpen = false" class="text-xs font-bold text-nyakola-forest/65">Tutup</button>
            </div>

            <form action="{{ route('mentor.modules.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="font-bold block mb-1">Kode Modul</label>
                        <input type="text" name="code" required placeholder="EBT-07" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="font-bold block mb-1">Judul Modul</label>
                        <input type="text" name="title" required placeholder="Biogas Biodigester Peternakan Desa" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold block mb-1">Kategori Rumpun STEM</label>
                        <input type="text" name="category" value="Energi Terbarukan" required class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Mesin Simulasi</label>
                        <select name="engine_type" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15 font-bold">
                            <option value="interactive_diagram">Diagram Interaktif + Rumus Dinamis</option>
                            <option value="solar_pv_3d">Preset 3D Fotovoltaik (Variasi Kasus)</option>
                            <option value="battery_ess_3d">Preset 3D Penyimpanan Baterai</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="font-bold block mb-1">Subjudul Singkat</label>
                    <input type="text" name="subtitle" required placeholder="Konsep kunci yang dibahas dalam modul ini" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15">
                </div>

                <div>
                    <label class="font-bold block mb-1">Kasus Misteri Lapangan (Crack The Egg)</label>
                    <textarea name="mystery_hook" rows="2" required placeholder="Mengapa fenomena lapangan ini bisa terjadi?" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15"></textarea>
                </div>

                <div>
                    <label class="font-bold block mb-1">Ringkasan Modul</label>
                    <textarea name="summary" rows="2" required placeholder="Ringkasan capaian belajar bagi pelajar..." class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15"></textarea>
                </div>

                <div class="p-4 rounded-2xl bg-nyakola-mint/55 border border-nyakola-fresh/20 space-y-3">
                    <span class="font-bold text-nyakola-forest block uppercase tracking-wider text-[11px]">Konfigurasi Rumus Simulasi Dinamis (Aman Tanpa Eval)</span>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="var1_key" value="Q" placeholder="Simbol 1" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                        <input type="text" name="var1_label" value="Debit Masukan" placeholder="Label 1" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="var1_unit" value="L/s" placeholder="Satuan" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="var2_key" value="H" placeholder="Simbol 2" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                        <input type="text" name="var2_label" value="Tinggi Jatuhan" placeholder="Label 2" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="var2_unit" value="m" placeholder="Satuan" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <input type="text" name="output_label" value="Daya Listrik" placeholder="Label Output" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="output_unit" value="Watt" placeholder="Satuan Output" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="output_formula" value="9.81 * Q * H * 0.75" placeholder="Rumus" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="mission_title" value="Misi Energi Dusun Mandiri" placeholder="Judul Misi" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="number" name="mission_target" value="8000" placeholder="Target Output Minimal" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                </div>

                <div class="pt-2 flex justify-end gap-3">
                    <button type="button" @click="newModOpen = false" class="px-5 py-2.5 rounded-full font-bold text-nyakola-forest">Batal</button>
                    <button type="submit" class="px-7 py-3 rounded-full nyakola-btn-primary">Ajukan & Kelola Bab</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
