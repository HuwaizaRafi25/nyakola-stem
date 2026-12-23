@extends('layouts.focus')

@section('content')
@php
    $profile = $user->learner_profile_json ?? [];
    $initial = [
        'step' => 1,
        'grade' => old('grade', $user->grade),
        'school' => old('school', $profile['school'] ?? null),
        'goal' => old('goal', $profile['goal'] ?? null),
        'confidence' => old('confidence', $profile['confidence'] ?? []),
        'strand' => old('focus_strand', $user->focus_strand),
        'obstacles' => old('obstacles', $profile['obstacles'] ?? []),
        'daily' => (int) old('daily_goal', $user->onboarded_at ? $user->daily_goal : 40),
    ];
    $availableArr = $available->map(fn ($c) => $c->all())->all();
    $strandArt = ['science' => 'sains', 'technology' => 'teknologi', 'engineering' => 'rekayasa', 'mathematics' => 'matematika'];
    $guides = [
        1 => ['raka-ready', 'Aku Raka. Kita kenalan sebentar, ya. Jawabanmu bisa diubah kapan saja.'],
        2 => ['aru-curious', 'Tujuanmu menentukan modul mana yang kami sarankan duluan.'],
        3 => ['bara-thinking', 'Jujur saja. "Masih bingung" justru membantu kami memulai dari tempat yang tepat.'],
        4 => ['raka-thinking', 'Setiap jawaban di sini memunculkan bantuan nyata di dasbor dan modulmu.'],
        5 => ['aru-happy', 'Sedikit setiap hari lebih kuat daripada banyak sekali lalu berhenti.'],
    ];
