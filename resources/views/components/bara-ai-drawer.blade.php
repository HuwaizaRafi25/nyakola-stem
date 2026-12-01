@props(['module', 'chatLogs'])

@php
    $promptChips = $module->simulation_config_json['prompt_chips'] ?? [
        'Jelaskan prinsip kerja utama modul ini dengan perumpamaan sederhana.',
        'Berdasarkan posisi sliderku saat ini, variabel apa yang paling berpengaruh?'
    ];
    $initialMessages = $chatLogs->map(fn($c) => ['role' => $c->role, 'message' => $c->message])->values();
@endphp

<div
    x-data="{
        open: false,
        loading: false,
        input: '',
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
                const res = await fetch(@js(route('learn.ai-chat', $module->slug)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ message: text, simulation_state: simState })
                });
                const data = await res.json();
                this.messages.push({ role: 'assistant', message: data.reply || 'Coba amati kembali perubahan grafik saat satu variabel kamu geser.' });
            } catch (e) {
                this.messages.push({ role: 'assistant', message: 'Koneksi sedang padat. Coba perhatikan perubahan angka daya saat variabel utamamu diubah.' });
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    const box = this.$refs.chatScroll;
                    if (box) box.scrollTop = box.scrollHeight;
                });
            }
        }
    }"
    class="fixed bottom-5 right-5 z-40"
>
    <div
        x-show="open"
        x-transition
        class="mb-3 w-[calc(100vw-2.5rem)] sm:w-[400px] rounded-[2rem] nyakola-surface overflow-hidden shadow-2xl border border-nyakola-forest/20 flex flex-col max-h-[78vh]"
        style="display: none;"
    >
        <div class="bg-nyakola-forest text-nyakola-cream px-5 py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-nyakola-cream p-1 shrink-0 flex items-center justify-center shadow-sm">
                    <img
                        :src="loading ? @js(asset('images/nyakola/bara_thinking.webp')) : @js(asset('images/nyakola/bara_happy.webp'))"
                        alt="Bara si Badak"
                        class="w-full h-full object-contain select-none"
                    >
                </div>
                <div>
                    <h3 class="font-display font-bold text-sm text-white">Bara — Pendamping Sokrates</h3>
                    <p class="text-[11px] text-nyakola-yellow" x-text="loading ? 'Sedang menyusun pertanyaan penuntun...' : 'Terhubung langsung ke slider simulasimu'"></p>
                </div>
            </div>
            <button type="button" @click="open = false" class="text-xs font-semibold text-nyakola-mint/75 hover:text-white">Tutup</button>
        </div>

        <div class="p-3.5 bg-nyakola-mint/55 border-b border-nyakola-forest/10 space-y-1.5 hc-panel">
            <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-fresh block">Pertanyaan Pemantik</span>
            <div class="space-y-1.5">
                @foreach($promptChips as $chip)
                    <button
                        type="button"
                        @click="send(@js($chip))"
                        class="w-full text-left px-3 py-2 rounded-xl bg-nyakola-paper hover:bg-nyakola-yellow/40 border border-nyakola-forest/10 text-[11px] font-medium text-nyakola-forest transition hc-ink"
                    >
                        {{ $chip }}
                    </button>
                @endforeach
            </div>
        </div>

        <div x-ref="chatScroll" class="p-4 space-y-3 overflow-y-auto flex-1 min-h-[180px] max-h-72 bg-nyakola-cream/40">
            <template x-if="messages.length === 0">
                <div class="p-4 rounded-2xl bg-nyakola-mint/60 text-xs text-nyakola-forest leading-relaxed flex items-start gap-3">
                    <x-nyakola-art name="bara-curious" alt="Bara Penasaran" class="w-10 h-10 shrink-0" />
                    <span>Halo, aku Bara. Geser parameter di simulasi dan tanyakan hal yang membuatmu penasaran—kita akan mengurainya bersama langkah demi langkah.</span>
                </div>
            </template>

            <template x-for="(m, idx) in messages" :key="idx">
                <div :class="m.role === 'user' ? 'ml-8 bg-nyakola-forest text-nyakola-cream' : 'mr-6 bg-nyakola-paper border border-nyakola-forest/10 text-nyakola-forest'" class="p-3.5 rounded-2xl text-xs leading-relaxed">
                    <span class="block text-[10px] font-bold uppercase tracking-wider opacity-65 mb-1" x-text="m.role === 'user' ? 'Kamu' : 'Bara'"></span>
                    <p x-text="m.message"></p>
                </div>
            </template>

            <div x-show="loading" class="p-3 rounded-2xl bg-nyakola-mint/60 text-xs font-semibold text-nyakola-forest animate-pulse" style="display: none;">
                Bara sedang membaca kondisi simulasimu...
            </div>
        </div>

        <form @submit.prevent="send()" class="p-3 bg-nyakola-paper border-t border-nyakola-forest/10 flex items-center gap-2 hc-panel">
            <input
                type="text"
                x-model="input"
                placeholder="Tanyakan tentang eksperimenmu..."
                class="flex-1 px-3.5 py-2.5 rounded-xl bg-nyakola-cream/70 border border-nyakola-forest/15 text-xs text-nyakola-forest focus:outline-none focus:border-nyakola-fresh"
            >
            <button type="submit" :disabled="loading" class="px-4 py-2.5 rounded-xl nyakola-btn-primary text-xs">
                Kirim
            </button>
        </form>
    </div>

    <button
        type="button"
        @click="open = !open"
        class="inline-flex items-center gap-2.5 pl-2.5 pr-5 py-2 rounded-full nyakola-btn-primary text-xs sm:text-sm shadow-xl"
    >
        <span class="w-8 h-8 rounded-full bg-nyakola-cream p-1 flex items-center justify-center shadow-sm">
            <x-nyakola-art name="bara-digital" alt="Bara AI" class="w-full h-full" />
        </span>
        <span>Tanya Bara AI</span>
    </button>
</div>
