@extends('layouts.app')

@section('content')
@php
    $r = $attempt->result_json ?? [];
    $isDrill = $attempt->kind === 'drill';
    $passed = (bool) ($r['passed'] ?? false);
    $stage = $progress?->stage() ?? 'mulai';
    $stages = ['mulai', 'paham', 'tuntas', 'kokoh'];
    $learnUrl = route('learn.overview', $module->slug);
    $quadrantLabels = [
        'mastery' => [\App\Support\Confidence::LABELS['mastery'], 'bg-nyakola-mint text-nyakola-forest'],
        'lucky_guess' => [\App\Support\Confidence::LABELS['lucky_guess'], 'bg-nyakola-paper border border-nyakola-forest/15 text-nyakola-forest'],
        'knowledge_gap' => [\App\Support\Confidence::LABELS['knowledge_gap'], 'bg-nyakola-cream text-nyakola-forest'],
        'critical_misconception' => [\App\Support\Confidence::LABELS['critical_misconception'], 'bg-nyakola-coral/15 text-nyakola-forest'],
    ];
    $displayText = function ($item, $answer) {
        if ($answer === null || $answer === '' || $answer === []) return '—';
        $opts = collect($item->options_json ?? []);
        if (is_array($answer)) return $opts->whereIn('key', $answer)->pluck('text')->implode('; ');
        return $opts->firstWhere('key', $answer)['text'] ?? (string) $answer;
    };
    $nextRecall = $progress?->mastered_at && ! $progress->durable_at ? $progress->mastered_at->copy()->addDays(\App\Support\Curriculum::DURABLE_GAP_DAYS) : null;
@endphp