@endphp
<div class="min-h-screen flex flex-col" x-data="nyakolaOnboarding(@js($initial), @js($availableArr))">
    <header class="px-5 sm:px-8 py-5 flex items-center justify-between max-w-3xl w-full mx-auto">
        <img src="{{ asset('images/nyakola/logo_nyakola_full.webp') }}" alt="NYAKOLA" class="h-8 w-auto">
        <span class="text-xs font-semibold text-nyakola-forest/60" x-text="step <= 5 ? 'Langkah ' + step + ' dari 5' : 'Rencanamu'"></span>
    </header>

    <div class="max-w-3xl w-full mx-auto px-5 sm:px-8">
        <div class="h-1.5 rounded-full bg-nyakola-forest/10 overflow-hidden" aria-hidden="true">
            <div class="h-full bg-nyakola-fresh transition-all duration-500" :style="'width:' + (Math.min(step, 5) / 5 * 100) + '%'"></div>
        </div>
    </div>

    <form method="POST" action="{{ route('onboarding.store') }}" class="flex-1 max-w-3xl w-full mx-auto px-5 sm:px-8 py-8 sm:py-12 flex flex-col" @submit="submitting = true">
        @csrf
        <input type="hidden" name="grade" :value="grade">
        <input type="hidden" name="school" :value="school">
        <input type="hidden" name="goal" :value="goal">
        <input type="hidden" name="focus_strand" :value="strand">
        <input type="hidden" name="daily_goal" :value="daily">
        <template x-for="(v, k) in confidence" :key="k"><input type="hidden" :name="'confidence[' + k + ']'" :value="v"></template>
        <template x-for="o in obstacles" :key="o"><input type="hidden" name="obstacles[]" :value="o"></template>

        @if($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-sm font-semibold" role="alert">{{ $errors->first() }}</div>
        @endif

        {{-- Pemandu: maskot + kalimat singkat mengapa pertanyaan ini ditanyakan --}}
        @foreach($guides as $n => [$art, $line])
            <div x-show="step === {{ $n }}" @if($n > 1) x-cloak @endif class="flex items-center gap-3 mb-7">
                <span class="w-14 h-14 shrink-0 nyakola-bob"><x-nyakola-art :name="$art" alt="" class="w-full h-full" /></span>
                <p class="nyakola-bubble text-sm text-nyakola-forest/85">{{ $line }}</p>
            </div>
        @endforeach

        {{-- 1. Jenjang --}}
        <section x-show="step === 1" class="space-y-7">
            <div class="space-y-2">
                <p class="text-sm font-semibold text-nyakola-fresh">Halo, {{ $user->firstName() }}.</p>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Kamu sekarang di jenjang mana?</h1>
            </div>
            <div class="grid grid-cols-3 gap-3 items-end" role="radiogroup" aria-label="Kelas">
                @foreach($grades as $g => $meta)
                    <button type="button" role="radio" :aria-checked="grade == {{ $g }}" @click="grade = {{ $g }}"
                        class="nyakola-stair text-left rounded-3xl p-4 sm:p-5 border-2 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        style="min-height: {{ 120 + ($g - 10) * 34 }}px"
                        :class="grade == {{ $g }} ? 'border-nyakola-forest bg-nyakola-forest text-nyakola-cream' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">
                        <span class="font-display font-extrabold text-3xl sm:text-4xl block">{{ $g }}</span>
                        <span class="text-xs sm:text-sm font-bold block mt-1">{{ $meta['phase'] }}</span>
                        <span class="hidden sm:block text-xs mt-1 leading-relaxed" :class="grade == {{ $g }} ? 'text-nyakola-mint/85' : 'text-nyakola-forest/65'">{{ $meta['focus'] }}</span>
                    </button>
                @endforeach
            </div>
            <div class="space-y-2">
                <p class="text-sm font-bold">Sekolahmu</p>
                <div class="flex flex-wrap gap-2">
                    @foreach($schools as $k => $label)
                        <button type="button" @click="school = '{{ $k }}'" class="px-4 py-2 rounded-full border-2 text-sm font-semibold transition"
                            :class="school === '{{ $k }}' ? 'border-nyakola-forest bg-nyakola-mint' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="text-xs text-nyakola-forest/60">SMK, MA, atau sudah lulus? Pilih kelas yang paling dekat dengan materi yang ingin kamu pelajari.</p>
            </div>
        </section>

        {{-- 2. Tujuan --}}
        <section x-show="step === 2" x-cloak class="space-y-7">
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Apa yang paling ingin kamu capai?</h1>
            <div class="grid sm:grid-cols-2 gap-3" role="radiogroup" aria-label="Tujuan">
                @foreach($goals as $k => [$label, $desc])
                    <button type="button" role="radio" :aria-checked="goal === '{{ $k }}'" @click="goal = '{{ $k }}'"
                        class="text-left rounded-3xl p-5 border-2 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        :class="goal === '{{ $k }}' ? 'border-nyakola-forest bg-nyakola-mint/70' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">
                        <span class="font-bold block">{{ $label }}</span>
                        <span class="text-sm text-nyakola-forest/70 block mt-1">{{ $desc }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- 3. Rasa percaya diri per rumpun + fokus --}}
        <section x-show="step === 3" x-cloak class="space-y-7">
            <div class="space-y-2">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Bagaimana perasaanmu terhadap tiap bidang?</h1>
                <p class="text-nyakola-forest/70">Lalu ketuk satu bidang yang ingin kamu kuatkan duluan.</p>
            </div>
            <div class="space-y-3">
                @foreach($strands as $key => $meta)
                    <div class="rounded-3xl border-2 p-4 sm:p-5 transition" :class="strand === '{{ $key }}' ? 'border-nyakola-forest bg-nyakola-mint/60' : 'border-nyakola-forest/10 bg-white'">
                        <div class="flex items-center gap-4">
                            <button type="button" @click="strand = '{{ $key }}'" class="flex items-center gap-4 text-left flex-1 min-w-0 focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow rounded-2xl" :aria-pressed="strand === '{{ $key }}'">
                                <span class="w-14 h-14 shrink-0 rounded-2xl bg-nyakola-cream overflow-hidden"><x-module-art :scene="$strandArt[$key]" class="w-full h-full" /></span>
                                <span class="min-w-0">
                                    <span class="font-bold block">{{ $meta['label'] }}
                                        <span x-show="strand === '{{ $key }}'" class="ml-1 text-xs font-bold text-nyakola-fresh">· fokus pertama</span>
                                    </span>
                                    <span class="text-xs text-nyakola-forest/65 block">{{ $meta['hint'] }}</span>
                                    <span class="text-xs font-semibold block mt-0.5" :class="readyCount('{{ $key }}') ? 'text-nyakola-fresh' : 'text-nyakola-forest/45'"
                                          x-text="readyCount('{{ $key }}') ? readyCount('{{ $key }}') + ' modul siap di kelas ' + grade : 'Belum ada modul untuk kelas ' + grade"></span>
                                </span>
                            </button>
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-2" role="radiogroup" aria-label="Rasa percaya diri {{ $meta['label'] }}">
                            @foreach(['bingung' => 'Masih bingung', 'lumayan' => 'Lumayan', 'yakin' => 'Percaya diri'] as $lv => $lvLabel)
                                <button type="button" role="radio" :aria-checked="confidence['{{ $key }}'] === '{{ $lv }}'" @click="confidence['{{ $key }}'] = '{{ $lv }}'"
                                    class="py-2 rounded-xl text-xs font-bold border transition"
                                    :class="confidence['{{ $key }}'] === '{{ $lv }}' ? 'bg-nyakola-forest text-nyakola-cream border-nyakola-forest' : 'bg-white border-nyakola-forest/15 hover:border-nyakola-forest/35'">{{ $lvLabel }}</button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 4. Penghambat --}}
        <section x-show="step === 4" x-cloak class="space-y-7">
            <div class="space-y-2">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Apa yang paling sering membuatmu berhenti belajar?</h1>
                <p class="text-nyakola-forest/70">Pilih paling banyak dua. Boleh dilewati.</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($obstacles as $k => $label)
                    <button type="button" @click="toggleObstacle('{{ $k }}')" :aria-pressed="obstacles.includes('{{ $k }}')"
                        class="text-left rounded-2xl px-5 py-4 border-2 font-semibold text-sm transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        :class="obstacles.includes('{{ $k }}') ? 'border-nyakola-forest bg-nyakola-mint/70' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'"
                        :disabled="!obstacles.includes('{{ $k }}') && obstacles.length >= 2">{{ $label }}</button>
                @endforeach
            </div>
        </section>

        {{-- 5. Waktu harian --}}
        <section x-show="step === 5" x-cloak class="space-y-7">
            <div class="space-y-2">
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Berapa lama kamu bisa belajar setiap hari?</h1>
                <p class="text-nyakola-forest/70">Ini menjadi target tetes harianmu. Runtutmu tetap aman walau target belum tercapai, cukup satu langkah belajar sehari.</p>
            </div>
            <div class="grid sm:grid-cols-3 gap-3" role="radiogroup" aria-label="Waktu belajar harian">
                @foreach($paces as $tetes => [$label, $name])
                    <button type="button" role="radio" :aria-checked="daily === {{ $tetes }}" @click="daily = {{ $tetes }}"
                        class="text-left rounded-3xl p-5 border-2 transition focus:outline-none focus-visible:ring-4 focus-visible:ring-nyakola-yellow"
                        :class="daily === {{ $tetes }} ? 'border-nyakola-forest bg-nyakola-mint/70' : 'border-nyakola-forest/10 bg-white hover:border-nyakola-forest/30'">
                        <span class="font-display font-extrabold text-xl block">{{ $name }}</span>
                        <span class="text-sm block mt-1">{{ $label }}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-nyakola-fresh mt-2"><x-tetes-icon class="w-3.5 h-3.5" /> {{ $tetes }} tetes sehari</span>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- 6. Ringkasan rencana --}}
        <section x-show="step === 6" x-cloak class="space-y-6">
            <div class="flex items-center gap-3">
                <span class="w-16 h-16 shrink-0 nyakola-bob"><x-nyakola-art name="raka-proud" alt="" class="w-full h-full" /></span>
                <h1 class="font-display font-extrabold text-3xl sm:text-4xl leading-tight">Rencanamu sudah siap</h1>
            </div>
            <ul class="rounded-3xl bg-white border border-nyakola-forest/10 divide-y divide-nyakola-forest/10">
                <li class="p-5 flex gap-4"><span class="text-xs font-bold text-nyakola-fresh w-24 shrink-0 pt-0.5">Mulai dari</span><span class="text-sm" x-text="planStart()"></span></li>
                <li class="p-5 flex gap-4"><span class="text-xs font-bold text-nyakola-fresh w-24 shrink-0 pt-0.5">Cara belajar</span><span class="text-sm" x-text="planPace()"></span></li>
                <li class="p-5 flex gap-4"><span class="text-xs font-bold text-nyakola-fresh w-24 shrink-0 pt-0.5">Setiap hari</span><span class="text-sm" x-text="'Target ' + daily + ' tetes. Satu langkah belajar sudah menjaga runtutmu.'"></span></li>
                <li class="p-5 flex gap-4" x-show="obstacles.length"><span class="text-xs font-bold text-nyakola-fresh w-24 shrink-0 pt-0.5">Bantuan</span><span class="text-sm" x-text="planHelp()"></span></li>
            </ul>
        </section>

        <div class="mt-auto pt-10 flex items-center justify-between gap-4">
            <button type="button" x-show="step > 1" @click="step--" class="px-5 py-3 rounded-full text-sm font-bold text-nyakola-forest hover:bg-nyakola-mint">Kembali</button>
            <span x-show="step === 1"></span>
            <button type="button" x-show="step < 6" @click="next()" :disabled="!canNext()" class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm disabled:opacity-40 disabled:cursor-not-allowed" x-text="step === 4 && !obstacles.length ? 'Lewati' : 'Lanjut'"></button>
            <button type="submit" x-show="step === 6" x-cloak :disabled="submitting" class="px-8 py-3.5 rounded-full nyakola-btn-primary text-sm">Mulai belajar</button>
        </div>
    </form>
