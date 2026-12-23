@extends('layouts.focus')

@section('content')
@php
    $kindLabel = $isDrill ? 'Latihan Asah' : 'Ujian Ketuntasan';
    $exitUrl = $module->isPackage() ? route('learn.player', $module->slug) : route('learn.overview', $module->slug);
@endphp
<div
    x-data="nyakolaRunner(@js([
        'items' => $items,
        'responses' => $responses,
        'drill' => $isDrill,
        'respondUrl' => route('assess.respond', $attempt),
        'checkUrl' => url('/asesmen/'.$attempt->id.'/periksa'),
        'submitUrl' => route('assess.submit', $attempt),
        'generateUrl' => route('assess.generate', $attempt),
        'needsMore' => $needsMore && $aiAvailable,
        'startedAt' => optional($attempt->started_at)->timestamp,
    ]))"
    x-init="init()"
    @keydown.window="onKey($event)"
    class="min-h-screen flex flex-col"
>
    {{-- Bilah atas --}}
    <header class="sticky top-0 z-30 bg-nyakola-paper border-b border-nyakola-forest/10">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-16 flex items-center gap-3 sm:gap-5">
            <a href="{{ $exitUrl }}" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-2 rounded-full text-sm font-semibold hover:bg-nyakola-mint" title="Jawabanmu tersimpan otomatis. Kamu bisa melanjutkan nanti.">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
                <span class="hidden sm:inline">Simpan &amp; keluar</span>
            </a>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-bold uppercase tracking-wider text-nyakola-fresh truncate">{{ $kindLabel }}{{ $topicTitle ? ' · '.$topicTitle : '' }}</p>
                <h1 class="font-display font-bold text-base sm:text-lg leading-tight truncate">{{ $module->code }} · {{ $module->title }}</h1>
            </div>
            <p class="hidden sm:block shrink-0 text-xs text-nyakola-forest/70 tabular-nums" aria-live="off"><span x-text="saveLabel"></span> · <span x-text="elapsedLabel"></span></p>
            <button type="button" @click="openSubmit()" class="shrink-0 px-4 sm:px-5 py-2.5 rounded-full nyakola-btn-primary text-sm">
                {{ $isDrill ? 'Selesai' : 'Kirim jawaban' }}
            </button>
        </div>
    </header>

    <div id="main-content" class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 py-5 lg:py-8 grid lg:grid-cols-[17rem_1fr] gap-5 lg:gap-8 items-start">
        {{-- Panel nomor soal --}}
        <aside class="lg:sticky lg:top-24 rounded-3xl bg-nyakola-paper border border-nyakola-forest/10 p-4 sm:p-5" aria-label="Daftar nomor soal">
            <button type="button" class="lg:hidden w-full flex items-center justify-between text-sm font-bold" @click="gridOpen = !gridOpen" :aria-expanded="gridOpen">
                <span>Soal <span x-text="idx + 1"></span> dari <span x-text="items.length"></span> · <span x-text="answeredCount"></span> terjawab</span>
                <span x-text="gridOpen ? 'Tutup' : 'Daftar soal'" class="text-nyakola-fresh"></span>
            </button>
            <div :class="gridOpen ? 'block' : 'hidden lg:block'" class="mt-3 lg:mt-0">
                <p class="hidden lg:block text-sm font-bold mb-3"><span x-text="answeredCount"></span> dari <span x-text="items.length"></span> terjawab</p>
                <ol class="grid grid-cols-5 gap-2">
                    <template x-for="(it, i) in items" :key="it.id">
                        <li>
                            <button type="button" @click="go(i)"
                                class="relative w-full aspect-square rounded-xl text-sm font-bold tabular-nums border-2 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                                :class="cellClass(i)"
                                :aria-label="cellLabel(i)"
                                :aria-current="i === idx ? 'step' : null">
                                <span x-text="i + 1"></span>
                                <span x-show="resp(it.id).flagged" class="absolute -top-1 -right-1 w-3 h-3 rounded-full bg-nyakola-yellow border-2 border-nyakola-paper" aria-hidden="true"></span>
                            </button>
                        </li>
                    </template>
                    <template x-if="generating">
                        <li class="col-span-5 text-xs text-nyakola-forest/70 pt-1">Menyiapkan soal baru…</li>
                    </template>
                </ol>
                <ul class="mt-4 space-y-1.5 text-xs text-nyakola-forest/75">
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-nyakola-forest"></span> Sudah dijawab</li>
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded border-2 border-nyakola-forest/25 bg-white"></span> Belum dijawab</li>
                    <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded-full bg-nyakola-yellow"></span> Ditandai ragu-ragu</li>
                    @if($isDrill)
                        <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-nyakola-fresh"></span> Diperiksa: tepat</li>
                        <li class="flex items-center gap-2"><span class="w-3.5 h-3.5 rounded bg-nyakola-coral"></span> Diperiksa: belum tepat</li>
                    @endif
                </ul>
                <p class="hidden lg:block mt-4 pt-4 border-t border-nyakola-forest/10 text-xs text-nyakola-forest/65 leading-relaxed">
                    Pintasan: <kbd>A</kbd>–<kbd>D</kbd> memilih, <kbd>←</kbd> <kbd>→</kbd> berpindah, <kbd>R</kbd> menandai ragu-ragu.
                </p>
            </div>
        </aside>

        {{-- Soal --}}
        <main class="min-w-0">
            @if($focusTopics)
                <p class="mb-4 text-xs text-nyakola-forest/70">Fokus latihan ini diarahkan ke: {{ implode('; ', $focusTopics) }}.</p>
            @endif
            @if($isDrill && $formats && $formats['has_data'])
                <p class="mb-4 text-xs text-nyakola-forest/70">Bentuk soal latihan menyesuaikan bentuk yang paling membantumu memperbaiki pemahaman.</p>
            @endif

            <template x-if="current">
                <article class="rounded-3xl bg-nyakola-paper border border-nyakola-forest/10 p-5 sm:p-8 space-y-6" :aria-labelledby="'stem-' + current.id">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                        <span class="px-3 py-1 rounded-full bg-nyakola-forest text-nyakola-cream">Soal <span x-text="idx + 1"></span></span>
                        <span class="px-3 py-1 rounded-full bg-nyakola-mint" x-text="current.type_label"></span>
                        <template x-if="current.source === 'ai' && !current.reviewed">
                            <span class="px-3 py-1 rounded-full bg-nyakola-yellow/40" title="Soal ini dibuat AI untuk latihan dan belum ditinjau mentor. Laporkan bila ada yang janggal.">Soal baru dari AI · belum ditinjau mentor</span>
                        </template>
                    </div>

                    <p :id="'stem-' + current.id" class="text-lg sm:text-xl leading-relaxed whitespace-pre-line" x-text="current.stem"></p>

                    {{-- Pilihan ganda / benar-salah --}}
                    <template x-if="current.type === 'mcq' || current.type === 'truefalse'">
                        <div role="radiogroup" :aria-labelledby="'stem-' + current.id" class="grid gap-3" :class="current.type === 'truefalse' ? 'sm:grid-cols-2' : ''">
                            <template x-for="(opt, oi) in current.options" :key="opt.key">
                                <button type="button" role="radio" :aria-checked="resp(current.id).answer === opt.key"
                                    @click="choose(opt.key)" :disabled="locked(current.id)"
                                    class="w-full text-left flex items-start gap-3.5 p-4 rounded-2xl border-2 transition disabled:cursor-default"
                                    :class="optionClass(opt.key)">
                                    <span class="shrink-0 w-8 h-8 rounded-lg flex items-center justify-center font-bold text-sm"
                                        :class="resp(current.id).answer === opt.key ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint'"
                                        x-text="current.type === 'truefalse' ? (opt.key === 'B' ? 'B' : 'S') : letter(oi)"></span>
                                    <span class="pt-1 leading-relaxed" x-text="opt.text"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    {{-- Pilihan ganda kompleks --}}
                    <template x-if="current.type === 'multi'">
                        <div class="space-y-3">
                            <p class="text-sm font-semibold text-nyakola-fresh">Pilih semua pernyataan yang benar.</p>
                            <template x-for="(opt, oi) in current.options" :key="opt.key">
                                <label class="flex items-start gap-3.5 p-4 rounded-2xl border-2 transition cursor-pointer" :class="optionClass(opt.key)">
                                    <input type="checkbox" class="mt-1.5 w-5 h-5 accent-nyakola-forest" :checked="multiHas(opt.key)" @change="toggleMulti(opt.key)" :disabled="locked(current.id)">
                                    <span class="leading-relaxed"><b x-text="letter(oi) + '.'"></b> <span x-text="opt.text"></span></span>
                                </label>
                            </template>
                        </div>
                    </template>

                    {{-- Isian singkat --}}
                    <template x-if="current.type === 'short'">
                        <div class="space-y-2">
                            <label :for="'ans-' + current.id" class="text-sm font-semibold">Jawabanmu (angka atau kata singkat)</label>
                            <input :id="'ans-' + current.id" type="text" inputmode="text" autocomplete="off"
                                class="w-full max-w-md px-4 py-3 rounded-2xl border-2 border-nyakola-forest/20 bg-white text-lg focus:border-nyakola-forest focus:outline-none"
                                :value="resp(current.id).answer || ''" @input="typed($event.target.value)" :disabled="locked(current.id)">
                            <p class="text-xs text-nyakola-forest/65">Gunakan koma atau titik untuk desimal. Satuan boleh ditulis.</p>
                        </div>
                    </template>

                    {{-- Uraian --}}
                    <template x-if="current.type === 'essay'">
                        <div class="space-y-2">
                            <label :for="'ans-' + current.id" class="text-sm font-semibold">Uraikan jawabanmu beserta alasannya</label>
                            <textarea :id="'ans-' + current.id" rows="7"
                                class="w-full px-4 py-3 rounded-2xl border-2 border-nyakola-forest/20 bg-white leading-relaxed focus:border-nyakola-forest focus:outline-none"
                                :value="resp(current.id).answer || ''" @input="typed($event.target.value)" :disabled="locked(current.id)"></textarea>
                            <p class="text-xs text-nyakola-forest/65"><span x-text="(resp(current.id).answer || '').length"></span> karakter. Jawaban yang baik menyebut konsep, alasan, dan bila perlu angka.</p>
                        </div>
                    </template>

                    {{-- Keyakinan + ragu-ragu --}}
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pt-5 border-t border-nyakola-forest/10">
                        <fieldset>
                            <legend class="text-sm font-semibold mb-2">Seberapa yakin kamu dengan jawaban ini?</legend>
                            <div class="inline-flex rounded-full bg-nyakola-mint/70 p-1" role="radiogroup">
                                <template x-for="c in confidences" :key="c.value">
                                    <button type="button" role="radio" :aria-checked="resp(current.id).confidence === c.value"
                                        @click="setConfidence(c.value)" :disabled="locked(current.id)"
                                        class="px-3.5 sm:px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition"
                                        :class="resp(current.id).confidence === c.value ? 'bg-nyakola-forest text-nyakola-cream' : 'text-nyakola-forest/80 hover:bg-white'"
                                        x-text="c.label"></button>
                                </template>
                            </div>
                        </fieldset>
                        <button type="button" @click="toggleFlag()" :aria-pressed="!!resp(current.id).flagged"
                            class="self-start sm:self-auto inline-flex items-center gap-2 px-4 py-2 rounded-full border-2 text-sm font-bold transition"
                            :class="resp(current.id).flagged ? 'bg-nyakola-yellow border-nyakola-yellow' : 'border-nyakola-forest/20 hover:bg-nyakola-mint'">
                            <span class="w-2.5 h-2.5 rounded-full" :class="resp(current.id).flagged ? 'bg-nyakola-forest' : 'bg-nyakola-yellow'"></span>
                            <span x-text="resp(current.id).flagged ? 'Ditandai ragu-ragu' : 'Tandai ragu-ragu'"></span>
                        </button>
                    </div>

                    {{-- Umpan balik latihan --}}
                    <template x-if="drill && feedback[current.id]">
                        <section class="rounded-2xl p-5 space-y-3" :class="feedback[current.id].correct === true ? 'bg-nyakola-mint' : (feedback[current.id].correct === null ? 'bg-nyakola-cream' : 'bg-[#FBE7E3]')" aria-live="polite">
                            <p class="font-display font-bold text-lg" x-text="feedbackTitle(feedback[current.id])"></p>
                            <p x-show="feedback[current.id].why_chosen" class="leading-relaxed"><b>Mengapa pilihanmu belum tepat:</b> <span x-text="feedback[current.id].why_chosen"></span></p>
                            <p x-show="feedback[current.id].ai_feedback" class="leading-relaxed" x-text="feedback[current.id].ai_feedback"></p>
                            <p x-show="feedback[current.id].note" class="leading-relaxed" x-text="feedback[current.id].note"></p>
                            <p x-show="feedback[current.id].explanation" class="leading-relaxed"><b>Pembahasan:</b> <span x-text="feedback[current.id].explanation"></span></p>
                            <template x-if="feedback[current.id].model_answer">
                                <div class="leading-relaxed"><b>Jawaban model:</b> <span x-text="feedback[current.id].model_answer"></span></div>
                            </template>
                        </section>
                    </template>

                    <nav class="flex flex-wrap items-center justify-between gap-3 pt-2" aria-label="Navigasi soal">
                        <button type="button" @click="go(idx - 1)" :disabled="idx === 0" class="px-5 py-3 rounded-full border-2 border-nyakola-forest/20 text-sm font-bold disabled:opacity-40 hover:bg-nyakola-mint">← Sebelumnya</button>
                        <div class="flex items-center gap-2">
                            <template x-if="drill && !feedback[current.id]">
                                <button type="button" @click="check()" :disabled="!hasAnswer(current.id) || checking" class="px-5 py-3 rounded-full nyakola-btn-secondary text-sm disabled:opacity-50" x-text="checking ? 'Memeriksa…' : 'Periksa jawaban'"></button>
                            </template>
                            <button type="button" x-show="idx < items.length - 1" @click="go(idx + 1)" class="px-5 py-3 rounded-full nyakola-btn-primary text-sm">Berikutnya →</button>
                            <button type="button" x-show="idx === items.length - 1" @click="openSubmit()" class="px-5 py-3 rounded-full nyakola-btn-primary text-sm">{{ $isDrill ? 'Selesai latihan' : 'Tinjau & kirim' }}</button>
                        </div>
                    </nav>
                </article>
            </template>

            @unless($isDrill)
                <p class="mt-4 text-xs text-nyakola-forest/65 leading-relaxed max-w-2xl">
                    Pembahasan muncul setelah semua jawaban dikirim. Lulus Ujian Ketuntasan: skor minimal {{ \App\Support\Curriculum::PASS_SCORE }}% dan tidak ada jawaban salah yang kamu tandai "Sangat yakin".
                    Jujur pada rasa yakinmu membantu menemukan konsep yang benar-benar perlu diperbaiki.
                </p>
            @endunless
        </main>
    </div>

    {{-- Dialog kirim --}}
    <div x-show="submitOpen" x-cloak class="fixed inset-0 z-50 bg-nyakola-forest/60 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="submit-title" @keydown.escape.window="submitOpen = false">
        <div class="w-full max-w-md rounded-3xl bg-nyakola-paper p-6 sm:p-8 space-y-5" @click.outside="submitOpen = false">
            <h2 id="submit-title" class="font-display font-bold text-xl">{{ $isDrill ? 'Selesaikan latihan?' : 'Kirim Ujian Ketuntasan?' }}</h2>
            <ul class="space-y-2 text-sm">
                <li class="flex justify-between"><span>Terjawab</span><b x-text="answeredCount + ' dari ' + items.length"></b></li>
                <li class="flex justify-between" x-show="flaggedCount > 0"><span>Ditandai ragu-ragu</span><b x-text="flaggedCount"></b></li>
                <li class="flex justify-between" x-show="noConfidenceCount > 0"><span>Belum diberi tingkat keyakinan</span><b x-text="noConfidenceCount"></b></li>
            </ul>
            <p x-show="answeredCount < items.length" class="text-sm text-nyakola-forest/80">Soal yang belum dijawab dihitung belum tepat.</p>
            <p x-show="noConfidenceCount > 0" class="text-sm text-nyakola-forest/80">Soal tanpa tingkat keyakinan dicatat sebagai "Cukup yakin".</p>
            <div class="flex flex-wrap justify-end gap-2 pt-2">
                <button type="button" @click="submitOpen = false; jumpToFirstOpen()" class="px-5 py-2.5 rounded-full bg-nyakola-mint text-sm font-bold">Periksa lagi</button>
                <button type="button" @click="submit()" :disabled="submitting" class="px-5 py-2.5 rounded-full nyakola-btn-primary text-sm" x-text="submitting ? 'Mengirim…' : '{{ $isDrill ? 'Lihat hasil' : 'Kirim sekarang' }}'"></button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function nyakolaRunner(cfg) {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const post = (url, body) => fetch(url, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(body || {}),
    }).then(async (r) => { if (!r.ok) throw new Error(r.status); return r.json(); });

    return {
        items: cfg.items,
        responses: cfg.responses || {},
        drill: cfg.drill,
        idx: 0,
        gridOpen: false,
        submitOpen: false,
        submitting: false,
        checking: false,
        generating: false,
        feedback: {},
        saveLabel: 'Tersimpan otomatis',
        elapsed: 0,
        enteredAt: Date.now(),
        timers: {},
        confidences: [
            { value: 'low', label: 'Masih ragu' },
            { value: 'medium', label: 'Cukup yakin' },
            { value: 'high', label: 'Sangat yakin' },
        ],

        init() {
            Object.entries(this.responses).forEach(([id, r]) => { if (r && r.checked && r.graded) this.feedback[id] = Object.assign({}, r.graded, r.feedback || {}); });
            const firstOpen = this.items.findIndex((it) => !this.hasAnswer(it.id));
            this.idx = firstOpen > 0 ? firstOpen : 0;
            const start = cfg.startedAt ? cfg.startedAt * 1000 : Date.now();
            setInterval(() => { this.elapsed = Math.floor((Date.now() - start) / 1000); }, 1000);
            if (cfg.needsMore) this.generateMore();
        },

        get current() { return this.items[this.idx] || null; },
        get answeredCount() { return this.items.filter((it) => this.hasAnswer(it.id)).length; },
        get flaggedCount() { return this.items.filter((it) => this.resp(it.id).flagged).length; },
        get noConfidenceCount() { return this.items.filter((it) => this.hasAnswer(it.id) && !this.resp(it.id).confidence).length; },
        get elapsedLabel() {
            const m = Math.floor(this.elapsed / 60), s = this.elapsed % 60;
            return m + ' mnt ' + String(s).padStart(2, '0') + ' dtk';
        },

        resp(id) { return this.responses[id] || {}; },
        letter(i) { return 'ABCDEF'[i] || '?'; },
        hasAnswer(id) {
            const a = this.resp(id).answer;
            return Array.isArray(a) ? a.length > 0 : (a !== undefined && a !== null && String(a).trim() !== '');
        },
        locked(id) { return this.drill && !!this.feedback[id]; },

        stamp() {
            if (!this.current) return;
            const id = this.current.id;
            this.timers[id] = (this.timers[id] || 0) + (Date.now() - this.enteredAt);
            this.enteredAt = Date.now();
        },
        go(i) {
            if (i < 0 || i >= this.items.length) return;
            this.stamp();
            this.idx = i;
            this.gridOpen = false;
            window.scrollTo({ top: 0, behavior: 'auto' });
        },
        jumpToFirstOpen() {
            const i = this.items.findIndex((it) => !this.hasAnswer(it.id) || this.resp(it.id).flagged);
            if (i >= 0) this.go(i);
        },

        update(patch) {
            const id = this.current.id;
            this.responses[id] = Object.assign({}, this.resp(id), patch);
            this.queueSave(id);
        },
        choose(key) { if (!this.locked(this.current.id)) this.update({ answer: key }); },
        multiHas(key) { return (this.resp(this.current.id).answer || []).includes(key); },
        toggleMulti(key) {
            const cur = new Set(this.resp(this.current.id).answer || []);
            cur.has(key) ? cur.delete(key) : cur.add(key);
            this.update({ answer: Array.from(cur) });
        },
        typed(value) { this.update({ answer: value }); },
        setConfidence(c) { if (!this.locked(this.current.id)) this.update({ confidence: c }); },
        toggleFlag() { this.update({ flagged: !this.resp(this.current.id).flagged }); },

        saveTimers: {},
        queueSave(id) {
            this.saveLabel = 'Menyimpan…';
            clearTimeout(this.saveTimers[id]);
            this.saveTimers[id] = setTimeout(() => this.persist(id), 450);
        },
        persist(id) {
            this.stamp();
            const r = this.resp(id);
            return post(cfg.respondUrl, { item_id: id, answer: r.answer ?? null, confidence: r.confidence ?? null, flagged: !!r.flagged, time_ms: this.timers[id] || 0 })
                .then(() => { this.saveLabel = 'Tersimpan'; })
                .catch(() => { this.saveLabel = 'Gagal menyimpan, mencoba lagi'; setTimeout(() => this.persist(id), 3000); });
        },

        check() {
            const id = this.current.id;
            this.checking = true;
            clearTimeout(this.saveTimers[id]);
            this.persist(id)
                .then(() => post(cfg.checkUrl + '/' + id))
                .then((res) => { this.feedback[id] = res.feedback; })
                .catch(() => { this.saveLabel = 'Pemeriksaan gagal. Coba lagi.'; })
                .finally(() => { this.checking = false; });
        },
        feedbackTitle(f) {
            if (f.correct === null) return 'Belum dinilai otomatis';
            if (f.correct) return 'Tepat';
            return f.score > 0 ? 'Sebagian tepat (' + f.score + ')' : 'Belum tepat';
        },

        generateMore() {
            this.generating = true;
            post(cfg.generateUrl).then((res) => {
                (res.items || []).forEach((it) => this.items.push(it));
            }).catch(() => {}).finally(() => { this.generating = false; });
        },

        cellClass(i) {
            const it = this.items[i];
            const f = this.feedback[it.id];
            let cls = '';
            if (this.drill && f) cls = f.correct === true ? 'bg-nyakola-fresh border-nyakola-fresh text-white' : (f.correct === null ? 'bg-nyakola-cream border-nyakola-forest/30' : 'bg-nyakola-coral border-nyakola-coral text-white');
            else if (this.hasAnswer(it.id)) cls = 'bg-nyakola-forest border-nyakola-forest text-nyakola-cream';
            else cls = 'bg-white border-nyakola-forest/25 hover:border-nyakola-forest';
            if (i === this.idx) cls += ' ring-4 ring-nyakola-yellow ring-offset-1';
            return cls;
        },
        cellLabel(i) {
            const it = this.items[i];
            const parts = ['Soal ' + (i + 1), this.hasAnswer(it.id) ? 'sudah dijawab' : 'belum dijawab'];
            if (this.resp(it.id).flagged) parts.push('ditandai ragu-ragu');
            return parts.join(', ');
        },
        optionClass(key) {
            const r = this.resp(this.current.id);
            const chosen = Array.isArray(r.answer) ? r.answer.includes(key) : r.answer === key;
            const f = this.drill ? this.feedback[this.current.id] : null;
            if (f) {
                const right = Array.isArray(f.expected) ? f.expected.includes(key) : f.expected === key;
                if (right) return 'border-nyakola-fresh bg-nyakola-mint ring-2 ring-nyakola-fresh/40';
                if (chosen) return 'border-nyakola-coral bg-[#FDF3F0]';
                return 'border-nyakola-forest/10 bg-white opacity-60';
            }
            return chosen ? 'border-nyakola-forest bg-nyakola-mint/60' : 'border-nyakola-forest/15 bg-white hover:border-nyakola-forest/50';
        },

        onKey(e) {
            if (this.submitOpen || !this.current) return;
            const tag = (e.target.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea') return;
            if (e.key === 'ArrowRight') { this.go(this.idx + 1); e.preventDefault(); }
            else if (e.key === 'ArrowLeft') { this.go(this.idx - 1); e.preventDefault(); }
            else if (e.key.toLowerCase() === 'r' && !e.ctrlKey && !e.metaKey) { this.toggleFlag(); }
            else if (/^[a-dA-D1-4]$/.test(e.key) && ['mcq', 'multi'].includes(this.current.type)) {
                const i = /\d/.test(e.key) ? Number(e.key) - 1 : 'abcd'.indexOf(e.key.toLowerCase());
                const opt = this.current.options[i];
                if (!opt) return;
                this.current.type === 'multi' ? this.toggleMulti(opt.key) : this.choose(opt.key);
            }
        },

        openSubmit() { this.stamp(); this.submitOpen = true; },
        submit() {
            this.submitting = true;
            const flushes = Object.keys(this.saveTimers).map((id) => { clearTimeout(this.saveTimers[id]); return this.persist(Number(id)); });
            Promise.all(flushes).then(() => post(cfg.submitUrl)).then((res) => { window.location = res.redirect; })
                .catch(() => { this.submitting = false; this.saveLabel = 'Gagal mengirim. Periksa koneksi lalu coba lagi.'; });
        },
    };
}
</script>
@endpush