<div class="max-w-5xl mx-auto px-5 sm:px-8 py-10 lg:py-14 space-y-10">
    <a href="{{ $learnUrl }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-nyakola-forest/80 hover:text-nyakola-forest">← {{ $module->code }} · {{ $module->title }}</a>

    {{-- Ringkasan --}}
    <section class="rounded-[2rem] {{ $passed ? 'bg-nyakola-forest text-nyakola-cream' : 'nyakola-surface' }} p-7 sm:p-10 grid gap-8 md:grid-cols-[1fr_auto] items-center">
        <div class="space-y-3">
            <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $passed ? 'text-nyakola-yellow' : 'text-nyakola-fresh' }}">
                {{ $isDrill ? 'Hasil Latihan Asah' : 'Hasil Ujian Ketuntasan' }}
            </p>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight {{ $passed ? 'text-white' : 'text-nyakola-forest' }}">
                @if($isDrill)
                    {{ $r['correct'] ?? 0 }} dari {{ $r['graded'] ?? 0 }} soal tepat
                @elseif($passed)
                    Kamu tuntas di {{ $module->code }}
                @else
                    Belum tuntas, dan itu informasi yang berharga
                @endif
            </h1>
            <p class="text-sm sm:text-base leading-relaxed {{ $passed ? 'text-nyakola-mint/90' : 'text-nyakola-forest/80' }} max-w-2xl">
                @if($isDrill)
                    Latihan tidak memengaruhi status modul. Soal yang belum tepat akan muncul lagi di latihan berikutnya sampai kamu menguasainya.
                @elseif($passed)
                    Skor {{ $attempt->score }}% tanpa satu pun jawaban salah yang kamu yakini. Pemahaman yang kuat diuji oleh waktu:
                    @if($nextRecall) kerjakan uji ingatan mulai {{ $nextRecall->translatedFormat('l, j F') }} dengan soal yang berbeda. @else pemahamanmu sudah teruji lebih dari sekali. @endif
                @else
                    Syarat tuntas: skor minimal {{ $passScore }}% dan tidak ada jawaban salah yang kamu tandai "Sangat yakin".
                    @if(! empty($r['critical'])) Ada {{ count($r['critical']) }} konsep yang kamu yakini tetapi belum tepat. Itu yang paling penting diperbaiki. @endif
                @endif
            </p>
            @if(($r['pending_essays'] ?? 0) > 0)
                <p class="text-sm {{ $passed ? 'text-nyakola-yellow' : 'text-nyakola-fresh' }} font-semibold">{{ $r['pending_essays'] }} uraian untuk perbandingan mandiri (penilai AI sedang tidak aktif). Cocokkan dengan jawaban model di bawah; soal itu tidak dihitung ke skor.</p>
            @endif
        </div>
        <dl class="grid grid-cols-2 md:grid-cols-1 gap-3 min-w-[11rem]">
            <div class="rounded-2xl px-5 py-4 {{ $passed ? 'bg-white/10' : 'bg-nyakola-mint/60' }}">
                <dt class="text-xs font-semibold opacity-80">Skor</dt>
                <dd class="font-display font-extrabold text-4xl tabular-nums">{{ $attempt->score }}%</dd>
                @if($previous)
                    @php $delta = $attempt->score - $previous->score; @endphp
                    <dd class="text-xs font-semibold opacity-80">{{ $delta >= 0 ? '+' : '' }}{{ $delta }} dari sebelumnya</dd>
                @endif
            </div>
            <div class="rounded-2xl px-5 py-4 {{ $passed ? 'bg-white/10' : 'bg-nyakola-mint/60' }}">
                <dt class="text-xs font-semibold opacity-80" title="Skor keyakinan: 100 bila semua tepat dan kamu yakin; turun tajam bila salah padahal sangat yakin.">Skor keyakinan</dt>
                <dd class="font-display font-extrabold text-4xl tabular-nums">{{ $attempt->cbm_index !== null ? (int) round($attempt->cbm_index) : '—' }}</dd>
            </div>
        </dl>
    </section>

    {{-- Tangga penguasaan. Latihan Asah tidak mengubah status, jadi tangganya tidak ditampilkan di sana. --}}
    @if($progress && ! $isDrill)
        <section aria-labelledby="ladder-title" class="space-y-4">
            <h2 id="ladder-title" class="font-display font-bold text-xl text-nyakola-forest">Posisimu di modul ini</h2>
            <ol class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($stages as $i => $s)
                    @php $reached = array_search($stage, $stages) >= $i; $meta = \App\Support\Curriculum::stageMeta($s); @endphp
                    <li class="rounded-2xl p-4 border-2 {{ $stage === $s ? 'border-nyakola-forest bg-nyakola-mint' : ($reached ? 'border-nyakola-fresh/30 bg-nyakola-paper' : 'border-dashed border-nyakola-forest/20') }}">
                        <p class="text-sm font-bold {{ $reached ? 'text-nyakola-forest' : 'text-nyakola-forest/70' }} hc-ink">{{ $i + 1 }}. {{ $meta['label'] }}</p>
                        @if($stage === $s)
                            <p class="text-xs mt-1 text-nyakola-forest/80 leading-relaxed hc-muted">{{ $meta['note'] }}</p>
                        @elseif(! $reached)
                            <p class="text-xs mt-1 text-nyakola-forest/75 leading-relaxed hc-muted">{{ $meta['unlock'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Langkah berikutnya --}}
    <section class="flex flex-wrap items-center gap-3">
        @if($isDrill)
            <a href="{{ route('assess.start', [$module->slug, 'drill']) }}{{ $attempt->topic_index !== null ? '?topik='.($attempt->topic_index + 1) : '' }}" class="inline-flex items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-primary text-sm">Latihan lagi</a>
            <a href="{{ $learnUrl }}" class="inline-flex items-center min-h-11 px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Kembali ke ringkasan modul</a>
        @elseif($passed)
            <a href="{{ route('dashboard') }}" class="px-6 py-3 rounded-full nyakola-btn-primary text-sm">Kembali ke dasbor</a>
            <a href="{{ route('forum.index') }}" class="px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Bantu teman di Balai Karsa</a>
        @else
            <a href="{{ route('assess.start', [$module->slug, 'drill']) }}" class="px-6 py-3 rounded-full nyakola-btn-primary text-sm">Latihan Asah dulu</a>
            <a href="{{ $learnUrl }}" class="px-6 py-3 rounded-full nyakola-btn-secondary text-sm">Ulangi bagian modul</a>
        @endif
    </section>

    {{-- Refleksi --}}
    <section class="nyakola-surface-mint rounded-[2rem] p-6 sm:p-8 space-y-4">
        <h2 class="font-display font-bold text-xl text-nyakola-forest">Satu kalimat untuk dirimu sendiri</h2>
        @if($attempt->reflection)
            <blockquote class="border-l-4 border-nyakola-fresh pl-4 text-nyakola-forest/90 leading-relaxed">{{ $attempt->reflection }}</blockquote>
        @else
            <form method="POST" action="{{ route('assess.reflect', $attempt) }}" class="space-y-3">
                @csrf
                <label for="reflection" class="block text-sm text-nyakola-forest/85 leading-relaxed">
                    {{ $passed ? 'Apa yang membuat pemahamanmu kali ini lebih kuat daripada sebelumnya?' : 'Apa satu hal yang akan kamu lakukan berbeda sebelum mencoba lagi?' }}
                    Catatan ini hanya untukmu dan muncul lagi sebelum ujian berikutnya.
                </label>
                <textarea id="reflection" name="reflection" rows="3" minlength="10" maxlength="1200" required class="w-full px-4 py-3 rounded-2xl border-2 border-nyakola-forest/15 bg-white focus:border-nyakola-forest focus:outline-none"></textarea>
                <button type="submit" class="px-5 py-2.5 rounded-full nyakola-btn-secondary text-sm">Simpan catatan</button>
            </form>
        @endif
    </section>

    {{-- Konsep kritis --}}
    @if(! empty($r['critical']))
        <section class="rounded-[2rem] border-2 border-[#E9B4AA] bg-[#FDF3F0] p-6 sm:p-8 space-y-3">
            <h2 class="font-display font-bold text-xl text-[#8A2A1C]">Kamu yakin, tetapi belum tepat</h2>
            <p class="text-sm text-nyakola-forest/85 leading-relaxed">Bagian ini paling berharga. Keyakinan yang keliru lebih sulit diperbaiki daripada ketidaktahuan, jadi baca pembahasannya pelan-pelan.</p>
            <p class="flex flex-wrap gap-2 pt-1">
                @foreach(($r['items'] ?? []) as $n => $row)
                    @if(($row['quadrant'] ?? null) === 'critical_misconception')
                        <a href="#soal-{{ $n + 1 }}" class="px-3 py-1.5 rounded-full bg-white border border-[#E9B4AA] text-xs font-bold text-[#8A2A1C] hover:bg-[#8A2A1C] hover:text-white transition">Soal {{ $n + 1 }}</a>
                    @endif
                @endforeach
            </p>
        </section>
    @endif

    {{-- Pembahasan --}}
    <section aria-labelledby="review-title" class="space-y-4">
        <h2 id="review-title" class="font-display font-bold text-2xl text-nyakola-forest">Pembahasan setiap soal</h2>
        <ol class="space-y-4">
            @foreach(($r['items'] ?? []) as $n => $row)
                @php $item = $items[$row['id']] ?? null; if (! $item) continue; $q = $row['quadrant'] ?? null; @endphp
                <li id="soal-{{ $n + 1 }}" x-data="{ open: {{ ($row['correct'] ?? false) ? 'false' : 'true' }} }" class="scroll-mt-24 rounded-3xl bg-nyakola-paper border {{ $q === 'critical_misconception' ? 'border-[#E9B4AA]' : 'border-nyakola-forest/10' }}">
                    <button type="button" @click="open = !open" :aria-expanded="open" class="w-full text-left p-5 sm:p-6 flex items-start gap-4">
                        <span class="shrink-0 w-9 h-9 rounded-xl flex items-center justify-center font-bold text-sm {{ ($row['correct'] ?? null) === true ? 'bg-nyakola-fresh text-white' : (($row['correct'] ?? null) === null ? 'bg-nyakola-cream' : 'bg-nyakola-coral text-white') }}">{{ $n + 1 }}</span>
                        <span class="flex-1 min-w-0 space-y-2">
                            <span class="block leading-relaxed text-nyakola-forest">{{ $item->stem }}</span>
                            <span class="flex flex-wrap gap-2 text-xs font-semibold">
                                <span class="px-2.5 py-1 rounded-full bg-nyakola-mint/70">{{ $item->typeLabel() }}</span>
                                @if($q)<span class="px-2.5 py-1 rounded-full {{ $quadrantLabels[$q][1] }}">{{ $quadrantLabels[$q][0] }}</span>@endif
                            </span>
                        </span>
                    </button>
                    <div x-show="open" x-cloak class="px-5 sm:px-6 pb-6 pl-[4.25rem] sm:pl-[4.75rem] space-y-3 text-sm leading-relaxed text-nyakola-forest/90">
                        @if($item->type === 'essay')
                            <p><b>Jawabanmu:</b> <span class="whitespace-pre-line">{{ is_string($row['answer'] ?? null) && $row['answer'] !== '' ? $row['answer'] : '—' }}</span></p>
                            @if(! empty($row['ai_feedback']))<p><b>Umpan balik:</b> {{ $row['ai_feedback'] }} @if(isset($row['score']))<span class="text-nyakola-forest/70">(nilai {{ $row['score'] }})</span>@endif</p>@endif
                            @if(! empty($row['note']))<p class="text-nyakola-fresh font-semibold">{{ $row['note'] }}</p>@endif
                            @if(! empty($row['model_answer']))<p><b>Jawaban model:</b> {{ $row['model_answer'] }}</p>@endif
                            @if(! empty($row['rubric']))
                                <div><b>Kriteria:</b><ul class="list-disc pl-5 mt-1">@foreach($row['rubric'] as $c)<li>{{ $c }}</li>@endforeach</ul></div>
                            @endif
                        @else
                            <p><b>Jawabanmu:</b> {{ $displayText($item, $row['answer'] ?? null) }}</p>
                            @if(($row['correct'] ?? false) !== true)
                                <p><b>Jawaban tepat:</b> {{ $item->type === 'short' ? ($row['expected'] ?? '—') : $displayText($item, $row['expected'] ?? null) }}</p>
                            @endif
                            @if(! empty($row['why_chosen']))<p><b>Mengapa pilihanmu belum tepat:</b> {{ $row['why_chosen'] }}</p>@endif
                        @endif
                        @if(! empty($row['explanation']))<p><b>Pembahasan:</b> {{ $row['explanation'] }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endsection
