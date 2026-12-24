{{--
    Isi topik dari paket (sudah dibersihkan saat impor: hanya tag sebaris tanpa atribut, SVG tanpa skrip).
    $part = 'awal' (gambar, rumus, istilah) atau 'akhir' (salah paham dan batas berlakunya).
--}}
@php
    $t = $topic ?? [];
@endphp
@if(($part ?? 'awal') === 'awal')
    @if(($t['svg'] ?? '') !== '')
        <figure class="rounded-3xl border border-nyakola-forest/10 bg-nyakola-cream p-4 sm:p-6 space-y-3 hc-panel">
            <div class="[&_svg]:w-full [&_svg]:h-auto [&_svg]:max-h-[22rem]">{!! $t['svg'] !!}</div>
            @if(($t['hook_title'] ?? '') !== '')
                <figcaption class="text-xs sm:text-sm text-nyakola-forest/70 text-center hc-muted">{!! $t['hook_title'] !!}</figcaption>
            @endif
        </figure>
    @endif

    @if(($t['formula'] ?? '') !== '' || !empty($t['glossary']))
        <section class="rounded-3xl bg-nyakola-mint/60 border border-nyakola-fresh/15 p-6 sm:p-8 space-y-6 hc-panel">
            @if(($t['formula'] ?? '') !== '')
                <div class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-[0.18em] text-nyakola-fresh">{{ ($module->strand ?? null) === 'technology' ? 'Pola kunci' : 'Rumus kunci' }}</span>
                    <p class="font-display text-2xl sm:text-3xl font-extrabold text-nyakola-forest leading-snug hc-ink">{!! $t['formula'] !!}</p>
                    @if(($t['formula_desc'] ?? '') !== '')
                        <p class="text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-muted">{!! $t['formula_desc'] !!}</p>
                    @endif
                </div>
            @endif
            @if(!empty($t['glossary']))
                <div class="space-y-3">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Istilah penting</h2>
                    <dl class="grid sm:grid-cols-2 gap-3">
                        @foreach($t['glossary'] as [$term, $meaning])
                            <div class="p-4 rounded-2xl bg-nyakola-paper border border-nyakola-forest/10 hc-panel">
                                <dt class="font-bold text-nyakola-forest hc-ink">{!! $term !!}</dt>
                                <dd class="text-sm text-nyakola-forest/75 leading-relaxed mt-1 hc-muted">{!! $meaning !!}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
        </section>
    @endif
@else
    @if(($t['misconception'] ?? '') !== '')
        <x-maskot-bicara art="bara-observing" name="Bara" label="Hati-hati salah paham">{!! $t['misconception'] !!}</x-maskot-bicara>
    @endif
    @if(($t['limit'] ?? '') !== '')
        <aside class="p-5 rounded-2xl border border-dashed border-nyakola-forest/25 text-sm sm:text-base text-nyakola-forest/80 leading-relaxed hc-panel">
            <strong class="text-nyakola-forest hc-ink">Batas berlakunya.</strong> {!! $t['limit'] !!}
        </aside>
    @endif
@endif
