@extends('layouts.app')

@section('content')
@php
    $isPreview = $isPreviewMode ?? false;
    $canManage = $canManageModule ?? false;
    $firstChap = $firstChapterOrder ?? 1;
@endphp
<div
    x-data="diagnosticFlow()"
    class="max-w-2xl mx-auto px-5 sm:px-6 py-12 lg:py-20 space-y-8"
>
    @if($isPreview)
        <div class="p-4 rounded-2xl bg-nyakola-yellow/25 border border-nyakola-yellow/70 flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="font-bold text-nyakola-forest">Mode Uji Coba Soal ({{ $user->isAdmin() ? 'Admin' : 'Mentor' }}) — Jawaban tidak dicatat ke CBM kelas.</span>
            @if($canManage)
                <a href="{{ route('mentor.modules.manage', $module->id) }}" class="px-3.5 py-1.5 rounded-full nyakola-btn-primary text-[11px]">Kelola Bank Soal</a>
            @endif
        </div>
    @endif

    <div class="flex items-center justify-between gap-4">
        <a href="{{ route('learn.overview', $module->slug) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel hc-ink">
            <span>← Kembali ke {{ $module->code }}</span>
        </a>
        <span class="text-xs font-bold uppercase tracking-widest text-nyakola-fresh">
            {{ $isPreview ? 'Pratinjau Soal CBM' : ($phase === 'post' ? 'Evaluasi Akhir Pemahaman' : 'Cek Pemahaman Awal') }}
        </span>
    </div>

    @if($module->diagnosticQuestions->isEmpty())
        <div class="nyakola-surface rounded-[2.25rem] p-10 text-center space-y-5">
            <div class="w-28 h-28 mx-auto">
                <x-nyakola-art name="raka-surprised" alt="Raka si Komodo" class="w-full h-full" />
            </div>
            <h1 class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Belum Ada Soal Diagnostik pada Modul Ini</h1>
            <p class="text-sm text-nyakola-forest/75 hc-muted">Kamu bisa langsung mulai membaca Bab 01 atau membuka Studio Simulasi.</p>
            <div class="pt-2">
                <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChap]) }}" class="inline-flex px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                    Mulai Membaca Bab {{ str_pad($firstChap, 2, '0', STR_PAD_LEFT) }}
                </a>
            </div>
        </div>
    @else
        <div x-show="!result" class="space-y-8">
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
                        <div class="w-12 h-12 rounded-2xl bg-nyakola-mint/70 p-1.5 shrink-0 hidden sm:flex items-center justify-center">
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
                                class="py-3 px-3 rounded-2xl border text-xs font-bold transition"
                            >
                                Masih Ragu
                            </button>
                            <button
                                type="button"
                                @click="confidences[currentQuestion.id] = 'medium'"
                                :class="confidences[currentQuestion.id] === 'medium' ? 'bg-nyakola-yellow text-nyakola-forest font-extrabold border-nyakola-forest/30' : 'bg-nyakola-mint/60 text-nyakola-forest border-transparent hover:bg-nyakola-mint'"
                                class="py-3 px-3 rounded-2xl border text-xs font-bold transition"
                            >
                                Cukup Yakin
                            </button>
                            <button
                                type="button"
                                @click="confidences[currentQuestion.id] = 'high'"
                                :class="confidences[currentQuestion.id] === 'high' ? 'bg-nyakola-yellow text-nyakola-forest font-extrabold border-nyakola-forest/30' : 'bg-nyakola-mint/60 text-nyakola-forest border-transparent hover:bg-nyakola-mint'"
                                class="py-3 px-3 rounded-2xl border text-xs font-bold transition"
                            >
                                Sangat Yakin
                            </button>
                        </div>
                    </div>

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
                            Pertanyaan Berikutnya
                        </button>

                        <button
                            type="button"
                            x-show="currentIndex === questions.length - 1"
                            :disabled="!canProceed() || submitting"
                            @click="submitAll()"
                            :class="canProceed() ? 'nyakola-btn-primary' : 'bg-nyakola-mint text-nyakola-forest/40 cursor-not-allowed'"
                            class="px-7 py-3.5 rounded-full text-sm font-bold transition"
                        >
                            <span x-text="submitting ? 'Menganalisis...' : 'Lihat Hasil & Pembahasan'"></span>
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
                                {{ $phase === 'post' ? 'Ringkasan Evaluasi Akhir' : 'Peta Pemahaman Awalmu Siap' }}
                            </span>
                            <h2 class="font-display font-extrabold text-3xl text-white" x-text="result.correct_count + ' dari ' + result.total_questions + ' Tepat (' + result.score + '%)'"></h2>
                            <p class="text-xs sm:text-sm text-nyakola-mint/85 leading-relaxed">
                                <span x-show="result.preview_mode">Mode pratinjau pendidik: hasil uji coba ini tidak disimpan ke database CBM siswa.</span>
                                <span x-show="!result.preview_mode && result.phase === 'post' && result.previous_pre_score !== null" x-text="'Skormu berkembang dari ' + result.previous_pre_score + '% (Cek Awal) menjadi ' + result.score + '%! '"></span>
                                <span x-show="!result.preview_mode && result.email_dispatched">Rapor belajar dan pengingat kurva lupa telah dikirim ke Kotak Suratmu.</span>
                                <span x-show="!result.preview_mode && !result.email_dispatched">Masuk dengan akunmu kapan saja agar progres dan rapor email tersimpan otomatis.</span>
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <h3 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Pembahasan Singkat Setiap Konsep</h3>
                        <template x-for="(item, idx) in result.feedback" :key="item.question_id">
                            <div class="nyakola-surface rounded-3xl p-6 sm:p-7 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-nyakola-forest/65 hc-muted" x-text="'Pertanyaan ' + (idx + 1)"></span>
                                    <span
                                        :class="item.is_correct ? 'bg-nyakola-mint text-nyakola-forest' : 'bg-amber-100 text-amber-950'"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold"
                                        x-text="item.quadrant_label"
                                    ></span>
                                </div>
                                <p class="text-sm font-bold text-nyakola-forest hc-ink" x-text="item.question_text"></p>
                                <p x-show="item.misconception_title" class="text-xs font-semibold text-amber-900 bg-amber-50 p-3 rounded-xl border border-amber-200" x-text="'Catatan untuk diuji di simulasi: ' + item.misconception_title"></p>
                                <p class="text-xs sm:text-sm text-nyakola-forest/80 leading-relaxed hc-muted" x-text="'Penjelasan ilmiah (Kunci ' + item.correct_option + '): ' + item.explanation"></p>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                        <a x-show="result.email_dispatched" href="{{ route('emails.index') }}" class="text-xs font-bold text-nyakola-fresh hover:underline">
                            Lihat Rapor di Kotak Surat Email
                        </a>
                        <div class="flex flex-wrap items-center gap-3 ml-auto">
                            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChap]) }}" class="px-7 py-3.5 rounded-full nyakola-btn-primary text-sm">
                                {{ $isPreview ? 'Pratinjau Bab Materi' : 'Lanjut Membaca Bab ' . str_pad($firstChap, 2, '0', STR_PAD_LEFT) }}
                            </a>
                            <a href="{{ url('/modul/' . $module->slug . '/simulasi') }}" class="px-6 py-3.5 rounded-full nyakola-btn-secondary text-sm">
                                {{ $isPreview ? 'Pratinjau Studio Simulasi' : 'Buka Studio Simulasi' }}
                            </a>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endif
