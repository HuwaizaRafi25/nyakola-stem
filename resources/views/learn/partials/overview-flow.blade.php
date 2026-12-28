{{-- Alur modul. Siswa melihat progresnya; tamu dan staf melihat silabus.
     Butuh: $rows (label, note, done, url?, cta?, chapters?), $isStudent, $currentIdx (baris "Kamu di sini"), $module, $isOpen, $lastRead.
     Opsional: $topicStatus [urutan => {done, note, locked}] untuk modul topik. Tamu di modul topik juga melihat status dan gemboknya. --}}
<section aria-labelledby="flow-title" class="space-y-4">
    <h2 id="flow-title" class="font-display font-bold text-2xl text-nyakola-forest hc-ink">Alur modul</h2>
    <ol class="relative border-l-2 border-nyakola-forest/10 ml-3 space-y-6">
        @foreach($rows as $i => $r)
            @php
                $isDone = $isStudent && $r['done'];
                $isCurrent = $i === $currentIdx;
            @endphp
            <li class="pl-6 relative">
                <span class="absolute -left-[11px] top-0.5 w-5 h-5 rounded-full border-2 flex items-center justify-center text-[10px] font-bold
                    {{ $isDone ? 'bg-nyakola-fresh border-nyakola-fresh text-white' : ($isCurrent ? 'bg-nyakola-yellow border-nyakola-forest text-nyakola-forest' : 'bg-[#F7F6EC] border-nyakola-forest/20 text-nyakola-forest/40') }}" aria-hidden="true">{{ $isDone ? '✓' : '' }}</span>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-nyakola-forest hc-ink">
                            {{ $r['label'] }}
                            @if($isDone)<span class="sr-only">(selesai)</span>@endif
                            @if($isCurrent)<span class="ml-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-nyakola-yellow text-nyakola-forest align-middle">Kamu di sini</span>@endif
                        </p>
                        <p class="text-sm text-nyakola-forest/65 leading-relaxed hc-muted">{{ $r['note'] }}</p>
                    </div>
                    @if($isStudent && ! empty($r['url']))
                        <a href="{{ $r['url'] }}" class="shrink-0 inline-flex items-center min-h-11 rounded-full {{ $isCurrent ? 'px-5 py-2.5 text-sm nyakola-btn-primary' : 'px-4 py-2 text-xs font-bold bg-white border border-nyakola-forest/15 text-nyakola-forest hover:border-nyakola-forest hc-panel' }}">{{ $r['cta'] }}{{ $isCurrent ? ' →' : '' }}</a>
                    @endif
                </div>
                @if(! empty($r['chapters']))
                    @if($isStudent && ! $isOpen)
                        <p class="mt-3 flex items-center gap-1.5 text-xs font-semibold text-nyakola-forest/65 hc-muted">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2.5"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                            {{ empty($topicStatus) ? 'Semua bab' : 'Topik I' }} terbuka setelah cek awal selesai
                        </p>
                    @endif
                    <ul class="mt-3 rounded-2xl bg-white border border-nyakola-forest/10 divide-y divide-nyakola-forest/10 hc-panel">
                        @foreach($module->chapters as $chap)
                            @php
                                $status = $topicStatus[$chap->order_index] ?? null;
                                $tracked = $isOpen && ($isStudent || ($status !== null && auth()->guest()));
                                $lockedText = $isOpen ? ($status['locked'] ?? null) : null;
                                $canOpen = $isOpen && $lockedText === null;
                                $visited = $tracked && ($status !== null ? $status['done'] : $lastRead >= $chap->order_index);
                                $about = $module->isPackage() ? ($module->topics_json[$chap->order_index - 1]['summary'] ?? null) : null;
                            @endphp
                            <li>
                                <{{ $canOpen ? 'a' : 'div' }} @if($canOpen) href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => $chap->order_index]) }}" @endif
                                    class="flex items-center gap-3 px-4 py-3 {{ $canOpen ? 'hover:bg-nyakola-mint/40 transition' : '' }}">
                                    <span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-bold {{ $visited ? 'bg-nyakola-fresh text-white' : 'bg-nyakola-cream text-nyakola-forest' }}">@if($lockedText)<x-lock-icon class="w-3.5 h-3.5" />@else{{ $visited ? '✓' : $loop->iteration }}@endif</span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-semibold text-nyakola-forest leading-snug hc-ink">{{ $chap->title }}</span>
                                        @if($about)
                                            <span class="block text-xs text-nyakola-forest/70 leading-relaxed mt-0.5 hc-muted">{{ $about }}</span>
                                        @endif
                                        <span class="block text-xs text-nyakola-forest/55 hc-muted">{{ $lockedText ? 'Terkunci. '.$lockedText : ($status !== null && $tracked ? $status['note'] : $chap->reading_minutes.' menit baca') }}</span>
                                    </span>
                                </{{ $canOpen ? 'a' : 'div' }}>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ol>
</section>
