{{-- Kartu modul di Peta belajarmu. Variabel: $m (Module), $progressMap, $mapGrade. --}}
@php
    $p = $progressMap[$m->id] ?? null;
    $stage = $p?->stage();
    $pct = $p && $p->topics_total ? (int) round($p->topics_done / $p->topics_total * 100) : null;
@endphp
<a href="{{ route('learn.overview', $m->slug) }}" class="group rounded-2xl overflow-hidden border transition flex flex-col bg-white hc-panel {{ $stage ? 'border-nyakola-fresh/40 hover:border-nyakola-forest' : 'border-nyakola-forest/10 hover:border-nyakola-forest/40' }}">
    <span class="relative block aspect-[16/9] overflow-hidden">
        <x-module-art :module="$m" class="absolute inset-0 w-full h-full transition duration-500 group-hover:scale-[1.03]" />
        <span class="absolute top-2.5 right-2.5 text-[10px] font-bold px-2 py-0.5 rounded-full {{ match($stage) { 'kokoh' => 'bg-nyakola-forest text-nyakola-yellow', 'tuntas' => 'bg-nyakola-fresh text-white', 'paham' => 'bg-nyakola-mint text-nyakola-forest', 'mulai' => 'bg-nyakola-yellow text-nyakola-forest', default => 'bg-white/90 text-nyakola-forest/70' } }}">
            {{ $stage ? \App\Support\Curriculum::stageMeta($stage)['label'] : 'Belum dimulai' }}
        </span>
    </span>
    <span class="p-4 flex flex-col gap-1.5 flex-1">
        <span class="text-[11px] font-bold text-nyakola-fresh">{{ $m->code }}@if($m->grade !== $mapGrade) · Kelas {{ $m->grade }}@endif</span>
        <span class="font-display font-bold text-nyakola-forest leading-snug group-hover:underline underline-offset-4 hc-ink">{{ $m->title }}</span>
        @if($stage === 'mulai' && $pct !== null)
            <span class="mt-auto pt-2 block">
                <span class="block h-1.5 rounded-full bg-nyakola-mint overflow-hidden" aria-label="{{ $pct }}% topik selesai"><span class="block h-full bg-nyakola-fresh" style="width: {{ $pct }}%"></span></span>
            </span>
        @endif
    </span>
</a>
