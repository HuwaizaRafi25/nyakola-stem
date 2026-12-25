{{-- Beda revisi dengan versi terbit. Butuh: $changes (ModuleRevision::diff). --}}
@php
    $rows = array_filter([
        'Identitas' => $changes['identity'] ? implode(', ', $changes['identity']) : null,
        'Materi' => $changes['chapters'] ? implode(', ', $changes['chapters']) : null,
        'Studio 3D dan paket' => $changes['studio'] ? 'Berkas paketnya diganti. Coba studio tiap topik.' : null,
        'Materi pendalaman' => $changes['extra'] ? 'Berkasnya diganti.' : null,
    ]);
    $questionGroups = array_filter([
        'Soal baru' => $changes['added'], 'Soal diubah' => $changes['changed'], 'Soal ditarik' => $changes['removed'],
    ], fn ($q) => $q->isNotEmpty());
@endphp
@if(! $changes['any'])
    <p class="text-sm text-nyakola-forest/75 hc-muted">Belum ada yang berbeda dari versi terbit.</p>
@else
    <dl class="space-y-2 text-sm text-nyakola-forest hc-ink">
        @foreach($rows as $label => $text)
            <div><dt class="font-bold">{{ $label }}</dt><dd class="text-nyakola-forest/80 hc-muted">{{ $text }}</dd></div>
        @endforeach
    </dl>
    @foreach($questionGroups as $label => $list)
        <details class="text-sm text-nyakola-forest hc-ink">
            <summary class="cursor-pointer min-h-11 flex items-center font-bold">{{ $label }} · {{ $list->count() }}</summary>
            <ol class="space-y-2 pl-5 list-decimal text-nyakola-forest/80 hc-muted">
                @foreach($list->take(100) as $q)<li>{{ \Illuminate\Support\Str::limit($q->stem, 200) }}</li>@endforeach
            </ol>
        </details>
    @endforeach
@endif
