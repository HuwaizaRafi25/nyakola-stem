{{--
    Latihan topik: soal paket fase latihan untuk topik ini, dinilai server satu per satu.
    Kunci dan pembahasan hanya dikirim untuk soal yang sudah diperiksa.
    Tamu mengerjakannya sama seperti siswa; jawabannya hanya diingat di sesi.
    Butuh: $quizItems, $topicState, $quizOpen, $quizLockedText, $module, $topicNumber, $isPreview.
--}}
@php
    $checked = (array) ($topicState['quizChecked'] ?? []);
    $answers = (array) ($topicState['quizAns'] ?? []);
    $confs = (array) ($topicState['quizConf'] ?? []);
@endphp
<section id="latihan" class="space-y-5 scroll-mt-24">
    <div class="space-y-1.5">
        <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">Latihan topik ini</span>
        <h2 class="font-display font-extrabold text-2xl text-nyakola-forest hc-ink">{{ $quizItems->count() }} soal untuk memastikan kamu paham</h2>
        <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">Pilih jawaban dan seberapa yakin kamu, lalu periksa. Pembahasannya muncul setelah diperiksa.</p>
    </div>

    @guest
        <div class="px-5 py-3.5 rounded-2xl bg-nyakola-cream border border-nyakola-forest/15 text-sm text-nyakola-forest leading-relaxed hc-panel hc-ink">
            Kamu belajar sebagai tamu. Jawaban dan progresmu hanya diingat sementara di perangkat ini dan tidak pindah ke akun.
            <a href="{{ route('login') }}" class="inline-block py-2 font-bold underline underline-offset-4">Masuk</a> atau
            <a href="{{ route('register') }}" class="inline-block py-2 font-bold underline underline-offset-4">Daftar gratis</a>
            supaya tersimpan permanen.
        </div>
    @endguest

    @if(!$quizOpen)
        <p class="flex items-start gap-2.5 p-5 rounded-2xl bg-nyakola-mint/50 border border-nyakola-fresh/15 text-sm text-nyakola-forest/85 leading-relaxed hc-panel hc-ink">
            <x-lock-icon class="w-4 h-4 mt-1" /> <span>{{ $quizLockedText }}</span>
        </p>
    @else
        @foreach($quizItems as $i => $item)
            @php
                $id = $item->external_id;
                $isChecked = !empty($checked[$id]);
                $stored = $isChecked ? (string) ($answers[$id] ?? '') : null;
                $storedConf = $isChecked ? (string) ($confs[$id] ?? 'low') : null;
                $result = $isChecked ? \App\Services\TopicFlow::grade($item, $stored, $storedConf) : null;
            @endphp
            <article
                class="nyakola-surface p-5 sm:p-6 space-y-4 hc-panel"
                x-data="{
                    answer: @js($stored),
                    conf: @js($storedConf),
                    result: @js($result),
                    busy: false,
                    error: '',
                    async check() {
                        if (!this.answer || !this.conf || this.busy) return;
                        this.busy = true; this.error = '';
                        try {
                            const res = await fetch(@js(route('learn.topic.quiz', [$module->slug, $topicNumber, $item->id])), {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                                body: JSON.stringify({ answer: this.answer, confidence: this.conf }),
                            });
                            if (res.status === 419) { this.error = 'Sesimu sudah berakhir. Muat ulang halaman, lalu coba lagi.'; return; }
                            if (res.status === 429) { this.error = 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.'; return; }
                            const data = await res.json().catch(() => ({}));
                            if (!res.ok) { this.error = data.message || 'Gagal memeriksa. Periksa koneksi lalu coba lagi.'; return; }
                            this.result = data;
                            this.$dispatch('nk-quiz-checked');
                        } catch (e) {
                            this.error = 'Gagal memeriksa. Periksa koneksi lalu coba lagi.';
                        } finally { this.busy = false; }
                    },
                }"
                data-quiz-item
                :data-checked="result ? '1' : '0'"
            >
                <p class="text-xs font-bold text-nyakola-fresh hc-ink">Soal {{ $i + 1 }} dari {{ $quizItems->count() }}</p>
                <p class="font-semibold text-nyakola-forest leading-relaxed hc-ink">{{ $item->stem }}</p>
                <div class="grid gap-2" role="group" aria-label="Pilihan jawaban">
                    @foreach($item->options_json ?? [] as $opt)
                        <button type="button"
                            @click="if (!result) answer = @js((string) $opt['key'])"
                            :aria-pressed="answer === @js((string) $opt['key'])"
                            :disabled="!!result"
                            class="min-h-11 text-left px-4 py-3 rounded-2xl border text-sm leading-relaxed transition hc-panel"
                            :class="answer === @js((string) $opt['key']) ? 'bg-nyakola-forest text-nyakola-cream border-nyakola-forest' : 'bg-nyakola-paper border-nyakola-forest/15 text-nyakola-forest hover:border-nyakola-fresh'"
                        ><span class="font-bold mr-2">{{ $opt['key'] }}.</span>{{ $opt['text'] }}</button>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Seberapa yakin">
                    <span class="text-xs font-bold text-nyakola-forest/70 mr-1 hc-muted">Seberapa yakin?</span>
                    @foreach(['low' => 'Masih ragu', 'medium' => 'Cukup yakin', 'high' => 'Sangat yakin'] as $level => $label)
                        <button type="button" @click="if (!result) conf = @js($level)" :aria-pressed="conf === @js($level)" :disabled="!!result"
                            class="min-h-11 px-4 rounded-full border text-xs font-bold transition"
                            :class="conf === @js($level) ? 'bg-nyakola-fresh text-white border-nyakola-fresh' : 'bg-nyakola-paper border-nyakola-forest/15 text-nyakola-forest'">{{ $label }}</button>
                    @endforeach
                </div>
                <template x-if="!result">
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" @click="check()" :disabled="!answer || !conf || busy"
                            class="min-h-11 px-5 rounded-full bg-nyakola-forest text-nyakola-cream text-sm font-bold disabled:opacity-40">
                            <span x-text="busy ? 'Memeriksa…' : 'Periksa jawaban'"></span>
                        </button>
                        <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted" role="status"
                            x-text="!answer ? 'Pilih jawaban dan tingkat keyakinanmu dulu.' : (!conf ? 'Pilih tingkat keyakinanmu dulu.' : 'Jawaban yang sudah diperiksa terkunci dan tidak bisa diubah lagi.')"></p>
                        <p class="text-sm text-nyakola-coral" x-show="error" x-text="error" role="alert"></p>
                    </div>
                </template>
                <template x-if="result">
                    <div class="p-4 rounded-2xl text-sm leading-relaxed space-y-1.5" :class="result.correct ? 'bg-nyakola-mint/70 text-nyakola-forest' : 'bg-nyakola-coral/10 text-nyakola-forest'" role="status">
                        <p class="font-bold"><span x-show="result.correct" aria-hidden="true">✓ </span><span x-text="result.feedback"></span></p>
                        <p x-show="!result.correct">Jawaban tepat: <strong x-text="result.key"></strong></p>
                        <p x-text="result.explanation"></p>
                    </div>
                </template>
            </article>
        @endforeach
    @endif
</section>
