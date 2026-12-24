@props([
    'key',              // kunci localStorage; naikkan versinya bila isi panduan berubah
    'title',
    'intro' => null,
    'steps' => [],      // list of ['title' => ..., 'body' => ...]
    'cta' => 'Mengerti, mulai',
    'auto' => true,     // tampil otomatis pada kunjungan pertama
    'seenUrl' => null,  // bila diisi, server yang menentukan lewat 'auto' dan dicatat sekali per akun
    'reopen' => true,   // halaman ini punya tombol ? untuk membuka lagi
])
{{--
    Panduan halaman bergaya NYAKOLA. Muncul sekali pada kunjungan pertama, dan bisa dibuka lagi kapan saja:
    window.dispatchEvent(new CustomEvent('nyakola-guide'))
    Jangan memakai pustaka tur pihak ketiga; lihat DESIGN.md bagian "Panduan dan bantuan".
--}}
<div x-data="{
        open: false,
        storeKey: 'nyakola_guide_' + @js($key),
        init() {
            @if($auto && $seenUrl)
            setTimeout(() => {
                this.open = true;
                fetch(@js($seenUrl), { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } }).catch(() => {});
            }, 400);
            @elseif($auto)
            try { if (!localStorage.getItem(this.storeKey)) { setTimeout(() => this.open = true, 400); } } catch (e) {}
            @endif
        },
        close() { this.open = false; try { localStorage.setItem(this.storeKey, '1'); } catch (e) {} }
    }"
    @nyakola-guide.window="open = true"
    @keydown.escape.window="if (open) close()">
    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[80] bg-nyakola-forest/60 backdrop-blur-sm flex items-end sm:items-center justify-center p-3 sm:p-6" @click.self="close()">
        <section role="dialog" aria-modal="true" aria-labelledby="guide-title-{{ $key }}"
                 class="w-full max-w-lg rounded-[2rem] bg-nyakola-paper text-nyakola-forest shadow-2xl overflow-hidden">
            <header class="bg-nyakola-forest text-nyakola-cream px-6 sm:px-8 py-5">
                <p class="text-[11px] font-bold tracking-wide text-nyakola-yellow">Cara memakai halaman ini</p>
                <h2 id="guide-title-{{ $key }}" class="font-display font-extrabold text-xl sm:text-2xl leading-tight">{{ $title }}</h2>
                @if($intro)
                    <p class="mt-1.5 text-sm text-nyakola-cream/85 leading-relaxed">{{ $intro }}</p>
                @endif
            </header>
            <ol class="px-6 sm:px-8 py-5 space-y-4 max-h-[60vh] overflow-y-auto">
                @foreach($steps as $i => $s)
                    <li class="flex gap-3.5">
                        <span class="shrink-0 w-7 h-7 rounded-full bg-nyakola-mint text-nyakola-forest font-display font-extrabold text-sm flex items-center justify-center">{{ $i + 1 }}</span>
                        <div class="space-y-0.5">
                            <p class="font-bold text-sm">{{ $s['title'] }}</p>
                            <p class="text-sm text-nyakola-forest/75 leading-relaxed">{{ $s['body'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <footer class="px-6 sm:px-8 pb-6 flex items-center justify-between gap-3">
                <span class="text-[11px] text-nyakola-forest/60">@if($reopen)Buka lagi lewat tombol <strong>?</strong>@endif</span>
                <button type="button" @click="close()" x-effect="if (open) $nextTick(() => $el.focus())" class="px-5 py-2.5 min-h-[44px] rounded-full bg-nyakola-forest text-nyakola-cream font-bold text-sm hover:bg-nyakola-forest/90 transition">{{ $cta }}</button>
            </footer>
        </section>
    </div>
</div>
