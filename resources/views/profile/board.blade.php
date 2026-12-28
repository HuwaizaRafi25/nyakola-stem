@extends('layouts.app')

@section('content')
@php
    $avatarFile = fn ($code) => \App\Models\User::avatarAsset($code);
    [$from, $to] = $board['week'];
    $endsIn = (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($to)->startOfDay());
    $rows = $board['rows'];
    $podium = $rows->take(3);
@endphp
<div class="max-w-4xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8">
    <header class="space-y-3">
        <h1 class="font-display font-extrabold text-3xl sm:text-4xl text-nyakola-forest hc-ink">Papan Pekan</h1>
        <p class="text-sm sm:text-base text-nyakola-forest/75 leading-relaxed max-w-2xl hc-muted">
            Siapa yang paling tekun pekan ini. Yang dihitung adalah tetes—usaha belajar nyatamu, bukan nilai ujian. Papan dimulai ulang tiap Senin, jadi setiap pekan semua teman punya kesempatan yang sama.
        </p>
        <div class="flex flex-wrap items-center gap-3">
            <div class="inline-flex p-1 rounded-full bg-nyakola-forest/5" role="group" aria-label="Lingkup">
                <a href="{{ route('board') }}" class="inline-flex items-center min-h-11 px-4 py-1.5 rounded-full text-xs font-bold transition {{ $board['scope'] === 'kelas' ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest' }}">Kelas {{ $user->grade }}</a>
                @if($user->institution)
                    <a href="{{ route('board', ['lingkup' => 'sekolah']) }}" class="inline-flex items-center min-h-11 px-4 py-1.5 rounded-full text-xs font-bold transition {{ $board['scope'] === 'sekolah' ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest/70 hover:text-nyakola-forest' }}">{{ $user->institution }}</a>
                @endif
            </div>
            <span class="text-xs text-nyakola-forest/60">{{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('j M') }} – {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('j M') }} · {{ $endsIn < 1 ? 'berakhir hari ini' : 'berakhir dalam '.$endsIn.' hari' }}</span>
        </div>
        @unless($user->institution)
            <p class="text-xs text-nyakola-forest/55">Isi nama sekolah di <a href="{{ route('profile.show') }}" class="font-bold underline underline-offset-4">profil</a> untuk melihat papan satu sekolah.</p>
        @endunless
    </header>

    {{-- Posisiku --}}
    <section class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-6 sm:p-7 flex flex-col sm:flex-row sm:items-center gap-5">
        <div class="flex items-center gap-4 flex-1">
            <img src="{{ $avatarFile($user->avatar_code) }}" alt="" class="w-14 h-14 rounded-2xl bg-nyakola-mint object-cover">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Pekan ini</p>
                <p class="font-display font-extrabold text-2xl text-white flex items-center gap-2"><x-tetes-icon class="w-5 h-5" /> {{ $myWeek }} tetes</p>
            </div>
        </div>
        <div class="text-sm text-nyakola-mint/90 sm:text-right sm:max-w-xs">
            @if(! $user->leaderboard_visible)
                Kamu tidak tampil di papan ini. Tetesmu tetap tercatat untukmu sendiri.
                <a href="{{ route('profile.show') }}#set-title" class="block mt-1 font-bold text-nyakola-yellow underline underline-offset-4">Ubah di profil</a>
            @elseif($board['me'])
                Peringkat <strong class="text-white">{{ $board['me']['rank'] }}</strong> dari {{ $board['total'] }}.
                @if($board['me']['rank'] > 1 && $board['me']['gap'] > 0)
                    {{ $board['me']['gap'] }} tetes lagi untuk naik satu peringkat.
                @elseif($board['me']['rank'] === 1)
                    Kamu paling tekun pekan ini. Pertahankan dengan langkah kecil setiap hari.
                @endif
            @else
                Selesaikan satu langkah belajar pekan ini untuk masuk papan.
            @endif
        </div>
    </section>

    @if($rows->isEmpty())
        <section class="rounded-[2rem] bg-white border border-nyakola-forest/10 p-10 text-center space-y-3 hc-panel">
            <x-runtut-icon :active="false" class="w-10 h-10 mx-auto" />
            <p class="font-display font-bold text-lg text-nyakola-forest">Papan pekan ini masih kosong</p>
            <p class="text-sm text-nyakola-forest/65">Belum ada pelajar di lingkup ini yang mengumpulkan tetes sejak Senin. Langkah pertamamu langsung menempatkanmu di papan.</p>
            <a href="{{ route('dashboard') }}" class="inline-flex px-6 py-3 rounded-full nyakola-btn-primary text-sm">Ke langkah berikutnya</a>
        </section>
    @else
        {{-- Tiga teratas --}}
        @if($podium->count() >= 3)
            <section aria-label="Tiga teratas" class="grid grid-cols-3 gap-3 items-end">
                @foreach([1, 0, 2] as $idx)
                    @php $r = $podium[$idx]; $h = [0 => 'h-28', 1 => 'h-20', 2 => 'h-14'][$idx]; @endphp
                    <a href="{{ route('profile.public', $r['user']) }}" class="flex flex-col items-center gap-2 group">
                        <img src="{{ $avatarFile($r['user']->avatar_code) }}" alt="" class="w-16 h-16 rounded-2xl bg-nyakola-mint object-cover {{ $r['user']->id === $user->id ? 'ring-4 ring-nyakola-yellow' : '' }}">
                        <span class="text-sm font-bold text-nyakola-forest text-center leading-tight group-hover:underline">{{ $r['user']->firstName() }}</span>
                        <span class="text-xs font-semibold text-nyakola-sky">{{ $r['tetes'] }} tetes</span>
                        <span class="w-full {{ $h }} rounded-t-2xl {{ $idx === 0 ? 'bg-nyakola-yellow' : 'bg-nyakola-mint' }} flex items-start justify-center pt-2 font-display font-extrabold text-xl text-nyakola-forest">{{ $r['rank'] }}</span>
                    </a>
                @endforeach
            </section>
        @endif

        <section aria-label="Peringkat" class="rounded-[2rem] bg-white border border-nyakola-forest/10 overflow-hidden hc-panel">
            <ol class="divide-y divide-nyakola-forest/10">
                @foreach($rows as $r)
                    @php $isMe = $r['user']->id === $user->id; $st = app(\App\Services\Gamification::class)->streak($r['user'])['current']; @endphp
                    <li class="{{ $isMe ? 'bg-nyakola-yellow/20' : '' }}">
                        <a href="{{ $isMe ? route('profile.show') : route('profile.public', $r['user']) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-nyakola-cream/60 transition">
                            <span class="w-7 text-center font-display font-extrabold text-nyakola-forest/70">{{ $r['rank'] }}</span>
                            <img src="{{ $avatarFile($r['user']->avatar_code) }}" alt="" class="w-10 h-10 rounded-xl bg-nyakola-mint object-cover">
                            <span class="flex-1 min-w-0">
                                <span class="block font-bold text-nyakola-forest truncate">{{ $r['user']->name }}{{ $isMe ? ' (kamu)' : '' }}</span>
                                <span class="block text-[11px] text-nyakola-forest/55 truncate">{{ $board['scope'] === 'kelas' ? ($r['user']->institution ?: 'Kelas '.$r['user']->grade) : 'Kelas '.$r['user']->grade }}</span>
                            </span>
                            @if($st > 0)
                                <span class="hidden sm:flex items-center gap-1 text-xs font-bold text-nyakola-fresh" title="Runtut {{ $st }} hari"><x-runtut-icon class="w-4 h-4" />{{ $st }}</span>
                            @endif
                            <span class="font-bold text-nyakola-sky text-sm w-20 text-right">{{ $r['tetes'] }} tetes</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    <section class="grid sm:grid-cols-2 gap-4 text-sm text-nyakola-forest/75">
        <div class="rounded-2xl bg-nyakola-forest/[0.03] p-5 space-y-1.5">
            <p class="font-bold text-nyakola-forest">Kenapa usaha, bukan nilai?</p>
            <p class="leading-relaxed">Nilai bergantung pada titik mulai, sedangkan usaha bisa dikejar siapa saja. Siswa yang baru mulai dari dasar punya peluang yang sama untuk berada di atas.</p>
        </div>
        <div class="rounded-2xl bg-nyakola-forest/[0.03] p-5 space-y-1.5">
            <p class="font-bold text-nyakola-forest">Bisakah dicurangi?</p>
            <p class="leading-relaxed">Setiap langkah hanya memberi tetes sekali, dan skor dihitung ulang di server. Membuka halaman yang sama berulang kali tidak menambah apa pun.</p>
        </div>
    </section>
</div>
@endsection
