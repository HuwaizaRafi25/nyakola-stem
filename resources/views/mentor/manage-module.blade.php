@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-5 sm:px-8 py-10 lg:py-16 space-y-8">
    @php
        $backRoute = auth()->user()->isAdmin() ? route('admin.dashboard', ['tab' => 'modul']) : route('mentor.dashboard');
        $backText = auth()->user()->isAdmin() ? 'Kembali ke semua modul' : 'Kembali ke ruang mentor';
    @endphp
    <div>
        <a href="{{ $backRoute }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← {{ $backText }}</span>
        </a>
    </div>

    <header class="flex flex-col md:flex-row md:items-center justify-between gap-5 border-b border-nyakola-forest/10 pb-8">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-nyakola-mint/75 border border-nyakola-fresh/15 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
                <x-nyakola-art name="aru-digital" alt="Aru menyusun modul" class="w-full h-full" />
            </div>
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted">
                    <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard', ['tab' => 'modul']) : route('mentor.dashboard') }}" class="hover:text-nyakola-forest">
                        {{ auth()->user()->isAdmin() ? 'Panel admin' : 'Ruang mentor' }}
                    </a>
                    <span>/</span>
                    <span class="text-nyakola-fresh font-bold">Kelola {{ $module->code }}</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">{{ $module->title }}</h1>
                <p class="text-xs text-nyakola-forest/70 hc-muted">Status: <strong class="uppercase text-nyakola-fresh">{{ $module->status }}</strong> • Mesin: {{ $module->engine_type }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('learn.overview', $module->slug) }}" class="px-4 py-2.5 rounded-full nyakola-surface text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink">
                Lihat ringkasan modul
            </a>
            <a href="{{ route('learn.simulation', $module->slug) }}" class="px-5 py-2.5 rounded-full nyakola-btn-primary text-xs">
                Coba studio
            </a>
        </div>
    </header>

    @if($errors->any())
        <div class="rounded-2xl bg-[#FCE6E2] border border-nyakola-coral/40 px-5 py-4 text-xs font-semibold text-nyakola-forest space-y-1">
            @foreach($errors->all() as $err)
                <p>{{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <section class="lg:col-span-6 space-y-6">
            <div class="nyakola-surface rounded-[2rem] p-7 space-y-5">
                <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Daftar bab materi ({{ $module->chapters->count() }})</h2>
                <div class="space-y-3">
                    @foreach($module->chapters as $chap)
                        <div x-data="{ editing: false }" class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 space-y-3 hc-panel">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-0.5">
                                    <span class="text-[11px] font-bold text-nyakola-fresh">{{ $chap->badge_label }} • {{ $chap->reading_minutes }} mnt</span>
                                    <h3 class="font-bold text-sm text-nyakola-forest hc-ink">{{ $chap->title }}</h3>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="editing = !editing" class="px-3 py-1 rounded-lg bg-nyakola-mint text-nyakola-forest hover:bg-nyakola-yellow text-[11px] font-bold transition">
                                        <span x-text="editing ? 'Batal' : 'Ubah'"></span>
                                    </button>
                                    <form action="{{ route('mentor.chapters.delete', $chap->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus bab ini?', 'Bab materi ini akan dihapus secara permanen dari modul.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-[11px] font-bold transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="editing" x-transition action="{{ route('mentor.chapters.update', $chap->id) }}" method="POST" class="space-y-2.5 pt-3 border-t border-nyakola-forest/10 text-xs" style="display: none;">
                                @csrf
                                @method('PATCH')
                                <div class="grid grid-cols-3 gap-2">
                                    <input type="text" name="badge_label" value="{{ $chap->badge_label }}" required class="col-span-2 px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                                    <input type="number" name="reading_minutes" value="{{ $chap->reading_minutes }}" min="1" max="30" required class="px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                                </div>
                                <input type="text" name="title" value="{{ $chap->title }}" required class="w-full px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                                <textarea name="body_narrative" rows="3" required class="w-full px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">{{ $chap->body_narrative }}</textarea>
                                <input type="text" name="local_analogy" value="{{ $chap->local_analogy }}" placeholder="Analogi lokal (opsional)" class="w-full px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                                <input type="text" name="key_takeaway" value="{{ $chap->key_takeaway }}" placeholder="Intisari bab" class="w-full px-3 py-2 rounded-xl bg-nyakola-paper border border-nyakola-forest/15">
                                <button type="submit" class="px-4 py-2 rounded-full nyakola-btn-primary text-[11px]">Simpan perubahan bab</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tambah bab baru</h3>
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
                        <label class="font-bold block mb-1">Isi materi</label>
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
                <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Soal Cek awal dan Evaluasi ({{ $module->diagnosticQuestions->count() }})</h2>
                <div class="space-y-3">
                    @forelse($module->diagnosticQuestions as $q)
                        @php
                            $qOptions = collect(is_array($q->options_json) ? $q->options_json : [])->keyBy('key');
                            $firstWrong = collect(is_array($q->options_json) ? $q->options_json : [])->first(fn ($o) => ! empty($o['misconception_tag']));
                            $qTag = $firstWrong['misconception_tag'] ?? 'CONCEPT_REVIEW';
                            $qMisTitle = $firstWrong['misconception_title'] ?? '';
                        @endphp
                        <div x-data="{ editQ: false }" class="p-4 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 space-y-3 hc-panel">
                            <div class="flex items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <span class="text-[11px] font-bold text-nyakola-fresh">Soal {{ $loop->iteration }} • {{ ['pre' => 'Cek awal', 'post' => 'Evaluasi'][$q->phase] ?? 'Cek awal dan Evaluasi' }} • Kunci: {{ $q->correct_option }} @if(! empty($firstWrong['misconception_tag'])) • Tag: {{ $qTag }} @endif</span>
                                    <p class="text-xs font-semibold text-nyakola-forest leading-relaxed hc-ink">{{ $q->question_text }}</p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button type="button" @click="editQ = !editQ"
                                            class="px-2.5 py-1 rounded-lg bg-nyakola-mint text-nyakola-forest hover:bg-nyakola-forest hover:text-white text-[11px] font-bold transition">
                                        <span x-text="editQ ? 'Batal' : 'Ubah'"></span>
                                    </button>
                                    <form action="{{ route('mentor.questions.delete', $q->id) }}" method="POST" @submit.prevent="openConfirm($event, 'Hapus soal ini?', 'Soal CBM beserta riwayat opsi miskonsepsinya akan dihapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#FCE6E2] text-nyakola-forest hover:bg-nyakola-coral hover:text-white text-[11px] font-bold transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <form x-show="editQ" x-cloak action="{{ route('mentor.questions.update', $q->id) }}" method="POST" class="pt-3 border-t border-nyakola-forest/10 space-y-2.5 text-xs">
                                @csrf
                                @method('PATCH')
                                <textarea name="question_text" rows="2" required class="w-full px-3 py-2 rounded-xl bg-white border border-nyakola-forest/15 hc-panel">{{ $q->question_text }}</textarea>
                                <div class="space-y-2">
                                    @foreach(['A', 'B', 'C', 'D'] as $optKey)
                                        @php
                                            $optItem = $qOptions[$optKey] ?? [];
                                            $lowerKey = strtolower($optKey);
                                        @endphp
                                        <div class="p-2.5 rounded-xl bg-white/80 border border-nyakola-forest/10 space-y-1.5 hc-panel">
                                            <input type="text" name="option_{{ $lowerKey }}" value="{{ $optItem['text'] ?? '' }}" required placeholder="Pilihan {{ $optKey }}" class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-nyakola-forest/15 hc-panel">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                                <input type="text" name="option_tags[{{ $optKey }}]" value="{{ $optItem['misconception_tag'] ?? '' }}" placeholder="Tag miskonsepsi opsi {{ $optKey }} (kosong jika kunci)" class="px-2.5 py-1 rounded-lg bg-nyakola-cream/50 border border-nyakola-forest/10 font-mono text-[11px] hc-panel">
                                                <input type="text" name="option_titles[{{ $optKey }}]" value="{{ $optItem['misconception_title'] ?? '' }}" placeholder="Label miskonsepsi opsi {{ $optKey }}" class="px-2.5 py-1 rounded-lg bg-nyakola-cream/50 border border-nyakola-forest/10 text-[11px] hc-panel">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <select name="correct_option" class="px-3 py-1.5 rounded-lg bg-white border border-nyakola-forest/15 font-bold hc-panel">
                                        @foreach(['A', 'B', 'C', 'D'] as $opt)
                                            <option value="{{ $opt }}" {{ $q->correct_option === $opt ? 'selected' : '' }}>Kunci: {{ $opt }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="misconception_tag" value="{{ $qTag }}" placeholder="Tag default" class="px-3 py-1.5 rounded-lg bg-white border border-nyakola-forest/15 font-mono hc-panel">
                                    <input type="text" name="misconception_title" value="{{ $qMisTitle }}" placeholder="Label default" class="px-3 py-1.5 rounded-lg bg-white border border-nyakola-forest/15 hc-panel">
                                </div>
                                <textarea name="scientific_explanation" rows="2" required placeholder="Pembahasan ilmiah" class="w-full px-3 py-1.5 rounded-lg bg-white border border-nyakola-forest/15 hc-panel">{{ $q->scientific_explanation }}</textarea>
                                <div class="flex gap-2 justify-end">
                                    <button type="button" @click="editQ = false" class="px-3 py-1 rounded-lg bg-white border border-nyakola-forest/15 font-semibold hc-panel">Batal</button>
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-nyakola-forest text-nyakola-yellow font-bold">Simpan soal</button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-nyakola-forest/70 hc-muted">Belum ada soal diagnostik pada modul ini.</p>
                    @endforelse
                </div>
            </div>

            <div class="nyakola-surface-mint rounded-[2rem] p-7 space-y-4">
                <h3 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Tambah soal cek awal/Evaluasi</h3>
                <form action="{{ route('mentor.questions.store', $module->id) }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="font-bold block mb-1">Pertanyaan</label>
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
                        <label class="font-bold block mb-1">Pembahasan</label>
                        <textarea name="scientific_explanation" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl bg-nyakola-paper border border-nyakola-forest/15"></textarea>
                    </div>
                    <button type="submit" class="w-full py-3 rounded-full nyakola-btn-primary text-xs">Simpan soal</button>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection
