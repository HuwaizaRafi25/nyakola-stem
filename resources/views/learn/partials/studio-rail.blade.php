{{--
    Rel kiri Studio NYAKOLA: satu bentuk untuk studio modul bab (learn/simulation) dan modul topik (learn/topic-studio).
    Butuh $module, $canManageModule, $isPreviewMode, $readUrl, $readLabel, dan state Alpine a11yOpen di halaman.
--}}
{{-- ===================================================================== --}}
{{-- 1. LEFT SLIM NAVIGATION RAIL                                          --}}
{{-- ===================================================================== --}}
<aside class="lg:w-16 bg-nyakola-forest text-nyakola-paper flex lg:flex-col items-center justify-between gap-2 px-2 lg:px-3 py-2 lg:py-4 shrink-0 z-30 shadow-lg">
    <div class="flex lg:flex-col items-center gap-1 lg:gap-3">
        <a href="{{ $canManageModule ? $module->manageUrl() : route('learn.overview', $module->slug) }}"
           title="{{ $canManageModule ? ($module->isPackage() ? 'Kembali ke Studio Modul' : 'Kembali ke kelola modul') : 'Kembali ke ringkasan modul' }}" aria-label="{{ $canManageModule ? ($module->isPackage() ? 'Kembali ke Studio Modul' : 'Kembali ke kelola modul') : 'Kembali ke ringkasan modul' }}"
           class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl bg-white/10 hover:bg-nyakola-yellow hover:text-nyakola-forest flex items-center justify-center transition font-bold text-sm">
            ←
        </a>

        <div class="hidden lg:block w-8 h-px bg-white/15 my-1"></div>

        <a href="{{ route('learn.overview', $module->slug) }}"
           title="Ringkasan modul" aria-label="Ringkasan modul"
           class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl hover:bg-white/10 flex flex-col items-center justify-center transition text-white/80 hover:text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        </a>

        <a href="{{ $readUrl }}"
           title="{{ $readLabel }}" aria-label="{{ $readLabel }}"
           class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl hover:bg-white/10 flex flex-col items-center justify-center transition text-white/80 hover:text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
        </a>

        <span title="Studio"
              class="hidden lg:flex w-11 h-11 lg:w-10 lg:h-10 rounded-xl bg-nyakola-coral text-white items-center justify-center shadow-md ring-2 ring-nyakola-yellow/60">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
        </span>

        <a href="{{ route('forum.index', ['modul' => $module->slug]) }}"
           title="Pertanyaan modul ini di Balai Karsa" aria-label="Pertanyaan modul ini di Balai Karsa"
           class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl hover:bg-white/10 flex flex-col items-center justify-center transition text-white/80 hover:text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/></svg>
        </a>
    </div>

    <div class="flex lg:flex-col items-center gap-1 lg:gap-2.5 relative">
        <button type="button"
                onclick="if (window.startNyakolaStudioTour) window.startNyakolaStudioTour(true)"
                title="Cara memakai studio" aria-label="Cara memakai studio"
                class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl bg-white/10 hover:bg-nyakola-yellow hover:text-nyakola-forest flex items-center justify-center text-xs font-extrabold transition">
            ?
        </button>

        {{-- Relocated Accessibility Trigger inside Studio Rail --}}
        <button type="button"
                @click="a11yOpen = !a11yOpen"
                title="Aksesibilitas studio" aria-label="Aksesibilitas studio"
                class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-xs font-extrabold transition"
                :class="a11yOpen ? 'bg-nyakola-yellow text-nyakola-forest' : ''">
            Aa
        </button>

        <a href="{{ $isPreviewMode ? (auth()->user()?->isAdmin() ? route('admin.dashboard') : route('mentor.dashboard')) : route('modules.index') }}"
           title="{{ $isPreviewMode ? 'Kembali ke dasbor staf' : 'Semua modul NYAKOLA' }}" aria-label="{{ $isPreviewMode ? 'Kembali ke dasbor staf' : 'Semua modul NYAKOLA' }}"
           class="w-11 h-11 lg:w-10 lg:h-10 rounded-xl hover:bg-white/10 flex items-center justify-center text-white/75 hover:text-white transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
        </a>

        {{-- Studio Aksesibilitas Popover (anchored safely on mobile & desktop) --}}
        <div x-show="a11yOpen"
             x-cloak
             @click.away="a11yOpen = false"
             role="dialog"
             aria-modal="true"
             class="fixed top-14 right-3 lg:top-auto lg:right-auto lg:left-20 lg:bottom-6 w-72 bg-white text-nyakola-forest rounded-2xl shadow-2xl border border-nyakola-forest/15 p-4 z-50 text-left space-y-3 hc-panel">
            <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-2">
                <span class="font-bold text-xs uppercase tracking-wider hc-ink">Aksesibilitas studio</span>
                <button type="button" @click="a11yOpen = false" class="text-xs font-bold opacity-60 hover:opacity-100 hc-ink">✕</button>
            </div>
            <label class="flex items-center justify-between text-xs font-semibold cursor-pointer hc-ink">
                <span>Huruf ramah disleksia</span>
                <input type="checkbox" x-model="prefs.dyslexia" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
            </label>
            <label class="flex items-center justify-between text-xs font-semibold cursor-pointer hc-ink">
                <span>Kontras tinggi</span>
                <input type="checkbox" x-model="prefs.highContrast" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
            </label>
            <label class="flex items-center justify-between text-xs font-semibold cursor-pointer hc-ink">
                <span>Kurangi gerak</span>
                <input type="checkbox" x-model="prefs.reducedMotion" @change="savePrefs(); syncMotionRuntime()" class="w-4 h-4 accent-nyakola-forest rounded">
            </label>
            <div class="flex items-center justify-between text-xs font-semibold">
                <span>Ukuran teks</span>
                <div class="flex gap-1">
                    <button type="button" @click="setFontScale(0.92)" class="px-2 py-1 rounded border text-[11px]" :class="prefs.fontScale <= 0.94 ? 'bg-nyakola-forest text-white' : ''">A-</button>
                    <button type="button" @click="setFontScale(1)" class="px-2 py-1 rounded border text-[11px]" :class="prefs.fontScale === 1 ? 'bg-nyakola-forest text-white' : ''">A</button>
                    <button type="button" @click="setFontScale(1.12)" class="px-2 py-1 rounded border text-[11px]" :class="prefs.fontScale >= 1.1 ? 'bg-nyakola-forest text-white' : ''">A+</button>
                </div>
            </div>
            <div class="flex gap-2 pt-1">
                <button type="button" @click="speakPage()" class="flex-1 py-1.5 rounded-lg bg-nyakola-mint text-[11px] font-bold">Bacakan</button>
                <button type="button" @click="resetA11y()" class="px-3 py-1.5 rounded-lg bg-nyakola-paper text-[11px] font-bold">Setel ulang</button>
            </div>
        </div>
    </div>
</aside>