</div>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
    @if(!($isPreviewMode ?? false))
    (function () {
        const tourKey = 'nyakola_tour_cbm_v1_' + @json((string) (auth()->id() ?? 'guest'));
        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                if (typeof window.driver === 'undefined') return;
                if (localStorage.getItem(tourKey)) return;
                if (document.body.classList.contains('reduced-motion')) return;
                const steps = [
                    {
                        element: '#tour-cbm-progress',
                        popover: {
                            title: 'Satu Pertanyaan per Layar',
                            description: 'Fokus menjawab satu soal setiap layar tanpa terburu-buru.'
                        }
                    },
                    {
                        element: '#tour-cbm-card',
                        popover: {
                            title: 'Pilih Jawaban + Tingkat Keyakinan (CBM)',
                            description: 'Setelah memilih A–D, pilih seberapa yakin kamu. Jawab sejujurnya — masih ragu tidak mengurangi nilai, justru membantu Bara mendeteksi bagian yang perlu diuji di Simulasi.'
                        }
                    }
                ].filter((s) => document.querySelector(s.element));
                if (!steps.length) return;
                localStorage.setItem(tourKey, '1');
                window.driver.js.driver({
                    showProgress: true,
                    nextBtnText: 'Lanjut',
                    prevBtnText: 'Kembali',
                    doneBtnText: 'Mengerti',
                    popoverClass: 'nyakola-tour-theme',
                    steps,
                }).drive();
            }, 750);
        });
    })();
    @endif
</script>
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
                this.answers[qId] = optKey;
                if (!this.confidences[qId]) {
                    this.confidences[qId] = 'medium';
                }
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
                    if (!res.ok || data.status !== 'ok') {
                        throw new Error(data.message || 'Gagal memproses jawaban diagnostik.');
                    }
                    this.result = data;
                    const reduceMotion = document.body.classList.contains('reduced-motion') || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
                    if (window.nyakolaToast) {
                        window.nyakolaToast(
                            data.preview_mode ? 'Pratinjau Selesai' : 'Pemetaan Selesai',
                            data.preview_mode ? 'Hasil pratinjau tampil tanpa mengubah data CBM kelas.' : 'Analisis pemahamanmu telah siap.'
                        );
                    }
                } catch (e) {
                    if (window.nyakolaToast) {
                        window.nyakolaToast('Gagal Mengirim', e?.message || 'Silakan coba kirim ulang jawabanmu.', 'error');
                    }
                } finally {
                    this.submitting = false;
                }
            }
        }
    }
</script>
@endpush
