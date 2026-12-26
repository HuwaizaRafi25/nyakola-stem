{{--
    Penjelasan gembok yang menempel di atas tombol terkunci. Satu bentuk untuk halaman materi dan studio.
    Muncul saat disorot kursor, difokus keyboard, atau diketuk; ditutup dengan Esc atau mengetuk di luar.
    Isinya ditempel ke <body> dengan posisi tetap, jadi tidak terpotong wadah yang bisa digulir.

    Props: id (wajib unik), text (pesan dari server), live (ekspresi Alpine untuk pesan yang berubah, opsional).
    Slot berisi tombolnya. Tombol wajib memakai aria-disabled="true" dan aria-describedby="{id}".
--}}
@props(['id', 'text' => '', 'live' => null])
<span x-data="nyakolaLockTip()"
      @pointerenter="if ($event.pointerType === 'mouse') show()" @pointerleave="if ($event.pointerType === 'mouse' && !pinned) hide()"
      @focusin="if ($event.target.matches(':focus-visible')) show()" @focusout="hide()"
      @click="pin()" @keydown.escape="hide()"
      @nyakola-lock-tip.window="if ($event.detail === @js($id)) reveal()"
      {{ $attributes->merge(['class' => 'inline-flex max-w-full']) }}>
    {{ $slot }}
    <template x-teleport="body">
        <span id="{{ $id }}" x-ref="tip" x-show="open" role="tooltip" :style="place" style="display:none"
              class="fixed z-[70] w-max max-w-[min(20rem,calc(100vw-1.5rem))] rounded-2xl bg-nyakola-forest text-nyakola-cream px-4 py-3 text-xs sm:text-sm font-semibold leading-relaxed text-left shadow-xl">
            <span @if($live) x-text="{{ $live }}" @endif>{{ $text }}</span>
            <span aria-hidden="true" class="absolute w-3 h-3 rotate-45 bg-nyakola-forest" :style="arrow"></span>
        </span>
    </template>
</span>

@once
    @push('scripts')
    <script>
        function nyakolaLockTip() {
            return {
                open: false,
                pinned: false,
                place: {},
                arrow: {},
                init() {
                    this.follow = () => { if (this.open) this.position(); };
                    this.outside = (e) => { if (this.open && !this.$root.contains(e.target)) this.hide(); };
                    window.addEventListener('scroll', this.follow, true);
                    window.addEventListener('resize', this.follow);
                    document.addEventListener('pointerdown', this.outside);
                },
                destroy() {
                    window.removeEventListener('scroll', this.follow, true);
                    window.removeEventListener('resize', this.follow);
                    document.removeEventListener('pointerdown', this.outside);
                },
                show() {
                    this.open = true;
                    this.$nextTick(() => this.position());
                },
                hide() { this.open = false; this.pinned = false; },
                pin() { this.pinned = true; this.show(); },
                // Dipanggil dari tombol panah keyboard: tombolnya mungkin belum terlihat di layar.
                reveal() {
                    this.$root.scrollIntoView({ block: 'center' });
                    this.pin();
                },
                position() {
                    const button = this.$root.getBoundingClientRect();
                    const tip = this.$refs.tip;
                    if (!tip || !button.width) return this.hide();
                    if (button.bottom < 0 || button.top > window.innerHeight) return this.hide();
                    const w = tip.offsetWidth, h = tip.offsetHeight, gap = 10, edge = 12;
                    const middle = button.left + button.width / 2;
                    const left = Math.max(edge, Math.min(window.innerWidth - w - edge, middle - w / 2));
                    const above = button.top - h - gap >= edge;
                    this.place = { left: left + 'px', top: (above ? button.top - h - gap : button.bottom + gap) + 'px' };
                    this.arrow = { left: (Math.max(16, Math.min(w - 16, middle - left)) - 6) + 'px', top: above ? 'auto' : '-5px', bottom: above ? '-5px' : 'auto' };
                },
            };
        }
    </script>
    @endpush
@endonce
