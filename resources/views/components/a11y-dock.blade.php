{{-- Widget aksesibilitas. Satu-satunya di NYAKOLA: dipakai layout utama dan Ruang Belajar (learn/player).
     Harus berada di dalam x-data yang memuat nyakolaA11y() (lihat components/a11y-script). --}}
<div class="fixed bottom-4 right-4 z-40" x-data="{ openA11y: false }" @keydown.window.escape="openA11y = false">
    <div class="relative">
        <div
            x-show="openA11y"
            x-cloak
            @click.outside="openA11y = false"
            x-transition
            class="absolute bottom-14 right-0 w-72 max-w-[calc(100vw-2rem)] max-h-[calc(100vh-7rem)] overflow-y-auto rounded-3xl nyakola-surface p-5 z-50 space-y-4 shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-3">
                <span class="font-display font-bold text-sm text-nyakola-forest hc-ink">Aksesibilitas &amp; Suara</span>
                <button type="button" @click="resetA11y()" class="text-xs font-semibold text-nyakola-fresh hover:underline">Setel Ulang</button>
            </div>

            <div class="space-y-3">
                <div>
                    <span class="text-xs font-semibold text-nyakola-forest/75 hc-muted block mb-1.5">Ukuran Huruf</span>
                    <div class="grid grid-cols-3 gap-1.5">
                        <button type="button" @click="setFontScale(0.92)" :class="prefs.fontScale === 0.92 ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-1.5 rounded-lg text-xs font-bold transition">Kecil</button>
                        <button type="button" @click="setFontScale(1)" :class="prefs.fontScale === 1 ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-1.5 rounded-lg text-xs font-bold transition">Standar</button>
                        <button type="button" @click="setFontScale(1.12)" :class="prefs.fontScale === 1.12 ? 'bg-nyakola-forest text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-1.5 rounded-lg text-xs font-bold transition">Besar</button>
                    </div>
                </div>

                <label class="flex items-center justify-between py-1.5 cursor-pointer">
                    <span class="text-xs font-medium text-nyakola-forest hc-ink">Kontras Tinggi</span>
                    <input type="checkbox" x-model="prefs.highContrast" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                </label>

                <label class="flex items-center justify-between py-1.5 cursor-pointer">
                    <span class="text-xs font-medium text-nyakola-forest hc-ink">Spasi Ramah Disleksia</span>
                    <input type="checkbox" x-model="prefs.dyslexia" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                </label>

                <label class="flex items-center justify-between py-1.5 cursor-pointer">
                    <span class="text-xs font-medium text-nyakola-forest hc-ink">Kurangi Animasi Gerak</span>
                    <input type="checkbox" x-model="prefs.reducedMotion" @change="savePrefs(); syncMotionRuntime()" class="w-4 h-4 accent-nyakola-forest rounded">
                </label>

                <button
                    type="button"
                    @click="speakPage()"
                    class="w-full py-2.5 px-4 rounded-xl nyakola-btn-primary text-xs flex items-center justify-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5zM15.54 8.46a5 5 0 010 7.07M19.07 4.93a10 10 0 010 14.14"/>
                    </svg>
                    <span x-text="isSpeaking ? 'Hentikan Narasi' : 'Bacakan Seluruh Halaman'"></span>
                </button>
            </div>
        </div>

        <button
            type="button"
            @click="openA11y = !openA11y"
            :aria-expanded="openA11y"
            class="w-11 h-11 rounded-full bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/20 shadow-md hover:bg-nyakola-mint flex items-center justify-center transition hc-panel"
            aria-label="Pengaturan Aksesibilitas"
            title="Aksesibilitas & Narasi Suara"
        >
            <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <circle cx="12" cy="4.5" r="2"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 9.5h14M12 9.5v4.5m0 0l-3 5.5m3-5.5l3 5.5"/>
            </svg>
        </button>
    </div>
</div>
