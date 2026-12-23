@extends('layouts.app')

@section('content')
@use('App\Support\Curriculum')
@php
    $u = $profileUser;
    $name = $u->firstName();
    $calDays = array_keys($calendar);
    $lead = $calDays ? (\Illuminate\Support\Carbon::parse($calDays[0])->dayOfWeekIso - 1) : 0;
    $level = fn ($t) => $t <= 0 ? 0 : ($t < 20 ? 1 : ($t < 40 ? 2 : ($t < 80 ? 3 : 4)));
    $last14 = collect($calendar)->slice(-14)->filter(fn ($d) => $d['tetes'] > 0)->count();
    $stageText = [
        'mulai' => 'sedang dipelajari',
        'paham' => 'sudah dipahami (lulus evaluasi di akhir modul)',
        'tuntas' => 'sudah tuntas (lulus ujian dengan soal acak)',
        'kokoh' => 'kokoh (tetap lulus saat diuji ulang beberapa hari kemudian)',
    ];
    $summary = match (true) {
        $week['count'] >= 4 => $name.' belajar dengan rutin pekan ini. Kebiasaan seperti ini yang paling menentukan.',
        $week['count'] >= 1 => $name.' sudah belajar '.$week['count'].' hari pekan ini. Ajakan ringan untuk belajar sebentar setiap hari akan sangat membantu.',
        $last14 > 0 => $name.' belum belajar pekan ini, tetapi sempat belajar '.$last14.' hari dalam dua pekan terakhir.',
        default => $name.' belum belajar dalam dua pekan terakhir. Mungkin ini waktu yang baik untuk duduk bersama dan memulai satu langkah kecil.',
    };
@endphp
<div class="max-w-4xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">
    <header class="space-y-3">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-nyakola-fresh">Halaman pendamping</p>
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest leading-tight hc-ink">Perkembangan belajar {{ $name }}</h1>
        <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed hc-muted">
            {{ $name }} membagikan halaman ini supaya Anda bisa ikut mendampingi. Anda tidak perlu menguasai materinya. Yang paling membantu adalah perhatian, rutinitas, dan pertanyaan yang tepat.
        </p>
    </header>

    {{-- Ringkasan pekan --}}
    <section class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-7 space-y-5">
        <p class="font-display font-bold text-xl text-white leading-snug">{{ $summary }}</p>
        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Hari belajar pekan ini</dt>
                <dd class="font-display font-extrabold text-2xl text-white">{{ $week['count'] }} hari</dd>
            </div>
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Hari beruntun</dt>
                <dd class="font-display font-extrabold text-2xl text-white">{{ $streak['current'] }} hari</dd>
            </div>
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Modul tuntas</dt>
                <dd class="font-display font-extrabold text-2xl text-white">{{ $counts['tuntas'] }}</dd>
            </div>
            <div class="rounded-2xl bg-white/10 p-4">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70">Hari ini</dt>
                <dd class="font-display font-extrabold text-2xl text-white">{{ $streak['today_done'] ? 'Sudah' : 'Belum' }}</dd>
            </div>
        </dl>
        <ol class="grid grid-cols-7 gap-1.5" aria-label="Hari belajar pekan ini">
            @foreach($week['days'] as $d)
                <li class="flex flex-col items-center gap-1">
                    <span class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-bold {{ $d['active'] ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white/10 text-white/40' }} {{ $d['today'] ? 'ring-2 ring-white/60' : '' }}">{{ $d['active'] ? '✓' : '' }}</span>
                    <span class="text-[10px] font-semibold text-nyakola-mint/70">{{ $d['label'] }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- Sedang dipelajari --}}
    <section class="space-y-4">
        <h2 class="font-display font-bold text-xl text-nyakola-forest">Yang sedang dan sudah dipelajari</h2>
        @if(! empty($next['module']))
            <p class="text-sm text-nyakola-forest/75">Langkah {{ $name }} berikutnya: <strong class="text-nyakola-forest">{{ $next['title'] }}</strong>.</p>
        @endif
        @forelse($progress as $p)
            @php $stage = $p->stage(); @endphp
            <div class="flex items-center gap-4 rounded-2xl bg-white border border-nyakola-forest/10 p-3 hc-panel">
                <span class="w-24 h-14 rounded-xl overflow-hidden shrink-0 relative"><x-module-art :module="$p->module" class="absolute inset-0 w-full h-full" /></span>
                <span class="min-w-0">
                    <span class="block font-bold text-nyakola-forest">{{ $p->module->title }}</span>
                    <span class="block text-xs text-nyakola-forest/65">{{ $p->module->placementLabel() }} · {{ $stageText[$stage] ?? $stage }}</span>
                </span>
            </div>
        @empty
            <p class="text-sm text-nyakola-forest/65">{{ $name }} belum memulai modul. Ajak membuka NYAKOLA bersama dan ikuti langkah pertama di dasbornya.</p>
        @endforelse
    </section>

    {{-- Masih keliru --}}
    @if($misconceptions->isNotEmpty())
        <section class="rounded-[2rem] bg-white border border-nyakola-coral/30 p-6 sm:p-7 space-y-4">
            <h2 class="font-display font-bold text-xl text-nyakola-forest">Yang masih perlu diluruskan</h2>
            <p class="text-sm text-nyakola-forest/75 leading-relaxed">Pada ujian terakhir, {{ $name }} menjawab soal-soal berikut dengan sangat yakin, tetapi jawabannya keliru. Ini wajar dan justru penting ditemukan. Anda tidak perlu menjelaskan materinya. Cukup minta {{ $name }} menjelaskan alasannya kepada Anda. Saat menjelaskan, ia sering menemukan sendiri di mana letak kelirunya.</p>
            <ul class="space-y-2">
                @foreach($misconceptions as $mc)
                    <li class="p-3.5 rounded-xl bg-nyakola-cream/70 text-sm">
                        <span class="text-xs font-bold text-nyakola-fresh">{{ $mc['module']->title ?? '' }}{{ $mc['concept'] ? ' · '.$mc['concept'] : '' }}</span>
                        <span class="block text-nyakola-forest/85">{{ $mc['stem'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Cara mendampingi --}}
    <section class="space-y-4">
        <h2 class="font-display font-bold text-xl text-nyakola-forest">Cara mendampingi tanpa harus menguasai materinya</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            @foreach([
                ['Tanyakan "kenapa", bukan "berapa nilainya"', 'Pertanyaan seperti "Coba jelaskan ke aku, kenapa begitu?" melatih pemahaman jauh lebih baik daripada menanyakan skor.'],
                ['Hargai usaha dan kejujuran', 'Di NYAKOLA, mengaku "masih ragu" itu dihargai. Rasa aman untuk salah membuat anak berani mencoba lagi.'],
                ['Sedikit, tetapi setiap hari', '10 sampai 20 menit sehari lebih melekat daripada dua jam sekali sepekan. Bantu menjaga waktu belajar yang sama setiap hari.'],
                ['Ajak bertanya ke orang yang tepat', 'Bila ada yang buntu, '.$name.' bisa bertanya di Balai Karsa atau ikut sesi Ruang Bersama bersama mentor.'],
            ] as [$t, $b])
                <div class="rounded-2xl bg-nyakola-mint/50 p-5 space-y-1.5">
                    <p class="font-bold text-nyakola-forest">{{ $t }}</p>
                    <p class="text-sm text-nyakola-forest/75 leading-relaxed">{{ $b }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Kalender --}}
    <section class="nyakola-surface rounded-[2rem] p-6 space-y-3">
        <h2 class="font-display font-bold text-lg text-nyakola-forest">12 pekan terakhir</h2>
        <div class="overflow-x-auto">
            <div class="nyakola-cal" role="img" aria-label="Kalender hari belajar 12 pekan terakhir">
                @for($i = 0; $i < $lead; $i++)<span style="visibility:hidden"></span>@endfor
                @foreach($calendar as $day => $d)
                    <span data-l="{{ $level($d['tetes']) }}" @if($d['jeda'] && $d['tetes'] === 0) data-jeda="1" @endif title="{{ \Illuminate\Support\Carbon::parse($day)->translatedFormat('D, j M') }}"></span>
                @endforeach
            </div>
        </div>
        <p class="text-xs text-nyakola-forest/60">Kotak berwarna adalah hari {{ $name }} belajar. Makin gelap, makin banyak yang dikerjakan.</p>
    </section>

    <p class="text-xs text-nyakola-forest/55 leading-relaxed">Halaman ini hanya bisa dibaca dan tidak memerlukan akun. {{ $name }} dapat mematikan tautan ini kapan saja dari profilnya. Jawaban ujian lengkap dan pesan pribadi tidak ditampilkan di sini.</p>
</div>
@endsection
