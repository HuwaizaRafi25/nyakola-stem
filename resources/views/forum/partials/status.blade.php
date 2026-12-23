{{-- Status jawaban (3 tingkat) dan sematan. $thread dimuat dengan scope withAnswerStatus(). --}}
@php
    [$statusLabel, $statusClass] = match ($thread->answerStatus()) {
        \App\Models\ForumThread::STATUS_CHECKED => ['✓ Diperiksa mentor', 'bg-nyakola-forest text-nyakola-cream'],
        \App\Models\ForumThread::STATUS_ANSWERED => ['Ada jawaban', 'bg-nyakola-mint text-nyakola-forest'],
        default => ['Menunggu jawaban', 'bg-nyakola-yellow/25 text-nyakola-forest'],
    };
@endphp
<span class="px-2.5 py-0.5 rounded-full border border-transparent text-[11px] font-bold hc-panel {{ $statusClass }}">{{ $statusLabel }}</span>
@if($thread->is_pinned)
    <span class="px-2.5 py-0.5 rounded-full border border-nyakola-forest/20 text-[11px] font-bold text-nyakola-forest hc-panel">Disematkan</span>
@endif
