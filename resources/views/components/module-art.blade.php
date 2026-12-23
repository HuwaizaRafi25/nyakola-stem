@props(['module' => null, 'scene' => null, 'fit' => 'slice'])
{{--
    Ilustrasi 2D beranimasi untuk kartu modul. Pilihan adegan:
    1) $scene eksplisit, 2) kolom modules.illustration, 3) katalog resmi V1.2, 4) kata kunci judul, 5) rumpun.
    Animasi lama memakai public/css/nyakola.css; katalog V1.2 memakai public/css/nyakola-module-art-v12.css.
    Katalog adegan (untuk Studio Modul): App\Support\ModuleArt::SCENES.
--}}
@php
    $catalogCode = \App\Support\ModuleArt::catalogCodeFor($module, $scene);
    $scene = \App\Support\ModuleArt::sceneFor($module, $scene);
    $bg = \App\Support\ModuleArt::background($scene);
    $label = $module ? 'Ilustrasi modul '.$module->title : 'Ilustrasi';
    $uid = 'na'.substr(md5(uniqid('', true)), 0, 8);
@endphp
@if($catalogCode !== null)
    @once
        <link rel="stylesheet" href="{{ asset('css/nyakola-module-art-v12.css') }}">
    @endonce
@endif
<svg viewBox="0 0 240 150" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ $label }}" {{ $attributes->merge(['class' => $catalogCode !== null ? 'na-art block nk-card-art' : 'na-art block']) }} preserveAspectRatio="xMidYMid slice"@if($catalogCode !== null) data-catalog-art="{{ $catalogCode }}"@endif>
    @if($catalogCode !== null)
        @include('components.module-art-v12', ['catalogCode' => $catalogCode])
    @else
    <rect width="240" height="150" fill="{{ $bg }}"/>
    @switch($scene)
        @case('pengukuran')
            {{-- Jangka sorong: rahang geser bergerak, angka bacaan berubah --}}
            <rect x="22" y="58" width="196" height="18" rx="3" fill="#FFFDF8" stroke="#123F30" stroke-width="2"/>
            @for($i = 0; $i <= 18; $i++)
                <line x1="{{ 30 + $i * 10 }}" y1="58" x2="{{ 30 + $i * 10 }}" y2="{{ $i % 5 === 0 ? 68 : 64 }}" stroke="#123F30" stroke-width="1.4"/>
            @endfor
            <path d="M22 58v-34h14v34" fill="#68AC7B" stroke="#123F30" stroke-width="2"/>
            <g class="na-slide">
                <rect x="70" y="52" width="44" height="30" rx="4" fill="#FED13A" stroke="#123F30" stroke-width="2"/>
                <path d="M70 58v-34h12v34" fill="#FED13A" stroke="#123F30" stroke-width="2"/>
                @for($i = 0; $i < 6; $i++)
                    <line x1="{{ 76 + $i * 7 }}" y1="76" x2="{{ 76 + $i * 7 }}" y2="82" stroke="#123F30" stroke-width="1.2"/>
                @endfor
            </g>
            <rect x="38" y="28" width="30" height="26" rx="5" fill="#E66858" class="na-squeeze" stroke="#123F30" stroke-width="2"/>
            <rect x="148" y="96" width="70" height="26" rx="8" fill="#123F30"/>
            <text x="183" y="114" text-anchor="middle" font-family="ui-monospace,monospace" font-size="12" fill="#FED13A" font-weight="700">2,45 cm</text>
            @break

        @case('vektor')
            {{-- Dua vektor tersusun ujung-ke-pangkal, resultan tergambar --}}
            <g stroke="#123F30" stroke-opacity=".12">
                @for($i = 0; $i <= 12; $i++)<line x1="{{ $i * 20 }}" y1="0" x2="{{ $i * 20 }}" y2="150"/>@endfor
                @for($i = 0; $i <= 8; $i++)<line x1="0" y1="{{ $i * 20 }}" x2="240" y2="{{ $i * 20 }}"/>@endfor
            </g>
            <circle cx="40" cy="120" r="5" fill="#123F30"/>
            <path d="M40 120 L140 120" stroke="#398B60" stroke-width="5" stroke-linecap="round"/>
            <path d="M132 112l10 8-10 8" fill="none" stroke="#398B60" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M140 120 L140 40" stroke="#E66858" stroke-width="5" stroke-linecap="round"/>
            <path d="M132 48l8-10 8 10" fill="none" stroke="#E66858" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M40 120 L140 40" stroke="#123F30" stroke-width="4" stroke-dasharray="130" stroke-dashoffset="130" class="na-draw" style="--na-len:130" stroke-linecap="round"/>
            <circle cx="140" cy="40" r="7" fill="#FED13A" stroke="#123F30" stroke-width="2" class="na-pop"/>
            <text x="88" y="138" font-size="12" font-weight="700" fill="#398B60" font-family="sans-serif">A</text>
            <text x="150" y="84" font-size="12" font-weight="700" fill="#E66858" font-family="sans-serif">B</text>
            <text x="70" y="74" font-size="12" font-weight="700" fill="#123F30" font-family="sans-serif">R</text>
            @break

        @case('kinematika')
            {{-- Angkot melaju di jalan, jejak titik per detik --}}
            <circle cx="200" cy="30" r="14" fill="#FED13A" class="na-glow"/>
            <path d="M0 96 Q60 80 120 92 T240 86 V150 H0Z" fill="#68AC7B" opacity=".45"/>
            <rect x="0" y="112" width="240" height="24" fill="#3F4A44"/>
            <g class="na-dashes"><line x1="0" y1="124" x2="260" y2="124" stroke="#FFFDF8" stroke-width="2" stroke-dasharray="12 10"/></g>
            @foreach([24, 56, 96, 144] as $dx)
                <circle cx="{{ $dx }}" cy="108" r="2.6" fill="#123F30" class="na-dot" style="animation-delay: {{ $loop->index * .35 }}s"/>
            @endforeach
            <g class="na-drive">
                <rect x="0" y="82" width="58" height="26" rx="6" fill="#398B60" stroke="#123F30" stroke-width="2"/>
                <rect x="6" y="87" width="14" height="10" rx="2" fill="#E9F2DF"/><rect x="24" y="87" width="14" height="10" rx="2" fill="#E9F2DF"/><rect x="42" y="87" width="10" height="10" rx="2" fill="#E9F2DF"/>
                <circle cx="14" cy="110" r="6" fill="#123F30"/><circle cx="46" cy="110" r="6" fill="#123F30"/>
            </g>
            <rect x="160" y="44" width="62" height="24" rx="8" fill="#123F30"/>
            <text x="191" y="60" text-anchor="middle" font-family="ui-monospace,monospace" font-size="11" fill="#FED13A" font-weight="700">v = 10 m/s</text>
            @break

        @case('newton')
            {{-- Gerobak didorong; karung tertinggal (kelembaman) --}}
            <path d="M0 112 H240 V150 H0Z" fill="#C9A66B" opacity=".55"/>
            @foreach([20, 60, 100, 140, 180, 220] as $px)
                <path d="M{{ $px }} 112 l4 -10 l4 10" stroke="#398B60" stroke-width="2" fill="none"/>
            @endforeach
            <g class="na-push">
                <rect x="70" y="72" width="90" height="26" rx="4" fill="#D9823C" stroke="#123F30" stroke-width="2.5"/>
                <circle cx="88" cy="104" r="9" fill="#123F30"/><circle cx="142" cy="104" r="9" fill="#123F30"/>
                <path d="M160 82 L184 70" stroke="#123F30" stroke-width="3" stroke-linecap="round"/>
                <g class="na-sack"><path d="M96 72 q-4 -22 12 -26 q16 4 12 26 z" fill="#F3E2BD" stroke="#123F30" stroke-width="2"/></g>
            </g>
            <g class="na-pulse">
                <path d="M196 70 H222" stroke="#E66858" stroke-width="5" stroke-linecap="round"/>
                <path d="M200 62l-10 8 10 8" fill="none" stroke="#E66858" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            <text x="208" y="52" text-anchor="middle" font-size="12" font-weight="700" fill="#E66858" font-family="sans-serif">F</text>
            @break

        @case('surya')
            {{-- Foton dari matahari menuju panel, lampu menyala --}}
            <circle cx="40" cy="34" r="18" fill="#FED13A" class="na-glow"/>
            @foreach([[64, 46], [58, 60], [70, 34]] as [$sx, $sy])
                <circle cx="{{ $sx }}" cy="{{ $sy }}" r="3" fill="#FED13A" stroke="#D9A400" class="na-photon" style="animation-delay: {{ $loop->index * .6 }}s"/>
            @endforeach
            <g transform="translate(96 60) skewX(-12)">
                <rect width="86" height="46" rx="3" fill="#1F4E8C" stroke="#123F30" stroke-width="2.5"/>
                <path d="M29 0v46M57 0v46M0 23h86" stroke="#8FB3E0" stroke-width="1.4"/>
            </g>
            <path d="M132 106 v18 M132 124 H200 V100" stroke="#123F30" stroke-width="3" fill="none"/>
            <circle cx="200" cy="90" r="11" fill="#FFF4C2" stroke="#123F30" stroke-width="2" class="na-bulb"/>
            <path d="M0 132 H240 V150 H0Z" fill="#68AC7B" opacity=".5"/>
            @break

        @case('baterai')
            {{-- Baterai terisi lalu menyalakan rumah --}}
            <rect x="40" y="40" width="70" height="80" rx="8" fill="#FFFDF8" stroke="#123F30" stroke-width="3"/>
            <rect x="62" y="32" width="26" height="9" rx="2" fill="#123F30"/>
            <clipPath id="{{ $uid }}-batt"><rect x="46" y="46" width="58" height="68" rx="4"/></clipPath>
            <g clip-path="url(#{{ $uid }}-batt)"><rect x="46" y="46" width="58" height="68" fill="#398B60" class="na-fill"/></g>
            <path d="M80 58 l-10 22 h10 l-6 20 l18 -26 h-10 l6 -16z" fill="#FED13A" stroke="#123F30" stroke-width="1.5"/>
            <path d="M110 80 H150" stroke="#123F30" stroke-width="3" stroke-dasharray="6 5" class="na-flow"/>
            <path d="M150 112 V78 l26 -20 l26 20 V112 Z" fill="#E66858" stroke="#123F30" stroke-width="2.5"/>
            <rect x="168" y="86" width="16" height="14" fill="#FFF4C2" stroke="#123F30" stroke-width="1.5" class="na-bulb"/>
            @break

        @case('teknologi')
            <rect x="80" y="38" width="80" height="74" rx="10" fill="#123F30"/>
            <rect x="96" y="54" width="48" height="42" rx="6" fill="#398B60"/>
            @foreach([48, 62, 76, 90, 104] as $py)
                <line x1="40" y1="{{ $py }}" x2="80" y2="{{ $py }}" stroke="#123F30" stroke-width="2"/>
                <line x1="160" y1="{{ $py }}" x2="200" y2="{{ $py }}" stroke="#123F30" stroke-width="2"/>
            @endforeach
            <circle r="3.5" fill="#FED13A" class="na-signal"><animateMotion dur="2.4s" repeatCount="indefinite" path="M40 62 H80 M160 90 H200"/></circle>
            <text x="120" y="82" text-anchor="middle" font-family="ui-monospace,monospace" font-size="14" fill="#FED13A" font-weight="700">{ }</text>
            @break

        @case('rekayasa')
            <g class="na-spin" style="transform-origin: 92px 78px">
                <circle cx="92" cy="78" r="30" fill="#FED13A" stroke="#123F30" stroke-width="3"/>
                @for($i = 0; $i < 8; $i++)<rect x="86" y="40" width="12" height="12" fill="#FED13A" stroke="#123F30" stroke-width="2.5" transform="rotate({{ $i * 45 }} 92 78)"/>@endfor
                <circle cx="92" cy="78" r="9" fill="#123F30"/>
            </g>
            <g class="na-spin-rev" style="transform-origin: 152px 98px">
                <circle cx="152" cy="98" r="22" fill="#68AC7B" stroke="#123F30" stroke-width="3"/>
                @for($i = 0; $i < 6; $i++)<rect x="147" y="70" width="10" height="10" fill="#68AC7B" stroke="#123F30" stroke-width="2.5" transform="rotate({{ $i * 60 }} 152 98)"/>@endfor
                <circle cx="152" cy="98" r="7" fill="#123F30"/>
            </g>
            @break

        @case('matematika')
            <path d="M30 124 H214 M30 124 V24" stroke="#123F30" stroke-width="2.5"/>
            <path d="M30 120 C 80 120, 100 40, 140 50 S 200 100, 214 40" fill="none" stroke="#398B60" stroke-width="4" stroke-dasharray="260" stroke-dashoffset="260" class="na-draw" stroke-linecap="round"/>
            <circle r="6" fill="#FED13A" stroke="#123F30" stroke-width="2"><animateMotion dur="3.2s" repeatCount="indefinite" path="M30 120 C 80 120, 100 40, 140 50 S 200 100, 214 40"/></circle>
            <text x="200" y="140" font-size="12" font-weight="700" fill="#123F30" font-family="serif" font-style="italic">x</text>
            <text x="14" y="34" font-size="12" font-weight="700" fill="#123F30" font-family="serif" font-style="italic">y</text>
            @break

        @default
            {{-- sains: orbit atom --}}
            <circle cx="120" cy="75" r="11" fill="#E66858" stroke="#123F30" stroke-width="2.5"/>
            <ellipse cx="120" cy="75" rx="62" ry="22" fill="none" stroke="#123F30" stroke-width="2"/>
            <ellipse cx="120" cy="75" rx="62" ry="22" fill="none" stroke="#123F30" stroke-width="2" transform="rotate(60 120 75)"/>
            <ellipse cx="120" cy="75" rx="62" ry="22" fill="none" stroke="#123F30" stroke-width="2" transform="rotate(-60 120 75)"/>
            <circle r="5" fill="#FED13A" stroke="#123F30" stroke-width="1.5"><animateMotion dur="3s" repeatCount="indefinite" path="M182 75 A62 22 0 1 1 58 75 A62 22 0 1 1 182 75"/></circle>
            <circle r="5" fill="#398B60" stroke="#123F30" stroke-width="1.5"><animateMotion dur="4s" repeatCount="indefinite" rotate="0" path="M151 128.7 A62 22 60 1 1 89 21.3 A62 22 60 1 1 151 128.7"/></circle>
    @endswitch
    @endif
</svg>
