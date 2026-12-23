{{-- Kartu aksi utama. Bentuknya sama untuk tamu, siswa, dan staf: ilustrasi, pertanyaan pemantik, lalu satu tombol.
     Butuh: $module, $isStudent, $isPreview, $step, $progressLine, $previewUrl, $previewCta, $guestUrl, $guestCta, $guestNote --}}
<section aria-label="Langkah berikutnya" class="w-full rounded-[2rem] bg-nyakola-forest text-nyakola-cream overflow-hidden">
    <div class="h-48 p-4" style="background: {{ \App\Support\ModuleArt::background(\App\Support\ModuleArt::sceneFor($module, null)) }}">
        <x-module-art :module="$module" fit="meet" class="w-full h-full object-contain" />
    </div>
    <div class="p-6 space-y-5">
        @if($module->mystery_hook)
            <p class="font-display text-lg leading-snug text-white">“{{ $module->mystery_hook }}”</p>
        @endif
        <div class="space-y-4 {{ $module->mystery_hook ? 'pt-5 border-t border-white/10' : '' }}">
            @if($isStudent && $step)
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">Langkahmu sekarang</p>
                    <h2 class="text-sm font-semibold text-white leading-snug">{{ $step['title'] }}</h2>
                    <p class="text-xs text-nyakola-mint/85">{{ $progressLine }}</p>
                </div>
                <a href="{{ $step['url'] }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">{{ $step['cta'] }} <span aria-hidden="true">→</span></a>
            @elseif($isPreview)
                <a href="{{ $previewUrl }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">{{ $previewCta }}</a>
                <p class="text-xs text-nyakola-mint/80 text-center">Semua tahap terbuka untuk ditinjau, termasuk yang masih terkunci bagi siswa.</p>
            @else
                <a href="{{ $guestUrl }}" class="inline-flex w-full justify-center items-center gap-2 px-6 py-3.5 rounded-full nyakola-btn-primary text-sm">{{ $guestCta }} <span aria-hidden="true">→</span></a>
                <p class="text-xs text-nyakola-mint/80 text-center">
                    {{ $guestNote }}
                    <a href="{{ route('register') }}" class="font-bold text-nyakola-yellow underline underline-offset-4">Buat akun gratis</a>
                    supaya tersimpan permanen dan bisa ikut Ujian Ketuntasan.
                </p>
            @endif
        </div>
    </div>
</section>
