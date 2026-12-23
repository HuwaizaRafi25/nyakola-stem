@extends('layouts.focus')

@section('content')
@php
    $initial = [
        'step' => 1,
        'grade' => old('grade', $user->grade),
        'strand' => old('focus_strand', $user->focus_strand),
        'days' => (int) old('weekly_target_days', $user->weekly_target_days ?: 4),
    ];
    $availableArr = $available->map(fn ($c) => $c->all())->all();
@endphp
<main id="main-content" class="min-h-screen flex flex-col" x-data="nyakolaOnboarding(@js($initial), @js($availableArr))">
    <header class="px-5 sm:px-8 py-5 flex items-center justify-between max-w-3xl w-full mx-auto">
        <a href="{{ route('home') }}" class="font-display font-extrabold text-xl tracking-tight text-nyakola-forest">NYAKOLA</a>
        <span class="text-xs font-semibold text-nyakola-forest/60" x-text="'Langkah ' + step + ' dari 3'"></span>
    </header>

    <div class="max-w-3xl w-full mx-auto px-5 sm:px-8">
        <div class="h-1.5 rounded-full bg-nyakola-forest/10 overflow-hidden" aria-hidden="true">
            <div class="h-full bg-nyakola-fresh transition-all duration-300" :style="'width:' + (step / 3 * 100) + '%'"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('onboarding.store') }}" class="flex-1 max-w-3xl w-full mx-auto px-5 sm:px-8 py-10 sm:py-14 flex flex-col">
        @csrf
        <input type="hidden" name="grade" :value="grade">
        <input type="hidden" name="focus_strand" :value="strand">
        <input type="hidden" name="weekly_target_days" :value="days">

        @if($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm font-semibold" role="alert">{{ $errors->first() }}</div>
        @endif

        {{-- Langkah 1: kelas --}}
        <section x-show="step === 1" x-transition.opacity class="space-y-8">
            <div class="space-y-3">
                <p class="text-sm font-semibold text-nyakola-fresh">Halo, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}.</p>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Kamu sekarang kelas berapa?</h1>
                <p class="text-nyakola-forest/70 max-w-xl">Modul NYAKOLA disusun berjenjang per kelas. Dari sini kami tahu modul mana yang pas untuk kamu mulai.</p>
            </div>
            <div class="grid sm:grid-cols-3 gap-4" role="radiogroup" aria-label="Kelas">
                @foreach($grades as $g => $meta)
                    <button type="button" role="radio" :aria-checked="grade == {{ $g }}" @click="grade = {{ $g }}"
                        class="text-left rounded-3xl p-6 border-2 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        :class="grade == {{ $g }} ? 'border-nyakola-forest bg-nyakola-mint/70' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">
                        <span class="font-display font-extrabold text-4xl block">{{ $g }}</span>
                        <span class="text-sm font-bold block mt-2">Kelas {{ $g }} · {{ $meta['phase'] }}</span>
                        <span class="text-xs text-nyakola-forest/65 block mt-1 leading-relaxed">{{ $meta['focus'] }}</span>
                    </button>
                @endforeach
            </div>
            <p class="text-xs text-nyakola-forest/60">Sekolah di SMK, MA, atau sudah lulus? Pilih jenjang yang paling dekat dengan materi yang ingin kamu pelajari.</p>
        </section>

        {{-- Langkah 2: rumpun --}}
        <section x-show="step === 2" x-cloak x-transition.opacity class="space-y-8">
            <div class="space-y-3">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Bagian mana yang paling ingin kamu kuatkan?</h1>
                <p class="text-nyakola-forest/70 max-w-xl">Pilih satu dulu. Semua rumpun tetap terbuka untukmu, pilihan ini hanya menentukan modul pertama yang kami sarankan.</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-4" role="radiogroup" aria-label="Rumpun">
                @foreach($strands as $key => $meta)
                    <button type="button" role="radio" :aria-checked="strand === '{{ $key }}'" @click="strand = '{{ $key }}'"
                        class="text-left rounded-3xl p-6 border-2 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        :class="strand === '{{ $key }}' ? 'border-nyakola-forest bg-nyakola-mint/70' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">
                        <span class="flex items-center justify-between gap-3">
                            <span class="font-display font-extrabold text-xl">{{ $meta['label'] }}</span>
                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-full"
                                :class="count('{{ $key }}') > 0 ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-forest/5 text-nyakola-forest/60'"
                                x-text="count('{{ $key }}') > 0 ? count('{{ $key }}') + ' modul siap' : 'Sedang disusun'"></span>
                        </span>
                        <span class="text-sm text-nyakola-forest/70 block mt-2 leading-relaxed">{{ $meta['hint'] }}</span>
                    </button>
                @endforeach
            </div>
            <p x-show="strand && count(strand) === 0" x-cloak class="text-sm p-4 rounded-2xl bg-nyakola-yellow/25 border border-nyakola-yellow/60">
                Modul rumpun ini untuk kelasmu sedang disusun. Sementara itu kami sarankan modul yang sudah siap, lalu kamu akan diberi tahu begitu modulnya terbit.
            </p>
        </section>

        {{-- Langkah 3: ritme --}}
        <section x-show="step === 3" x-cloak x-transition.opacity class="space-y-8">
            <div class="space-y-3">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Berapa hari dalam sepekan kamu mau belajar?</h1>
                <p class="text-nyakola-forest/70 max-w-xl">Sedikit tapi rutin lebih kuat daripada banyak tapi sesekali. Pilih yang benar-benar sanggup kamu jaga. Satu hari terlewat tidak menghapus apa pun.</p>
            </div>
            <div class="flex flex-wrap gap-3" role="radiogroup" aria-label="Hari belajar per pekan">
                @foreach([2, 3, 4, 5, 6] as $d)
                    <button type="button" role="radio" :aria-checked="days === {{ $d }}" @click="days = {{ $d }}"
                        class="w-20 h-20 rounded-3xl border-2 font-display font-extrabold text-2xl transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        :class="days === {{ $d }} ? 'border-nyakola-forest bg-nyakola-forest text-nyakola-yellow' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">{{ $d }}</button>
                @endforeach
            </div>
            <p class="text-sm text-nyakola-forest/70" x-text="rhythmNote()"></p>
            <div class="rounded-3xl bg-white border border-nyakola-forest/10 p-6 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Yang akan kamu temui</p>
                <ol class="grid sm:grid-cols-4 gap-4 text-sm">
                    <li><span class="font-bold block">1 · Mulai</span><span class="text-nyakola-forest/65 text-xs">Ikuti materi, studio 3D, dan misi tiap topik.</span></li>
                    <li><span class="font-bold block">2 · Paham</span><span class="text-nyakola-forest/65 text-xs">Lulus evaluasi akhir modul.</span></li>
                    <li><span class="font-bold block">3 · Tuntas</span><span class="text-nyakola-forest/65 text-xs">Lulus Ujian Ketuntasan dengan soal acak.</span></li>
                    <li><span class="font-bold block">4 · Kokoh</span><span class="text-nyakola-forest/65 text-xs">Masih lulus saat diuji lagi beberapa hari kemudian.</span></li>
                </ol>
            </div>
        </section>

        <div class="mt-auto pt-10 flex items-center justify-between gap-4">
            <button type="button" x-show="step > 1" x-cloak @click="step--" class="px-5 py-3 rounded-full font-semibold text-sm hover:bg-nyakola-forest/5">Kembali</button>
            <span x-show="step === 1"></span>
            <button type="button" x-show="step < 3" @click="next()" :disabled="!canNext()"
                class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40 disabled:cursor-not-allowed">Lanjut</button>
            <button type="submit" x-show="step === 3" x-cloak :disabled="!grade || !strand"
                class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40">Simpan dan lihat langkah pertamaku</button>
        </div>
    </form>
</main>
@endsection

@push('scripts')
<script>
function nyakolaOnboarding(init, available) {
    return {
        step: init.step,
        grade: init.grade ? Number(init.grade) : null,
        strand: init.strand || null,
        days: init.days || 4,
        count(strand) {
            const g = available[this.grade] || {};
            return Number(g[strand] || 0);
        },
        canNext() {
            return this.step === 1 ? !!this.grade : !!this.strand;
        },
        next() {
            if (this.canNext()) this.step++;
        },
        rhythmNote() {
            const minutes = this.days * 30;
            return this.days + ' hari × ±30 menit ≈ ' + minutes + ' menit sepekan. Satu modul biasanya selesai dalam ' + Math.max(1, Math.ceil(90 / minutes)) + '–' + Math.max(2, Math.ceil(150 / minutes)) + ' pekan.';
        },
    };
}
</script>
@endpush
