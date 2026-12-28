@props(['module' => null, 'scene' => null, 'fit' => 'slice'])
{{--
    Ilustrasi kartu modul. Gayanya sama dengan hero 3D di beranda: langit krem, pulau awan megamendung
    (hijau tua, pita kuning, krem), awan bepilin kuning, dan satu benda utama dari isi modul dengan kontur hijau tua.
    Pilihan adegan: App\Support\ModuleArt::sceneFor(). Animasi: kelas ma-* di public/css/nyakola.css,
    berhenti saat gerak dikurangi. Benda utama berada di x 40–200, y 14–112 supaya aman dipotong ke 16:9 atau persegi.
--}}
@php
    $scene = \App\Support\ModuleArt::sceneFor($module, $scene);
    [$tint, $tintOpacity] = \App\Support\ModuleArt::tint($scene);
    $label = $module ? 'Ilustrasi modul '.$module->title : 'Ilustrasi '.(\App\Support\ModuleArt::SCENES[$scene] ?? '');
    $uid = 'ma'.substr(md5(uniqid('', true)), 0, 8);
    $island = fn ($dy) => \App\Support\ModuleArt::islandPath(120, 108 + $dy, 104, 17);
    // Awan kecil diletakkan di sisi yang kosong pada tiap adegan.
    $cloud = [
        'surya' => [168, 26], 'angin' => [166, 24], 'baterai' => [24, 30], 'trigono' => [26, 28], 'tuas' => [176, 26],
        'siklus' => [182, 30], 'dadu' => [24, 28], 'statistik' => [24, 26], 'tumbuh' => [26, 26],
        'komposisi' => [24, 26], 'matriks' => [182, 26], 'transformasi' => [22, 28], 'sudutrangkap' => [180, 24],
        'barisan' => [26, 24], 'regresi' => [24, 26], 'fungsi' => [180, 24], 'sensor' => [176, 24],
        'mikrokontroler' => [24, 26], 'iot' => [24, 24], 'visualisasi' => [180, 24], 'rotasi' => [26, 24], 'elastis' => [24, 26], 'fluida' => [178, 24],
        'limit' => [24, 24],
        'tertanam' => [176, 24],
        'kalor' => [178, 24],
        'struktur' => [24, 26],
        'turunan' => [24, 24],
        'mekanik' => [24, 24],
        'termo' => [176, 24],
        'iotlanjut' => [178, 26],
        'listrik' => [176, 24],
        'otomasi' => [24, 26],
        'robotika' => [176, 24],
        'turbinangin' => [164, 24],
        'airhidro' => [176, 24],
        'manajenergi' => [178, 22],
        'robotlanjut' => [24, 26],
        'kontrolpid' => [24, 26],
        'smartfarm' => [24, 26],
        'smarthome' => [24, 26],
        'lestari' => [24, 26],
        'integral' => [178, 22],
        'optimasi' => [176, 24],
        'binomial' => [24, 24],
        'pemodelan' => [178, 24],
        'gelombang' => [176, 24],
        'setimbang' => [176, 24],
        'organ' => [178, 24],
        'dinamis' => [176, 24],
        'magnet' => [180, 24],
        'induksi' => [178, 24],
        'spektrum' => [174, 24],
        'fisikamodern' => [174, 24],
        'elektrokimia' => [178, 22],
        'biotek' => [176, 24],
        'kecerdasan' => [178, 24],
        'machinelearning' => [176, 26],
        'monitoring' => [176, 26],
        'analitika' => [178, 24],
    ][$scene] ?? [178, 26];
    $F = '#123F30';
