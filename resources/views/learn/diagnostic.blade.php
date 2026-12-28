@extends('layouts.app')

@section('content')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
    $firstChap = $firstChapterOrder ?? 1;
    $firstUnit = $firstUnitLabel ?? 'Bab '.$firstChap;
    $isTopic = $isTopicModule ?? false;
    $lockedAt = $evaluationLockedAt ?? null;
    $hasQuestions = $safeQuestions->isNotEmpty();
@endphp
<div
    x-data="diagnosticFlow()"
    class="max-w-2xl mx-auto px-5 sm:px-6 py-12 lg:py-20 space-y-8"
>
    @if($isPreview)
        @include('learn.partials.preview-strip', ['manageLabel' => 'Ubah soal'])
    @endif

    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Ringkasan modul</span>
        </a>
        <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">
            {{ $phase === 'post' ? 'Evaluasi' : 'Cek awal' }}
        </span>
    </div>

    @if($lockedAt !== null)
        {{-- Evaluasi modul topik: terbuka setelah misi dan latihan semua topik selesai, untuk yang masuk. $lockedAt 0: tinggal masuk. --}}
        <div class="nyakola-surface rounded-[2.25rem] p-8 sm:p-10 text-center space-y-5 hc-panel">
            <div class="w-28 h-28 mx-auto">
                <x-nyakola-art name="raka-thinking" alt="Raka si Komodo" class="w-full h-full" />
            </div>
            @php $lockedTopic = $lockedAt > 0 ? \App\Services\TopicFlow::topicLabel($lockedAt - 1) : null; @endphp
            <h1 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">{{ $lockedTopic ? \App\Services\TopicFlow::EVALUATION_LOCKED : 'Semua topik selesai. Evaluasi dikerjakan dengan akunmu.' }}</h1>
            <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">
                @if($lockedTopic)
                    Evaluasi menguji seluruh modul. Selesaikan dulu misi dan latihan di {{ $lockedTopic }}, lalu kembali ke sini.
                @endif
                @guest
                    Masuk atau daftar gratis untuk mengikuti Evaluasi dan menyimpan progresmu. Di akunmu, modul ini dimulai lagi dari Cek awal.
                @endguest
            </p>
            <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                @if($lockedTopic)
                    <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $lockedAt]) }}" class="inline-flex min-h-11 items-center px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                        Lanjut ke {{ $lockedTopic }} →
                    </a>
                @endif
                @guest
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center px-7 py-3.5 rounded-full text-sm font-bold {{ $lockedTopic ? 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink' : 'nyakola-btn-primary' }}">Masuk</a>
                    <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center px-7 py-3.5 rounded-full text-sm font-bold bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">Daftar gratis</a>
                @endguest
            </div>
        </div>
    @elseif(! $hasQuestions)
        <div class="nyakola-surface rounded-[2.25rem] p-10 text-center space-y-5">
            <div class="w-28 h-28 mx-auto">
                <x-nyakola-art name="raka-surprised" alt="Raka si Komodo" class="w-full h-full" />
            </div>
            <h1 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Modul ini belum punya soal {{ $phase === 'post' ? 'Evaluasi' : 'cek awal' }}</h1>
            <p class="text-sm text-nyakola-forest/75 hc-muted">Kamu bisa langsung mulai dari {{ $firstUnit }}.</p>
            <div class="pt-2">
                <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChap]) }}" class="inline-flex px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                    Mulai dari {{ $firstUnit }} →
                </a>
            </div>
        </div>
    @else
        <div x-show="!result" class="space-y-8">
            <p class="rounded-2xl bg-nyakola-mint/70 border border-nyakola-fresh/20 px-5 py-3.5 text-sm text-nyakola-forest leading-relaxed">
                @if($phase === 'post')
                    <strong>Evaluasi.</strong> Jawab tanpa membuka {{ $isTopic ? 'topik' : 'bab' }} lagi. Setelah memilih jawaban, pilih juga seberapa yakin kamu. Jawaban yang yakin tapi keliru menandai bagian yang perlu kamu baca ulang.
                @else
                    <strong>Cek awal ini tidak dinilai.</strong> Kalau belum tahu, pilih tebakan terbaikmu lalu pilih "Masih ragu". Hasilnya memberi tahu {{ $isTopic ? 'topik' : 'bab' }} mana yang perlu kamu baca lebih teliti.
                @endif
            </p>
            <div id="tour-cbm-progress" class="space-y-2.5">
                <div class="flex items-center justify-between text-xs font-bold text-nyakola-forest/70 hc-muted">
                    <span x-text="'Pertanyaan ' + (currentIndex + 1) + ' dari ' + questions.length"></span>
                    <span x-text="Math.round(((currentIndex + 1) / questions.length) * 100) + '%'"></span>
                </div>
                <div class="w-full h-2 rounded-full bg-nyakola-mint overflow-hidden">
                    <div class="h-full rounded-full bg-nyakola-fresh transition-all duration-300" :style="'width: ' + (((currentIndex + 1) / questions.length) * 100) + '%'"></div>
                </div>
            </div>

            <template x-if="currentQuestion">
                <div id="tour-cbm-card" class="nyakola-surface rounded-[2.25rem] p-7 sm:p-10 space-y-8">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-nyakola-mint/70 p-1.5 shrink-0 flex items-center justify-center">
                            <img
                                :src="answers[currentQuestion.id] ? @js(asset('images/nyakola/raka_thinking.webp')) : @js(asset('images/nyakola/raka_curious.webp'))"
                                alt="Raka menemani pemetaan pemahaman"
                                class="w-full h-full object-contain select-none"
                            >
                        </div>
                        <h1 class="font-display font-bold text-xl sm:text-2xl text-nyakola-forest leading-snug hc-ink flex-1" x-text="currentQuestion.question_text"></h1>
                    </div>

                    <div class="space-y-3">
                        <template x-for="opt in currentQuestion.options_json" :key="opt.key">
                            <button
                                type="button"
                                @click="selectAnswer(currentQuestion.id, opt.key)"
                                :class="answers[currentQuestion.id] === opt.key ? 'bg-nyakola-forest text-nyakola-cream border-nyakola-forest shadow-md' : 'bg-nyakola-cream/70 hover:bg-nyakola-mint/70 text-nyakola-forest border-nyakola-forest/15'"
                                class="w-full text-left p-4 sm:p-5 rounded-2xl border transition flex items-start gap-3.5"
                            >
                                <span
                                    :class="answers[currentQuestion.id] === opt.key ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/15'"
                                    class="w-7 h-7 rounded-lg font-display font-extrabold text-xs flex items-center justify-center shrink-0 mt-0.5"
                                    x-text="opt.key"
                                ></span>
                                <span class="text-sm leading-relaxed font-medium" x-text="opt.text"></span>
                            </button>
                        </template>
                    </div>

                    <div x-show="answers[currentQuestion.id]" x-transition class="pt-6 border-t border-nyakola-forest/10 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-nyakola-forest hc-ink">Seberapa yakin kamu dengan pilihan ini?</span>
                            <span class="text-[11px] text-nyakola-forest/60 hc-muted">Jawab sejujurnya, tidak mengurangi nilai</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <button
                                type="button"
                                @click="confidences[currentQuestion.id] = 'low'"
                                :class="confidences[currentQuestion.id] === 'low' ? 'bg-nyakola-yellow text-nyakola-forest font-extrabold border-nyakola-forest/30' : 'bg-nyakola-mint/60 text-nyakola-forest border-transparent hover:bg-nyakola-mint'"
                                class="min-h-11 py-3 px-3 rounded-2xl border text-xs font-bold transition"
                            >
                                Masih ragu
                            </button>
                            <button
                                type="button"
                                @click="confidences[currentQuestion.id] = 'medium'"
                                :class="confidences[currentQuestion.id] === 'medium' ? 'bg-nyakola-yellow text-nyakola-forest font-extrabold border-nyakola-forest/30' : 'bg-nyakola-mint/60 text-nyakola-forest border-transparent hover:bg-nyakola-mint'"
                                class="min-h-11 py-3 px-3 rounded-2xl border text-xs font-bold transition"
                            >
                                Cukup yakin
                            </button>
                            <button
                                type="button"
                                @click="confidences[currentQuestion.id] = 'high'"
                                :class="confidences[currentQuestion.id] === 'high' ? 'bg-nyakola-yellow text-nyakola-forest font-extrabold border-nyakola-forest/30' : 'bg-nyakola-mint/60 text-nyakola-forest border-transparent hover:bg-nyakola-mint'"
                                class="min-h-11 py-3 px-3 rounded-2xl border text-xs font-bold transition"
                            >
                                Sangat yakin
                            </button>
                        </div>
                    </div>

                    <p x-show="!canProceed()" role="status" class="text-xs sm:text-sm text-nyakola-forest/75 hc-muted" x-text="answers[currentQuestion.id] ? 'Pilih tingkat keyakinanmu dulu untuk lanjut.' : 'Pilih satu jawaban dulu untuk lanjut.'"></p>

                    <div class="pt-4 flex items-center justify-between gap-4">
                        <button
                            type="button"
                            x-show="currentIndex > 0"
                            @click="currentIndex--"
                            class="px-5 py-3 rounded-full text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-ink"
                        >
                            Sebelumnya
                        </button>
                        <span x-show="currentIndex === 0"></span>

                        <button
                            type="button"
                            x-show="currentIndex < questions.length - 1"
                            :disabled="!canProceed()"
                            @click="currentIndex++"
                            :class="canProceed() ? 'nyakola-btn-primary' : 'bg-nyakola-mint text-nyakola-forest/40 cursor-not-allowed'"
                            class="px-7 py-3.5 rounded-full text-sm font-bold transition"
                        >
                            Soal berikutnya →
                        </button>

                        <button
                            type="button"
                            x-show="currentIndex === questions.length - 1"
                            :disabled="!canProceed() || submitting"
                            @click="submitAll()"
                            :class="canProceed() ? 'nyakola-btn-primary' : 'bg-nyakola-mint text-nyakola-forest/40 cursor-not-allowed'"
                            class="px-7 py-3.5 rounded-full text-sm font-bold transition"
                        >
                            <span x-text="submitting ? 'Memeriksa…' : 'Lihat hasil & pembahasan'"></span>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="result" x-transition class="space-y-8" style="display: none;">
            <template x-if="result">
                <div class="space-y-8">
                    <div class="rounded-[2.25rem] bg-nyakola-forest text-nyakola-cream p-8 sm:p-10 flex flex-col sm:flex-row items-center gap-7 shadow-xl">
                        <div class="w-24 h-24 rounded-3xl bg-nyakola-cream p-2 shadow-md shrink-0 flex items-center justify-center">
                            <img
                                :src="result.score >= 85 && (!result.detected_misconceptions || result.detected_misconceptions.length === 0)
                                    ? @js(asset('images/nyakola/bara_proud.webp'))
                                    : (result.score >= 60 ? @js(asset('images/nyakola/bara_happy.webp')) : @js(asset('images/nyakola/bara_curious.webp')))"
                                alt="Respons Bara si Badak"
                                class="w-full h-full object-contain select-none"
                            >
                        </div>
                        <div class="space-y-2 text-center sm:text-left">
                            <span class="text-xs font-bold uppercase tracking-widest text-nyakola-yellow">
                                {{ $phase === 'post' ? 'Hasil evaluasi' : 'Peta pemahaman awalmu' }}
                            </span>
                            <h2 class="font-display font-extrabold text-3xl text-white" x-text="result.correct_count + ' dari ' + result.total_questions + ' tepat (' + result.score + '%)'"></h2>
                            <p class="text-xs sm:text-sm text-nyakola-mint/85 leading-relaxed">
                                <span x-show="result.preview_mode">Pratinjau: hasil ini tidak dicatat sebagai progres siswa.</span>
                                <span x-show="!result.preview_mode && result.phase === 'post' && result.previous_pre_score !== null" x-text="'Cek awal ' + result.previous_pre_score + '%, Evaluasi ' + result.score + '%. '"></span>
                                <span x-show="!result.preview_mode && result.email_dispatched">Rapor belajarmu sudah dikirim ke kotak surat.</span>
                                <span x-show="!result.preview_mode && !result.email_dispatched">{{ $user ? 'Hasilmu sudah tersimpan.' : 'Masuk dengan akunmu agar progresmu tersimpan.' }}</span>
                            </p>
                        </div>
                    </div>

                    @if($phase === 'post')
                        {{-- Arahan dari LearningJourney::afterEvaluation. Tamu dan staf tidak punya status, jadi tidak ada arahan. --}}
                        <template x-if="result.next">
                            <section aria-labelledby="next-title" class="nyakola-surface rounded-3xl p-6 sm:p-7 space-y-4 hc-panel">
                                <div class="space-y-1">
                                    <h3 id="next-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink" x-text="result.next.title"></h3>
                                    <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-muted" x-text="result.next.message"></p>
                                </div>
                                <div class="flex flex-wrap items-center gap-3">
                                    <a :href="result.next.primary.url" class="inline-flex items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-primary text-sm" x-text="result.next.primary.label"></a>
                                    <template x-if="result.next.secondary">
                                        <a :href="result.next.secondary.url" class="inline-flex items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm" x-text="result.next.secondary.label"></a>
                                    </template>
                                </div>
                            </section>
                        </template>
                    @endif

                    <div class="space-y-4">
                        <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Pembahasan setiap soal</h3>
                        <template x-for="(item, idx) in result.feedback" :key="item.question_id">
                            <div class="nyakola-surface rounded-3xl p-6 sm:p-7 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-nyakola-forest/65 hc-muted" x-text="'Pertanyaan ' + (idx + 1)"></span>
                                    <span
                                        :class="item.is_correct ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-nyakola-coral/15 text-nyakola-forest'"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold"
                                        x-text="item.quadrant_label"
                                    ></span>
                                </div>
                                <p class="text-sm font-bold text-nyakola-forest hc-ink" x-text="item.question_text"></p>
                                <p x-show="item.misconception_title" class="text-xs font-semibold text-nyakola-forest bg-nyakola-cream p-3 rounded-xl border border-nyakola-yellow/50" x-text="'Uji lagi di studio: ' + item.misconception_title"></p>
                                <p class="text-xs sm:text-sm text-nyakola-forest/80 leading-relaxed hc-muted" x-text="'Jawaban tepat: ' + item.correct_option + '. ' + item.explanation"></p>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                        <a x-show="result.email_dispatched" href="{{ route('emails.index') }}" class="text-xs font-bold text-nyakola-fresh hover:underline">
                            Lihat rapor di kotak surat
                        </a>
                        <div class="flex flex-wrap items-center gap-3 ml-auto">
                            @if($phase === 'post')
                                {{-- Tombol kuningnya ada di kartu arahan di atas; di sini tujuan yang sama untuk yang selesai membaca pembahasan. --}}
                                <a x-show="result.next" :href="result.next?.primary.url" class="inline-flex items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm" x-text="result.next?.primary.label"></a>
                                <a x-show="!result.next" href="{{ route('learn.overview', $module->slug) }}" class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">Lihat langkah berikutnya →</a>
                            @else
                                <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChap]) }}" class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">Lanjut ke {{ $firstUnit }} →</a>
                            @endif
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endif
</div>

