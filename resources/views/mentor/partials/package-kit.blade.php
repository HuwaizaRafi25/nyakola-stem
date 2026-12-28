{{--
    Tiga langkah menyusun paket dengan chat AI.
    Hanya dipakai di Langkah 2 Studio Modul. $prompt: prompt terisi. $promptReady: langkah 1 sudah lengkap dan tersimpan.
--}}
@php
    $iconDownload = '<svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 3v9m0 0 3.5-3.5M10 12 6.5 8.5M4 16h12"/></svg>';
    $iconCopy = '<svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="7" width="10" height="10" rx="2"/><path d="M13 4.5V4a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h.5"/></svg>';
    $kitButton = 'inline-flex items-center gap-2 min-h-11 px-4 py-2 rounded-full bg-white text-nyakola-forest text-sm font-bold border border-nyakola-forest/25 hover:bg-nyakola-cream transition';
@endphp
<section class="rounded-[2rem] nyakola-surface-mint p-6 sm:p-7 space-y-5 hc-panel" aria-labelledby="kit-title">
    <div class="space-y-1.5">
        <h3 id="kit-title" class="font-display font-bold text-xl text-nyakola-forest hc-ink">Kit produksi paket</h3>
        <p class="text-sm text-nyakola-forest/75 leading-relaxed hc-muted">Kamu tidak perlu bisa membuat kode. Chat AI seperti Gemini, ChatGPT, atau Claude yang menyusun berkasnya, lalu kamu memeriksa isinya.</p>
    </div>
    <ol class="space-y-5">
        <li class="flex gap-3">
            <span class="shrink-0 w-7 h-7 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold flex items-center justify-center" aria-hidden="true">1</span>
            <div class="min-w-0 space-y-2">
                <p class="text-sm text-nyakola-forest leading-relaxed hc-ink"><strong>Unduh modul acuan.</strong> Berkas ini menjadi contoh susunan dan gaya bagi AI.</p>
                <a href="{{ route('mentor.studio.kit', 'referensi-hukum-newton') }}" download class="{{ $kitButton }}">{!! $iconDownload !!} Unduh modul acuan Hukum Newton</a>
            </div>
        </li>
        <li class="flex gap-3">
            <span class="shrink-0 w-7 h-7 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold flex items-center justify-center" aria-hidden="true">2</span>
            <div class="min-w-0 flex-1 space-y-2">
                <p class="text-sm text-nyakola-forest leading-relaxed hc-ink"><strong>Salin prompt dan kirim di chat AI.</strong> Buka chat baru, lampirkan modul acuan, lalu tempel promptnya.</p>
                @if($promptReady)
                    <div class="space-y-2" x-data="{
                        copied: false, open: false,
                        async copy() {
                            const box = this.$refs.prompt;
                            try { await navigator.clipboard.writeText(box.value); }
                            catch (e) {
                                this.open = true;
                                await this.$nextTick();
                                box.focus(); box.select();
                                if (! document.execCommand('copy')) return;
                            }
                            this.copied = true;
                            setTimeout(() => this.copied = false, 3000);
                        },
                    }">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="copy()" class="inline-flex items-center gap-2 min-h-11 px-5 py-2 rounded-full nyakola-btn-secondary text-sm">{!! $iconCopy !!} <span x-text="copied ? '✓ Prompt tersalin' : 'Salin prompt modul ini'" aria-live="polite">Salin prompt modul ini</span></button>
                            <button type="button" @click="open = !open" :aria-expanded="open" class="inline-flex items-center min-h-11 px-3 text-sm font-bold text-nyakola-forest underline underline-offset-4 hc-ink" x-text="open ? 'Tutup isi prompt' : 'Lihat isi prompt'">Lihat isi prompt</button>
                        </div>
                        <p class="text-xs text-nyakola-forest/65 leading-relaxed hc-muted">Sudah berisi kode, kelas, rumpun, judul, pertanyaan pembuka, dan tujuan belajar {{ $module->code }}. Bila Langkah 1 diubah, simpan dulu lalu salin ulang.</p>
                        <textarea x-ref="prompt" x-show="open" style="display:none" readonly rows="12" aria-label="Isi prompt modul ini" class="w-full px-4 py-3 rounded-2xl border border-nyakola-forest/15 bg-white text-xs leading-relaxed">{{ $prompt }}</textarea>
                    </div>
                @else
                    <div class="flex items-start gap-3 rounded-2xl border border-dashed border-nyakola-forest/25 bg-nyakola-forest/5 px-4 pt-3 pb-1 hc-panel" data-prompt="terkunci">
                        <x-lock-icon class="mt-0.5 text-nyakola-forest/60" />
                        <div class="min-w-0">
                            <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-ink">Lengkapi dan simpan Langkah 1 dulu, nanti prompt modulmu otomatis terisi dan siap disalin di sini.</p>
                            <a href="#langkah-1" @click="identityOpen = true" class="inline-flex items-center min-h-11 text-sm font-bold text-nyakola-forest underline underline-offset-4 hc-ink">↑ Ke Langkah 1</a>
                        </div>
                    </div>
                @endif
            </div>
        </li>
        <li class="flex gap-3">
            <span class="shrink-0 w-7 h-7 rounded-full bg-nyakola-forest text-nyakola-cream text-xs font-bold flex items-center justify-center" aria-hidden="true">3</span>
            <p class="text-sm text-nyakola-forest leading-relaxed hc-ink"><strong>Unggah berkas hasilnya di bawah ini.</strong> Simpan jawaban AI sebagai satu berkas berakhiran .html, buka di Chrome, dan coba misinya sampai gagal dan berhasil. Kalau sudah pas, unggah.</p>
        </li>
    </ol>
</section>