</div>

<script>
function nyakolaOnboarding(init, available) {
    const strands = @js(collect($strands)->map(fn ($m) => $m['label'])->all());
    const obstacleLabels = @js($obstacles);
    return {
        ...init,
        confidence: Object.assign({}, init.confidence || {}),
        obstacles: Array.isArray(init.obstacles) ? init.obstacles : [],
        submitting: false,
        readyCount(key) { return ((available[this.grade] || {})[key]) || 0; },
        toggleObstacle(k) {
            const i = this.obstacles.indexOf(k);
            if (i >= 0) this.obstacles.splice(i, 1); else if (this.obstacles.length < 2) this.obstacles.push(k);
        },
        canNext() {
            if (this.step === 1) return !!this.grade && !!this.school;
            if (this.step === 2) return !!this.goal;
            if (this.step === 3) return !!this.strand && Object.keys(strands).every(k => this.confidence[k]);
            if (this.step === 5) return !!this.daily;
            return true;
        },
        next() {
            if (!this.canNext()) return;
            if (this.step === 2 && !this.strand) {
                // Saran awal: bidang yang modulnya tersedia di kelas ini.
                this.strand = Object.keys(strands).find(k => this.readyCount(k)) || 'science';
            }
            this.step++;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        planStart() {
            const s = strands[this.strand] || '';
            if (this.goal === 'ulang' && this.grade > 10) return 'Modul ' + s + ' kelas 10, supaya dasarnya kokoh dulu, lalu naik ke kelas ' + this.grade + '.';
            return this.readyCount(this.strand)
                ? 'Modul ' + s + ' kelas ' + this.grade + '. Satu modul berisi tiga topik, studio, misi, dan soal.'
                : 'Modul kelas ' + this.grade + ' yang sudah tersedia. ' + s + ' menyusul begitu tersedia.';
        },
        planPace() {
            const slow = this.obstacles.includes('terlalu_cepat') || this.confidence[this.strand] === 'bingung' || this.goal === 'ulang';
            return slow ? 'Mode pelan: bacaan lengkap terbuka penuh dan petunjuk muncul lebih awal.' : 'Normal: bacaan ringkas lebih dulu, bacaan lengkap bisa dibuka kapan saja.';
        },
        planHelp() { return this.obstacles.map(o => obstacleLabels[o]).join(' · ') + '. Bantuannya muncul di dasbor.'; },
    };
}
</script>
@endsection
