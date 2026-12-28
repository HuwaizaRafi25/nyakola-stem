@props(['module', 'chatLogs', 'anchoredInStage' => false, 'chips' => null])

@php
    $promptChips = $chips ?? $module->simulation_config_json['prompt_chips'] ?? [
        'Jelaskan prinsip kerja utama modul ini dengan perumpamaan sederhana.',
        'Berdasarkan posisi sliderku saat ini, variabel apa yang paling berpengaruh?'
    ];
    $initialMessages = $chatLogs->map(fn($c) => ['role' => $c->role, 'message' => $c->message])->values();
    $isAuthenticated = auth()->check();
    $aiReady = \App\Services\NyakolaSystemService::hasGeminiKey();
    $positionClasses = $anchoredInStage
        ? 'absolute bottom-3 right-3 z-40 flex flex-col items-end'
        : 'fixed bottom-5 right-5 z-40 flex flex-col items-end';
@endphp

<div
    x-data="{
        open: false,
        loading: false,
        input: '',
        brief: @js(! $aiReady), // mode ringkas: jawaban dari isi modul, tanpa AI penuh
        messages: @js($initialMessages),
        async send(customText = null) {
            const text = (customText ?? this.input).trim();
            if (!text || this.loading) return;
            this.messages.push({ role: 'user', message: text });
            if (!customText) this.input = '';
            this.loading = true;
            this.$nextTick(() => {
                const box = this.$refs.chatScroll;
                if (box) box.scrollTop = box.scrollHeight;
            });
            try {
                const simState = typeof window.getNyakolaSimSnapshot === 'function' ? window.getNyakolaSimSnapshot() : {};
                const csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
                const res = await fetch(@js(route('learn.ai-chat', $module->slug)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({ message: text, simulation_state: simState })
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const errMsg = res.status === 401
                        ? 'Silakan masuk terlebih dahulu agar Bara AI dapat mendampingi eksperimenmu.'
                        : (res.status === 419
                            ? 'Sesi keamanan halaman kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                            : (res.status === 429
                                ? 'Pertanyaan terlalu cepat. Tunggu beberapa detik sebelum bertanya kembali.'
                                : (data.message || 'Bara belum dapat merespons sekarang. Coba kirim ulang sebentar lagi.')));
                    this.messages.push({ role: 'assistant', message: errMsg });
                } else {
                    this.brief = data.source !== 'gemini';
                    this.messages.push({ role: 'assistant', message: data.reply || 'Coba amati kembali perubahan grafik saat satu variabel kamu geser.' });
                }
            } catch (e) {
                this.messages.push({ role: 'assistant', message: 'Koneksi sedang terganggu. Periksa jaringanmu lalu kirim ulang pertanyaan.' });
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    const box = this.$refs.chatScroll;
                    if (box) box.scrollTop = box.scrollHeight;
                });
            }
        }
    }"
    @keydown.window.escape="if (open) open = false"
    @click.outside="open = false"
    class="{{ $positionClasses }} select-text"