@endphp
<svg viewBox="0 0 240 150" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ $label }}" data-art="{{ $scene }}"
    preserveAspectRatio="xMidYMid {{ $fit === 'meet' ? 'meet' : 'slice' }}" {{ $attributes->merge(['class' => 'na-art block']) }}>
    <rect width="240" height="150" fill="#FDF4E3"/>
    <circle cx="120" cy="64" r="56" fill="{{ $tint }}" fill-opacity="{{ $tintOpacity }}"/>

    {{-- Awan megamendung kecil --}}
    <g class="ma-drift" transform="translate({{ $cloud[0] }} {{ $cloud[1] }})">
        <path class="o1" fill="#FFFDF8" d="M0 0A7 7 0 0 1 6-10A10 10 0 0 1 24-14A8 8 0 0 1 37-7A6 6 0 0 1 40 0Z"/>
        <path d="M21-5a3.4 3.4 0 1 1 3.6-3.6a1.8 1.8 0 1 1-1.9 1.8" fill="none" stroke="#FED13A" stroke-width="1.6" stroke-linecap="round"/>
    </g>

    {{-- Pulau awan: alas hijau tua, pita kuning, permukaan krem --}}
    <path d="{{ $island(11) }}" fill="{{ $F }}" class="o"/>
    <path d="{{ $island(7) }}" fill="{{ $F }}"/>
    <path d="{{ $island(5) }}" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.2"/>
    <path d="{{ $island(0) }}" fill="#FFFDF8" class="o"/>
    @foreach([[64, 129], [176, 129]] as [$px, $py])
        <path d="M{{ $px }} {{ $py }}a2.6 2.6 0 1 1 2.8-2.8a1.4 1.4 0 1 1-1.5 1.4" fill="none" stroke="#FED13A" stroke-width="1.3" stroke-linecap="round"/>
    @endforeach

    @switch($scene)
        @case('pengukuran')
            {{-- Jangka sorong menjepit kelereng: rahang geser mendekat, lalu menjauh lagi. --}}
            <ellipse cx="88" cy="106" rx="14" ry="3" fill="{{ $F }}" opacity=".15"/>
            <circle cx="88" cy="94" r="12" fill="#E66858" class="o"/>
            <path d="M81 88a7 7 0 0 1 6-4" fill="none" stroke="#FFFDF8" stroke-width="2.4" stroke-linecap="round"/>
            <rect x="54" y="52" width="150" height="16" rx="3" fill="#FFFDF8" class="o"/>
            @for($i = 0; $i <= 14; $i++)
                <line x1="{{ 118 + $i * 6 }}" y1="52" x2="{{ 118 + $i * 6 }}" y2="{{ $i % 5 === 0 ? 61 : 57 }}" stroke="{{ $F }}" stroke-width="1.2"/>
            @endfor
            <path d="M58 68v34h12V68Z" fill="#398B60" class="o"/>
            <path d="M58 52V38l12 6v8Z" fill="#398B60" class="o"/>
            <g class="ma-clamp">
                <rect x="100" y="48" width="30" height="24" rx="4" fill="#FED13A" class="o"/>
                <path d="M100 72v30h12V72Z" fill="#FED13A" class="o"/>
                @for($i = 0; $i < 5; $i++)
                    <line x1="{{ 104 + $i * 5 }}" y1="66" x2="{{ 104 + $i * 5 }}" y2="72" stroke="{{ $F }}" stroke-width="1"/>
                @endfor
            </g>
            @break

        @case('vektor')
            {{-- Papan vektor: dua perpindahan dan resultannya; pelari mengelilingi lintasan di depannya. --}}
            <path d="M76 92v12M164 92v12" class="o" stroke-width="3"/>
            <rect x="62" y="14" width="116" height="80" rx="6" fill="#FFFDF8" class="o"/>
            <g stroke="{{ $F }}" stroke-opacity=".12">
                @for($i = 1; $i < 8; $i++)<line x1="{{ 62 + $i * 14.5 }}" y1="16" x2="{{ 62 + $i * 14.5 }}" y2="92"/>@endfor
                @for($i = 1; $i < 5; $i++)<line x1="64" y1="{{ 14 + $i * 16 }}" x2="176" y2="{{ 14 + $i * 16 }}"/>@endfor
            </g>
            <path d="M78 80H146" stroke="#398B60" stroke-width="4" stroke-linecap="round"/>
            <path d="M140 74l8 6-8 6" fill="none" stroke="#398B60" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M148 80V32" stroke="#E66858" stroke-width="4" stroke-linecap="round"/>
            <path d="M142 38l6-8 6 8" fill="none" stroke="#E66858" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M78 80L146 32" stroke="{{ $F }}" stroke-width="3.4" stroke-linecap="round" stroke-dasharray="84" class="ma-draw" style="--ma-len:84"/>
            <circle cx="78" cy="80" r="4" fill="{{ $F }}"/>
            <ellipse cx="120" cy="112" rx="58" ry="7" fill="none" stroke="#E66858" stroke-width="4"/>
            <ellipse cx="120" cy="112" rx="58" ry="7" fill="none" stroke="#FFFDF8" stroke-width="1" stroke-dasharray="4 4"/>
            <g class="ma-lap"><circle cx="62" cy="112" r="4.4" fill="#FED13A" class="o1"/></g>
            @break

        @case('kinematika')
            {{-- Angkot bergerak tetap (jejak berjarak sama), motor makin cepat (jejak makin renggang). --}}
            <path d="M36 92H204L214 120H26Z" fill="#123F30" fill-opacity=".78" class="o"/>
            <g class="ma-lanes"><path d="M52 106H200" stroke="#FFFDF8" stroke-width="2" stroke-dasharray="10 9"/></g>
            {{-- Lajur belakang: angkot, jejaknya berjarak sama. Lajur depan: motor, jejaknya makin renggang. --}}
            @foreach([44, 64, 84, 104, 124] as $i => $ax)
                <circle cx="{{ $ax }}" cy="100" r="2.6" fill="#3B8EC9" class="ma-dot" style="animation-delay: {{ $i * .3 }}s"/>
            @endforeach
            @foreach([38, 42, 50, 62, 78] as $i => $mx)
                <circle cx="{{ $mx }}" cy="115" r="2.6" fill="#E66858" class="ma-dot" style="animation-delay: {{ $i * .3 }}s"/>
            @endforeach
            <g class="ma-bob" style="animation-delay:.4s">
                <rect x="142" y="78" width="56" height="22" rx="5" fill="#3B8EC9" class="o"/>
                <path d="M148 78v-7a4 4 0 0 1 4-4h38a4 4 0 0 1 4 4v7" fill="#FDF4E3" class="o"/>
                <rect x="148" y="83" width="12" height="8" rx="1.5" fill="#FFFDF8" class="o1"/>
                <rect x="164" y="83" width="12" height="8" rx="1.5" fill="#FFFDF8" class="o1"/>
                <rect x="180" y="83" width="12" height="8" rx="1.5" fill="#FFFDF8" class="o1"/>
                <circle cx="154" cy="101" r="5.5" fill="#123F30"/><circle cx="186" cy="101" r="5.5" fill="#123F30"/>
                <circle cx="154" cy="101" r="1.8" fill="#FFFDF8"/><circle cx="186" cy="101" r="1.8" fill="#FFFDF8"/>
            </g>
            <g class="ma-bob">
                <path d="M100 100h22l4 7" fill="none" class="o"/>
                <rect x="94" y="104" width="36" height="8" rx="4" fill="#E66858" class="o"/>
                <circle cx="114" cy="93" r="5" fill="#FED13A" class="o1"/>
                <path d="M112 99l-4 6" class="o" stroke-width="3"/>
                <circle cx="98" cy="115" r="4.5" fill="#123F30"/><circle cx="126" cy="115" r="4.5" fill="#123F30"/>
            </g>
            @break

        @case('momentum')
            <path d="M30 100H210L202 108H38Z" fill="#315373"/>
            <path d="M30 100H210M46 104H194" stroke="#acdce4" stroke-width="2"/>
            @foreach(['#168e91', '#df674c'] as $side => $paint)
                <g transform="{{ $side ? 'translate(240 0) scale(-1 1)' : 'translate(0 0)' }}">
                    <path d="M47 38H94V30L112 42L94 54V46H47Z" fill="{{ $paint }}" stroke="#fff" stroke-width="2" stroke-linejoin="round"/>
                    <rect x="102" y="79" width="15" height="7" rx="3" fill="#244363"/>
                    <rect x="42" y="71" width="66" height="17" rx="5" fill="{{ $paint }}" stroke="#234461" stroke-width="2"/>
                    <path d="M47 75H103" stroke="white" opacity=".6" stroke-width="3"/>
                    <rect x="54" y="58" width="42" height="13" rx="3" fill="#ffd45b" stroke="#234461" stroke-width="2"/>
                    <path d="M60 62H89" stroke="#fff1b3" stroke-width="3"/>
                    @foreach([56, 94] as $wheel)
                        <circle cx="{{ $wheel }}" cy="91" r="9" fill="#213c58"/>
                        <circle cx="{{ $wheel }}" cy="91" r="4" fill="#d4f3f2"/>
                    @endforeach
                </g>
            @endforeach
            @break
        @case('rotasi')
            {{-- Batang berbeban berputar pada poros; tali menarik poros. Beban sama, jarak yang menentukan. --}}
            <path d="M94 104h52l-6-14h-40Z" fill="#FED13A" class="o"/>
            <path d="M120 90V60" class="o" stroke-width="6"/>
            <ellipse cx="120" cy="58" rx="84" ry="24" fill="none" stroke="#68AC7B" stroke-width="2" stroke-dasharray="4 6"/>
            <path d="M42 58H198" stroke="{{ $F }}" stroke-width="7" stroke-linecap="round"/>
            <path d="M46 58H194" stroke="#398B60" stroke-width="3" stroke-linecap="round"/>
            <circle cx="58" cy="54" r="14" fill="#E66858" class="o"/>
            <circle cx="182" cy="54" r="14" fill="#3B8EC9" class="o"/>
            <circle cx="120" cy="58" r="9" fill="#FFFDF8" class="o"/>
            <g class="ma-pulse">
                <path d="M126 70l42 26" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M168 96l-13-1M168 96l-5-12" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            </g>
            <path d="M96 30a46 16 0 0 1 48 0" fill="none" stroke="#398B60" stroke-width="4" stroke-linecap="round"/>
            <path d="M136 22l10 9-13 3" fill="none" stroke="#398B60" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('elastis')
            {{-- Bangku ditopang dua pegas; beban menekannya, dan penggaris di samping memperlihatkan turunnya. --}}
            <rect x="54" y="104" width="112" height="8" rx="3" fill="#398B60" class="o"/>
            @foreach([78, 142] as $x)
                <path d="M{{ $x }} 104v-4l-12-5 24-7-24-7 24-7-24-7 12-5v-4" fill="none" stroke="{{ $F }}" stroke-width="5" stroke-linejoin="round" stroke-linecap="round"/>
                <path d="M{{ $x }} 104v-4l-12-5 24-7-24-7 24-7-24-7 12-5v-4" fill="none" stroke="#68AC7B" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
            @endforeach
            <g class="ma-bob">
                <rect x="50" y="50" width="120" height="10" rx="4" fill="#FED13A" class="o"/>
                <path d="M94 50l5-24h22l5 24Z" fill="#E66858" class="o"/>
                <path d="M103 26v-3a7 5 0 0 1 14 0v3" fill="none" class="o"/>
            </g>
            <rect x="180" y="40" width="14" height="72" rx="3" fill="#FFFDF8" class="o"/>
            @for($i = 0; $i < 7; $i++)
                <line x1="180" y1="{{ 48 + $i * 9 }}" x2="{{ $i % 3 === 0 ? 189 : 186 }}" y2="{{ 48 + $i * 9 }}" stroke="{{ $F }}" stroke-width="1.3"/>
            @endfor
            <path class="ma-pulse" d="M180 57h-9m4-4-4 4 4 4" fill="none" stroke="#E66858" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('fluida')
            {{-- Tandon di menara mengalir ke keran; di bawahnya pipa berleher mengisap pupuk dari botol. --}}
            <path d="M42 112 50 58m34 0 8 54" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <rect x="44" y="28" width="46" height="34" rx="5" fill="#FFFDF8" class="o"/>
            <path d="M46 42q11-5 21 0t21 0v18H46Z" fill="#3B8EC9"/>
            <path d="M67 62v28h13" fill="none" stroke="{{ $F }}" stroke-width="7" stroke-linejoin="round"/>
            <path d="M67 62v28h13" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linejoin="round"/>
            <path class="ma-bob o" d="M83 95c3 5 5 7 5 9a5 5 0 0 1-10 0c0-2 2-4 5-9Z" fill="#3B8EC9"/>
            <path d="M104 66h20l12 8h14l12-8h24v24h-24l-12-8h-14l-12 8h-20Z" fill="#E9F2DF" class="o"/>
            <path class="ma-pulse" d="M108 78h12m-4-4 4 4-4 4M140 78h20m-5-4 5 4-5 4" fill="none" stroke="#398B60" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M143 82v18" fill="none" stroke="{{ $F }}" stroke-width="4"/>
            <rect x="131" y="96" width="26" height="18" rx="4" fill="#68AC7B" class="o"/>
            <circle cx="184" cy="48" r="13" fill="#FFFDF8" class="o"/>
            <path d="M184 61v5M184 48l6-7" fill="none" stroke="#E66858" stroke-width="3" stroke-linecap="round"/>
            @break

        @case('limit')
            {{-- Rel kereta mini dengan celah lingkaran kosong di x = 2 dan dua titik mendekat dari kiri dan kanan. --}}
            <path d="M52 108V76M92 108V66M148 108V60M188 108V74" stroke="{{ $F }}" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M120 110V52" stroke="#E66858" stroke-width="2" stroke-dasharray="4 3"/>
            <path d="M40 82Q78 66 111 54" fill="none" stroke="{{ $F }}" stroke-width="7.5" stroke-linecap="round"/>
            <path d="M40 82Q78 66 111 54" fill="none" stroke="#398B60" stroke-width="3.5" stroke-linecap="round"/>
            <path d="M129 50Q160 48 198 76" fill="none" stroke="{{ $F }}" stroke-width="7.5" stroke-linecap="round"/>
            <path d="M129 50Q160 48 198 76" fill="none" stroke="#3B8EC9" stroke-width="3.5" stroke-linecap="round"/>
            <circle cx="120" cy="51" r="8" fill="#FFFDF8" stroke="{{ $F }}" stroke-width="2.8"/>
            <circle class="ma-bob" cx="120" cy="84" r="5" fill="#E66858" stroke="{{ $F }}" stroke-width="2"/>
            <path class="ma-pulse" d="M84 53l12-4m-5-3 5 3-3 5M158 39l-14 3m5-4-5 4 6 3" fill="none" stroke="#E66858" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="44" y="20" width="42" height="22" rx="5" fill="#FFFDF8" class="o"/>
            <path d="M52 34h26M65 25v12" stroke="#FED13A" stroke-width="2.2" stroke-linecap="round"/>
            <circle cx="120" cy="51" r="2.2" fill="#FED13A"/>
            <path d="M110 112h20" stroke="#E66858" stroke-width="3" stroke-linecap="round"/>
            @break

        @case('tertanam')
            {{-- Papan utama sistem tertanam dengan tombol, lampu tanda hidup, antena kecil, dan kotak baterai di sampingnya. --}}
            <path d="M138 56V30" fill="none" stroke="{{ $F }}" stroke-width="3.5" stroke-linecap="round"/>
            <circle cx="138" cy="27" r="4" fill="#E66858" class="o"/>
            <path class="ma-pulse" d="M148 22a14 14 0 0 1 0 14M154 17a21 21 0 0 1 0 24" fill="none" stroke="#3B8EC9" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="44" y="54" width="106" height="58" rx="9" fill="#398B60" class="o"/>
            <rect x="52" y="62" width="90" height="42" rx="5" fill="#68AC7B"/>
            {{-- Kaki dan badan cip utama --}}
            <path d="M84 68v-4m9 4v-4m9 4v-4m9 4v-4M84 98v4m9-4v4m9-4v4m9-4v4M79 75h-4m4 9h-4m4 9h-4M116 75h4m-4 9h4m-4 9h4" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="79" y="68" width="37" height="30" rx="4" fill="#123F30" class="o"/>
            <circle cx="86" cy="75" r="2.2" fill="#E9F2DF"/>
            <path d="M88 86h5l3-6 4 10 3-4h5" fill="none" stroke="#FED13A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- Tombol tekan dan lampu indikator --}}
            <rect x="57" y="79" width="16" height="16" rx="4" fill="#FFFDF8" class="o"/>
            <circle class="ma-bob o" cx="65" cy="87" r="5" fill="#E66858"/>
            <circle class="ma-pulse o" cx="129" cy="74" r="4.5" fill="#FED13A"/>
            <circle cx="129" cy="89" r="4" fill="#3B8EC9" class="o"/>
            {{-- Kabel daya dan kotak baterai --}}
            <path d="M150 96h12" fill="none" stroke="#E66858" stroke-width="3.5" stroke-linecap="round"/>
            <path d="M150 103h12" fill="none" stroke="{{ $F }}" stroke-width="3.5" stroke-linecap="round"/>
            <rect x="171" y="55" width="16" height="7" rx="2.5" fill="#FFFDF8" class="o"/>
            <rect x="162" y="62" width="34" height="50" rx="6" fill="#FFFDF8" class="o"/>
            <rect x="167" y="96" width="24" height="10" rx="2" fill="#68AC7B"/>
            <rect x="167" y="83" width="24" height="10" rx="2" fill="#68AC7B"/>
            <rect x="167" y="70" width="24" height="10" rx="2" fill="#FED13A"/>
            @break

        @case('kalor')
            {{-- Gelas berisi air dengan es dan termometer di kiri; ruas jembatan bercelah dan panah kalor di kanan. --}}
            <path d="M38 112h62v-48H38Z" fill="#FFFDF8" class="o"/>
            <path d="M40 82q15-4 29 0t29 0v28H40Z" fill="#3B8EC9" opacity=".65"/>
            <rect x="46" y="72" width="18" height="16" rx="3" fill="#FFFDF8" class="o"/>
            <rect x="68" y="74" width="14" height="12" rx="3" fill="#FFFDF8" class="o"/>
            <rect x="82" y="34" width="10" height="62" rx="5" fill="#FFFDF8" class="o"/>
            <circle cx="87" cy="96" r="8" fill="#E66858" class="o"/>
            <path d="M87 56v36" stroke="#E66858" stroke-width="4" stroke-linecap="round"/>
            <path class="ma-pulse" d="M112 62q7-5 14 0t14 0m-5-5 5 5-5 5" fill="none" stroke="#E66858" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <path class="ma-pulse" d="M112 78q7-5 14 0t14 0m-5-5 5 5-5 5" fill="none" stroke="#FED13A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="116" y="96" width="38" height="14" rx="2" fill="#E9F2DF" class="o"/>
            <rect x="162" y="96" width="38" height="14" rx="2" fill="#68AC7B" class="o"/>
            <path d="M126 110v8m56-8v8" stroke="{{ $F }}" stroke-width="4" stroke-linecap="round"/>
            <path d="M158 84v10" stroke="#E66858" stroke-width="2" stroke-dasharray="3 2"/>
            @break

        @case('struktur')
            {{-- E11-01 Struktur dan Material: rangka segitiga penyangga tandon di atas balok bertumpu dua penyangga. --}}
            <path d="M46 112h148" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            {{-- Dua tumpuan segitiga balok --}}
            <path d="M58 112l10-14 10 14Z" fill="#E66858" class="o"/>
            <path d="M162 112l10-14 10 14Z" fill="#E66858" class="o"/>
            {{-- Balok utama --}}
            <rect x="48" y="88" width="144" height="10" rx="3" fill="#FED13A" class="o"/>
            {{-- Rangka segitiga baja di atas balok --}}
            <path d="M68 88L120 42L172 88Z" fill="none" stroke="{{ $F }}" stroke-width="7" stroke-linejoin="round"/>
            <path d="M68 88L120 42L172 88Z" fill="none" stroke="#398B60" stroke-width="3" stroke-linejoin="round"/>
            <path d="M120 42V88" stroke="{{ $F }}" stroke-width="3" stroke-dasharray="4 4"/>
            <circle cx="68" cy="88" r="4.5" fill="#FFFDF8" class="o1"/>
            <circle cx="172" cy="88" r="4.5" fill="#FFFDF8" class="o1"/>
            <circle cx="120" cy="42" r="5" fill="#FED13A" class="o1"/>
            {{-- Tandon air kecil di puncak rangka --}}
            <g class="ma-bob">
                <rect x="102" y="16" width="36" height="24" rx="5" fill="#3B8EC9" class="o"/>
                <path d="M104 28q8-4 16 0t16 0v10h-32Z" fill="#FFFDF8" fill-opacity=".35"/>
                <path d="M102 22h36" stroke="{{ $F }}" stroke-width="1.5"/>
            </g>
            {{-- Beban dan panah gaya di sisi kanan bawah --}}
            <path class="ma-pulse-down" d="M196 42v20m-5-5 5 5 5-5" fill="none" stroke="#E66858" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="184" y="66" width="24" height="22" rx="3" fill="#FFFDF8" class="o"/>
            <path d="M188 77h16" stroke="#E66858" stroke-width="2.6" stroke-linecap="round"/>
            @break

        @case('turunan')
            {{-- Kurva bukit dan lembah dengan garis singgung yang menempel di satu titik lereng serta kereta mini. --}}
            <path d="M40 108H200" stroke="{{ $F }}" stroke-width="2.6" stroke-linecap="round"/>
            <path d="M48 108V36" stroke="{{ $F }}" stroke-width="2.2" stroke-linecap="round" opacity=".45"/>
            <path d="M48 94C70 94 78 40 104 40C130 40 140 94 166 94C182 94 190 74 198 54" fill="none" stroke="{{ $F }}" stroke-width="7.2" stroke-linecap="round"/>
            <path d="M48 94C70 94 78 40 104 40C130 40 140 94 166 94C182 94 190 74 198 54" fill="none" stroke="#398B60" stroke-width="3.4" stroke-linecap="round"/>
            <path d="M90 36L172 96" stroke="#E66858" stroke-width="2.8" stroke-linecap="round" stroke-dasharray="6 4"/>
            <circle cx="104" cy="40" r="5" fill="#FED13A" stroke="{{ $F }}" stroke-width="2"/>
            <circle cx="166" cy="94" r="5" fill="#3B8EC9" stroke="{{ $F }}" stroke-width="2"/>
            <g class="ma-bob">
                <circle cx="131" cy="66" r="6.5" fill="#FFFDF8" stroke="{{ $F }}" stroke-width="2.4"/>
                <circle cx="131" cy="66" r="2.6" fill="#E66858"/>
            </g>
            <path d="M131 66l16-22h28" fill="none" stroke="{{ $F }}" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" opacity=".7"/>
            <rect x="150" y="22" width="44" height="20" rx="5" fill="#FFFDF8" class="o"/>
            <path d="M158 36l14-9h12" fill="none" stroke="#E66858" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="165" cy="31.5" r="2" fill="#FED13A"/>
            @break

        @case('mekanik')
            {{-- E11-02 Sistem Mekanik: motor memutar poros melalui sabuk dan roda gigi ke tromol pengangkat beban. --}}
            <path d="M36 112h168" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            {{-- Dudukan dan badan motor --}}
            <path d="M46 112v-10h34v10" fill="#123F30" class="o1"/>
            <rect x="44" y="66" width="38" height="36" rx="6" fill="#3B8EC9" class="o"/>
            <path d="M52 74h22M52 82h22M52 90h22" stroke="#FFFDF8" stroke-width="2.4" stroke-linecap="round" opacity=".7"/>
            {{-- Poros dan bantalan --}}
            <rect x="82" y="80" width="36" height="8" rx="2" fill="#FFFDF8" class="o"/>
            <rect x="94" y="75" width="12" height="18" rx="3" fill="#E66858" class="o"/>
            <path d="M92 93h16v19h-16Z" fill="#68AC7B" class="o"/>
            {{-- Sabuk tingkat 1 ke roda gigi besar tingkat 2 --}}
            <circle cx="118" cy="84" r="10" fill="#FED13A" class="o"/>
            <circle cx="118" cy="84" r="3.5" fill="#123F30"/>
            <path d="M118 74L146 58M118 94L146 92" stroke="{{ $F }}" stroke-width="3.2" stroke-linecap="round"/>
            <circle cx="146" cy="75" r="18" fill="#398B60" class="o"/>
            <g class="ma-pulse">
                <circle cx="146" cy="75" r="11" fill="#FFFDF8" class="o1"/>
                <path d="M146 64v22M135 75h22" stroke="{{ $F }}" stroke-width="2.2" stroke-linecap="round"/>
            </g>
            <circle cx="146" cy="75" r="4" fill="#123F30"/>
            {{-- Tiang kerekan, tromol, rem, dan beban tergantung --}}
            <path d="M164 112V30h32v14" fill="none" stroke="{{ $F }}" stroke-width="5" stroke-linejoin="round"/>
            <rect x="176" y="42" width="24" height="12" rx="4" fill="#FED13A" class="o"/>
            <rect x="169" y="40" width="6" height="16" rx="2" fill="#E66858" class="o"/>
            <g class="ma-bob">
                <path d="M192 54v22" stroke="{{ $F }}" stroke-width="2.4"/>
                <rect x="180" y="76" width="24" height="20" rx="4" fill="#E66858" class="o"/>
                <path d="M185 86h14" stroke="#FFFDF8" stroke-width="2.4" stroke-linecap="round"/>
            </g>
            @break

        @case('termo')
            {{-- Tabung uji udara berpiston dengan alat ukur dan pemanas di kiri; mesin kalor dengan aliran energi di kanan. --}}
            <rect x="34" y="42" width="54" height="62" rx="4" fill="#FFFDF8" class="o"/>
            <rect x="37" y="68" width="48" height="33" fill="#3B8EC9" opacity=".32"/>
            <rect x="34" y="56" width="54" height="10" rx="2" fill="#68AC7B" class="o"/>
            <rect x="57" y="30" width="8" height="26" rx="2" fill="#E9F2DF" class="o"/>
            <circle cx="49" cy="84" r="3" fill="#3B8EC9"/>
            <circle cx="65" cy="78" r="3" fill="#E66858"/>
            <circle cx="73" cy="91" r="3" fill="#3B8EC9"/>
            <circle cx="56" cy="94" r="2.5" fill="#FED13A"/>
            <path d="M88 84h14V58" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="102" cy="48" r="12" fill="#FFFDF8" class="o"/>
            <path d="M102 48l6-5" stroke="#E66858" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="38" y="108" width="46" height="8" rx="3" fill="#E66858" class="o"/>
            <path class="ma-pulse" d="M49 107q2-5 4 0m8 0q2-5 4 0m8 0q2-5 4 0" fill="none" stroke="#FED13A" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="134" y="36" width="60" height="14" rx="4" fill="#E66858" class="o"/>
            <rect x="134" y="96" width="60" height="14" rx="4" fill="#3B8EC9" class="o"/>
            <circle cx="164" cy="73" r="16" fill="#E9F2DF" class="o"/>
            <circle cx="164" cy="73" r="6" fill="#FED13A" class="o"/>
            <path class="ma-pulse" d="M164 50v6m0 34v6" stroke="#E66858" stroke-width="3" stroke-linecap="round"/>
            <path class="ma-pulse" d="M180 73h20m-5-5 5 5-5 5" fill="none" stroke="#398B60" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('iotlanjut')
            {{-- Perantara pesan di tengah dengan perisai keamanan, menghubungkan tiga simpul alat lewat jalur teratur. --}}
            <path d="M120 74L68 48M120 74L172 48M120 82L68 106M120 82L172 106" fill="none" stroke="{{ $F }}" stroke-width="3.5" stroke-linecap="round"/>
            <path class="ma-pulse" d="M120 74L68 48M120 82L172 106" fill="none" stroke="#3B8EC9" stroke-width="2" stroke-dasharray="5 5" stroke-linecap="round"/>
            <path class="ma-pulse" d="M120 74L172 48M120 82L68 106" fill="none" stroke="#398B60" stroke-width="2" stroke-dasharray="5 5" stroke-linecap="round"/>
            {{-- Simpul alat dan pelanggan --}}
            <rect x="46" y="34" width="34" height="26" rx="6" fill="#68AC7B" class="o"/>
            <circle cx="63" cy="47" r="5" fill="#FFFDF8" class="o"/>
            <rect x="160" y="34" width="34" height="26" rx="6" fill="#3B8EC9" class="o"/>
            <path d="M169 47h16M169 41h10M169 53h12" fill="none" stroke="#FFFDF8" stroke-width="2.2" stroke-linecap="round"/>
            <rect x="46" y="92" width="34" height="26" rx="6" fill="#FED13A" class="o"/>
            <path d="M55 107h5l3-6 4 9 3-3h5" fill="none" stroke="{{ $F }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="160" y="92" width="34" height="26" rx="6" fill="#FFFDF8" class="o"/>
            <circle class="ma-bob o" cx="177" cy="105" r="6" fill="#E66858"/>
            {{-- Menara perantara pesan di tengah --}}
            <rect x="96" y="48" width="48" height="60" rx="9" fill="#FFFDF8" class="o"/>
            <rect x="103" y="55" width="34" height="10" rx="3" fill="#E9F2DF" class="o"/>
            <circle cx="110" cy="60" r="2.2" fill="#398B60"/>
            <circle cx="118" cy="60" r="2.2" fill="#FED13A"/>
            <rect x="103" y="69" width="34" height="32" rx="5" fill="#123F30"/>
            {{-- Ikon perisai dan gembok keamanan --}}
            <path d="M120 73l11 4v8c0 6-5 10-11 12-6-2-11-6-11-12v-8Z" fill="#398B60" stroke="#FFFDF8" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M117 85v-3a3 3 0 0 1 6 0v3" fill="none" stroke="#FED13A" stroke-width="2" stroke-linecap="round"/>
            <rect x="115.5" y="84.5" width="9" height="7" rx="1.8" fill="#FED13A"/>
            @break

        @case('listrik')
            {{-- Dua bola bermuatan pada benang saling menolak; di kanannya keping sejajar kapasitor dengan penyekat. --}}
            <path d="M36 30h72" fill="none" stroke="{{ $F }}" stroke-width="4" stroke-linecap="round"/>
            <path d="M56 30 44 68M88 30 100 68" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <circle class="ma-bob o" cx="44" cy="76" r="11" fill="#E66858"/>
            <path d="M39 76h10M44 71v10" fill="none" stroke="#FFFDF8" stroke-width="2.5" stroke-linecap="round"/>
            <circle class="ma-bob o" cx="100" cy="76" r="11" fill="#3B8EC9"/>
            <path d="M95 76h10M100 71v10" fill="none" stroke="#FFFDF8" stroke-width="2.5" stroke-linecap="round"/>
            <path class="ma-pulse" d="M60 76h24m-4-4 4 4-4 4M64 72l-4 4 4 4" fill="none" stroke="#398B60" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M34 106h80" fill="none" stroke="#398B60" stroke-width="3" stroke-linecap="round"/>
            <rect x="134" y="42" width="12" height="58" rx="3" fill="#E66858" class="o"/>
            <rect x="148" y="48" width="22" height="46" rx="2" fill="#FED13A" opacity=".75" class="o"/>
            <rect x="172" y="42" width="12" height="58" rx="3" fill="#3B8EC9" class="o"/>
            <path class="ma-pulse" d="M150 61h18m-4-3 4 3-4 3M150 81h18m-4-3 4 3-4 3" fill="none" stroke="{{ $F }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M140 100v12h40v-12" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linejoin="round"/>
            <rect x="151" y="106" width="18" height="12" rx="2" fill="#FFFDF8" class="o"/>
            <path d="M156 109v6M164 111v2" fill="none" stroke="{{ $F }}" stroke-width="2" stroke-linecap="round"/>
            @break

        @case('otomasi')
            {{-- E11-04 Sistem Otomasi Dasar: tandon berpelampung, konveyor pengisi mini, dan tombol pengaman. --}}
            <path d="M40 114h160" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            {{-- Konveyor pengisi botol di kiri --}}
            <rect x="46" y="92" width="68" height="12" rx="6" fill="#68AC7B" class="o"/>
            <circle cx="54" cy="98" r="3" fill="#FFFDF8"/>
            <circle cx="80" cy="98" r="3" fill="#FFFDF8"/>
            <circle cx="106" cy="98" r="3" fill="#FFFDF8"/>
            <rect x="52" y="104" width="6" height="10" rx="2" fill="{{ $F }}"/>
            <rect x="102" y="104" width="6" height="10" rx="2" fill="{{ $F }}"/>
            {{-- Botol & katup di atas konveyor --}}
            <rect x="72" y="64" width="16" height="28" rx="4" fill="#3B8EC9" class="o"/>
            <rect x="75" y="57" width="10" height="7" rx="2" fill="#FFFDF8" class="o"/>
            <path d="M76 42h8v10h-8Z" fill="#FED13A" class="o"/>
            <path d="M80 28v14" stroke="{{ $F }}" stroke-width="3.5" stroke-linecap="round"/>
            <circle class="ma-pulse-down" cx="80" cy="54" r="2.2" fill="#3B8EC9"/>
            {{-- Panel tombol mulai & berhenti di tengah --}}
            <rect x="122" y="64" width="24" height="44" rx="4" fill="#FFFDF8" class="o"/>
            <circle cx="134" cy="78" r="6" fill="#398B60" class="o"/>
            <circle cx="134" cy="95" r="6" fill="#E66858" class="o"/>
            {{-- Tandon air dua pelampung di kanan --}}
            <rect x="156" y="42" width="40" height="60" rx="5" fill="#FFFDF8" class="o"/>
            <rect x="158" y="66" width="36" height="34" rx="3" fill="#3B8EC9" fill-opacity=".82"/>
            <path d="M158 66q9-4 18 0t18 0" fill="none" stroke="#FFFDF8" stroke-width="1.8"/>
            <g class="ma-bob">
                <line x1="176" y1="42" x2="176" y2="54" stroke="{{ $F }}" stroke-width="1.6"/>
                <circle cx="176" cy="55" r="4.5" fill="#FED13A" class="o1"/>
            </g>
            <circle cx="187" cy="84" r="4.5" fill="#E66858" class="o1"/>
            <rect x="160" y="102" width="6" height="12" rx="1.5" fill="{{ $F }}"/>
            <rect x="186" y="102" width="6" height="12" rx="1.5" fill="{{ $F }}"/>
            @break

        @case('robotika')
            {{-- Lengan robot dua sendi menjangkau titik di busur ruang kerja; di depan ada robot beroda dan gelombang sensor jarak. --}}
            <path d="M24 102 A56 56 0 0 1 114 48" fill="none" stroke="#68AC7B" stroke-width="2" stroke-dasharray="4 4"/>
            <rect x="28" y="96" width="44" height="14" rx="4" fill="#398B60" class="o"/>
            <path d="M50 96 L78 56 L112 68" fill="none" stroke="{{ $F }}" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M50 96 L78 56 L112 68" fill="none" stroke="#FED13A" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="50" cy="96" r="7" fill="#E66858" class="o"/>
            <circle cx="78" cy="56" r="6" fill="#3B8EC9" class="o"/>
            <path class="ma-bob" d="M112 68 L124 62 M112 68 L124 76" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <rect x="132" y="84" width="38" height="20" rx="5" fill="#3B8EC9" class="o"/>
            <circle cx="141" cy="106" r="7" fill="#FFFDF8" class="o"/>
            <circle cx="161" cy="106" r="7" fill="#FFFDF8" class="o"/>
            <circle cx="170" cy="91" r="4" fill="#FED13A" class="o"/>
            <path class="ma-pulse" d="M177 84 Q183 91 177 98 M183 79 Q192 91 183 103" fill="none" stroke="#E66858" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="188" y="66" width="10" height="44" rx="3" fill="#68AC7B" class="o"/>
            @break

        @case('turbinangin')
            {{-- Aliran angin dan anemometer di kiri menuju turbin tiga bilah di pesisir kanan. --}}
            <path d="M18 116h180" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <path d="M18 116h64q18-10 38-10t78 10Z" fill="#E9F2DF" class="o"/>
            <path d="M22 62h38m-7-5 7 5-7 5" class="ma-pulse" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M28 76h46m-7-5 7 5-7 5" class="ma-pulse" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M20 90h32m-7-5 7 5-7 5" class="ma-pulse" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M74 114V76" stroke="{{ $F }}" stroke-width="3.5" stroke-linecap="round"/>
            <path d="M62 76h24" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="62" cy="76" r="4.5" fill="#FED13A" class="o"/>
            <circle cx="86" cy="76" r="4.5" fill="#E66858" class="o"/>
            <circle cx="74" cy="76" r="3" fill="{{ $F }}"/>
            <path d="M142 114l6-54h10l6 54Z" fill="#FFFDF8" class="o"/>
            <rect x="143" y="52" width="22" height="12" rx="4" fill="#68AC7B" class="o"/>
            <g class="ma-bob">
                <path d="M148 58 148 24" stroke="{{ $F }}" stroke-width="5" stroke-linecap="round"/>
                <path d="M148 58 178 76" stroke="{{ $F }}" stroke-width="5" stroke-linecap="round"/>
                <path d="M148 58 118 76" stroke="{{ $F }}" stroke-width="5" stroke-linecap="round"/>
                <circle cx="148" cy="58" r="6" fill="#FED13A" class="o"/>
            </g>
            <circle cx="48" cy="36" r="9" fill="#FED13A" class="o"/>
            @break

        @case('airhidro')
            {{-- Bendung dan bak penenang di kiri mengalir lewat pipa pesat miring ke turbin dan rumah generator di kanan. --}}
            <path d="M18 116V70h42l12-8h16v54Z" fill="#E9F2DF" class="o"/>
            <path d="M18 76q14-4 28 0t20 0v14H18Z" fill="#3B8EC9"/>
            <rect x="64" y="54" width="24" height="22" rx="4" fill="#FFFDF8" class="o"/>
            <path d="M67 64h18v10H67Z" fill="#3B8EC9"/>
            <path d="M88 66 146 102" fill="none" stroke="{{ $F }}" stroke-width="10" stroke-linecap="round"/>
            <path d="M88 66 146 102" fill="none" stroke="#3B8EC9" stroke-width="5" stroke-linecap="round"/>
            <path class="ma-pulse" d="M104 76 126 90m-6-1 6 1-2-6" fill="none" stroke="#FFFDF8" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="142" y="80" width="46" height="36" rx="5" fill="#FFFDF8" class="o"/>
            <circle cx="158" cy="100" r="10" fill="#68AC7B" class="o"/>
            <path class="ma-bob" d="M158 90v20m-10-10h20" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <rect x="171" y="92" width="12" height="14" rx="2" fill="#FED13A" class="o"/>
            <path d="M183 92V76l12-4" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M124 116h74" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <path d="M138 112q14-4 28 0t28 0" fill="none" stroke="#3B8EC9" stroke-width="3"/>
            <circle cx="52" cy="40" r="9" fill="#FED13A" class="o"/>
            @break

        @case('manajenergi')
            {{-- Panel surya, baterai, dan beban rumah/gedung terhubung ke bus daya pusat dengan indikator aliran. --}}
            <path d="M24 116h156" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <path d="M40 58h36l-8 24H32Z" fill="#3B8EC9" class="o"/>
            <path d="M52 58 44 82m18-24-8 24M36 70h36" stroke="#FFFDF8" stroke-width="1.6"/>
            <path d="M50 82v14" stroke="{{ $F }}" stroke-width="3"/>
            <path d="M50 96h120" stroke="{{ $F }}" stroke-width="5" stroke-linecap="round"/>
            <path class="ma-pulse" d="M62 96h22m-5-4 5 4-5 4" fill="none" stroke="#FED13A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="92" y="42" width="38" height="36" rx="5" fill="#FFFDF8" class="o"/>
            <rect x="104" y="36" width="14" height="6" rx="2" fill="{{ $F }}"/>
            <rect x="97" y="58" width="28" height="15" rx="2" fill="#68AC7B"/>
            <rect class="ma-bob" x="104" y="48" width="14" height="7" rx="2" fill="#FED13A"/>
            <path d="M111 78v18" stroke="{{ $F }}" stroke-width="3"/>
            <rect x="142" y="56" width="36" height="28" rx="4" fill="#FFFDF8" class="o"/>
            <path d="M138 58 160 40l22 18Z" fill="#E66858" class="o"/>
            <rect x="150" y="64" width="10" height="12" rx="1.5" fill="#FED13A" class="o"/>
            <rect x="164" y="64" width="8" height="20" rx="1.5" fill="#3B8EC9" class="o"/>
            <path d="M160 84v12" stroke="{{ $F }}" stroke-width="3"/>
            <circle cx="96" cy="96" r="5" fill="#FED13A" class="o"/>
            <circle cx="111" cy="96" r="5" fill="#68AC7B" class="o"/>
            <circle cx="160" cy="96" r="5" fill="#3B8EC9" class="o"/>
            <circle cx="38" cy="36" r="8" fill="#FED13A" class="o"/>
            @break

        @case('robotlanjut')
            {{-- E12-03 Robotika Lanjutan: lengan planar 2-DOF menuju target koordinat dan jalur grid mengitari balok penghalang. --}}
            {{-- Lantai grid tipis di kanan untuk jalur berhalangan --}}
            <rect x="132" y="64" width="66" height="46" rx="6" fill="#E8F4ED" class="o1"/>
            <path d="M132 79h66M132 94h66M154 64v46M176 64v46" stroke="{{ $F }}" stroke-width="0.9" opacity="0.45"/>
            {{-- Balok penghalang rak pada grid --}}
            <rect x="157" y="81" width="16" height="11" rx="2.5" fill="#E66858" class="o1"/>
            {{-- Jalur putus-putus aman mengitari penghalang --}}
            <path d="M143 102 L143 72 L187 72 L187 102" fill="none" stroke="#398B60" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="4 3"/>
            <circle cx="143" cy="102" r="3.2" fill="#3B8EC9" class="o1"/>
            <circle cx="187" cy="102" r="3.2" fill="#FED13A" class="o1"/>
            {{-- Sumbu koordinat lengan 2-DOF di kiri --}}
            <path d="M40 108H120M48 112V40" fill="none" stroke="{{ $F }}" stroke-width="1.6" stroke-linecap="round"/>
            <polygon points="122,108 115,104 115,112" fill="{{ $F }}"/>
            <polygon points="48,37 44,44 52,44" fill="{{ $F }}"/>
            {{-- Busur target dan panah posisi --}}
            <path d="M48 108 L104 68" stroke="#3B8EC9" stroke-width="1.5" stroke-dasharray="3 3" opacity="0.8"/>
            {{-- Bayangan konfigurasi siku bawah (putus-putus) --}}
            <path d="M48 108 L92 100 L104 68" fill="none" stroke="#68AC7B" stroke-width="2.2" stroke-dasharray="4 3" stroke-linecap="round"/>
            {{-- Lengan utama siku atas (bergerak halus) --}}
            <g class="ma-bob">
                <line x1="48" y1="108" x2="64" y2="62" stroke="{{ $F }}" stroke-width="6.5" stroke-linecap="round"/>
                <line x1="48" y1="108" x2="64" y2="62" stroke="#3B8EC9" stroke-width="3.6" stroke-linecap="round"/>
                <line x1="64" y1="62" x2="104" y2="68" stroke="{{ $F }}" stroke-width="6" stroke-linecap="round"/>
                <line x1="64" y1="62" x2="104" y2="68" stroke="#FED13A" stroke-width="3.2" stroke-linecap="round"/>
                <circle cx="64" cy="62" r="5" fill="#FFFDF8" class="o"/>
                <circle cx="64" cy="62" r="2" fill="{{ $F }}"/>
            </g>
            {{-- Pangkal bahu tetap --}}
            <rect x="38" y="106" width="20" height="8" rx="3" fill="#68AC7B" class="o"/>
            <circle cx="48" cy="108" r="5.5" fill="#FFFDF8" class="o"/>
            <circle cx="48" cy="108" r="2.1" fill="{{ $F }}"/>
            {{-- Titik target x, y berdenyut --}}
            <circle class="ma-pulse" cx="104" cy="68" r="4.8" fill="#E66858" stroke="{{ $F }}" stroke-width="1.5"/>
            <circle cx="104" cy="68" r="1.6" fill="#FFFDF8"/>
            @break

        @case('kontrolpid')
            {{-- E12-04 Sistem Kontrol dan Otomasi: tiga balok P-I-D dengan panah umpan balik dan kurva respons menuju garis target. --}}
            {{-- Kurva respons di atas menuju garis target putus-putus --}}
            <path d="M44 42h152" fill="none" stroke="{{ $F }}" stroke-width="1.6" stroke-dasharray="4 3"/>
            <path d="M44 64 C66 64 78 24 98 28 C116 32 124 49 144 44 C162 39 174 42 196 42" fill="none" stroke="#E66858" stroke-width="3" stroke-linecap="round"/>
            <circle class="ma-pulse" cx="98" cy="28" r="3.5" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.4"/>
            <circle cx="192" cy="42" r="3.2" fill="#398B60" class="o1"/>
            {{-- Garis penghubung & lingkar umpan balik bawah --}}
            <path d="M36 86h18m26 0h12m26 0h12m26 0h16" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M172 86v26H54V94" fill="none" stroke="{{ $F }}" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            <polygon points="54,90 50,97 58,97" fill="{{ $F }}"/>
            <polygon points="178,86 171,82 171,90" fill="{{ $F }}"/>
            {{-- Balok penjumlah/pembanding di kiri --}}
            <circle cx="48" cy="86" r="8" fill="#FFFDF8" class="o"/>
            <path d="M45 86h6M48 83v6" stroke="{{ $F }}" stroke-width="1.6" stroke-linecap="round"/>
            {{-- Tiga balok P - I - D --}}
            <g class="ma-bob">
                <rect x="54" y="72" width="26" height="28" rx="5" fill="#3B8EC9" class="o"/>
                <text x="67" y="91" text-anchor="middle" font-size="14" font-weight="800" fill="#FFFDF8" font-family="sans-serif">P</text>
            </g>
            <g class="ma-bob">
                <rect x="92" y="72" width="26" height="28" rx="5" fill="#68AC7B" class="o"/>
                <text x="105" y="91" text-anchor="middle" font-size="14" font-weight="800" fill="#FFFDF8" font-family="sans-serif">I</text>
            </g>
            <g class="ma-bob">
                <rect x="130" y="72" width="26" height="28" rx="5" fill="#FED13A" class="o"/>
                <text x="143" y="91" text-anchor="middle" font-size="14" font-weight="800" fill="{{ $F }}" font-family="sans-serif">D</text>
            </g>
            {{-- Simpul penjumlah sinyal kendali di kanan --}}
            <circle cx="172" cy="86" r="7" fill="#FFFDF8" class="o"/>
            <circle cx="172" cy="86" r="2.2" fill="{{ $F }}"/>
            {{-- Label kecil pada jalur umpan balik --}}
            <rect x="90" y="106" width="38" height="11" rx="4" fill="#FFFDF8" class="o1"/>
            <path d="M97 111.5h24" stroke="#3B8EC9" stroke-width="2" stroke-linecap="round"/>
            <circle cx="109" cy="111.5" r="2" fill="{{ $F }}"/>
            @break

        @case('smartfarm')
            {{-- E12-05 Smart Farming: petak tanah berbaris tanaman hijau, sensor kelembapan nirkabel, dan pipa tetes biru. --}}
            <path d="M36 114h168" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            {{-- Bedeng tanah cokelat hangat dengan baris tanaman --}}
            <rect x="44" y="88" width="116" height="24" rx="6" fill="#C98A55" class="o"/>
            <path d="M50 96h104" stroke="#8C5932" stroke-width="1.6" stroke-dasharray="6 5"/>
            {{-- Tiga rumpun tanaman hijau di atas bedeng --}}
            <g fill="#398B60" class="o1">
                <path d="M64 88c-6-10-4-20 4-22 3 8 2 15-4 22Z"/>
                <path d="M66 88c6-10 10-16 14-14-1 8-6 13-14 14Z"/>
                <path d="M100 88c-6-11-4-21 4-23 3 9 2 16-4 23Z"/>
                <path d="M102 88c6-10 10-16 14-14-1 8-6 13-14 14Z"/>
                <path d="M136 88c-6-10-4-20 4-22 3 8 2 15-4 22Z"/>
                <path d="M138 88c6-10 10-16 14-14-1 8-6 13-14 14Z"/>
            </g>
            {{-- Pipa tetes biru di permukaan bedeng dan tetesan air --}}
            <path d="M170 76v12H48" fill="none" stroke="{{ $F }}" stroke-width="6" stroke-linejoin="round" stroke-linecap="round"/>
            <path d="M170 76v12H48" fill="none" stroke="#3B8EC9" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>
            <circle class="ma-bob" cx="65" cy="96" r="2.2" fill="#3B8EC9"/>
            <circle class="ma-bob" cx="101" cy="96" r="2.2" fill="#3B8EC9"/>
            <circle class="ma-bob" cx="137" cy="96" r="2.2" fill="#3B8EC9"/>
            {{-- Tandon air kecil di kanan --}}
            <rect x="166" y="42" width="32" height="44" rx="5" fill="#FFFDF8" class="o"/>
            <rect x="168" y="58" width="28" height="26" rx="3" fill="#3B8EC9" fill-opacity=".85"/>
            <path d="M168 58q7-4 14 0t14 0" fill="none" stroke="#FFFDF8" stroke-width="1.6"/>
            <rect x="170" y="86" width="6" height="26" rx="1.5" fill="{{ $F }}"/>
            <rect x="188" y="86" width="6" height="26" rx="1.5" fill="{{ $F }}"/>
            {{-- Sensor kelembapan nirkabel dengan pancaran sinyal --}}
            <rect x="81" y="50" width="8" height="44" rx="2" fill="{{ $F }}"/>
            <rect x="75" y="42" width="20" height="14" rx="4" fill="#FED13A" class="o"/>
            <circle cx="85" cy="49" r="2.5" fill="#E66858"/>
            <path class="ma-pulse" d="M98 44c5-5 11-5 16 0M101 49c3-3 7-3 10 0" fill="none" stroke="#398B60" stroke-width="2.2" stroke-linecap="round"/>
            @break

        @case('smarthome')
            {{-- E12-06 Smart Home: siluet rumah sederhana dengan sensor cahaya/gerak, perisai privasi, dan indikator hemat kWh. --}}
            <path d="M36 114h168" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            {{-- Siluet rumah kecil beratap miring --}}
            <path d="M44 66L98 34l54 32v48H44Z" fill="#FFFDF8" class="o"/>
            <path d="M36 69L98 32l62 37" fill="none" stroke="{{ $F }}" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M38 69L98 33l60 36" fill="none" stroke="#E66858" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- Pintu dan jendela bercahaya lampu otomatis --}}
            <rect x="60" y="84" width="22" height="30" rx="3" fill="#398B60" class="o"/>
            <circle cx="77" cy="99" r="2" fill="#FED13A"/>
            <rect x="96" y="76" width="38" height="24" rx="4" fill="#FED13A" fill-opacity=".85" class="o"/>
            <path d="M115 76v24M96 88h38" stroke="{{ $F }}" stroke-width="1.6"/>
            {{-- Ikon lampu teras dan sensor gerak --}}
            <circle class="ma-bob" cx="52" cy="78" r="5" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.6"/>
            <path class="ma-pulse" d="M43 72c3-4 7-6 11-6M136 52c6-4 12-2 15 4" fill="none" stroke="#3B8EC9" stroke-width="2.2" stroke-linecap="round"/>
            {{-- Gerbang lokal dan perisai privasi di sisi tengah kanan --}}
            <rect x="130" y="54" width="16" height="12" rx="3" fill="#3B8EC9" class="o"/>
            <path d="M158 56c0 11 10 17 12 18 2-1 12-7 12-18v-8l-12-4-12 4Z" fill="#398B60" class="o"/>
            <path d="M165 60l4 4 7-8" fill="none" stroke="#FFFDF8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- Meteran kWh hemat di kanan --}}
            <rect x="166" y="78" width="34" height="36" rx="5" fill="#FFFDF8" class="o"/>
            <rect x="171" y="83" width="24" height="11" rx="2" fill="#E9F2DF" stroke="{{ $F }}" stroke-width="1.3"/>
            <rect x="173" y="99" width="7" height="10" rx="1.5" fill="#E66858"/>
            <rect x="184" y="103" width="7" height="6" rx="1.5" fill="#398B60"/>
            <circle class="ma-bob" cx="183" cy="88.5" r="2" fill="#3B8EC9"/>
            @break

        @case('lestari')
            {{-- E12-07 Sustainable Engineering: cincin daur hidup empat tahap, daun lestari, dan timbangan biaya vs karbon. --}}
            <path d="M36 114h168" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            {{-- Cincin daur hidup empat tahap di kiri --}}
            <circle cx="96" cy="70" r="32" fill="#FFFDF8" class="o"/>
            <path d="M96 42a28 28 0 0 1 26 18" fill="none" stroke="#398B60" stroke-width="6" stroke-linecap="round"/>
            <path d="M122 76a28 28 0 0 1-22 21" fill="none" stroke="#3B8EC9" stroke-width="6" stroke-linecap="round"/>
            <path d="M88 97a28 28 0 0 1-20-23" fill="none" stroke="#FED13A" stroke-width="6" stroke-linecap="round"/>
            <path d="M70 59a28 28 0 0 1 22-17" fill="none" stroke="#E66858" stroke-width="6" stroke-linecap="round"/>
            {{-- Daun hijau di tengah cincin daur hidup --}}
            <g class="ma-bob">
                <path d="M96 86c-12-8-14-24 2-32 10 10 10 24-2 32Z" fill="#398B60" stroke="{{ $F }}" stroke-width="2" stroke-linejoin="round"/>
                <path d="M96 84c0-9 1-17 2-24" fill="none" stroke="#FFFDF8" stroke-width="1.8" stroke-linecap="round"/>
            </g>
            {{-- Empat titik tahap pada cincin --}}
            <circle cx="96" cy="40" r="4.5" fill="#E66858" stroke="{{ $F }}" stroke-width="1.6"/>
            <circle cx="126" cy="70" r="4.5" fill="#398B60" stroke="{{ $F }}" stroke-width="1.6"/>
            <circle cx="96" cy="100" r="4.5" fill="#3B8EC9" stroke="{{ $F }}" stroke-width="1.6"/>
            <circle cx="66" cy="70" r="4.5" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.6"/>
            {{-- Timbangan kecil di kanan: menyeimbangkan biaya dan jejak karbon --}}
            <rect x="167" y="102" width="22" height="10" rx="3" fill="{{ $F }}"/>
            <rect x="175" y="54" width="6" height="50" rx="2" fill="{{ $F }}"/>
            <circle cx="178" cy="52" r="5" fill="#FED13A" class="o"/>
            <path d="M150 62l56-6" stroke="{{ $F }}" stroke-width="4" stroke-linecap="round"/>
            {{-- Piringan kiri (biaya) --}}
            <path d="M150 62l-8 20h16Z" fill="none" stroke="{{ $F }}" stroke-width="1.8"/>
            <rect x="139" y="82" width="22" height="8" rx="4" fill="#FED13A" stroke="{{ $F }}" stroke-width="2"/>
            {{-- Piringan kanan (karbon) --}}
            <path d="M206 56l-8 20h16Z" fill="none" stroke="{{ $F }}" stroke-width="1.8"/>
            <rect x="195" y="76" width="22" height="8" rx="4" fill="#398B60" stroke="{{ $F }}" stroke-width="2"/>
            {{-- Aksen pulsa keseimbangan --}}
            <path class="ma-pulse" d="M168 38c6-5 14-5 20 0M172 44c3-2.5 9-2.5 12 0" fill="none" stroke="#398B60" stroke-width="2.2" stroke-linecap="round"/>
            @break

        @case('integral')
            {{-- Kurva laju di atas pias Riemann, garis batas, dan tangga akumulasi volume. --}}
            <rect x="44" y="28" width="136" height="84" rx="8" fill="#FFFDF8" class="o"/>
            <rect x="66" y="84" width="16" height="22" fill="#3B8EC9" opacity=".82"/>
            <rect x="82" y="70" width="16" height="36" fill="#68AC7B" opacity=".85"/>
            <rect x="98" y="54" width="16" height="52" fill="#3B8EC9" opacity=".82"/>
            <rect x="114" y="42" width="16" height="64" fill="#68AC7B" opacity=".85"/>
            <rect x="130" y="64" width="16" height="42" fill="#FED13A" opacity=".85"/>
            <path d="M56 106H168M56 106V38" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round"/>
            <path class="ma-pulse" d="M64 96C80 78 96 52 118 42C136 36 146 66 158 76" fill="none" stroke="#E66858" stroke-width="3.6" stroke-linecap="round"/>
            <path d="M66 106v5M146 106v5" fill="none" stroke="{{ $F }}" stroke-width="2.2"/>
            <circle cx="118" cy="42" r="4" fill="#FED13A" stroke="{{ $F }}" stroke-width="2"/>
            <path class="ma-bob o" d="M168 92c0-9 18-9 18 0v18h-18Z" fill="#3B8EC9"/>
            <path d="M166 86h22" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="177" cy="44" r="10" fill="#FFFDF8" class="o"/>
            <path d="M175 49c2-4 2-6 4-10" fill="none" stroke="#398B60" stroke-width="2.4" stroke-linecap="round"/>
            @break

        @case('optimasi')
            {{-- Kurva puncak keuntungan dengan titik optimum kuning serta poligon daerah layak berarsir. --}}
            <rect x="34" y="28" width="98" height="84" rx="8" fill="#FFFDF8" class="o"/>
            <path d="M44 102H122M44 102V38" fill="none" stroke="{{ $F }}" stroke-width="2.2" stroke-linecap="round"/>
            <path d="M48 96Q83 22 118 96" fill="none" stroke="#E66858" stroke-width="3.4" stroke-linecap="round"/>
            <path d="M62 56H104" fill="none" stroke="#398B60" stroke-width="2.4" stroke-dasharray="4 3" stroke-linecap="round"/>
            <circle class="ma-pulse" cx="83" cy="59" r="5.5" fill="#FED13A" stroke="{{ $F }}" stroke-width="2"/>
            <rect x="138" y="34" width="60" height="78" rx="8" fill="#FFFDF8" class="o"/>
            <polygon points="148,100 148,60 172,48 188,74 188,100" fill="#68AC7B" opacity=".68"/>
            <path d="M148 100V44M148 100H192" fill="none" stroke="{{ $F }}" stroke-width="2" stroke-linecap="round"/>
            <path d="M144 62L184 42M164 38L192 80" fill="none" stroke="#3B8EC9" stroke-width="2.2" stroke-linecap="round"/>
            <circle cx="148" cy="60" r="3" fill="#FFFDF8" stroke="{{ $F }}" stroke-width="1.8"/>
            <circle class="ma-bob" cx="172" cy="48" r="4.5" fill="#FED13A" stroke="{{ $F }}" stroke-width="2"/>
            <circle cx="188" cy="74" r="3" fill="#FFFDF8" stroke="{{ $F }}" stroke-width="1.8"/>
            @break

        @case('binomial')
            {{-- Papan peluang berbatang binomial di kiri dan kurva lonceng normal dengan pita sebaran di kanan. --}}
            <path d="M36 110H204" stroke="{{ $F }}" stroke-width="2.6" stroke-linecap="round"/>
            <rect x="44" y="92" width="12" height="18" rx="3" fill="#68AC7B" class="o"/>
            <rect x="60" y="72" width="12" height="38" rx="3" fill="#398B60" class="o"/>
            <rect x="76" y="48" width="12" height="62" rx="3" fill="#FED13A" class="o"/>
            <rect x="92" y="72" width="12" height="38" rx="3" fill="#398B60" class="o"/>
            <rect x="108" y="92" width="12" height="18" rx="3" fill="#68AC7B" class="o"/>
            <g class="ma-bob">
                <circle cx="82" cy="36" r="6" fill="#E66858" stroke="{{ $F }}" stroke-width="2.2"/>
            </g>
            <path d="M128 109C140 109 146 92 152 68C156 50 160 36 168 36C176 36 180 50 184 68C190 92 196 109 202 109Z" fill="#DCECF8" stroke="none"/>
            <path d="M148 109C152 90 156 46 168 46C180 46 184 90 188 109Z" fill="#3B8EC9" opacity=".32"/>
            <path d="M128 109C140 109 146 92 152 68C156 50 160 36 168 36C176 36 180 50 184 68C190 92 196 109 202 109" fill="none" stroke="{{ $F }}" stroke-width="3.2" stroke-linecap="round"/>
            <line x1="168" y1="36" x2="168" y2="110" stroke="#E66858" stroke-width="2.2" stroke-dasharray="4 3"/>
            <path class="ma-pulse" d="M150 96h36" fill="none" stroke="#398B60" stroke-width="2.6" stroke-linecap="round"/>
            <circle cx="168" cy="36" r="4.2" fill="#FED13A" stroke="{{ $F }}" stroke-width="2"/>
            @break

        @case('pemodelan')
            {{-- Papan titik pengamatan, kurva model biru halus, dan tiga batang vertikal residual koral. --}}
            <rect x="38" y="26" width="154" height="86" rx="9" fill="#FFFDF8" class="o"/>
            <path d="M52 100H180M52 100V38" fill="none" stroke="{{ $F }}" stroke-width="2.2" stroke-linecap="round"/>
            <path d="M54 94H178M54 74H178M54 54H178" fill="none" stroke="#E9F2DF" stroke-width="1.4"/>
            <path d="M56 96C84 90 112 72 174 40" fill="none" stroke="#3B8EC9" stroke-width="3.2" stroke-linecap="round"/>
            <line x1="78" y1="88" x2="78" y2="75" stroke="#E66858" stroke-width="2.6" stroke-linecap="round"/>
            <line x1="114" y1="71" x2="114" y2="82" stroke="#E66858" stroke-width="2.6" stroke-linecap="round"/>
            <line x1="150" y1="53" x2="150" y2="41" stroke="#E66858" stroke-width="2.6" stroke-linecap="round"/>
            <circle class="ma-bob" cx="78" cy="75" r="4.2" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.8"/>
            <circle cx="96" cy="81" r="3.4" fill="#68AC7B" stroke="{{ $F }}" stroke-width="1.6"/>
            <circle class="ma-pulse" cx="114" cy="82" r="4.2" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.8"/>
            <circle cx="132" cy="61" r="3.4" fill="#68AC7B" stroke="{{ $F }}" stroke-width="1.6"/>
            <circle class="ma-bob" cx="150" cy="41" r="4.2" fill="#FED13A" stroke="{{ $F }}" stroke-width="1.8"/>
            <circle cx="168" cy="46" r="3.4" fill="#68AC7B" stroke="{{ $F }}" stroke-width="1.6"/>
            <rect x="132" y="88" width="52" height="16" rx="4" fill="#E9F2DF" stroke="{{ $F }}" stroke-width="1.2"/>
            <path d="M138 96h12m6-3 4 3-4 3" fill="none" stroke="#398B60" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="172" cy="96" r="2.6" fill="#E66858"/>
            @break

        @case('gelombang')
            {{-- Tali bergetar membentuk gelombang diam di antara dua penumpu; pengeras suara memancarkan muka gelombang bunyi. --}}
            <path d="M22 108h104" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <rect x="26" y="70" width="12" height="38" rx="3" fill="#E9F2DF" class="o"/>
            <rect x="110" y="70" width="12" height="38" rx="3" fill="#E9F2DF" class="o"/>
            <path class="ma-bob" d="M38 78q18-26 36 0t36 0" fill="none" stroke="#398B60" stroke-width="3.5" stroke-linecap="round"/>
            <path d="M38 78q18 26 36 0t36 0" fill="none" stroke="#68AC7B" stroke-width="2.5" stroke-dasharray="4 4" stroke-linecap="round"/>
            <circle cx="38" cy="78" r="4" fill="#E66858" class="o"/>
            <circle cx="74" cy="78" r="4" fill="#E66858" class="o"/>
            <circle cx="110" cy="78" r="4" fill="#E66858" class="o"/>
            <path d="M138 66h14l18-16v54l-18-16h-14Z" fill="#FFFDF8" class="o"/>
            <rect x="134" y="64" width="10" height="26" rx="3" fill="#FED13A" class="o"/>
            <path class="ma-pulse" d="M178 65a18 18 0 0 1 0 24" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linecap="round"/>
            <path class="ma-pulse" d="M188 57a29 29 0 0 1 0 40" fill="none" stroke="#3B8EC9" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M22 44q14-12 28 0t28 0t28 0" fill="none" stroke="#3B8EC9" stroke-width="2.5" stroke-linecap="round"/>
            <circle class="ma-bob o" cx="50" cy="44" r="5" fill="#FED13A"/>
            @break

        @case('setimbang')
            {{-- Bejana kaca tertutup dengan panah bolak-balik dan timbangan rasio molekul Q vs K. --}}
            <rect x="44" y="34" width="54" height="62" rx="10" fill="#FFFDF8" class="o"/>
            <rect x="58" y="24" width="26" height="11" rx="3" fill="#68AC7B" class="o"/>
            <path d="M46 66q13-4 25 0t25 0v22a8 8 0 0 1-8 8H54a8 8 0 0 1-8-8Z" fill="#3B8EC9" opacity=".35"/>
            <circle class="ma-bob" cx="59" cy="54" r="5" fill="#3B8EC9" stroke="{{ $F }}" stroke-width="2"/>
            <circle class="ma-bob" cx="82" cy="48" r="5" fill="#E66858" stroke="{{ $F }}" stroke-width="2"/>
            <circle cx="64" cy="80" r="4.5" fill="#3B8EC9"/>
            <circle cx="79" cy="78" r="4.5" fill="#E66858"/>
            <path class="ma-pulse" d="M56 64h26m-5-4 5 4-5 4M82 72H56m5-4-5 4 5 4" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M150 98V48M132 98h36" fill="none" stroke="{{ $F }}" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M122 52h56" fill="none" stroke="{{ $F }}" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M124 52l-7 22h18l-7-22Z" fill="#E9F2DF" class="o"/>
            <path d="M176 52l-7 22h18l-7-22Z" fill="#FED13A" class="o"/>
            <circle cx="126" cy="68" r="4" fill="#3B8EC9"/>
            <circle cx="174" cy="68" r="4" fill="#E66858"/>
            <text x="126" y="88" font-size="9" font-weight="700" text-anchor="middle" fill="{{ $F }}">Q</text>
            <text x="174" y="88" font-size="9" font-weight="700" text-anchor="middle" fill="{{ $F }}">K</text>
            <path d="M104 60h12m-4-3 4 3-4 3" fill="none" stroke="#398B60" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('organ')
            {{-- Jantung skematis, sepasang paru dengan alveolus, dan jalur koordinasi umpan balik negatif. --}}
            <path d="M58 96c-2-24 22-36 32-18 10-18 34-6 32 18-2 20-32 36-32 36S60 116 58 96Z" fill="#E66858" class="o ma-pulse"/>
            <path d="M90 78v54M60 100h60" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M84 69V46h-8M96 69V44h10" fill="none" stroke="{{ $F }}" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M84 69V46h-8" fill="none" stroke="#3B8EC9" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M96 69V44h10" fill="none" stroke="#E66858" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M150 40v28m0 0-16 14m16-14 16 14" fill="none" stroke="{{ $F }}" stroke-width="4" stroke-linecap="round"/>
            <path d="M143 68c-14-4-24 10-24 28 0 14 8 22 18 20 8-2 10-10 10-20V74Z" fill="#F9C5B8" class="o ma-bob"/>
            <path d="M157 68c14-4 24 10 24 28 0 14-8 22-18 20-8-2-10-10-10-20V74Z" fill="#F9C5B8" class="o ma-bob"/>
            <path d="M124 122q26-10 52 0" fill="none" stroke="#398B60" stroke-width="3.5" stroke-linecap="round"/>
            <circle cx="150" cy="34" r="10" fill="#FED13A" class="o"/>
            <path d="M158 36h18v16" fill="none" stroke="#398B60" stroke-width="2.5" stroke-dasharray="3 3" stroke-linecap="round"/>
            <path d="M40 84h14m-4-4 4 4-4 4" fill="none" stroke="#3B8EC9" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="184" cy="48" r="11" fill="#FFFDF8" class="o"/>
            <path d="M184 41v7l5 4" fill="none" stroke="#398B60" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('dinamis')
            {{-- Baterai DC, lampu pijar menyala, dan amperemeter terhubung dalam satu lintasan kawat. --}}
            <path d="M44 98V56h48m26 0h50v42H44" fill="none" stroke="{{ $F }}" stroke-width="3.5" stroke-linejoin="round"/>
            <rect x="30" y="70" width="28" height="32" rx="4" fill="#68AC7B" class="o"/>
            <rect x="37" y="65" width="14" height="5" rx="1.5" fill="#E66858" class="o"/>
            <path d="M40 79h8m-4-4v8M40 93h8" fill="none" stroke="#FFFDF8" stroke-width="2.2" stroke-linecap="round"/>
            <circle cx="105" cy="56" r="15" fill="#FED13A" class="o ma-bob"/>
            <path d="M98 63q7-10 14 0" fill="none" stroke="{{ $F }}" stroke-width="2" stroke-linecap="round"/>
            <rect x="97" y="69" width="16" height="8" rx="2" fill="#E9F2DF" class="o"/>
            <path class="ma-pulse" d="M105 32v6M87 40l4 4M123 40l-4 4" fill="none" stroke="#E66858" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="168" cy="78" r="15" fill="#FFFDF8" class="o"/>
            <path d="M168 78l7-8" fill="none" stroke="#E66858" stroke-width="2.8" stroke-linecap="round"/>
            <circle cx="168" cy="78" r="2.6" fill="{{ $F }}"/>
            <path class="ma-pulse" d="M76 98h14m-4-4 4 4-4 4M122 98h14m-4-4 4 4-4 4" fill="none" stroke="#398B60" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="155" y="102" width="26" height="10" rx="3" fill="#3B8EC9" class="o"/>
            @break

        @case('magnet')
            {{-- Solenoida dialiri arus dari baterai; garis medannya melengkung dan jarum kompas mengikuti arahnya. --}}
            <path d="M44 66C30 22 128 22 116 66" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-dasharray="7 5" stroke-linecap="round"/>
            <path d="M44 74c-20-70 92-70 72 0" fill="none" stroke="#3B8EC9" stroke-width="2.5" stroke-dasharray="5 6" stroke-linecap="round" opacity=".6"/>
            <path class="ma-pulse" d="m74 30 9 4-9 5" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="36" y="62" width="88" height="20" rx="10" fill="#E9F2DF" class="o"/>
            <path d="M46 88c-6-10-4-32 4-32s8 22 2 32m10 0c-6-10-4-32 4-32s8 22 2 32m10 0c-6-10-4-32 4-32s8 22 2 32m10 0c-6-10-4-32 4-32s8 22 2 32" fill="none" stroke="#E66858" stroke-width="5" stroke-linecap="round"/>
            <path d="M48 88v20h22m42-20v20H94" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linejoin="round"/>
            <rect x="70" y="99" width="24" height="17" rx="3" fill="#FED13A" class="o"/>
            <path d="M76 107h5m4 0h5m-2.5-2.5v5" stroke="{{ $F }}" stroke-width="2" stroke-linecap="round"/>
            <circle cx="164" cy="82" r="23" fill="#FFFDF8" class="o"/>
            <circle cx="164" cy="82" r="17" fill="#E9F2DF"/>
            <g class="ma-bob">
                <path d="M150 90 161 77l6 10Z" fill="#3B8EC9"/>
                <path d="M178 74 161 77l6 10Z" fill="#E66858"/>
            </g>
            <circle cx="164" cy="82" r="3" fill="{{ $F }}"/>
            @break

        @case('induksi')
            {{-- Magnet batang bergerak mendekati kumparan dengan panah fluks/GGL dan inti besi trafo sederhana di kanan. --}}
            <path d="M72 64c-6-10-4-32 4-32s8 22 2 32m10 0c-6-10-4-32 4-32s8 22 2 32m10 0c-6-10-4-32 4-32s8 22 2 32" fill="none" stroke="#E66858" stroke-width="4.5" stroke-linecap="round"/>
            <rect x="64" y="42" width="48" height="18" rx="9" fill="#E9F2DF" class="o" opacity=".75"/>
            <path d="M74 64v24h16m14-24v24H94" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linejoin="round"/>
            <circle cx="92" cy="96" r="11" fill="#FFFDF8" class="o"/>
            <path class="ma-pulse" d="M92 96l5-6" stroke="#398B60" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="92" cy="96" r="2.2" fill="{{ $F }}"/>
            <g class="ma-bob">
                <rect x="18" y="44" width="18" height="14" rx="2" fill="#3B8EC9" class="o"/>
                <rect x="36" y="44" width="18" height="14" rx="2" fill="#E66858" class="o"/>
                <path d="M44 54v-6l4 6v-6" fill="none" stroke="#FFFDF8" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                <path class="ma-pulse" d="M57 51h8m-3-3 3 3-3 3" fill="none" stroke="#398B60" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            <rect x="134" y="46" width="52" height="58" rx="6" fill="#E9F2DF" class="o"/>
            <rect x="148" y="60" width="24" height="30" rx="3" fill="#FFFDF8" class="o"/>
            <path d="M132 58c8-2 16 2 16 6s-16 4-16 8 16 4 16 8-16 4-16 8" fill="none" stroke="#E66858" stroke-width="3.2" stroke-linecap="round"/>
            <path d="M188 60c-8-2-16 2-16 6s16 4 16 8-16 4-16 8" fill="none" stroke="#3B8EC9" stroke-width="3.2" stroke-linecap="round"/>
            <path class="ma-pulse" d="M153 53h14m-4-3 4 3-4 3" fill="none" stroke="#FED13A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('spektrum')
            {{-- Gelombang transversal medan E biru dan medan B koral saling tegak lurus melintasi pita warna spektrum. --}}
            <g opacity=".92">
                <rect x="24" y="88" width="22" height="16" rx="4" fill="#B5493E" class="o"/>
                <rect x="46" y="88" width="22" height="16" rx="2" fill="#E66858" class="o"/>
                <rect x="68" y="88" width="22" height="16" rx="2" fill="#FED13A" class="o"/>
                <rect x="90" y="88" width="22" height="16" rx="2" fill="#398B60" class="o"/>
                <rect x="112" y="88" width="22" height="16" rx="2" fill="#3B8EC9" class="o"/>
                <rect x="134" y="88" width="22" height="16" rx="2" fill="#5B5DA8" class="o"/>
                <rect x="156" y="88" width="22" height="16" rx="4" fill="#8C4A9E" class="o"/>
            </g>
            <line x1="20" y1="54" x2="180" y2="54" stroke="{{ $F }}" stroke-width="2" stroke-dasharray="4 3"/>
            <path class="ma-pulse" d="M174 49l8 5-8 5" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <g class="ma-bob">
                <path d="M22 54c10-28 20-28 30 0s20 28 30 0 20-28 30 0 20 28 30 0 20-28 30 0" fill="none" stroke="#3B8EC9" stroke-width="4" stroke-linecap="round"/>
                <path d="M37 54v-20m30 20v20m30-20v-20m30 20v20m30-20v-20" stroke="#3B8EC9" stroke-width="2" stroke-linecap="round"/>
            </g>
            <path d="M22 54c11-11 21-11 30 0s19 11 30 0 19-11 30 0 19 11 30 0 19-11 30 0" fill="none" stroke="#E66858" stroke-width="3.2" stroke-linecap="round" opacity=".9"/>
            <path d="M32 48l10 12m20-12l10 12m20-12l10 12m20-12l10 12" stroke="#E66858" stroke-width="1.8" stroke-linecap="round" opacity=".75"/>
            <circle cx="22" cy="54" r="4" fill="#FED13A" class="o"/>
            <rect x="28" y="20" width="22" height="12" rx="6" fill="#3B8EC9" class="o"/>
            <text x="39" y="29" text-anchor="middle" font-size="8.5" font-weight="700" fill="#FFFDF8">E</text>
            <rect x="56" y="20" width="22" height="12" rx="6" fill="#E66858" class="o"/>
            <text x="67" y="29" text-anchor="middle" font-size="8.5" font-weight="700" fill="#FFFDF8">B</text>
            @break

        @case('fisikamodern')
            {{-- Berkas foton kuning menumbuk pelat logam dan melepas elektron biru di samping model orbit atom Bohr dan gugus inti radioaktif. --}}
            <g opacity=".95">
                <rect x="22" y="72" width="18" height="36" rx="4" fill="#5B5DA8" class="o"/>
                <path d="M22 80h18M22 90h18M22 100h18" stroke="#FFFDF8" stroke-width="1.3" opacity=".45"/>
                <path d="M40 50c7-4 10 4 17 0s10 4 17 0" fill="none" stroke="#FED13A" stroke-width="3.2" stroke-linecap="round"/>
                <path d="M44 64l-4 10 10-2" fill="none" stroke="#FED13A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="ma-pulse"/>
                <line x1="74" y1="50" x2="42" y2="73" stroke="#FED13A" stroke-width="2" stroke-dasharray="4 3"/>
                <g class="ma-bob">
                    <circle cx="62" cy="88" r="4.5" fill="#3B8EC9" class="o"/>
                    <circle cx="77" cy="96" r="4" fill="#3B8EC9" class="o"/>
                    <path d="M46 86l10 2M46 95l24 1" stroke="#3B8EC9" stroke-width="1.8" stroke-dasharray="3 2" stroke-linecap="round"/>
                </g>
            </g>
            <g transform="translate(132 66)">
                <ellipse cx="0" cy="0" rx="44" ry="18" fill="none" stroke="{{ $F }}" stroke-width="2.2" opacity=".82"/>
                <ellipse cx="0" cy="0" rx="34" ry="13" fill="none" stroke="#3B8EC9" stroke-width="2" stroke-dasharray="4 3" opacity=".9"/>
                <ellipse cx="0" cy="0" rx="44" ry="18" fill="none" stroke="{{ $F }}" stroke-width="2" transform="rotate(60)" opacity=".75"/>
                <ellipse cx="0" cy="0" rx="44" ry="18" fill="none" stroke="#398B60" stroke-width="2" transform="rotate(-60)" opacity=".75"/>
                <circle cx="-6" cy="-4" r="7" fill="#E66858" class="o"/>
                <circle cx="6" cy="-3" r="7" fill="#FED13A" class="o"/>
                <circle cx="0" cy="6" r="7" fill="#E66858" class="o"/>
                <circle cx="4" cy="0" r="6.2" fill="#FFFDF8" class="o" opacity=".9"/>
                <circle cx="40" cy="-10" r="4.8" fill="#3B8EC9" class="o ma-pulse"/>
                <circle cx="-26" cy="24" r="4.5" fill="#3B8EC9" class="o"/>
            </g>
            <path d="M168 38l12-8M174 44l10-3" stroke="#E66858" stroke-width="2.2" stroke-linecap="round" class="ma-pulse"/>
            <rect x="20" y="18" width="26" height="13" rx="6" fill="#FED13A" class="o"/>
            <text x="33" y="27.5" text-anchor="middle" font-size="8.2" font-weight="700" fill="#123F30">hf</text>
            <rect x="52" y="18" width="26" height="13" rx="6" fill="#3B8EC9" class="o"/>
            <text x="65" y="27.5" text-anchor="middle" font-size="8.2" font-weight="700" fill="#FFFDF8">e-</text>
            @break

        @case('elektrokimia')
            {{-- Dua gelas sel Volta (Zn/Cu) terhubung jembatan garam lengkung dan voltmeter jarum. --}}
            <rect x="34" y="54" width="46" height="44" rx="6" fill="#FFFDF8" class="o"/>
            <path d="M36 74q11-3 21 0t21 0v18a4 4 0 0 1-4 4H40a4 4 0 0 1-4-4Z" fill="#3B8EC9" opacity=".28"/>
            <rect x="46" y="42" width="10" height="44" rx="2" fill="#9AA5B1" stroke="{{ $F }}" stroke-width="2"/>
            <rect x="132" y="54" width="46" height="44" rx="6" fill="#FFFDF8" class="o"/>
            <path d="M134 74q11-3 21 0t21 0v18a4 4 0 0 1-4 4h-34a4 4 0 0 1-4-4Z" fill="#3B8EC9" opacity=".48"/>
            <rect x="156" y="42" width="10" height="44" rx="2" fill="#E66858" stroke="{{ $F }}" stroke-width="2"/>
            <path d="M68 82V50a14 14 0 0 1 14-14h48a14 14 0 0 1 14 14v32" fill="none" stroke="#E9F2DF" stroke-width="9" stroke-linecap="round"/>
            <path d="M68 82V50a14 14 0 0 1 14-14h48a14 14 0 0 1 14 14v32" fill="none" stroke="{{ $F }}" stroke-width="2" stroke-linecap="round"/>
            <path d="M51 42V22h40M161 42V22h-40" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="106" cy="22" r="16" fill="#FED13A" class="o"/>
            <path class="ma-pulse" d="M106 24l8-9" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round"/>
            <circle cx="106" cy="24" r="2.8" fill="{{ $F }}"/>
            <circle class="ma-bob" cx="44" cy="86" r="3" fill="#3B8EC9"/>
            <circle class="ma-bob" cx="144" cy="86" r="3" fill="#E66858"/>
            <text x="51" y="109" font-size="9" font-weight="700" text-anchor="middle" fill="{{ $F }}">Zn (−)</text>
            <text x="161" y="109" font-size="9" font-weight="700" text-anchor="middle" fill="{{ $F }}">Cu (+)</text>
            <text x="106" y="26" font-size="7" font-weight="700" text-anchor="middle" fill="{{ $F }}">V</text>
            @break

        @case('biotek')
            {{-- Heliks ganda DNA sederhana, cincin plasmid rekombinan, dan labu fermentasi bergelembung. --}}
            <path d="M52 38c26 0 26 24 0 24s-26 24 0 24 26 24 0 24" fill="none" stroke="#3B8EC9" stroke-width="5" stroke-linecap="round"/>
            <path d="M78 38c-26 0-26 24 0 24s26 24 0 24-26 24 0 24" fill="none" stroke="#E66858" stroke-width="5" stroke-linecap="round"/>
            <path d="M54 50h22M54 74h22M54 98h22" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="118" cy="64" r="22" fill="none" stroke="#398B60" stroke-width="7" class="o ma-pulse"/>
            <path d="M132 47a22 22 0 0 1 8 20" fill="none" stroke="#FED13A" stroke-width="7" stroke-linecap="round"/>
            <circle cx="118" cy="64" r="11" fill="#E9F2DF" stroke="{{ $F }}" stroke-width="2"/>
            <path d="M168 44h18v18l16 36c3 7-2 16-10 16h-30c-8 0-13-9-10-16l16-36Z" fill="#FFFDF8" class="o"/>
            <path d="M156 90h42l4 10c2 6-2 12-9 12h-32c-7 0-11-6-9-12Z" fill="#FED13A" fill-opacity=".85" stroke="{{ $F }}" stroke-width="2"/>
            <path d="M164 44h26" fill="none" stroke="{{ $F }}" stroke-width="4" stroke-linecap="round"/>
            <circle cx="170" cy="82" r="3.5" fill="#FFFDF8" stroke="#398B60" stroke-width="1.8" class="ma-bob"/>
            <circle cx="182" cy="70" r="4.5" fill="#FFFDF8" stroke="#398B60" stroke-width="1.8" class="ma-bob"/>
            <circle cx="176" cy="56" r="3" fill="#FFFDF8" stroke="#398B60" stroke-width="1.8" class="ma-bob"/>
            <path d="M104 108h36m-6-4 6 4-6 4" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            @break

        @case('kecerdasan')
            {{-- Pohon keputusan di kiri terhubung ke jaringan simpul dan lensa audit keadilan di kanan. --}}
            <path d="M54 96 76 62m0 0 26-18m-26 18 26 22m-26-22-18 34m44-52h24m-24 40h24" fill="none" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="34" y="88" width="28" height="20" rx="5" fill="#68AC7B" class="o"/>
            <circle cx="76" cy="62" r="10" fill="#FED13A" class="o"/>
            <circle cx="102" cy="44" r="9" fill="#3B8EC9" class="o"/>
            <circle cx="102" cy="84" r="9" fill="#398B60" class="o"/>
            <path class="ma-pulse" d="M126 44l26 14m-26 26 26-26m-26-14 26 42m-26-2 26 2" fill="none" stroke="#398B60" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="152" cy="58" r="11" fill="#FFFDF8" class="o"/>
            <circle cx="152" cy="86" r="11" fill="#FFFDF8" class="o"/>
            <circle class="ma-bob o" cx="152" cy="58" r="4" fill="#E66858"/>
            <circle class="ma-bob o" cx="152" cy="86" r="4" fill="#3B8EC9"/>
            <rect x="166" y="42" width="28" height="44" rx="6" fill="#E9F2DF" class="o"/>
            <path d="M172 56h16M172 64h16M172 72h10" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M40 108h154" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            @break

        @case('machinelearning')
            {{-- Bidang titik data biru dan koral dengan garis model hijau dan gembok pemisah data uji. --}}
            <rect x="30" y="34" width="112" height="74" rx="8" fill="#FFFDF8" class="o"/>
            <path d="M36 96 134 44" fill="none" stroke="#398B60" stroke-width="3.5" stroke-linecap="round"/>
            <circle cx="48" cy="88" r="5.5" fill="#3B8EC9" class="o"/>
            <circle cx="64" cy="76" r="5.5" fill="#3B8EC9" class="o"/>
            <circle cx="78" cy="82" r="5.5" fill="#3B8EC9" class="o"/>
            <circle class="ma-bob o" cx="96" cy="56" r="5.5" fill="#E66858"/>
            <circle class="ma-bob o" cx="114" cy="50" r="5.5" fill="#E66858"/>
            <circle cx="126" cy="64" r="5.5" fill="#E66858" class="o"/>
            <line x1="150" y1="30" x2="150" y2="110" stroke="{{ $F }}" stroke-width="3" stroke-dasharray="5 4" stroke-linecap="round"/>
            <rect x="158" y="42" width="40" height="58" rx="6" fill="#E9F2DF" class="o"/>
            <circle cx="170" cy="56" r="4" fill="#3B8EC9" class="o"/>
            <circle cx="186" cy="66" r="4" fill="#E66858" class="o"/>
            <path class="ma-pulse" d="M170 86v-5a8 8 0 0 1 16 0v5" fill="none" stroke="{{ $F }}" stroke-width="2.6" stroke-linecap="round"/>
            <rect x="167" y="85" width="22" height="15" rx="3" fill="#FED13A" class="o"/>
            <path d="M26 112h178" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            @break

        @case('monitoring')
            {{-- Layar panel pantau dengan grafik garis melewati ambang koral dan indikator lonceng status. --}}
            <rect x="38" y="42" width="128" height="76" rx="10" fill="#FFFDF8" class="o"/>
            <rect x="46" y="50" width="112" height="58" rx="6" fill="#123F30"/>
            {{-- Baris status kecil di atas grafik --}}
            <circle cx="56" cy="59" r="3" fill="#68AC7B"/>
            <circle cx="66" cy="59" r="3" fill="#FED13A"/>
            <circle cx="76" cy="59" r="3" fill="#E66858"/>
            <rect x="116" y="56.5" width="34" height="5" rx="2.5" fill="#E9F2DF" opacity="0.75"/>
            {{-- Garis ambang koral putus-putus --}}
            <path d="M52 75h100" fill="none" stroke="#E66858" stroke-width="2" stroke-dasharray="5 4" stroke-linecap="round"/>
            {{-- Grafik garis pemantauan melewati ambang --}}
            <path d="M54 96L72 91L88 94L104 68L118 82L134 86L148 80" fill="none" stroke="#3B8EC9" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <circle class="ma-pulse" cx="104" cy="68" r="5" fill="#E66858" stroke="#FFFDF8" stroke-width="1.6"/>
            <circle cx="148" cy="80" r="3.5" fill="#68AC7B" stroke="#FFFDF8" stroke-width="1.2"/>
            {{-- Kaki penyangga layar --}}
            <rect x="94" y="118" width="16" height="8" rx="2" fill="#398B60" class="o"/>
            <rect x="76" y="125" width="52" height="6" rx="3" fill="#68AC7B" class="o"/>
            {{-- Lonceng alarm di samping layar --}}
            <g class="ma-bob">
                <circle cx="182" cy="70" r="21" fill="#FED13A" class="o"/>
                <path d="M182 58a8 8 0 0 0-8 8v7l-3.5 4h23l-3.5-4v-7a8 8 0 0 0-8-8Z" fill="#FFFDF8" stroke="{{ $F }}" stroke-width="2.2" stroke-linejoin="round"/>
                <circle cx="182" cy="80" r="3" fill="#E66858" stroke="{{ $F }}" stroke-width="1.5"/>
                <path class="ma-pulse" d="M166 56l-5-4M198 56l5-4" fill="none" stroke="#E66858" stroke-width="2.5" stroke-linecap="round"/>
            </g>
            {{-- Kartu status kecil di kanan bawah --}}
            <rect x="164" y="96" width="38" height="22" rx="5" fill="#E9F2DF" class="o"/>
            <path d="M171 107h24" fill="none" stroke="#398B60" stroke-width="2.5" stroke-linecap="round"/>
            <path d="M171 112.5h15" fill="none" stroke="#3B8EC9" stroke-width="2.2" stroke-linecap="round"/>
            @break

        @case('analitika')
            {{-- Kisi populasi di kiri diperiksa kaca pembesar sampel, terhubung ke batang survei berselang galat di kanan. --}}
            <rect x="30" y="38" width="66" height="66" rx="8" fill="#E9F2DF" class="o"/>
            <circle cx="44" cy="52" r="5" fill="#68AC7B"/>
            <circle cx="63" cy="52" r="5" fill="#3B8EC9"/>
            <circle cx="82" cy="52" r="5" fill="#68AC7B"/>
            <circle cx="44" cy="71" r="5" fill="#FED13A"/>
            <circle cx="63" cy="71" r="5" fill="#3B8EC9"/>
            <circle cx="82" cy="71" r="5" fill="#E66858"/>
            <circle cx="44" cy="90" r="5" fill="#68AC7B"/>
            <circle cx="63" cy="90" r="5" fill="#FED13A"/>
            <circle cx="82" cy="90" r="5" fill="#3B8EC9"/>
            <g class="ma-bob">
              <circle cx="66" cy="68" r="22" fill="#FFFDF8" fill-opacity="0.35" stroke="{{ $F }}" stroke-width="3.5"/>
              <path d="M82 84l16 16" stroke="{{ $F }}" stroke-width="5" stroke-linecap="round"/>
            </g>
            <path class="ma-pulse" d="M104 71h16m-5-5 5 5-5 5" fill="none" stroke="#398B60" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="128" y="64" width="18" height="40" rx="3" fill="#3B8EC9" class="o"/>
            <rect x="154" y="48" width="18" height="56" rx="3" fill="#68AC7B" class="o"/>
            <rect x="180" y="72" width="18" height="32" rx="3" fill="#FED13A" class="o"/>
            <path d="M137 52v24M132 52h10M132 76h10M163 38v20M158 38h10M158 58h10M189 60v24M184 60h10M184 84h10" fill="none" stroke="{{ $F }}" stroke-width="2.5" stroke-linecap="round"/>
            <circle class="ma-pulse" cx="163" cy="48" r="3.5" fill="#E66858"/>
            <path d="M26 108h178" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            @break

        @case('newton')
            {{-- Gerobak hasil panen didorong; karung tertinggal sedikit karena kelembaman. --}}
            <g class="ma-push">
                <path d="M62 78h86l-6 22H68Z" fill="#E66858" class="o"/>
                <path d="M70 86h70" stroke="{{ $F }}" stroke-opacity=".35" stroke-width="2"/>
                <g class="ma-lag">
                    <path d="M74 78c-3-18 6-24 14-24s15 6 12 24Z" fill="#FFFDF8" class="o"/>
                    <path d="M98 78c-3-16 5-21 12-21s14 5 11 21Z" fill="#FDF4E3" class="o"/>
                    <path d="M118 78c-2-13 4-17 10-17s12 4 9 17Z" fill="#FFFDF8" class="o"/>
                    <path d="M84 56l4 4 4-4M107 59l3 3 3-3" fill="none" class="o1"/>
                </g>
                <path d="M148 80l26-14" class="o" stroke-width="3.4"/>
                <circle cx="80" cy="104" r="9" fill="{{ $F }}"/><circle cx="80" cy="104" r="3" fill="#FED13A"/>
                <circle cx="132" cy="104" r="9" fill="{{ $F }}"/><circle cx="132" cy="104" r="3" fill="#FED13A"/>
            </g>
            <g class="ma-pulse">
                <path d="M210 62H184" stroke="#398B60" stroke-width="5" stroke-linecap="round"/>
                <path d="M190 54l-8 8 8 8" fill="none" stroke="#398B60" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            @break

        @case('parsel')
            {{-- Ban berjalan: paket bergeser, alat label menempelkan label pada paket di tengah. --}}
            <rect x="40" y="92" width="160" height="12" rx="6" fill="{{ $F }}"/>
            @foreach([50, 80, 110, 140, 170, 190] as $rx)
                <g class="ma-spin" style="transform-origin: {{ $rx }}px 98px"><circle cx="{{ $rx }}" cy="98" r="4" fill="#FED13A"/><path d="M{{ $rx - 3 }} 98h6" stroke="{{ $F }}" stroke-width="1.4"/></g>
            @endforeach
            <path d="M60 104v8M180 104v8" class="o" stroke-width="3"/>
            <g class="ma-belt">
                @foreach([[52, 70, 22, '#FDF4E3'], [94, 66, 26, '#FFFDF8'], [140, 70, 22, '#FDF4E3']] as [$bx, $by, $bs, $bc])
                    <rect x="{{ $bx }}" y="{{ $by }}" width="{{ $bs }}" height="{{ 92 - $by }}" rx="2" fill="{{ $bc }}" class="o"/>
                    <path d="M{{ $bx + $bs / 2 }} {{ $by }}v{{ 92 - $by }}" stroke="#E66858" stroke-width="3"/>
                @endforeach
            </g>
            <path d="M107 20v24" class="o" stroke-width="3"/>
            <rect x="92" y="14" width="30" height="14" rx="4" fill="#398B60" class="o"/>
            <g class="ma-stamp"><rect x="99" y="44" width="16" height="8" rx="2" fill="#3B8EC9" class="o1"/></g>
            <g class="ma-pop"><rect x="99" y="74" width="10" height="8" rx="1.5" fill="#FED13A" class="o1"/></g>
            @break

        @case('alur')
            {{-- Diagram alir: mulai, keputusan, proses, selesai; satu penanda berjalan mengikutinya. --}}
            <path d="M74 60H92M140 60H152M188 60H196" class="o" stroke-width="2.4"/>
            <path d="M116 42V26H62V48" fill="none" class="o" stroke-width="2" stroke-dasharray="4 4"/>
            <path d="M58 44l4 6 4-6" fill="none" class="o"/>
            <rect x="34" y="50" width="40" height="20" rx="10" fill="#398B60" class="o"/>
            <path d="M116 38L140 60L116 82L92 60Z" fill="#FED13A" class="o"/>
            <rect x="152" y="48" width="36" height="24" rx="4" fill="#3B8EC9" class="o"/>
            <circle cx="204" cy="60" r="8" fill="#E66858" class="o"/>
            <g class="ma-token"><circle cx="54" cy="60" r="5" fill="#FFFDF8" class="o"/></g>
            @break

        @case('teknologi')
            {{-- Layar kode dengan kursor berkedip; bibit di sampingnya tumbuh saat programnya berjalan. --}}
            <path d="M98 92l-6 12h40l-6-12" fill="{{ $F }}" class="o"/>
            <rect x="52" y="20" width="120" height="74" rx="8" fill="{{ $F }}" class="o"/>
            <rect x="60" y="28" width="104" height="56" rx="4" fill="#FFFDF8"/>
            <rect x="68" y="36" width="30" height="6" rx="3" fill="#398B60"/>
            <rect x="102" y="36" width="18" height="6" rx="3" fill="#E66858"/>
            <rect x="78" y="48" width="44" height="6" rx="3" fill="#3B8EC9"/>
            <rect x="78" y="60" width="26" height="6" rx="3" fill="#FED13A"/>
            <rect x="108" y="60" width="22" height="6" rx="3" fill="#68AC7B"/>
            <rect x="68" y="72" width="16" height="6" rx="3" fill="#398B60"/>
            <rect x="88" y="71" width="3" height="8" fill="{{ $F }}" class="ma-blink"/>
            <path d="M182 92h22l-3 16h-16Z" fill="#E66858" class="o"/>
            <g class="ma-grow">
                <path d="M193 92V74" class="o" stroke-width="2.4"/>
                <path d="M193 80c-10 0-13-8-12-12c8 0 12 4 12 12Z" fill="#68AC7B" class="o1"/>
                <path d="M193 76c9 0 12-7 11-11c-7 0-11 4-11 11Z" fill="#398B60" class="o1"/>
            </g>
            @break

        @case('logika')
            {{-- Dua sakelar dan gerbang AND: lampu hanya menyala saat keduanya hidup. --}}
            <path d="M58 68H96M58 96H96" stroke="{{ $F }}" stroke-width="3"/>
            <path d="M58 68H96" stroke="#FED13A" stroke-width="3" class="ma-wire-a"/>
            <path d="M58 96H96" stroke="#FED13A" stroke-width="3" class="ma-wire-b"/>
            @foreach([[68, 'ma-lever-a'], [96, 'ma-lever-b']] as [$sy, $cls])
                <rect x="30" y="{{ $sy - 10 }}" width="28" height="20" rx="4" fill="{{ $F }}" class="o"/>
                <g class="{{ $cls }}" style="transform-origin: 44px {{ $sy }}px"><path d="M44 {{ $sy }}l-8-12" stroke="#FED13A" stroke-width="4" stroke-linecap="round"/></g>
            @endforeach
            <path d="M96 56h24a26 26 0 0 1 0 52H96Z" fill="#FDF4E3" class="o"/>
            <text x="118" y="86" text-anchor="middle" font-family="'Bricolage Grotesque',sans-serif" font-weight="800" font-size="13" fill="{{ $F }}">AND</text>
            <path d="M146 82H178" stroke="{{ $F }}" stroke-width="3"/>
            <path d="M146 82H178" stroke="#FED13A" stroke-width="3" class="ma-wire-out"/>
            <path d="M176 100h20l-2 8h-16Z" fill="{{ $F }}" class="o"/>
            <circle cx="186" cy="84" r="16" fill="#FFFDF8" class="o"/>
            <circle cx="186" cy="84" r="16" fill="#FED13A" class="ma-lamp"/>
            <path d="M181 88l5-8 5 8" fill="none" class="o1"/>
            @break

        @case('siklus')
            {{-- Siklus rancang–buat–uji berputar mengelilingi prototipe jembatan. --}}
            <g class="ma-spin-slow" style="transform-origin: 120px 62px">
                <circle cx="120" cy="62" r="44" fill="none" stroke="{{ $F }}" stroke-width="2" stroke-dasharray="6 6" opacity=".45"/>
                @foreach(['#398B60', '#FED13A', '#3B8EC9', '#E66858', '#68AC7B'] as $i => $c)
                    @php $a = deg2rad(-90 + $i * 72); @endphp
                    <circle cx="{{ round(120 + cos($a) * 44, 1) }}" cy="{{ round(62 + sin($a) * 44, 1) }}" r="7" fill="{{ $c }}" class="o"/>
                @endforeach
            </g>
            <path d="M84 100h72" class="o" stroke-width="4"/>
            <path d="M88 100l12-22 12 22 12-22 12 22 12-22 4 22M100 78h48" fill="none" class="o" stroke-width="2.6"/>
            <path d="M88 100v8M152 100v8" class="o" stroke-width="3"/>
            <rect x="112" y="88" width="16" height="12" rx="2" fill="#E66858" class="o1 ma-bob"/>
            @break

        @case('tuas')
            {{-- Tuas: lengan kuasa dua kali lengan beban, peti terangkat dengan dorongan separuh beratnya. --}}
            <path d="M98 104l12-24 12 24Z" fill="#E66858" class="o"/>
            <g class="ma-rock" style="transform-origin: 110px 78px">
                <rect x="46" y="74" width="148" height="8" rx="3" fill="#68AC7B" class="o"/>
                <rect x="50" y="48" width="28" height="26" rx="3" fill="#FDF4E3" class="o"/>
                <path d="M50 58h28" stroke="#E66858" stroke-width="3"/>
                <circle cx="182" cy="66" r="8" fill="#FED13A" class="o"/>
            </g>
            <g class="ma-pulse-down">
                <path d="M182 30v16" stroke="#398B60" stroke-width="5" stroke-linecap="round"/>
                <path d="M174 40l8 8 8-8" fill="none" stroke="#398B60" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            @break

        @case('rekayasa')
            {{-- Roda gigi memutar roda kecil, dan roda kecil menggeser batang bergerigi: putaran menjadi gerak lurus. --}}
            @php
                $gear = function ($cx, $cy, $r, $teeth) {
                    $d = '';
                    for ($i = 0; $i < $teeth * 2; $i++) {
                        $a0 = $i * M_PI / $teeth;
                        $a1 = ($i + 1) * M_PI / $teeth;
                        $rr = $i % 2 ? $r : $r + 5;
                        $d .= ($i ? 'L' : 'M').round($cx + cos($a0 + .08) * $rr, 1).' '.round($cy + sin($a0 + .08) * $rr, 1)
                            .'L'.round($cx + cos($a1 - .08) * $rr, 1).' '.round($cy + sin($a1 - .08) * $rr, 1);
                    }
                    return $d.'Z';
                };
            @endphp
            <g class="ma-gear-big" style="transform-origin: 92px 54px">
                <path d="{{ $gear(92, 54, 20, 10) }}" fill="#FED13A" class="o"/>
                <circle cx="92" cy="54" r="6" fill="{{ $F }}"/>
            </g>
            <g class="ma-gear-small" style="transform-origin: 126px 80px">
                <path d="{{ $gear(126, 80, 13, 7) }}" fill="#68AC7B" class="o"/>
                <circle cx="126" cy="80" r="4" fill="{{ $F }}"/>
            </g>
            <g class="ma-rack">
                <rect x="70" y="98" width="128" height="10" rx="2" fill="#3B8EC9" class="o"/>
                @for($i = 0; $i < 16; $i++)<path d="M{{ 72 + $i * 8 }} 98l2-5h3l2 5" fill="#3B8EC9" class="o1"/>@endfor
            </g>
            @break

        @case('angin')
            {{-- Kincir angin menghasilkan listrik untuk rumah; arus mengalir lewat kabel. --}}
            <path d="M78 104L82 44h4l4 60Z" fill="#FFFDF8" class="o"/>
            <g class="ma-spin" style="transform-origin: 84px 42px">
                @foreach([0, 120, 240] as $deg)
                    <path d="M84 42c-4-10-2-26 0-30c3 4 4 20 0 30Z" fill="#FFFDF8" class="o" transform="rotate({{ $deg }} 84 42)"/>
                @endforeach
                <circle cx="84" cy="42" r="4.5" fill="#E66858" class="o1"/>
            </g>
            <path d="M90 102Q120 112 150 100" fill="none" stroke="{{ $F }}" stroke-width="2.4"/>
            <path d="M90 102Q120 112 150 100" fill="none" stroke="#FED13A" stroke-width="2.4" stroke-dasharray="4 6" class="ma-flow"/>
            <rect x="146" y="74" width="44" height="32" fill="#FDF4E3" class="o"/>
            <path d="M140 76l28-22 28 22Z" fill="#E66858" class="o"/>
            <rect x="154" y="84" width="14" height="12" fill="#FED13A" class="o1 ma-glow"/>
            <rect x="174" y="88" width="9" height="18" fill="{{ $F }}"/>
            @break

        @case('surya')
            {{-- Cahaya matahari mengenai panel, listriknya menyalakan lampu rumah. --}}
            <g class="ma-glow">
                <circle cx="46" cy="32" r="13" fill="#FED13A" class="o"/>
                @foreach([0, 45, 90, 135, 180, 225, 270, 315] as $deg)
                    <path d="M46 13v-6" stroke="#FED13A" stroke-width="3.4" stroke-linecap="round" transform="rotate({{ $deg }} 46 32)"/>
                @endforeach
            </g>
            @foreach([[64, 44], [58, 54], [72, 38]] as [$sx, $sy])
                <circle cx="{{ $sx }}" cy="{{ $sy }}" r="2.6" fill="#FED13A" class="ma-photon" style="animation-delay: {{ $loop->index * .6 }}s"/>
            @endforeach
            <path d="M98 82v18" class="o" stroke-width="3"/>
            <path d="M76 52h56l-10 30H66Z" fill="#3B8EC9" class="o"/>
            <path d="M94 52l-10 30M113 52l-10 30M71 67h56" stroke="#FFFDF8" stroke-width="1.4" opacity=".8"/>
            <path d="M100 102Q126 112 150 102" fill="none" stroke="{{ $F }}" stroke-width="2.4"/>
            <path d="M100 102Q126 112 150 102" fill="none" stroke="#FED13A" stroke-width="2.4" stroke-dasharray="4 6" class="ma-flow"/>
            <rect x="146" y="74" width="44" height="32" fill="#FDF4E3" class="o"/>
            <path d="M140 76l28-22 28 22Z" fill="#E66858" class="o"/>
            <rect x="154" y="84" width="14" height="12" fill="#FED13A" class="o1 ma-glow"/>
            <rect x="174" y="88" width="9" height="18" fill="{{ $F }}"/>
            @break

        @case('baterai')
            {{-- Baterai terisi pada siang hari, lalu menyalakan lampu jalan desa. --}}
            <rect x="64" y="40" width="44" height="64" rx="7" fill="#FFFDF8" class="o"/>
            <rect x="77" y="33" width="18" height="7" rx="2" fill="{{ $F }}"/>
            <clipPath id="{{ $uid }}-batt"><rect x="70" y="46" width="32" height="52" rx="3"/></clipPath>
            <g clip-path="url(#{{ $uid }}-batt)"><rect x="70" y="46" width="32" height="52" fill="#68AC7B" class="ma-fill"/></g>
            <path d="M89 52l-9 18h8l-5 16 14-21h-8l5-13Z" fill="#FED13A" class="o1"/>
            <path d="M108 98Q136 110 160 98" fill="none" stroke="{{ $F }}" stroke-width="2.4"/>
            <path d="M108 98Q136 110 160 98" fill="none" stroke="#FED13A" stroke-width="2.4" stroke-dasharray="4 6" class="ma-flow"/>
            <path d="M166 106V34h18" fill="none" class="o" stroke-width="4"/>
            <path d="M176 34h20l-4 8h-12Z" fill="{{ $F }}" class="o"/>
            <path d="M180 46l-8 46h28l-8-46Z" fill="#FED13A" fill-opacity=".28" class="ma-glow"/>
            <circle cx="186" cy="44" r="4" fill="#FED13A" class="o1"/>
            @break

        @case('tumbuh')
            {{-- Bertambah dua kali lipat tiap langkah: 1, 2, 4, 8. --}}
            @foreach([[64, 1], [98, 2], [132, 4], [166, 8]] as $i => [$bx, $n])
                <rect x="{{ $bx }}" y="{{ 102 - $n * 9 }}" width="22" height="{{ $n * 9 }}" rx="3" fill="{{ ['#68AC7B', '#398B60', '#3B8EC9', '#E66858'][$i] }}" class="o ma-bar" style="animation-delay: {{ $i * .25 }}s"/>
            @endforeach
            <path d="M58 98C100 96 130 84 150 66S176 26 186 20" fill="none" stroke="{{ $F }}" stroke-width="2.6" stroke-dasharray="150" class="ma-draw" style="--ma-len:150"/>
            <circle cx="186" cy="20" r="4.6" fill="#FED13A" class="o1 ma-pop"/>
            @break

        @case('timbangan')
            {{-- Timbangan seimbang: kotak x di kiri sama berat dengan tiga anak timbangan di kanan. --}}
            <path d="M110 104h20l-4-6h-12Z" fill="{{ $F }}" class="o"/>
            <path d="M120 98V40" class="o" stroke-width="4"/>
            <g class="ma-rock-small" style="transform-origin: 120px 40px">
                <path d="M68 40H172" class="o" stroke-width="4"/>
                <circle cx="120" cy="40" r="5" fill="#FED13A" class="o1"/>
                <path d="M72 40l-14 34M72 40l14 34M168 40l-14 34M168 40l14 34" stroke="{{ $F }}" stroke-width="1.4"/>
                <path d="M52 74h40a20 8 0 0 1-40 0Z" fill="#68AC7B" class="o"/>
                <path d="M148 74h40a20 8 0 0 1-40 0Z" fill="#68AC7B" class="o"/>
                <rect x="62" y="54" width="20" height="20" rx="3" fill="#FED13A" class="o"/>
                <text x="72" y="69" text-anchor="middle" font-family="serif" font-style="italic" font-weight="700" font-size="14" fill="{{ $F }}">x</text>
                @foreach([154, 166, 178] as $wx)
                    <path d="M{{ $wx - 5 }} 74l2-10h6l2 10Z" fill="#E66858" class="o1"/>
                @endforeach
            </g>
            @break

        @case('matematika')
            {{-- Grafik fungsi tergambar di papan koordinat. --}}
            <path d="M76 92v12M164 92v12" class="o" stroke-width="3"/>
            <rect x="56" y="14" width="128" height="80" rx="6" fill="#FFFDF8" class="o"/>
            <path d="M68 82H174M76 86V22" stroke="{{ $F }}" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M80 26C96 80 112 82 124 70S148 30 170 34" fill="none" stroke="#398B60" stroke-width="3.4" stroke-linecap="round" stroke-dasharray="130" class="ma-draw" style="--ma-len:130"/>
            <path d="M80 74L170 40" stroke="#E66858" stroke-width="2" stroke-dasharray="4 4" stroke-linecap="round"/>
            <circle cx="124" cy="70" r="4.4" fill="#FED13A" class="o1 ma-pop"/>
            @break

        @case('trigono')
            {{-- Mengukur tinggi menara dari jauh: sudut pandang dan segitiga siku-siku. --}}
            <rect x="150" y="26" width="30" height="80" fill="#FDF4E3" class="o"/>
            <path d="M146 26h38l-19-14Z" fill="#E66858" class="o"/>
            @foreach([40, 58, 76] as $wy)<rect x="160" y="{{ $wy }}" width="10" height="10" fill="#3B8EC9" class="o1"/>@endforeach
            <circle cx="60" cy="74" r="6" fill="#FED13A" class="o"/>
            <path d="M60 80v16M60 96l-6 10M60 96l6 10M60 86l-7 6M60 86h8" fill="none" class="o" stroke-width="2.6"/>
            <path d="M68 84L165 26V84Z" fill="#398B60" fill-opacity=".15"/>
            <path d="M68 84L165 26" stroke="{{ $F }}" stroke-width="2" stroke-dasharray="5 4"/>
            <path d="M68 84H165" stroke="{{ $F }}" stroke-width="2"/>
            <path d="M157 84v-8h8" fill="none" stroke="{{ $F }}" stroke-width="1.6"/>
            <path d="M90 84a22 22 0 0 0-3-11" fill="none" stroke="#FED13A" stroke-width="4" stroke-linecap="round" class="ma-glow"/>
            @break

        @case('statistik')
            {{-- Data dan rata-ratanya: satu nilai ekstrem menarik garis rata-rata ke atas. --}}
            @foreach([[62, 22], [84, 30], [106, 26], [128, 34], [150, 28], [172, 76]] as $i => [$bx, $h])
                <rect x="{{ $bx }}" y="{{ 102 - $h }}" width="16" height="{{ $h }}" rx="2.5" fill="{{ $i === 5 ? '#E66858' : '#398B60' }}" class="o ma-bar" style="animation-delay: {{ $i * .15 }}s"/>
            @endforeach
            <path d="M54 66H196" stroke="#FED13A" stroke-width="3.4" stroke-dasharray="7 5" stroke-linecap="round"/>
            <path d="M54 74H196" stroke="{{ $F }}" stroke-width="1.6" stroke-dasharray="3 4" opacity=".55"/>
            @break

        @case('dadu')
            {{-- Dua dadu dilempar; jumlah 7 paling sering muncul. --}}
            @php
                $face = fn ($x, $y, $pips) => collect($pips)->map(fn ($p) => '<circle cx="'.($x + $p[0] * 7).'" cy="'.($y + $p[1] * 7).'" r="2.4" fill="#123F30"/>')->implode('');
            @endphp
            <g class="ma-toss">
                <rect x="52" y="54" width="34" height="34" rx="7" fill="#FFFDF8" class="o"/>
                {!! $face(69, 71, [[-1, -1], [0, 0], [1, 1]]) !!}
            </g>
            <g class="ma-toss" style="animation-delay:.3s">
                <rect x="94" y="62" width="34" height="34" rx="7" fill="#FFFDF8" class="o" transform="rotate(12 111 79)"/>
                <g transform="rotate(12 111 79)">{!! $face(111, 79, [[-1, -1], [1, -1], [-1, 1], [1, 1]]) !!}</g>
            </g>
            @foreach([1, 2, 3, 4, 5, 6, 5, 4, 3, 2, 1] as $i => $n)
                <rect x="{{ 140 + $i * 6 }}" y="{{ 102 - $n * 9 }}" width="5" height="{{ $n * 9 }}" rx="1.4" fill="{{ $n === 6 ? '#FED13A' : '#398B60' }}" stroke="{{ $F }}" stroke-width="1.1" class="ma-bar" style="animation-delay: {{ $i * .08 }}s"/>
            @endforeach
            @break

        @case('komposisi')
            {{-- M11-01 Komposisi dan Invers Fungsi: tiga kios mesin berantai (x → ×2 → +3) dan panah balik invers. --}}
            <rect x="44" y="96" width="152" height="10" rx="4" fill="#68AC7B" class="o"/>
            <path d="M84 72H100M140 72H156" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <path d="M84 72H100M140 72H156" stroke="#FED13A" stroke-width="2" stroke-dasharray="3 4" class="ma-flow"/>
            {{-- Kios 1: masukan buku --}}
            <rect x="48" y="48" width="38" height="48" rx="6" fill="#3B8EC9" class="o"/>
            <rect x="52" y="42" width="30" height="8" rx="2" fill="#FED13A" class="o1"/>
            <rect x="54" y="56" width="26" height="22" rx="3" fill="{{ $F }}"/>
            <text x="67" y="72" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="13" fill="#FFFDF8">x</text>
            <circle cx="77" cy="87" r="3" fill="#FED13A" class="o1"/>
            {{-- Kios 2: kali dua --}}
            <rect x="101" y="48" width="38" height="48" rx="6" fill="#398B60" class="o"/>
            <rect x="105" y="42" width="30" height="8" rx="2" fill="#FED13A" class="o1"/>
            <rect x="107" y="56" width="26" height="22" rx="3" fill="{{ $F }}"/>
            <text x="120" y="71" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="11" fill="#FFFDF8">×2</text>
            <circle cx="130" cy="87" r="3" fill="#FFFDF8" class="o1"/>
            {{-- Kios 3: tambah tiga --}}
            <rect x="154" y="48" width="38" height="48" rx="6" fill="#E66858" class="o"/>
            <rect x="158" y="42" width="30" height="8" rx="2" fill="#FED13A" class="o1"/>
            <rect x="160" y="56" width="26" height="22" rx="3" fill="{{ $F }}"/>
            <text x="173" y="71" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="11" fill="#FFFDF8">+3</text>
            <circle cx="183" cy="87" r="3" fill="#FED13A" class="o1 ma-glow"/>
            {{-- Panah balik invers melengkung di atas --}}
            <path d="M174 36C150 18 92 18 68 36" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-dasharray="5 4" stroke-linecap="round" class="ma-draw" style="--ma-len:120"/>
            <path d="M75 30l-8 7 10 2" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="120" cy="22" r="4" fill="#FED13A" class="o1 ma-pop"/>
            @break

        @case('matriks')
            {{-- M11-02 Matriks: rak gudang koperasi 2×2 dalam kurung siku besar. --}}
            <rect x="52" y="96" width="136" height="9" rx="4" fill="#68AC7B" class="o"/>
            {{-- Kurung siku matriks --}}
            <path d="M62 24H50V94H62M178 24H190V94H178" fill="none" stroke="{{ $F }}" stroke-width="4.5" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- 4 petak rak 2×2 --}}
            @foreach([[64, 28, '#3B8EC9', '5', 0], [124, 28, '#68AC7B', '4', 1], [64, 62, '#398B60', '3', 2], [124, 62, '#E66858', '5', 3]] as [$mx, $my, $mc, $mv, $mi])
                <rect x="{{ $mx }}" y="{{ $my }}" width="52" height="30" rx="5" fill="{{ $mc }}" class="o"/>
                {{-- Tumpukan buku mini --}}
                @for($b = 0; $b < 3; $b++)
                    <rect x="{{ $mx + 6 + $b * 4 }}" y="{{ $my + 7 }}" width="3" height="16" rx="1" fill="#FFFDF8" stroke="{{ $F }}" stroke-width=".9"/>
                @endfor
                <rect x="{{ $mx + 22 }}" y="{{ $my + 6 }}" width="18" height="18" rx="3" fill="{{ $F }}"/>
                <text x="{{ $mx + 31 }}" y="{{ $my + 20 }}" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="11" fill="#FFFDF8">{{ $mv }}</text>
                <circle cx="{{ $mx + 46 }}" cy="{{ $my + 15 }}" r="2.8" fill="#FED13A" class="o1{{ $mi === 0 || $mi === 3 ? ' ma-glow' : '' }}"/>
            @endforeach
            @break

        @case('transformasi')
            {{-- M11-03 Geometri dan Transformasi: papan koordinat dengan motif batik bergeser & bercermin. --}}
            <path d="M74 96v10M166 96v10" class="o" stroke-width="3"/>
            <rect x="46" y="18" width="148" height="80" rx="7" fill="#FFFDF8" class="o"/>
            <g stroke="#68AC7B" stroke-opacity=".45" stroke-width="1">
                @for($i = 1; $i < 9; $i++)<line x1="{{ 46 + $i * 16.4 }}" y1="20" x2="{{ 46 + $i * 16.4 }}" y2="96"/>@endfor
                @for($j = 1; $j < 5; $j++)<line x1="48" y1="{{ 18 + $j * 16 }}" x2="192" y2="{{ 18 + $j * 16 }}"/>@endfor
            </g>
            {{-- Sumbu cermin tengah --}}
            <line x1="120" y1="20" x2="120" y2="96" stroke="{{ $F }}" stroke-width="2" stroke-dasharray="4 3"/>
            {{-- Motif awal (kiri, biru) --}}
            <g>
                <rect x="74" y="46" width="24" height="24" rx="3" fill="#3B8EC9" class="o" transform="rotate(45 86 58)"/>
                <circle cx="86" cy="52" r="2.2" fill="#FFFDF8"/><circle cx="86" cy="64" r="2.2" fill="#FFFDF8"/>
                <circle cx="80" cy="58" r="2.2" fill="#FFFDF8"/><circle cx="92" cy="58" r="2.2" fill="#FFFDF8"/>
            </g>
            {{-- Vektor geser --}}
            <path d="M104 58H136" stroke="{{ $F }}" stroke-width="2.8" stroke-linecap="round" stroke-dasharray="32" class="ma-draw" style="--ma-len:32"/>
            <path d="M131 53l6 5-6 5" fill="none" stroke="{{ $F }}" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            {{-- Motif hasil (kanan, koral) --}}
            <g class="ma-bob">
                <rect x="142" y="46" width="24" height="24" rx="3" fill="#E66858" class="o" transform="rotate(45 154 58)"/>
                <circle cx="154" cy="52" r="2.2" fill="#FED13A"/><circle cx="154" cy="64" r="2.2" fill="#FED13A"/>
                <circle cx="148" cy="58" r="2.2" fill="#FED13A"/><circle cx="160" cy="58" r="2.2" fill="#FED13A"/>
            </g>
            @break

        @case('sudutrangkap')
            {{-- M11-04 Trigonometri Lanjutan: dua roda bersabuk terbuka (diameter 2:1 → sudut rangkap). --}}
            <rect x="46" y="96" width="148" height="9" rx="4" fill="#68AC7B" class="o"/>
            <rect x="52" y="20" width="136" height="76" rx="6" fill="#E9F2DF" class="o"/>
            <g stroke="#68AC7B" stroke-opacity=".35" stroke-width="1">
                @for($i = 1; $i < 8; $i++)<line x1="{{ 52 + $i * 17 }}" y1="22" x2="{{ 52 + $i * 17 }}" y2="94"/>@endfor
                @for($j = 1; $j < 4; $j++)<line x1="54" y1="{{ 20 + $j * 19 }}" x2="186" y2="{{ 20 + $j * 19 }}"/>@endfor
            </g>
            {{-- Sabuk penghubung --}}
            <path d="M90 30L156 44M90 86L156 72" stroke="{{ $F }}" stroke-width="2.6" stroke-linecap="round"/>
            {{-- Roda besar (sudut t) --}}
            <circle cx="90" cy="58" r="28" fill="#FFFDF8" class="o"/>
            <circle cx="90" cy="58" r="22" fill="none" stroke="#68AC7B" stroke-width="1.6"/>
            <g class="ma-spin-slow" style="transform-origin: 90px 58px">
                <line x1="90" y1="58" x2="112" y2="58" stroke="#E66858" stroke-width="3.6" stroke-linecap="round"/>
                <circle cx="112" cy="58" r="4" fill="#FED13A" class="o1"/>
            </g>
            <circle cx="90" cy="58" r="4" fill="{{ $F }}"/>
            {{-- Roda kecil (sudut 2t) --}}
            <circle cx="156" cy="58" r="14" fill="#FFFDF8" class="o"/>
            <g class="ma-spin" style="transform-origin: 156px 58px">
                <line x1="156" y1="58" x2="167" y2="58" stroke="#E66858" stroke-width="3" stroke-linecap="round"/>
                <circle cx="167" cy="58" r="3.4" fill="#FED13A" class="o1"/>
            </g>
            <circle cx="156" cy="58" r="3" fill="{{ $F }}"/>
            @break

        @case('barisan')
            {{-- M11-05 Barisan dan Deret: tribun sekolah bertingkat (4 → 6 → 8 → 10 kursi). --}}
            <rect x="44" y="98" width="152" height="8" rx="4" fill="#68AC7B" class="o"/>
            @foreach([[0, 10, 26], [1, 8, 46], [2, 6, 66], [3, 4, 84]] as [$row, $seats, $ry])
                <rect x="{{ 48 + $row * 4 }}" y="{{ $ry + 10 }}" width="{{ 144 - $row * 8 }}" height="6" rx="2.5" fill="{{ $F }}"/>
                @php $startX = 120 - ($seats * 12) / 2; @endphp
                @for($s = 0; $s < $seats; $s++)
                    <rect x="{{ $startX + $s * 12 + 1 }}" y="{{ $ry }}" width="10" height="10" rx="2.4" fill="{{ $s % 2 === 0 ? '#3B8EC9' : '#E66858' }}" stroke="{{ $F }}" stroke-width="1.2"/>
                @endfor
            @endforeach
            <circle cx="182" cy="20" r="4.5" fill="#FED13A" class="o1 ma-glow"/>
            @break

        @case('regresi')
            {{-- M11-06 Analisis Data dan Statistika: batang pinjaman dengan garis tren regresi & prediksi. --}}
            <path d="M74 96v10M166 96v10" class="o" stroke-width="3"/>
            <rect x="46" y="18" width="148" height="80" rx="7" fill="#FFFDF8" class="o"/>
            <g stroke="#68AC7B" stroke-opacity=".35" stroke-width="1">
                @for($i = 1; $i < 8; $i++)<line x1="{{ 46 + $i * 18.5 }}" y1="20" x2="{{ 46 + $i * 18.5 }}" y2="96"/>@endfor
                @for($j = 1; $j < 5; $j++)<line x1="48" y1="{{ 18 + $j * 16 }}" x2="192" y2="{{ 18 + $j * 16 }}"/>@endfor
            </g>
            @foreach([[60, 18], [82, 26], [104, 36], [126, 42], [148, 56]] as [$bx, $bh])
                <rect x="{{ $bx }}" y="{{ 92 - $bh }}" width="14" height="{{ $bh }}" rx="2.5" fill="#3B8EC9" class="o"/>
            @endforeach
            {{-- Garis regresi linear & titik prediksi hari berikutnya --}}
            <path d="M56 76L176 34" stroke="#E66858" stroke-width="3.6" stroke-linecap="round"/>
            <circle cx="176" cy="34" r="6" fill="#FED13A" class="o ma-glow"/>
            @break

        @case('fungsi')
            {{-- T11-01 Pemrograman Lanjutan: alur fungsi berantai dengan keypad masukan & struk keluaran. --}}
            <rect x="44" y="96" width="152" height="9" rx="4" fill="#68AC7B" class="o"/>
            {{-- Blok 1: masukan + keypad --}}
            <rect x="48" y="42" width="38" height="40" rx="6" fill="#3B8EC9" class="o"/>
            <rect x="54" y="50" width="26" height="18" rx="3" fill="{{ $F }}"/>
            <text x="67" y="63" text-anchor="middle" font-family="monospace" font-weight="700" font-size="11" fill="#FFFDF8">5</text>
            <polygon points="44,82 88,82 84,96 40,96" fill="#E9F2DF" class="o1"/>
            @foreach([49, 58, 67, 76] as $kx)<rect x="{{ $kx }}" y="85" width="6" height="4" rx="1" fill="{{ $kx === 58 ? '#FED13A' : '#FFFDF8' }}" stroke="{{ $F }}" stroke-width=".8"/>@endforeach
            {{-- Konektor --}}
            <path d="M86 62H101M139 62H154" stroke="{{ $F }}" stroke-width="3"/>
            <path d="M86 62H101M139 62H154" stroke="#FED13A" stroke-width="2" stroke-dasharray="3 3" class="ma-flow"/>
            {{-- Blok 2: fungsi ×3 --}}
            <rect x="101" y="42" width="38" height="40" rx="6" fill="#398B60" class="o"/>
            <rect x="107" y="50" width="26" height="18" rx="3" fill="{{ $F }}"/>
            <text x="120" y="63" text-anchor="middle" font-family="monospace" font-weight="700" font-size="10" fill="#FFFDF8">f(x)</text>
            <rect x="108" y="34" width="24" height="7" rx="2" fill="#FED13A" class="o1"/>
            {{-- Blok 3: nilai balik + struk --}}
            <rect x="154" y="42" width="38" height="40" rx="6" fill="#E66858" class="o"/>
            <rect x="160" y="50" width="26" height="18" rx="3" fill="{{ $F }}"/>
            <text x="173" y="63" text-anchor="middle" font-family="monospace" font-weight="700" font-size="11" fill="#FFFDF8">17</text>
            <g class="ma-bob">
                <rect x="159" y="80" width="28" height="18" rx="2" fill="#FFFDF8" class="o1"/>
                <line x1="163" y1="85" x2="183" y2="85" stroke="#398B60" stroke-width="2"/>
                <line x1="163" y1="90" x2="179" y2="90" stroke="{{ $F }}" stroke-width="1.6"/>
            </g>
            @break

        @case('sensor')
            {{-- T11-02 Sensor dan Aktuator: sensor suhu, chip kalibrasi, dan pompa air kebun. --}}
            <rect x="44" y="96" width="152" height="9" rx="4" fill="#68AC7B" class="o"/>
            {{-- Kiri: tabung suhu (koral) --}}
            <rect x="48" y="74" width="40" height="22" rx="4" fill="{{ $F }}" class="o"/>
            <rect x="61" y="34" width="14" height="36" rx="7" fill="#FFFDF8" class="o"/>
            <rect x="64" y="46" width="8" height="22" rx="4" fill="#E66858" class="ma-bar"/>
            <circle cx="68" cy="70" r="8" fill="#E66858" class="o1"/>
            {{-- Garis skala --}}
            @foreach([40, 48, 56] as $sy)<line x1="53" y1="{{ $sy }}" x2="58" y2="{{ $sy }}" stroke="{{ $F }}" stroke-width="1.8"/>@endforeach
            {{-- Tengah: papan sensor hijau --}}
            <rect x="102" y="46" width="36" height="30" rx="5" fill="#398B60" class="o"/>
            <rect x="110" y="54" width="20" height="14" rx="2" fill="{{ $F }}"/>
            <circle cx="120" cy="61" r="3" fill="#FED13A" class="ma-glow"/>
            <rect x="100" y="74" width="40" height="22" rx="4" fill="{{ $F }}" class="o"/>
            {{-- Kanan: pompa biru + pancaran air --}}
            <rect x="152" y="74" width="40" height="22" rx="4" fill="{{ $F }}" class="o"/>
            <rect x="158" y="46" width="26" height="28" rx="6" fill="#3B8EC9" class="o"/>
            <path d="M184 54h10v6h-10Z" fill="{{ $F }}"/>
            <circle cx="194" cy="70" r="3.2" fill="#3B8EC9" class="o1 ma-pulse-down"/>
            {{-- Sinyal penghubung --}}
            <path d="M88 61H102M138 61H158" stroke="#FED13A" stroke-width="2.4" stroke-dasharray="3 3" class="ma-flow"/>
            @break

        @case('mikrokontroler')
            {{-- T11-03 Mikrokontroler: dial tegangan, chip IC berkaki banyak, dan kubah LED kuning. --}}
            <rect x="44" y="96" width="152" height="9" rx="4" fill="#68AC7B" class="o"/>
            {{-- Kiri: sumber tegangan kuning --}}
            <rect x="48" y="74" width="38" height="22" rx="4" fill="{{ $F }}" class="o"/>
            <rect x="57" y="46" width="20" height="28" rx="5" fill="#FED13A" class="o"/>
            <rect x="57" y="70" width="20" height="6" rx="2" fill="#FFFDF8" class="o1"/>
            {{-- Tengah: chip IC pada PCB --}}
            <rect x="96" y="34" width="48" height="42" rx="5" fill="#398B60" class="o"/>
            @foreach([42, 49, 56, 63, 70] as $py)
                <line x1="99" y1="{{ $py }}" x2="108" y2="{{ $py }}" stroke="#FFFDF8" stroke-width="2.2"/>
                <line x1="132" y1="{{ $py }}" x2="141" y2="{{ $py }}" stroke="#FFFDF8" stroke-width="2.2"/>
            @endforeach
            <rect x="108" y="42" width="24" height="26" rx="3" fill="{{ $F }}"/>
            <text x="120" y="59" text-anchor="middle" font-family="monospace" font-weight="800" font-size="9" fill="#FED13A">MCU</text>
            <rect x="96" y="74" width="48" height="22" rx="4" fill="{{ $F }}" class="o"/>
            {{-- Kanan: LED kubah kuning menyala --}}
            <rect x="154" y="74" width="38" height="22" rx="4" fill="{{ $F }}" class="o"/>
            <path d="M167 74V62M179 74V62" stroke="{{ $F }}" stroke-width="2.6"/>
            <circle cx="173" cy="50" r="18" fill="#FED13A" fill-opacity=".28" class="ma-glow"/>
            <path d="M161 58a12 12 0 1 1 24 0v6h-24Z" fill="#FED13A" class="o ma-glow"/>
            <rect x="159" y="61" width="28" height="5" rx="2" fill="#398B60" class="o1"/>
            @break

        @case('iot')
            {{-- T11-04 Internet of Things: dua stasiun antena nirkabel, gelombang radio, dan paket telemetri. --}}
            <rect x="44" y="96" width="152" height="9" rx="4" fill="#68AC7B" class="o"/>
            {{-- Node pengirim 1 (kiri) --}}
            <rect x="50" y="56" width="38" height="24" rx="5" fill="#3B8EC9" class="o"/>
            <line x1="80" y1="56" x2="80" y2="30" stroke="{{ $F }}" stroke-width="3" stroke-linecap="round"/>
            <circle cx="80" cy="28" r="3.4" fill="#FED13A" class="o1 ma-glow"/>
            @foreach([58, 69, 80] as $lx)<circle cx="{{ $lx }}" cy="68" r="2.6" fill="#FED13A" class="ma-blink" style="animation-delay:{{ ($lx - 58) * 0.03 }}s"/>@endforeach
            <rect x="48" y="80" width="42" height="16" rx="3" fill="{{ $F }}" class="o"/>
            {{-- Gelombang radio melengkung --}}
            <g fill="none" stroke="#E66858" stroke-width="2.4" stroke-linecap="round">
                <path d="M90 36a14 14 0 0 1 0 16" class="ma-glow"/>
                <path d="M96 30a22 22 0 0 1 0 28" class="ma-glow" style="animation-delay:.3s"/>
                <path d="M138 36a14 14 0 0 0 0 16" class="ma-glow" style="animation-delay:.6s"/>
            </g>
            {{-- Paket telemetri kuning melintas --}}
            <g class="ma-belt">
                <rect x="110" y="42" width="16" height="14" rx="3" fill="#FED13A" class="o1"/>
                <line x1="118" y1="42" x2="118" y2="56" stroke="{{ $F }}" stroke-width="1.5"/>
            </g>
            {{-- Gerbang penerima & papan cuaca (kanan) --}}
            <rect x="148" y="40" width="42" height="32" rx="5" fill="{{ $F }}" class="o"/>
            <text x="169" y="55" text-anchor="middle" font-family="monospace" font-weight="800" font-size="9" fill="#E9F2DF">IoT</text>
            <line x1="156" y1="63" x2="182" y2="63" stroke="#68AC7B" stroke-width="2.6" stroke-linecap="round"/>
            <rect x="146" y="74" width="46" height="22" rx="4" fill="#3B8EC9" class="o"/>
            <circle cx="158" cy="85" r="3" fill="#FED13A"/><circle cx="169" cy="85" r="3" fill="#FED13A"/><circle cx="180" cy="85" r="3" fill="#FFFDF8"/>
            @break

        @case('visualisasi')
            {{-- T11-05 Pengolahan dan Visualisasi Data: deretan kartu papan klip dengan deduplikasi. --}}
            <rect x="44" y="96" width="152" height="9" rx="4" fill="#68AC7B" class="o"/>
            @foreach([[50, 38, 'A', '4', false], [80, 38, 'B', '6', false], [110, 56, 'A', '4', true], [140, 38, 'C', '3', false], [170, 32, 'D', '8', false]] as [$cx, $cy, $cid, $cval, $dup])
                <g class="{{ $dup ? 'ma-pulse-down' : ($cid === 'D' ? 'ma-bob' : '') }}">
                    <rect x="{{ $cx }}" y="{{ $cy }}" width="24" height="{{ 96 - $cy }}" rx="4" fill="{{ $dup ? '#E66858' : '#FFFDF8' }}" class="o"/>
                    <rect x="{{ $cx + 5 }}" y="{{ $cy - 3 }}" width="14" height="6" rx="2" fill="#FED13A" class="o1"/>
                    <rect x="{{ $cx + 4 }}" y="{{ $cy + 8 }}" width="16" height="12" rx="2" fill="{{ $F }}"/>
                    <text x="{{ $cx + 12 }}" y="{{ $cy + 17 }}" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="9" fill="#FFFDF8">{{ $cid }}</text>
                    <text x="{{ $cx + 12 }}" y="{{ $cy + 34 }}" text-anchor="middle" font-family="sans-serif" font-weight="800" font-size="11" fill="{{ $dup ? '#FFFDF8' : $F }}">{{ $cval }}</text>
                </g>
            @endforeach
            @break

        @default
            {{-- Sains umum: atom dengan elektron yang mengorbit. --}}
            <circle cx="120" cy="62" r="11" fill="#E66858" class="o"/>
            @foreach([0, 60, -60] as $deg)
                <ellipse cx="120" cy="62" rx="56" ry="18" fill="none" stroke="{{ $F }}" stroke-width="2" transform="rotate({{ $deg }} 120 62)"/>
            @endforeach
            <circle cx="176" cy="62" r="5" fill="#FED13A" class="o1 ma-glow"/>
            <circle cx="92" cy="13.5" r="5" fill="#398B60" class="o1 ma-glow" style="animation-delay:1s"/>
            <circle cx="92" cy="110.5" r="5" fill="#3B8EC9" class="o1 ma-glow" style="animation-delay:2s"/>
    @endswitch
</svg>
