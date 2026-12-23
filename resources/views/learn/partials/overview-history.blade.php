@if($attempts->isNotEmpty())
    <section aria-labelledby="hist-title" class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-6 space-y-3 hc-panel">
        <h2 id="hist-title" class="font-display font-bold text-lg text-nyakola-forest hc-ink">Riwayat</h2>
        <ul class="divide-y divide-nyakola-forest/10">
            @foreach($attempts as $a)
                <li class="py-2.5 flex items-center justify-between gap-3 text-sm">
                    <span>
                        <span class="font-semibold text-nyakola-forest hc-ink">{{ $a->kind === 'mastery' ? 'Ujian Ketuntasan' : 'Latihan Asah' }}</span>
                        <span class="block text-xs text-nyakola-forest/60 hc-muted">{{ $a->submitted_at?->translatedFormat('j M Y') }}</span>
                    </span>
                    <a href="{{ route('assess.result', $a) }}" class="font-bold hc-ink {{ ($a->result_json['passed'] ?? false) ? 'text-nyakola-fresh' : 'text-nyakola-forest' }}">{{ $a->score }}%</a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