@if($phase === 'pre' && ! $isPreview && $hasQuestions)
    {{-- Kunci "seen" sama dengan panduan di pemutar paket, jadi tamu hanya melihat satu panduan di perangkatnya. --}}
    <x-page-guide key="seen" :auto="! $user || $user->needsModuleGuide()" :seen-url="$user ? route('learn.guide-seen') : null" :reopen="false"
        title="Cara belajar di modul ini"
        intro="Kamu tidak perlu menghafal urutannya. Halaman ringkasan modul selalu menunjukkan langkahmu sekarang."
        cta="Mengerti, mulai cek awal"
        :steps="[
            ['title' => 'Cek awal', 'body' => 'Beberapa soal singkat, tidak dinilai. Jawab sejujurnya, lalu pilih seberapa yakin kamu. '.($isTopic ? 'Setelah selesai, Topik I terbuka.' : 'Setelah selesai, semua bab, studio, dan Evaluasi terbuka.')],
            ['title' => $isTopic ? 'Baca topik dan coba di studio' : 'Baca bab dan coba di studio', 'body' => ($isTopic ? 'Topik terbuka berurutan: selesaikan misi studio dan soal latihannya untuk membuka topik berikutnya.' : 'Semua bab bebas dibuka. Di studio, kamu mengubah keadaan sendiri dan menyelesaikan misi.')],
            ['title' => 'Evaluasi → Paham', 'body' => ($isTopic ? 'Evaluasi terbuka setelah semua topik selesai. ' : '').'Paham berarti skor minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan misi studio berhasil.'],
            ['title' => 'Ujian Ketuntasan → Tuntas, lalu Kokoh', 'body' => 'Soalnya diacak dari bank soal. Beberapa hari kemudian kamu diuji ulang untuk memastikan pemahamanmu bertahan.'],
        ]" />
