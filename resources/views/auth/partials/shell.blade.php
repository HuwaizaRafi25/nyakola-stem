{{--
    Bingkai bersama halaman akun (masuk, daftar, lupa & atur ulang sandi).
    Kiri: formulir. Kanan: dunia NYAKOLA, yaitu apa yang menunggu setelah masuk.
    Variabel: $mascot (nama aset x-nyakola-art), $sideTitle, $sidePoints (array string).
--}}
<div class="max-w-5xl mx-auto px-5 sm:px-8 py-10 lg:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 rounded-[2rem] overflow-hidden border border-nyakola-forest/10 bg-nyakola-paper">
        <div class="lg:col-span-7 p-7 sm:p-11 space-y-7">
            {{ $slot }}
        </div>

        {{-- Panel dunia NYAKOLA: maskot, apa yang menunggu setelah masuk, dan awan megamendung di dasarnya. --}}
        <aside class="lg:col-span-5 relative bg-nyakola-forest text-nyakola-cream p-7 sm:p-10 pb-0 sm:pb-0 flex flex-col gap-7 overflow-hidden">
            <div class="relative flex items-center gap-4">
                <span class="relative shrink-0 w-20 h-20 rounded-full bg-nyakola-cream/10 ring-2 ring-nyakola-yellow/50 overflow-hidden">
                    <x-nyakola-art :name="$mascot ?? 'raka-ready'" alt="" class="absolute inset-0 w-full h-full scale-125 translate-y-1.5" />
                </span>
                <h2 class="font-display font-extrabold text-2xl leading-tight text-white text-balance">{{ $sideTitle ?? 'Belajar STEM dari nol sampai paham' }}</h2>
            </div>
            <ul class="relative space-y-4 text-[0.95rem] leading-relaxed text-nyakola-mint/90">
                @foreach(($sidePoints ?? []) as $point)
                    <li class="flex gap-3">
                        <svg class="w-4 h-4 mt-1 shrink-0 text-nyakola-yellow" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 1.5c2.6 3.2 4.5 5.7 4.5 8a4.5 4.5 0 0 1-9 0c0-2.3 1.9-4.8 4.5-8Z"/></svg>
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
            <img src="{{ asset('images/nyakola/megamendung.webp') }}" alt="" width="960" height="320" draggable="false" loading="lazy"
                class="relative mt-auto -mx-7 sm:-mx-10 w-[calc(100%+3.5rem)] sm:w-[calc(100%+5rem)] max-w-none translate-y-[18%] select-none pointer-events-none" aria-hidden="true">
        </aside>
    </div>
</div>
