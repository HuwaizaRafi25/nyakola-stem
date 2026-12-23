@php
    // Materi pendalaman modul native: resources/nyakola-native/extra/<KODE>.json, satu entri per bab (urutan bab).
    $extraFile = resource_path('nyakola-native/extra/'.$module->code.'.json');
    $extra = is_file($extraFile) ? (json_decode((string) file_get_contents($extraFile), true)['chapters'][$currentPos - 1] ?? null) : null;
    $openExtra = auth()->check() && \App\Support\LearnerProfile::slowPace(auth()->user());
@endphp
@if($extra)
    <div class="space-y-3">
        @if(!empty($extra['sections']))
            <details class="group rounded-3xl bg-nyakola-paper border border-nyakola-forest/10 overflow-hidden" @if($openExtra) open @endif>
                <summary class="cursor-pointer list-none px-6 py-4 flex items-center justify-between gap-3 hover:bg-nyakola-mint/50">
                    <span>
                        <span class="block font-display font-bold text-nyakola-forest">Baca lebih dalam</span>
                        <span class="block text-xs text-nyakola-forest/65">{{ count($extra['sections']) }} bagian yang menjelaskan "mengapa" di balik bab ini</span>
                    </span>
                    <span class="text-nyakola-fresh font-bold transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <div class="px-6 pb-6 space-y-5">
                    @foreach($extra['sections'] as $sec)
                        <section class="space-y-2">
                            <h3 class="font-display font-bold text-base text-nyakola-forest">{{ $sec['h'] }}</h3>
                            @foreach($sec['p'] as $para)
                                <p class="text-sm sm:text-[15px] text-nyakola-forest/85 leading-relaxed">{{ $para }}</p>
                            @endforeach
                        </section>
                    @endforeach
                </div>
            </details>
        @endif

        @if(!empty($extra['examples']))
            <details class="group rounded-3xl bg-nyakola-paper border border-nyakola-forest/10 overflow-hidden" @if($openExtra) open @endif>
                <summary class="cursor-pointer list-none px-6 py-4 flex items-center justify-between gap-3 hover:bg-nyakola-mint/50">
                    <span>
                        <span class="block font-display font-bold text-nyakola-forest">Contoh soal lain ({{ count($extra['examples']) }})</span>
                        <span class="block text-xs text-nyakola-forest/65">Coba kerjakan dulu, baru buka langkahnya</span>
                    </span>
                    <span class="text-nyakola-fresh font-bold transition group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <div class="px-6 pb-6 space-y-4">
                    @foreach($extra['examples'] as $ex)
                        <div x-data="{ show: false }" class="rounded-2xl bg-white border border-nyakola-forest/10 p-5 space-y-3">
                            <p class="text-sm font-semibold text-nyakola-forest leading-relaxed">{{ $ex['q'] }}</p>
                            <button type="button" @click="show = !show" class="text-xs font-bold text-nyakola-fresh hover:underline" x-text="show ? 'Sembunyikan langkah' : 'Lihat langkah dan jawaban'"></button>
                            <div x-show="show" x-cloak class="space-y-2">
                                <ol class="list-decimal pl-5 space-y-1 text-sm text-nyakola-forest/85">
                                    @foreach($ex['steps'] as $st)
                                        <li>{{ $st }}</li>
                                    @endforeach
                                </ol>
                                <p class="text-sm font-bold text-nyakola-forest">Jawaban: {{ $ex['ans'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif

        @if(!empty($extra['life']))
            <div class="rounded-3xl bg-nyakola-cream/70 border border-nyakola-yellow/40 px-6 py-4">
                <span class="block text-xs font-bold text-nyakola-forest/70 mb-1">Di sekitar kita</span>
                <p class="text-sm text-nyakola-forest leading-relaxed">{{ $extra['life'] }}</p>
            </div>
        @endif
    </div>
@endif