>
    <div
        x-show="open"
        x-cloak
        x-transition
        role="dialog"
        aria-label="Bara AI Pendamping Sokrates"
        class="mb-2.5 w-[calc(100vw-2rem)] sm:w-[370px] rounded-[1.75rem] nyakola-surface overflow-hidden shadow-2xl border border-nyakola-forest/20 flex flex-col max-h-[70vh]"
    >
        <div class="bg-nyakola-forest text-nyakola-cream px-5 py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-nyakola-cream p-1 shrink-0 flex items-center justify-center shadow-sm">
                    <img
                        :src="loading ? @js(asset('images/nyakola/bara_thinking.webp')) : @js(asset('images/nyakola/bara_happy.webp'))"
                        alt="Bara si Badak"
                        class="w-full h-full object-contain select-none"
                    >
                </div>
                <div>
                    <h3 class="font-display font-bold text-sm text-white">Bara — Pendamping Sokrates</h3>
                    <p class="text-[11px] text-nyakola-yellow" x-text="loading ? 'Sedang menyusun pertanyaan penuntun...' : (brief ? 'Mode ringkas' : 'Membaca keadaan studiomu saat ini')"></p>
                </div>
            </div>
            <button type="button" @click="open = false" class="text-xs font-semibold text-nyakola-mint/75 hover:text-white px-2 py-1">Tutup</button>
        </div>

        @if($isAuthenticated)
            <div class="p-3 bg-nyakola-mint/55 border-b border-nyakola-forest/10 space-y-1.5 hc-panel">
                <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-fresh block">Pertanyaan Pemantik</span>
                <div class="space-y-1">
                    @foreach($promptChips as $chip)
                        <button
                            type="button"
                            @click="send(@js($chip))"
                            class="w-full text-left px-3 py-1.5 rounded-xl bg-nyakola-paper hover:bg-nyakola-yellow/40 border border-nyakola-forest/10 text-[11px] font-medium text-nyakola-forest transition hc-ink"
                        >
                            {{ $chip }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div x-ref="chatScroll" class="p-4 space-y-3 overflow-y-auto flex-1 min-h-[160px] max-h-64 bg-nyakola-cream/40">
                <template x-if="messages.length === 0">
                    <div class="p-3.5 rounded-2xl bg-nyakola-mint/60 text-xs text-nyakola-forest leading-relaxed flex items-start gap-3">
                        <x-nyakola-art name="bara-curious" alt="Bara Penasaran" class="w-9 h-9 shrink-0" />
                        <span>Halo, aku Bara. Geser parameter di simulasi dan tanyakan apa saja yang membuatmu penasaran—kita akan mengurainya bersama langkah demi langkah.</span>
                    </div>
                </template>

                <template x-for="(m, idx) in messages" :key="idx">
                    <div :class="m.role === 'user' ? 'ml-8 bg-nyakola-forest text-nyakola-cream' : 'mr-6 bg-nyakola-paper border border-nyakola-forest/10 text-nyakola-forest'" class="p-3.5 rounded-2xl text-xs leading-relaxed">
                        <span class="block text-[10px] font-bold uppercase tracking-wider opacity-65 mb-1" x-text="m.role === 'user' ? 'Kamu' : 'Bara'"></span>
                        <p class="whitespace-pre-line" x-text="m.message"></p>
                    </div>
                </template>

                <div x-show="loading" x-cloak class="p-3 rounded-2xl bg-nyakola-mint/60 text-xs font-semibold text-nyakola-forest animate-pulse">
                    Bara sedang membaca kondisi simulasimu...
                </div>
            </div>

            <p x-show="brief" @if($aiReady) style="display:none" @endif class="px-4 pt-2.5 bg-nyakola-paper text-[11px] text-nyakola-forest/70 leading-relaxed hc-panel hc-muted">
                Bara sedang di mode ringkas (tanpa AI penuh). Jawabannya diambil dari isi modul ini.
            </p>
            <form @submit.prevent="send()" class="p-3 bg-nyakola-paper border-t border-nyakola-forest/10 flex items-center gap-2 hc-panel">
                <input
                    type="text"
                    x-model="input"
                    placeholder="Tanyakan tentang eksperimenmu..."
                    class="flex-1 px-3.5 py-2 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-xs text-nyakola-forest focus:outline-none focus:border-nyakola-fresh"
                >
                <button type="submit" :disabled="loading" class="px-4 py-2 rounded-xl nyakola-btn-primary text-xs">
                    Kirim
                </button>
            </form>
        @else
            <div class="p-5 space-y-3 bg-nyakola-paper text-center">
                <div class="w-14 h-14 mx-auto">
                    <x-nyakola-art name="bara-curious" alt="Masuk untuk bertanya ke Bara" class="w-full h-full" />
                </div>
                <p class="text-xs text-nyakola-forest/80 leading-relaxed">
                    Masuk ke akun NYAKOLA terlebih dahulu untuk berdialog langsung dengan Bara AI sesuai posisi slider simulasimu.
                </p>
                <a href="{{ route('login') }}" class="inline-flex px-5 py-2 rounded-full nyakola-btn-primary text-xs">
                    Masuk Sekarang
                </a>
            </div>
        @endif
    </div>

    <button
        id="tour-studio-bara-trigger"
        type="button"
        @click="open = !open"
        :aria-expanded="open"
        class="inline-flex items-center gap-2 pl-2 pr-4 min-h-11 rounded-full nyakola-btn-secondary text-xs sm:text-sm shadow-xl"
    >
        <span class="w-7 h-7 rounded-full bg-nyakola-cream p-1 flex items-center justify-center shadow-sm">
            <x-nyakola-art name="bara-digital" alt="Bara AI" class="w-full h-full" />
        </span>
        <span>Tanya Bara</span>
    </button>
</div>