@endif
@endsection

@push('scripts')
<script>
    function diagnosticFlow() {
        return {
            questions: @js($safeQuestions),
            phase: @js($phase),
            currentIndex: 0,
            answers: {},
            confidences: {},
            submitting: false,
            result: null,
            get currentQuestion() {
                return this.questions[this.currentIndex] || null;
            },
            selectAnswer(qId, optKey) {
                this.answers[qId] = optKey; // keyakinan selalu dipilih siswa sendiri
            },
            canProceed() {
                const q = this.currentQuestion;
                return q && this.answers[q.id] && this.confidences[q.id];
            },
            async submitAll() {
                if (this.submitting) return;
                this.submitting = true;
                try {
                    const res = await fetch(@js(route('learn.diagnostic.submit', $module->slug)), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                        },
                        body: JSON.stringify({
                            phase: this.phase,
                            answers: this.answers,
                            confidences: this.confidences
                        })
                    });
                    const data = await res.json().catch(() => ({}));
                    if (data.status === 'incomplete' && data.numbers?.length) {
                        this.currentIndex = data.numbers[0] - 1;
                    }
                    if (!res.ok || data.status !== 'ok') {
                        throw new Error(data.message || 'Gagal memproses jawaban diagnostik.');
                    }
                    this.result = data;
                    const reduceMotion = document.body.classList.contains('reduced-motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
                    if (window.nyakolaToast) {
                        window.nyakolaToast(
                            data.preview_mode ? 'Pratinjau selesai' : 'Jawabanmu sudah diperiksa',
                            data.preview_mode ? 'Hasil ini tidak dicatat sebagai progres siswa.' : 'Pembahasannya ada di bawah.'
                        );
                    }
                } catch (e) {
                    if (window.nyakolaToast) {
                        window.nyakolaToast('Gagal mengirim', e?.message || 'Periksa koneksi lalu kirim ulang jawabanmu.', 'error');
                    }
                } finally {
                    this.submitting = false;
                }
            }
        }
    }
</script>
@endpush
