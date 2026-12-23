@props(['art', 'name', 'label' => null])
{{-- Balon bicara tokoh: gambar di kiri, ucapan di kanan. Gaya sama dengan halaman perkenalan (/mulai). --}}
<aside {{ $attributes->merge(['class' => 'flex items-center gap-3 sm:gap-4']) }}>
    <span class="w-14 h-14 sm:w-16 sm:h-16 shrink-0"><x-nyakola-art :name="$art" alt="" class="w-full h-full" /></span>
    <div class="nyakola-bubble hc-panel min-w-0 flex-1 space-y-1">
        <p class="text-xs font-bold text-nyakola-fresh hc-ink">{{ $name }}@if($label)<span class="text-nyakola-forest/65 hc-muted"> · {{ $label }}</span>@endif</p>
        <div class="text-sm sm:text-base text-nyakola-forest/90 leading-relaxed hc-ink">{{ $slot }}</div>
    </div>
</aside>
