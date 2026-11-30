@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-12 lg:py-16 space-y-10">
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-5 border-b border-nyakola-forest/10 pb-8">
        <div class="space-y-1.5">
            <div class="flex items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted">
                <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard', ['tab' => 'modul']) : route('mentor.dashboard') }}" class="hover:text-nyakola-forest">
                    {{ auth()->user()->isAdmin() ? 'Panel Admin' : 'Studio Mentor' }}
                </a>
                <span>/</span>
                <span class="text-nyakola-fresh font-bold">Kelola {{ $module->code }}</span>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">{{ $module->title }}</h1>
            <p class="text-xs text-nyakola-forest/70 hc-muted">Status: <strong class="uppercase text-nyakola-fresh">{{ $module->status }}</strong> • Mesin: {{ $module->engine_type }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('learn.overview', $module->slug) }}" class="px-4 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Lihat Pengantar Modul
            </a>
            <a href="{{ route('learn.simulation', $module->slug) }}" class="px-5 py-2.5 rounded-full nyakola-btn-primary text-xs">
                Uji Simulasi
            </a>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <section class="lg:col-span-6 space-y-6">
            <div class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Daftar Bab Materi ({{ $module->chapters->count() }})</h2>
                <div class="space-y-3">
                    @foreach($module->chapters as $chap)
                        <div class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 flex items-start justify-between gap-3 hc-panel">
                            <div class="space-y-0.5">
                                <span class="text-[11px] font-bold text-nyakola-fresh">{{ $chap->badge_label }} • {{ $chap->reading_minutes }} mnt</span>
                                <h3 class="font-bold text-sm text-nyakola-forest hc-ink">{{ $chap->title }}</h3>
                            </div>
                            <form action="{{ route('mentor.chapters.delete', $chap->id) }}" method="POST" onsubmit="return confirm('Hapus bab materi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-[11px] font-bold transition">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tambah Bab Materi Baru</h3>
                <form action="{{ route('mentor.chapters.store', $module->id) }}" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="font-bold block mb-1">Label Bab</label>
                            <input type="text" name="badge_label" required placeholder="Bab 02 • Prinsip Kerja" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        </div>
                        <div>
                            <label class="font-bold block mb-1">Durasi (Menit)</label>
                            <input type="number" name="reading_minutes" value="4" min="1" max="30" required class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        </div>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Judul Bab</label>
                        <input type="text" name="title" required placeholder="Judul bab yang jelas dan runtut..." class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Isi Narasi Materi</label>
                        <textarea name="body_narrative" rows="4" required placeholder="Tulis penjelasan terstruktur (pisahkan paragraf dengan enter dua kali)..." class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15"></textarea>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Analogi Lokal Nusantara (Opsional)</label>
                        <textarea name="local_analogy" rows="2" placeholder="Perumpamaan kontekstual kehidupan masyarakat Indonesia..." class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15"></textarea>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Intisari Bab (Key Takeaway)</label>
                        <input type="text" name="key_takeaway" placeholder="Satu kalimat kesimpulan terpenting bab ini" class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <button type="submit" class="w-full py-3 rounded-full nyakola-btn-secondary text-xs">Simpan Bab ke Modul</button>
                </form>
            </div>
        </section>

        <section class="lg:col-span-6 space-y-6">
            <div class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Bank Soal Diagnostik CBM ({{ $module->diagnosticQuestions->count() }})</h2>
                <div class="space-y-3">
                    @forelse($module->diagnosticQuestions as $q)
                        <div class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 flex items-start justify-between gap-3 hc-panel">
                            <div class="space-y-1">
                                <span class="text-[11px] font-bold text-nyakola-fresh">Soal {{ $q->order_index }} • Kunci: {{ $q->correct_option }}</span>
                                <p class="text-xs font-semibold text-nyakola-forest leading-relaxed hc-ink">{{ $q->question_text }}</p>
                            </div>
                            <form action="{{ route('mentor.questions.delete', $q->id) }}" method="POST" onsubmit="return confirm('Hapus soal ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 text-rose-800 hover:bg-rose-600 hover:text-white text-[11px] font-bold transition shrink-0">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-nyakola-forest/70 hc-muted">Belum ada soal diagnostik pada modul ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tambah Soal Diagnostik & Tag Miskonsepsi</h3>
                <form action="{{ route('mentor.questions.store', $module->id) }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="font-bold block mb-1">Pertanyaan Kasus</label>
                        <textarea name="question_text" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <input type="text" name="option_a" required placeholder="Pilihan A" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="option_b" required placeholder="Pilihan B" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="option_c" required placeholder="Pilihan C" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                        <input type="text" name="option_d" required placeholder="Pilihan D" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div class="grid grid-cols-3 gap-2.5">
                        <select name="correct_option" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-bold">
                            <option value="A">Kunci A</option>
                            <option value="B">Kunci B</option>
                            <option value="C">Kunci C</option>
                            <option value="D">Kunci D</option>
                        </select>
                        <input type="text" name="misconception_tag" required placeholder="KODE_TAG" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15 font-mono">
                        <input type="text" name="misconception_title" required placeholder="Label Miskonsepsi" class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Penjelasan Ilmiah Pembahasan</label>
                        <textarea name="scientific_explanation" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15"></textarea>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-full nyakola-btn-primary text-xs">Simpan Soal Diagnostik</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
