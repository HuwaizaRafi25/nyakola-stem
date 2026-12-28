{{-- Latihan Asah: aktif untuk siswa, pratinjau terkunci untuk tamu. Sebelum Cek awal selesai, siswa juga melihatnya terkunci.
     Butuh: $module, $isStudent, $bankTotal, $topics, $practiceOpen --}}
@if($bankTotal > 0 && ($isStudent || auth()->guest()))
    <section aria-labelledby="drill-title" class="rounded-[2rem] nyakola-surface-mint p-6 space-y-3">
        <h2 id="drill-title" class="flex items-center gap-2 font-display font-bold text-lg text-nyakola-forest hc-ink">
            Latihan Asah
            @if(! $isStudent || ! $practiceOpen)
                <svg class="w-4 h-4 text-nyakola-forest/60 hc-muted" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" role="img" aria-label="Terkunci"><rect x="5" y="11" width="14" height="9" rx="2.5"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
            @endif
        </h2>
        @if($isStudent && ! $practiceOpen)
            <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-muted">Terbuka setelah Cek awal selesai. Setiap latihan berisi 10 soal dengan pembahasan langsung, dan soal yang pernah salah muncul lagi sampai kamu menguasainya.</p>
        @elseif($isStudent)
            <p class="text-xs text-nyakola-forest/70 leading-relaxed hc-muted">10 soal dengan pembahasan langsung setelah tiap jawaban. Tidak memengaruhi status. Soal yang pernah salah akan muncul lagi sampai kamu menguasainya.</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('assess.start', [$module->slug, 'drill']) }}" class="inline-flex items-center min-h-11 px-5 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold">{{ $topics ? 'Semua topik' : 'Mulai latihan' }}</a>
                @foreach($topics as $k => $t)
                    <a href="{{ route('assess.start', [$module->slug, 'drill']) }}?topik={{ $k + 1 }}" class="px-4 py-2 rounded-full bg-white text-nyakola-forest text-xs font-bold border border-nyakola-forest/10 hover:border-nyakola-forest hc-panel" title="{{ $t }}">Topik {{ ['I', 'II', 'III', 'IV', 'V'][$k] ?? $k + 1 }}</a>
                @endforeach
            </div>
        @else
            <p class="text-sm text-nyakola-forest/80 leading-relaxed hc-muted"><strong class="text-nyakola-forest hc-ink">{{ $bankTotal }} soal</strong> di bank soal modul ini. Setiap latihan berisi 10 soal dengan pembahasan langsung, dan soal yang pernah salah muncul lagi sampai kamu menguasainya.</p>
            <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 px-5 py-2 rounded-full bg-nyakola-forest text-nyakola-yellow text-xs font-bold">Masuk gratis untuk latihan</a>
        @endif
    </section>
@endif
