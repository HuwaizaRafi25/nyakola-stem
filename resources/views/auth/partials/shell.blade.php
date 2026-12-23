{{--
    Bingkai bersama halaman akun (masuk, daftar, lupa & atur ulang sandi).
    Kiri: formulir. Kanan: dunia NYAKOLA — apa yang menunggu setelah masuk.
    Variabel: $mascot (nama aset x-nyakola-art), $sideTitle, $sidePoints (array string).
--}}
<div class="max-w-5xl mx-auto px-5 sm:px-8 py-10 lg:py-16">
    <div class="grid grid-cols-1 lg:grid-cols-12 rounded-[2rem] overflow-hidden border border-nyakola-forest/10 bg-nyakola-paper">
        <div class="lg:col-span-7 p-7 sm:p-11 space-y-7">
            {{ $slot }}
        </div>

        <aside class="lg:col-span-5 relative bg-nyakola-forest text-nyakola-cream p-7 sm:p-10 flex flex-col justify-between gap-8 overflow-hidden">
            <svg class="absolute -right-16 -bottom-10 w-80 h-80 opacity-[0.12] pointer-events-none" viewBox="0 0 200 200" aria-hidden="true">
                <g fill="none" stroke="#FED13A" stroke-width="1.4">
                    <circle cx="100" cy="100" r="30"/><circle cx="100" cy="100" r="52"/><circle cx="100" cy="100" r="74"/><circle cx="100" cy="100" r="96"/>
                </g>
            </svg>
            <div class="relative space-y-4">
                <div class="w-24 h-24">
                    <x-nyakola-art :name="$mascot ?? 'raka-ready'" alt="" class="w-full h-full" />
                </div>
                <h2 class="font-display font-extrabold text-2xl leading-tight text-white">{{ $sideTitle ?? 'Belajar STEM dari nol sampai paham' }}</h2>
            </div>
            <ul class="relative space-y-3.5 text-sm text-nyakola-mint/90">
                @foreach(($sidePoints ?? []) as $point)
                    <li class="flex gap-3">
                        <svg class="w-4 h-4 mt-0.5 shrink-0 text-nyakola-yellow" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 1.5c2.6 3.2 4.5 5.7 4.5 8a4.5 4.5 0 0 1-9 0c0-2.3 1.9-4.8 4.5-8Z"/></svg>
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>
    </div>
</div>
