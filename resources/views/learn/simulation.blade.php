@extends('layouts.app')


@section('content')
@php
    $simConfig = array_diff_key((array) $module->simulation_config_json, array_flip(\App\Models\Module::INTERNAL_CONFIG));
    $isBattery = $module->engine_type === 'battery_ess_3d';
    $isDiagram = $module->engine_type === 'interactive_diagram';
    $isSolar = !$isBattery && !$isDiagram;

    $diagramInputs = is_array($simConfig['inputs'] ?? null) ? $simConfig['inputs'] : [];
    $diagramOutputs = is_array($simConfig['outputs'] ?? null) ? $simConfig['outputs'] : [];
    $diagramHotspots = is_array($simConfig['hotspots'] ?? null) ? $simConfig['hotspots'] : [];
    $diagramMission = is_array($simConfig['mission'] ?? null) ? $simConfig['mission'] : [];
    $diagramStyle = $simConfig['diagram_style'] ?? 'generic_stem';

    $missionGoalText = $module->mission_goal_text
        ?: ($diagramMission['description'] ?? $module->summary);

    $solarTargetWatts = (float) ($diagramMission['target_value'] ?? 265);
    $batteryTargetSoc = (float) ($diagramMission['target_value'] ?? 75);

    $moduleVideoDir = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $module->code));

    $hasAnidaAvatar = file_exists(public_path('images/nyakola/anida_mentor.webp'))
        || file_exists(public_path('images/nyakola/anida_mentor.png'));

    $tipsList = $simConfig['tips'] ?? [];
    if (!is_array($tipsList) || count($tipsList) === 0) {
        $tipsList = $isBattery
            ? [
                'Jaga State of Charge (SoC) berada pada rentang sehat 75%–95% saat mode MPPT agar pasokan malam Posyandu aman.',
                'Bandingkan mode MPPT (efisiensi ~96%) versus PWM (~74%) pada kondisi radiasi siang hari yang sama.',
                'Aktifkan mode Malam untuk menguji ketahanan beban kritis Posyandu ketika pasokan PV turun ke 0 W.',
            ]
            : ($isDiagram
                ? [
                    'Klik setiap titik pin komponen pada diagram untuk memahami peran fisiknya dalam sistem.',
                    'Ubah satu variabel masukan sambil menahan variabel lain untuk mengamati kelengkungan kurva keluaran.',
                    'Pastikan target misi pada tab Misi terlampaui sebelum menyimpan eksperimen.',
                ]
                : [
                    'Sudut kemiringan (Tilt Angle) paling efektif di sekitar lintang Nusantara berkisar 10°–18° menghadap lintasan matahari.',
                    'Panel tidak mendingin otomatis saat iradiasi tinggi; kenaikan suhu >45°C menurunkan tegangan Voc (thermal derating).',
                    'Klik objek 3D (Matahari, Sel P-N, Junction Box, Kontroler MPPT, Pompa) untuk membaca fungsi fisika tiap komponen.',
                ]);
    }

    // Build choreography (priority: module->video_choreography_json -> simConfig['choreography'] -> built-in Anida script)
    $rawChoreography = is_array($module->video_choreography_json) && count($module->video_choreography_json) > 0
        ? $module->video_choreography_json
        : (is_array($simConfig['choreography'] ?? null) && count($simConfig['choreography']) > 0
            ? $simConfig['choreography']
            : null);

    if (!$rawChoreography) {
        if ($isSolar) {
            $rawChoreography = [
                [
                    'babak' => 0,
                    'role' => 'opening',
                    'title' => 'Pembuka: konteks irigasi surya',
                    'duration' => 25,
                    'video' => '/videos/e11-05/00-opening.mp4',
                    'focusKey' => null,
                    'params' => ['tiltAngle' => 32, 'sunHour' => 10.0, 'temperature' => 36],
                    'caption' => 'Halo, Sahabat NYAKOLA! Bayangkan desa petani yang butuh pompa irigasi namun listrik terbatas, padahal sinar matahari melimpah. Yuk temukan solusinya lewat simulasi sel surya!',
                ],
                [
                    'babak' => 1,
                    'role' => 'babak',
                    'title' => 'Orientasi & panen foton',
                    'duration' => 15,
                    'video' => '/videos/e11-05/01-babak-1.mp4',
                    'focusKey' => 'sun',
                    'cues' => [['atPct' => 0.48, 'focusKey' => 'pv_surface']],
                    'caption' => 'Perhatikan butiran cahaya (foton) menumbuk sel silikon. Pada pukul 12:00, kemiringan panel 15°, dan suhu 26°C, daya mencapai sekitar 267 W.',
                    'params' => ['tiltAngle' => 15, 'sunHour' => 12.0, 'temperature' => 26],
                ],
                [
                    'babak' => 2,
                    'role' => 'babak',
                    'title' => 'Efek iradiasi pada arus Isc',
                    'duration' => 15,
                    'video' => '/videos/e11-05/02-babak-2.mp4',
                    'focusKey' => 'sun',
                    'cues' => [['atPct' => 0.45, 'focusKey' => 'pv_surface']],
                    'caption' => 'Saat matahari bergeser ke pukul 16:00 dan kemiringan panel 38°, cahaya berkurang sehingga arus listrik menurun dan daya turun menjadi sekitar 98 W.',
                    'params' => ['tiltAngle' => 38, 'sunHour' => 16.0, 'temperature' => 28],
                ],
                [
                    'babak' => 3,
                    'role' => 'babak',
                    'title' => 'Panas menurunkan tegangan (60°C)',
                    'duration' => 20,
                    'video' => '/videos/e11-05/03-babak-3.mp4',
                    'focusKey' => 'pv_surface',
                    'cues' => [['atPct' => 0.52, 'focusKey' => 'junction_box']],
                    'caption' => 'Saat suhu sel mencapai 60°C, tegangan menurun walau matahari kuat (thermal derating). Daya turun menjadi sekitar 200 W — ventilasi bawah panel sangat penting!',
                    'params' => ['tiltAngle' => 15, 'sunHour' => 12.5, 'temperature' => 60],
                ],
                [
                    'babak' => 4,
                    'role' => 'babak',
                    'title' => 'Titik MPPT optimal untuk misi',
                    'duration' => 15,
                    'video' => '/videos/e11-05/04-babak-4.mp4',
                    'focusKey' => 'mppt_inverter',
                    'cues' => [['atPct' => 0.48, 'focusKey' => 'pump_house']],
                    'caption' => 'Dengan kemiringan 12°, suhu 25°C, dan kontroler MPPT, daya kembali mencapai ~269 W. Pompa irigasi kembali berputar kencang! Yuk ambil alih kendali!',
                    'params' => ['tiltAngle' => 12, 'sunHour' => 12.0, 'temperature' => 25],
                ],
            ];
        } elseif ($isBattery) {
            $rawChoreography = [
                [
                    'babak' => 0,
                    'role' => 'opening',
                    'title' => 'Pembuka: konteks posyandu & ESS',
                    'duration' => 25,
                    'video' => '/videos/e12-01/00-opening.mp4',
                    'focusKey' => null,
                    'caption' => 'Halo, Sahabat NYAKOLA! Posyandu desa butuh listrik stabil untuk lampu dan kulkas vaksin, termasuk saat malam tiba. Yuk pelajari peran sistem penyimpanan energi!',
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'pwm', 'soc' => 55, 'activeLoads' => 180],
                ],
                [
                    'babak' => 1,
                    'role' => 'babak',
                    'title' => 'Panen siang & arsitektur ESS',
                    'duration' => 15,
                    'video' => '/videos/e12-01/01-babak-1.mp4',
                    'focusKey' => 'ess_sun_pv',
                    'cues' => [['atPct' => 0.5, 'focusKey' => 'battery_bank']],
                    'caption' => 'Saat siang hari, panel surya menyuplai listrik ke Posyandu sekaligus menyimpan kelebihan energi ke baterai untuk persiapan malam hari.',
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'mppt', 'soc' => 45, 'activeLoads' => 120],
                ],
                [
                    'babak' => 2,
                    'role' => 'babak',
                    'title' => 'MPPT dibanding PWM',
                    'duration' => 15,
                    'video' => '/videos/e12-01/02-babak-2.mp4',
                    'focusKey' => 'scc_controller',
                    'cues' => [['atPct' => 0.55, 'focusKey' => 'battery_bank']],
                    'caption' => 'Beralih dari MPPT ke PWM pada beban 180 W membuat arus pengisian turun menjadi hanya +1,5 A. MPPT jauh lebih optimal memanfaatkan energi panel.',
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'pwm', 'soc' => 52, 'activeLoads' => 180],
                ],
                [
                    'babak' => 3,
                    'role' => 'babak',
                    'title' => 'Otonomi malam & risiko padam',
                    'duration' => 20,
                    'video' => '/videos/e12-01/03-babak-3.mp4',
                    'focusKey' => 'battery_bank',
                    'cues' => [['atPct' => 0.45, 'focusKey' => 'posyandu_load']],
                    'caption' => 'Saat malam (PV 0 W) dengan SoC tersisa 12% dan beban 320 W, baterai cepat terkuras sehingga lampu dan kulkas vaksin terancam padam total!',
                    'params' => ['timeMode' => 'malam', 'chargerType' => 'mppt', 'soc' => 12, 'activeLoads' => 320],
                ],
                [
                    'babak' => 4,
                    'role' => 'babak',
                    'title' => 'Keseimbangan mikrogrid aman',
                    'duration' => 15,
                    'video' => '/videos/e12-01/04-babak-4.mp4',
                    'focusKey' => 'scc_controller',
                    'cues' => [['atPct' => 0.48, 'focusKey' => 'battery_bank']],
                    'caption' => 'Gunakan MPPT, atur beban 140 W, dan jaga SoC 78% agar misi berhasil! Sekarang ambil alih kendali dan coba atur sistem energimu sendiri!',
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'mppt', 'soc' => 78, 'activeLoads' => 140],
                ],
            ];
        } else {
            $lowParams = [];
            $midParams = [];
            $highParams = [];
            foreach ($diagramInputs as $inp) {
                $k = $inp['key'];
                $min = (float) ($inp['min'] ?? 0);
                $max = (float) ($inp['max'] ?? 100);
                $def = (float) ($inp['default'] ?? (($min + $max) / 2));
                $lowParams[$k] = round($min + ($max - $min) * 0.2, 1);
                $midParams[$k] = $def;
                $highParams[$k] = round($min + ($max - $min) * 0.85, 1);
            }
            $rawChoreography = [
                [
                    'babak' => 1,
                    'role' => 'babak',
                    'title' => 'Kondisi aliran rendah',
                    'duration' => 8,
                    'focusKey' => 'hotspot-0',
                    'caption' => 'Babak 1: Mengamati keluaran sistem saat variabel masukan masih rendah di tahap awal.',
                    'params' => $lowParams,
                ],
                [
                    'babak' => 2,
                    'role' => 'babak',
                    'title' => 'Kalibrasi operasi normal',
                    'duration' => 8,
                    'focusKey' => 'hotspot-1',
                    'caption' => 'Babak 2: Memasuki kondisi normal — perhatikan kurva naik seiring variabel utama dinaikkan.',
                    'params' => $midParams,
                ],
                [
                    'babak' => 3,
                    'role' => 'babak',
                    'title' => 'Keluaran tinggi menuju target',
                    'duration' => 9,
                    'focusKey' => 'hotspot-2',
                    'caption' => 'Babak 3: Mengoptimalkan seluruh masukan hingga target misi lapangan terpenuhi!',
                    'params' => $highParams,
                ],
            ];
        }
    }

    // Normalize & resolve per-stage split clips (exact 5 files: 00-opening.mp4 + 01-babak-1.mp4 .. 04-babak-4.mp4)
    $focusKeyAliases = [
        'pv_cell' => 'pv_surface',
        'mppt' => 'mppt_inverter',
        'pump' => 'pump_house',
        'controller' => 'scc_controller',
        'battery' => 'battery_bank',
        'posyandu' => 'posyandu_load',
    ];
    $defaultSolarFocus = [
        1 => ['focusKey' => 'sun', 'cues' => [['atPct' => 0.48, 'focusKey' => 'pv_surface']]],
        2 => ['focusKey' => 'sun', 'cues' => [['atPct' => 0.45, 'focusKey' => 'pv_surface']]],
        3 => ['focusKey' => 'pv_surface', 'cues' => [['atPct' => 0.52, 'focusKey' => 'junction_box']]],
        4 => ['focusKey' => 'mppt_inverter', 'cues' => [['atPct' => 0.48, 'focusKey' => 'pump_house']]],
    ];
    $defaultBatteryFocus = [
        1 => ['focusKey' => 'ess_sun_pv', 'cues' => [['atPct' => 0.5, 'focusKey' => 'battery_bank']]],
        2 => ['focusKey' => 'scc_controller', 'cues' => [['atPct' => 0.55, 'focusKey' => 'battery_bank']]],
        3 => ['focusKey' => 'battery_bank', 'cues' => [['atPct' => 0.45, 'focusKey' => 'posyandu_load']]],
        4 => ['focusKey' => 'scc_controller', 'cues' => [['atPct' => 0.48, 'focusKey' => 'battery_bank']]],
    ];

    $choreography = [];
    $hasAnyVideoClip = false;
    $babakCounter = 0;

    foreach ($rawChoreography as $idx => $stage) {
        $isOpening = ($stage['role'] ?? null) === 'opening'
            || ($stage['key'] ?? null) === 'opening'
            || (isset($stage['babak']) && (int) $stage['babak'] === 0);
        $role = $isOpening ? 'opening' : 'babak';

        if ($isOpening) {
            $bNum = 0;
        } else {
            $babakCounter++;
            $bNum = isset($stage['babak']) && (int) $stage['babak'] > 0 ? (int) $stage['babak'] : $babakCounter;
        }

        // Normalize params (e.g. legacy loadWatts -> activeLoads)
        $params = is_array($stage['params'] ?? null) ? $stage['params'] : [];
        if (isset($params['loadWatts']) && !isset($params['activeLoads'])) {
            $params['activeLoads'] = $params['loadWatts'];
        }
        if ($isOpening && $isSolar) {
            $params = ['tiltAngle' => 32, 'sunHour' => 10.0, 'temperature' => 36];
        } elseif ($isOpening && $isBattery) {
            $params = ['timeMode' => 'siang', 'chargerType' => 'pwm', 'soc' => 55, 'activeLoads' => 180];
        }

        // Normalize focusKey & inject synchronized camera cues if missing
        $focusKey = $stage['focusKey'] ?? null;
        if (is_string($focusKey) && isset($focusKeyAliases[$focusKey])) {
            $focusKey = $focusKeyAliases[$focusKey];
        }
        $cues = is_array($stage['cues'] ?? null) ? $stage['cues'] : [];
        if (!$isOpening && !$isDiagram) {
            $defaultsMap = $isSolar ? $defaultSolarFocus : $defaultBatteryFocus;
            if (isset($defaultsMap[$bNum])) {
                if (!$focusKey || ($stage['focusKey'] ?? null) !== $focusKey) {
                    $focusKey = $defaultsMap[$bNum]['focusKey'];
                }
                if (count($cues) === 0) {
                    $cues = $defaultsMap[$bNum]['cues'];
                }
            }
        }

        // Strictly resolve split clip in public/videos/{code}/ (NEVER fall back to old video outside folder!)
        $standardClip = '';
        if (!$isDiagram && $moduleVideoDir !== '') {
            $standardClip = $isOpening
                ? "videos/{$moduleVideoDir}/00-opening.mp4"
                : sprintf("videos/%s/%02d-babak-%d.mp4", $moduleVideoDir, $bNum, $bNum);
        }
        $rawClip = ltrim((string) ($stage['video'] ?? ''), '/');

        $resolvedRel = null;
        if ($standardClip !== '' && file_exists(public_path($standardClip))) {
            $resolvedRel = $standardClip;
        } elseif ($rawClip !== '' && str_starts_with($rawClip, "videos/{$moduleVideoDir}/") && file_exists(public_path($rawClip))) {
            $resolvedRel = $rawClip;
        }

        $clipExists = $resolvedRel !== null;
        $resolvedVideoUrl = $clipExists ? asset($resolvedRel) : null;
        if ($clipExists) {
            $hasAnyVideoClip = true;
        }

        // Judul tanpa awalan "Opening:" / "Babak 2:" karena label tahap sudah menyebutnya.
        $stageTitle = \Illuminate\Support\Str::ucfirst(trim((string) preg_replace('/^(Opening|Pembuka|Babak\s*\d+)\s*[:\x{2014}\x{2013}-]\s*/u', '', (string) ($stage['title'] ?? ''))));

        $choreography[] = array_merge($stage, [
            'title' => $stageTitle,
            'babak' => $bNum,
            'role' => $role,
            'focusKey' => $focusKey,
            'cues' => $cues,
            'params' => $params,
            'video_url' => $resolvedVideoUrl,
            'has_clip' => $clipExists,
            'is_split_clip' => $clipExists,
        ]);
    }
@endphp

<div id="nyakola-studio-root"
     x-data="nyakolaSimulationPage()"
     @keydown.window.escape="a11yOpen = false; escapeGuidedMode()"
     class="min-h-screen lg:h-screen lg:overflow-hidden bg-[#F3EDE0] text-nyakola-forest flex flex-col lg:flex-row relative">

    @include('learn.partials.studio-rail', [
        'readUrl' => route('learn.chapter', ['slug' => $module->slug, 'order' => $firstChapterOrder ?? 1]),
        'readLabel' => 'Baca materi bab',
    ])

    {{-- ===================================================================== --}}
    {{-- 2. MAIN WORKSPACE COLUMN (Canvas + Right Panel + Bottom Strip)        --}}
    {{-- ===================================================================== --}}
    <div class="flex-1 flex flex-col min-w-0 lg:h-full relative">

        {{-- UPPER WORKSPACE: 3D STAGE (left/center) + INSPECTOR CARD (right) --}}
        <div class="flex-1 flex flex-col lg:flex-row min-h-0 relative">

            {{-- FULL-BLEED 3D OR INTERACTIVE DIAGRAM STAGE --}}
            <div id="tour-studio-canvas" x-ref="studioStage" class="relative flex-1 min-h-[400px] lg:min-h-0 overflow-hidden bg-[#F3EDE0] hc-panel">
                @if($isDiagram)
                    {{-- Dynamic Interactive Diagram Stage --}}
                    <div class="w-full h-full flex flex-col justify-between p-4 sm:p-6 pt-20 lg:pt-20 pb-6 relative overflow-hidden">
                        <div class="flex-1 rounded-3xl bg-gradient-to-b from-[#E9F2DF] via-[#F7EFE0] to-[#E2EBD7] border border-nyakola-forest/15 relative overflow-hidden flex items-center justify-center p-4 hc-panel">
                            @if($diagramStyle === 'microhydro_schematic')
                                <svg viewBox="0 0 900 420" class="w-full h-full max-h-[360px] select-none" fill="none">
                                    <path d="M0 110 L260 110 L590 310 L900 310 L900 420 L0 420 Z" fill="#C9DEC0"/>
                                    <path d="M0 135 L250 135 L580 335 L900 335 L900 420 L0 420 Z" fill="#9BBF92" fill-opacity="0.55"/>
                                    <rect x="45" y="72" width="165" height="58" rx="12" fill="#0EA5E9" fill-opacity="0.85" stroke="#123F30" stroke-width="3"/>
                                    <text x="128" y="60" text-anchor="middle" fill="#123F30" font-size="13" font-weight="bold">Bak Penenang (Q)</text>
                                    <path d="M210 108 L595 305" stroke="#334155" stroke-width="24" stroke-linecap="round"/>
                                    <path d="M210 108 L595 305" stroke="#38BDF8" stroke-width="11" stroke-linecap="round" class="nyakola-flow-dash"/>
                                    <rect x="575" y="245" width="120" height="82" rx="14" fill="#FFFDF8" stroke="#123F30" stroke-width="3"/>
                                    <g transform="translate(612, 305)">
                                        <g class="nyakola-spin-wheel" :style="`animation-duration: ${Math.max(0.4, 5 - Math.min(4.4, (diagramPrimaryOut / 3500)))}s`">
                                            <circle cx="0" cy="0" r="24" stroke="#854D27" stroke-width="5" fill="#FED13A" fill-opacity="0.35"/>
                                            <line x1="-24" y1="0" x2="24" y2="0" stroke="#123F30" stroke-width="3"/>
                                            <line x1="0" y1="-24" x2="0" y2="24" stroke="#123F30" stroke-width="3"/>
                                            <circle cx="0" cy="0" r="5" fill="#FED13A"/>
                                        </g>
                                    </g>
                                    <text x="635" y="234" text-anchor="middle" fill="#123F30" font-size="13" font-weight="bold">Turbin crossflow</text>
                                    <path d="M695 275 Q755 245 815 272" stroke="#FED13A" stroke-width="4" class="nyakola-flow-dash"/>
                                    <g transform="translate(790, 240)">
                                        <polygon points="0,35 38,6 76,35" fill="#E66858"/>
                                        <rect x="8" y="35" width="60" height="44" rx="4" fill="#FFFDF8" stroke="#123F30" stroke-width="2.5"/>
                                        <rect x="24" y="48" width="28" height="18" rx="3" :fill="missionMet ? '#FED13A' : '#CBD5E1'"/>
                                    </g>
                                    <text x="828" y="336" text-anchor="middle" fill="#123F30" font-size="12" font-weight="bold">15 rumah desa</text>
                                </svg>
                            @else
                                <svg viewBox="0 0 900 420" class="w-full h-full max-h-[360px] select-none" fill="none">
                                    <rect x="75" y="130" width="190" height="130" rx="22" fill="#FFFDF8" stroke="#123F30" stroke-width="3"/>
                                    <text x="170" y="185" text-anchor="middle" fill="#398B60" font-size="13" font-weight="bold">MASUKAN ENERGI</text>
                                    <text x="170" y="212" text-anchor="middle" fill="#123F30" font-size="18" font-weight="bold" x-text="diagramInputs[0] ? (sim[diagramInputs[0].key] + ' ' + diagramInputs[0].unit) : '-'"></text>

                                    <path d="M265 195 L355 195" stroke="#398B60" stroke-width="5" class="nyakola-flow-dash"/>

                                    <rect x="355" y="110" width="190" height="170" rx="26" fill="#123F30"/>
                                    <text x="450" y="175" text-anchor="middle" fill="#FED13A" font-size="13" font-weight="bold">UNIT KONVERSI</text>
                                    <text x="450" y="208" text-anchor="middle" fill="#FFFDF8" font-size="22" font-weight="bold" x-text="diagramPrimaryOut.toFixed(0)"></text>
                                    <text x="450" y="232" text-anchor="middle" fill="#E9F2DF" font-size="12" x-text="diagramOutputsMeta[0]?.unit || 'Unit'"></text>

                                    <path d="M545 195 L635 195" stroke="#FED13A" stroke-width="5" class="nyakola-flow-dash"/>

                                    <rect x="635" y="130" width="190" height="130" rx="22" :fill="missionMet ? '#FED13A' : '#FFFDF8'" stroke="#123F30" stroke-width="3"/>
                                    <text x="730" y="185" text-anchor="middle" fill="#123F30" font-size="13" font-weight="bold">KELUARAN DESA</text>
                                    <text x="730" y="212" text-anchor="middle" fill="#123F30" font-size="15" font-weight="bold" x-text="missionMet ? 'TARGET TERCAPAI' : 'OPTIMALKAN INPUT'"></text>
                                </svg>
                            @endif

                            {{-- Clickable Diagram Hotspot Pins --}}
                            @foreach($diagramHotspots as $hIdx => $hs)
                                <button type="button"
                                        @click="selectDiagramHotspot({{ $hIdx }})"
                                        style="left: {{ $hs['x'] ?? 50 }}%; top: {{ $hs['y'] ?? 50 }}%; transform: translate(-50%, -50%);"
                                        :class="inspectedPart?.key === 'hotspot-{{ $hIdx }}' ? 'bg-nyakola-coral text-white border-white scale-105 shadow-xl' : 'bg-nyakola-forest/90 text-nyakola-paper border-white/50 shadow'"
                                        class="absolute px-3 py-1.5 rounded-xl border text-[11px] font-extrabold uppercase tracking-wider whitespace-nowrap transition flex items-center gap-1.5 z-10">
                                    <span class="w-2 h-2 rounded-full bg-nyakola-yellow"></span>
                                    <span>{{ $hs['title'] ?? 'Titik ' . ($hIdx + 1) }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div id="nyakola-3d-viewport" class="w-full h-full select-none"></div>
                @endif

                {{-- TOP FLOATING HEADER PILLS --}}
                <div class="absolute top-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 pointer-events-none z-20">
                    <div class="pointer-events-auto flex items-center gap-2.5 bg-nyakola-paper/95 px-3.5 py-2 rounded-2xl border border-nyakola-forest/15 shadow-sm hc-panel">
                        <x-nyakola-art name="logo-mark" alt="NYAKOLA" class="w-8 h-8 object-contain" />
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-extrabold uppercase tracking-widest px-1.5 py-0.5 rounded bg-nyakola-forest text-nyakola-yellow">{{ $module->code }}</span>
                                @if($isPreviewMode)
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-nyakola-mint text-nyakola-forest">Pratinjau {{ auth()->user()?->isAdmin() ? 'admin' : 'mentor' }}</span>
                                @else
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">{{ $isDiagram ? 'Diagram interaktif' : 'Studio 3D' }}</span>
                                @endif
                            </div>
                            <h1 class="font-display font-bold text-sm sm:text-base leading-tight text-nyakola-forest hc-ink">{{ $module->title }}</h1>
                        </div>
                    </div>

                    <div class="pointer-events-auto flex flex-wrap items-center gap-2">
                        @if($canManageModule)
                            <a href="{{ route('mentor.modules.manage', $module) }}"
                               class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-extrabold bg-white text-nyakola-forest border border-nyakola-forest/20 hover:bg-nyakola-mint shadow-sm transition">
                                ✎ Ubah bab &amp; soal
                            </a>
                        @endif

                        {{-- Mission Status Pill --}}
                        <div class="px-3 py-1.5 rounded-full text-xs font-extrabold border shadow-sm flex items-center gap-1.5 transition"
                             :class="missionMet ? 'bg-nyakola-fresh text-white border-nyakola-fresh' : 'bg-nyakola-paper/95 text-nyakola-forest border-nyakola-forest/15 hc-panel hc-ink'">
                            <span class="w-2 h-2 rounded-full" :class="missionMet ? 'bg-nyakola-yellow animate-ping' : 'bg-nyakola-coral'"></span>
                            <span x-text="missionMet ? 'Target tercapai!' : 'Target: ' + targetText"></span>
                        </div>


                        {{-- Audio Toggle --}}
                        <button type="button"
                                id="tour-sim-audio"
                                @click="togglePhysicsAudio()"
                                :class="audioActive ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper/95 text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint hc-panel hc-ink'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold shadow-sm transition">
                            <span x-text="audioActive ? '🔊 Suara aktif' : '🔇 Suara foton & arus'"></span>
                        </button>

                        {{-- Guided Mentor Video / Choreography Popup Trigger --}}
                        <button type="button"
                                id="tour-studio-video-btn"
                                @click="toggleGuidedVideo()"
                                :class="guidedOpen ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-cream hover:bg-nyakola-fresh'"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold shadow-sm transition">
                            <span x-text="guidedOpen ? '🎬 Video aktif' : '{{ $hasAnyVideoClip ? '▶ Video pengiring' : '▶ Panduan studio' }}'"></span>
                        </button>
                    </div>
                </div>

                @if(!$isDiagram)
                    {{-- 3D->2D PROJECTED FLOATING COMPONENT HOTSPOT PINS --}}
                    <div class="absolute inset-0 pointer-events-none z-10 overflow-hidden">
                        <template x-for="pin in projectedPins" :key="pin.key">
                            <button type="button"
                                    @click="selectPin(pin.key)"
                                    @mouseenter="hoverPin(pin.key)"
                                    @mouseleave="hoverPin(null)"
                                    :style="`left: ${pin.xPct}%; top: ${pin.yPct}%; transform: translate(-50%, -100%);`"
                                    :class="pin.selected
                                        ? 'bg-nyakola-coral text-white border-white scale-105 shadow-xl'
                                        : (pin.hovered ? 'bg-nyakola-yellow text-nyakola-forest border-nyakola-forest scale-105 shadow-lg' : 'bg-nyakola-forest/85 text-nyakola-paper border-white/40 shadow')"
                                    class="pointer-events-auto absolute px-2.5 py-1 rounded-lg border text-[10px] font-extrabold uppercase tracking-wider whitespace-nowrap transition duration-150 flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                <span x-text="pin.shortLabel"></span>
                            </button>
                        </template>
                    </div>
                @endif

                {{-- THERMAL / BLACKOUT BANNER WHEN WARNING OCCURS --}}
                <div x-show="warningBanner"
                     x-cloak
                     class="hidden sm:flex absolute top-16 left-3 items-center gap-2 bg-nyakola-coral text-white px-3 py-1.5 rounded-xl text-xs font-bold shadow-lg z-20">
                    <span>⚠</span>
                    <span x-text="warningBanner"></span>
                </div>

                {{-- FLOATING INSPECTED COMPONENT POPUP CARD (Desktop bottom-left, hidden while guided video open) --}}
                <div x-show="inspectedPart && !guidedOpen"
                     x-cloak
                     x-transition
                     class="hidden lg:block absolute bottom-3 left-3 max-w-sm bg-nyakola-paper/95 rounded-2xl border border-nyakola-forest/20 shadow-xl p-3.5 z-20 hc-panel">
                    <div class="flex items-start gap-3">
                        <x-nyakola-art name="bara-observing" class="w-11 h-11 object-contain shrink-0 bg-white rounded-xl p-1 border border-nyakola-forest/10" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-extrabold uppercase tracking-widest px-2 py-0.5 rounded bg-nyakola-mint text-nyakola-forest"
                                      x-text="inspectedPart?.badge || 'INSPEKSI'"></span>
                                <button type="button" @click="clearPart()" class="text-xs font-bold text-nyakola-forest/65 hover:text-nyakola-coral hc-ink">Tutup ✕</button>
                            </div>
                            <h3 class="font-display font-bold text-sm text-nyakola-forest mt-1 hc-ink" x-text="inspectedPart?.title"></h3>
                            <p class="text-[11px] font-mono font-bold text-nyakola-coral mt-0.5" x-text="inspectedPart?.spec"></p>
                            <p class="text-xs text-nyakola-ink/85 leading-relaxed mt-1 hc-muted" x-text="inspectedPart?.desc"></p>
                        </div>
                    </div>
                </div>

                {{-- ================================================================= --}}
                {{-- INTERACTIVE GUIDED MENTOR VIDEO POPUP (Desktop: inside stage,     --}}
                {{-- Cover mode for Opening/Closing, Draggable & Resizable Floating    --}}
                {{-- mode for Babak 1..4)                                              --}}
                {{-- ================================================================= --}}
                <div x-show="guidedOpen"
                     x-cloak
                     x-ref="guidedPopup"
                     :style="desktopPopupStyle"
                     :class="[
                         (isDragging || isResizing) ? 'transition-none select-none' : 'transition-all duration-300 ease-out',
                         guidedViewMode === 'cover'
                             ? 'hidden lg:flex lg:inset-3 z-40'
                             : 'hidden lg:flex z-30'
                     ]"
                     class="lg:absolute flex-col bg-[#0C2C22] text-nyakola-paper rounded-2xl shadow-2xl border-2 border-nyakola-yellow/75 overflow-hidden">

                    {{-- Minimalist Header & Drag Handle --}}
                    <div @pointerdown.stop="startDrag($event)"
                         @dblclick="togglePopupCover()"
                         :class="guidedViewMode === 'floating' ? 'cursor-grab active:cursor-grabbing touch-none' : ''"
                         class="flex items-center justify-between gap-2 px-3 py-2 bg-[#082018] border-b border-white/10 shrink-0 select-none">
                        <div class="flex items-center gap-2 min-w-0">
                            <span x-show="guidedViewMode === 'floating'" class="text-white/45 text-xs leading-none" title="Seret untuk memindahkan">⋮⋮</span>
                            <span class="w-2 h-2 rounded-full shrink-0"
                                  :class="guidedPlaying ? 'bg-nyakola-leaf animate-pulse' : (stageEnded ? 'bg-nyakola-yellow' : 'bg-white/40')"></span>
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-yellow truncate"
                                  x-text="stageHeaderLabel"></span>
                        </div>

                        <div class="flex items-center gap-1 shrink-0" @pointerdown.stop>
                            <button type="button"
                                    x-show="guidedViewMode === 'floating' && hasCustomRect"
                                    @click="resetPopupRect()"
                                    title="Kembalikan posisi & ukuran awal"
                                    class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[10px] font-bold text-white/90 transition">
                                Posisi awal
                            </button>
                            <button type="button"
                                    @click="togglePopupCover()"
                                    :title="guidedViewMode === 'cover' ? 'Perkecil ke ukuran awal' : 'Perbesar memenuhi studio'"
                                    class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-[10px] font-bold text-white transition"
                                    x-text="guidedViewMode === 'cover' ? '⤡ Default' : '⤢ Perbesar'"></button>
                            <button type="button"
                                    @click="escapeGuidedMode()"
                                    title="Tutup dan ambil alih kendali (Esc)"
                                    class="px-2 py-1 rounded-lg bg-nyakola-coral hover:brightness-110 text-white text-[10px] font-extrabold transition">
                                ✕
                            </button>
                        </div>
                    </div>

                    {{-- Main Media Area (Clean, Uncluttered, 16:9 Priority) --}}
                    <div class="relative flex-1 min-h-0 bg-[#061812] flex items-center justify-center overflow-hidden">
                        {{-- Real Split/Legacy Video Player --}}
                        <video x-ref="mentorVideo"
                               x-show="currentStageHasClip"
                               @click="guidedPlaying ? pauseGuidedVideo() : resumeOrReplay()"
                               @loadedmetadata="onVideoMetadata($event)"
                               @timeupdate="onVideoTimeUpdate($event)"
                               @ended="onVideoEnded()"
                               x-on:error="onVideoError()"
                               playsinline
                               preload="metadata"
                               class="w-full h-full object-contain bg-black cursor-pointer"></video>

                        {{-- Fallback Visual when Split Video File Has Not Been Recorded Yet --}}
                        <div x-show="!currentStageHasClip"
                             class="w-full h-full flex flex-col items-center justify-center text-center p-5 gap-3 bg-gradient-to-b from-[#0F372A] to-[#082018]">
                            <div class="relative">
                                @if($hasAnidaAvatar)
                                    <x-nyakola-art name="anida_mentor" alt="Anida Mentor Nyakola" class="w-20 h-20 rounded-2xl object-cover border-2 border-nyakola-yellow/70 shadow-lg" />
                                @else
                                    <x-nyakola-art name="raka-teaching" class="w-20 h-20 object-contain" />
                                @endif
                                <span x-show="guidedPlaying" class="absolute -bottom-1.5 -right-1.5 text-[9px] px-1.5 py-0.5 rounded-full bg-nyakola-fresh text-white font-extrabold shadow">LIVE</span>
                            </div>
                            <div class="max-w-lg space-y-1">
                                <div class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-yellow"
                                     x-text="currentStage.title || 'Video pengiring'"></div>
                                <p class="text-xs sm:text-sm text-white/95 leading-relaxed"
                                   x-text="currentStage.caption || ''"></p>
                            </div>
                        </div>

                        {{-- Subtle Minimalist Subtitle Bar (only when CC toggled on & real video playing) --}}
                        <div x-show="currentStageHasClip && showCaption && !stageEnded && currentStage.caption"
                             x-cloak
                             class="absolute inset-x-3 bottom-2.5 px-3 py-1.5 rounded-xl bg-black/75 text-white text-[11px] leading-snug text-center pointer-events-none">
                            <span x-text="currentStage.caption"></span>
                        </div>

                        {{-- Pause / End-of-Babak Reflection & Closing Challenge Overlay --}}
                        <div x-show="stageEnded"
                             x-cloak
                             x-transition.opacity
                             class="absolute inset-0 bg-[#082018]/90 flex flex-col items-center justify-center text-center p-5 gap-3 z-10">
                            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-nyakola-yellow/20 border border-nyakola-yellow/40 text-nyakola-yellow text-[10px] font-extrabold uppercase tracking-widest">
                                <span x-text="isFinalStage ? 'Penutup & tantangan' : 'Jeda pemahaman'"></span>
                            </div>

                            <h3 class="font-display font-bold text-white leading-snug"
                                :class="guidedViewMode === 'cover' ? 'text-xl max-w-lg' : 'text-sm max-w-xs'"
                                x-text="isFinalStage ? 'Sekarang giliranmu mengendalikan studio!' : (currentStage.title + ' Selesai')"></h3>

                            <p x-show="guidedViewMode === 'cover'"
                               class="text-xs sm:text-sm text-white/85 max-w-md leading-relaxed"
                               x-text="isFinalStage ? missionGoal : 'Ambil jeda sejenak untuk mengamati hasil simulasi, putar ulang jika perlu, atau lanjut ke babak berikutnya.'"></p>

                            <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                                <button type="button"
                                        x-show="activeStageIndex > 0"
                                        @click="prevStage()"
                                        class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                                    ⏮ Sebelumnya
                                </button>
                                <button type="button"
                                        @click="replayCurrentStage()"
                                        class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition">
                                    ↺ Ulangi
                                </button>
                                <button type="button"
                                        x-show="!isFinalStage"
                                        @click="nextStage()"
                                        class="px-4 py-2 rounded-xl bg-nyakola-yellow hover:brightness-95 text-nyakola-forest text-xs font-extrabold shadow transition">
                                    Lanjut babak berikutnya ⏭
                                </button>
                                <button type="button"
                                        x-show="isFinalStage"
                                        @click="escapeGuidedMode()"
                                        class="px-4 py-2 rounded-xl bg-nyakola-yellow hover:brightness-95 text-nyakola-forest text-xs font-extrabold shadow transition">
                                    Ambil alih &amp; mulai misi →
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Minimalist Control & Progress Footer --}}
                    <div class="bg-[#082018] border-t border-white/10 px-3 py-2 space-y-1.5 shrink-0">
                        {{-- Progress Bar + Dynamic Time Readout --}}
                        <div class="flex items-center gap-2">
                            <div class="flex-1 h-1.5 rounded-full bg-white/15 overflow-hidden">
                                <div class="h-full bg-nyakola-yellow transition-all duration-150"
                                     :style="`width: ${stageProgressPct}%`"></div>
                            </div>
                            <span class="font-mono text-[10px] text-white/75 shrink-0"
                                  x-text="formatSeconds(stageElapsedSec) + ' / ' + formatSeconds(stageDurationSec)"></span>
                        </div>

                        {{-- Compact Navigation & Audio Controls (Always reachable mid-video!) --}}
                        <div class="flex items-center justify-between gap-1.5 text-[11px]">
                            <div class="flex items-center gap-1">
                                <button type="button"
                                        @click="prevStage()"
                                        :disabled="activeStageIndex <= 0"
                                        title="Babak Sebelumnya"
                                        class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 disabled:opacity-35 flex items-center justify-center font-bold transition">
                                    ⏮
                                </button>
                                <button type="button"
                                        @click="guidedPlaying ? pauseGuidedVideo() : resumeOrReplay()"
                                        :title="guidedPlaying ? 'Jeda' : 'Putar / lanjutkan'"
                                        class="px-2.5 h-7 rounded-lg bg-nyakola-cream text-nyakola-forest hover:bg-white flex items-center justify-center font-extrabold transition">
                                    <span x-text="guidedPlaying ? '⏸' : '▶'"></span>
                                </button>
                                <button type="button"
                                        @click="replayCurrentStage()"
                                        title="Ulangi Babak Ini"
                                        class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center font-bold transition">
                                    ↺
                                </button>
                                <button type="button"
                                        @click="nextStage()"
                                        :disabled="isFinalStage"
                                        title="Babak Berikutnya"
                                        class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 disabled:opacity-35 flex items-center justify-center font-bold transition">
                                    ⏭
                                </button>
                            </div>

                            <div class="flex items-center gap-1">
                                {{-- Video Sound Toggle (when real video exists — zero TTS conflict!) --}}
                                <button type="button"
                                        x-show="currentStageHasClip"
                                        @click="toggleVideoMute()"
                                        :title="videoMuted ? 'Nyalakan suara video mentor' : 'Bisukan suara video mentor'"
                                        class="px-2 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-[10px] font-bold transition">
                                    <span x-text="videoMuted ? '🔇' : '🔊'"></span>
                                </button>

                                {{-- Subtitle Toggle (only when real video exists) --}}
                                <button type="button"
                                        x-show="currentStageHasClip"
                                        @click="showCaption = !showCaption"
                                        :class="showCaption ? 'bg-nyakola-yellow/25 text-nyakola-yellow' : 'bg-white/10 text-white/80'"
                                        title="Tampilkan / Sembunyikan Teks Subjudul"
                                        class="px-2 h-7 rounded-lg hover:bg-white/20 text-[10px] font-extrabold transition">
                                    CC
                                </button>

                                {{-- Optional SpeechSynthesis ONLY when no real video clip exists --}}
                                <button type="button"
                                        x-show="!currentStageHasClip"
                                        @click="toggleVoiceOver()"
                                        :class="ttsEnabled ? 'bg-nyakola-yellow/25 text-nyakola-yellow' : 'bg-white/10 text-white/80'"
                                        title="Bacakan teks narasi"
                                        class="px-2 h-7 rounded-lg hover:bg-white/20 text-[10px] font-bold transition">
                                    <span x-text="ttsEnabled ? '🗣 Suara On' : '💬 Teks'"></span>
                                </button>

                                <button type="button"
                                        @click="escapeGuidedMode()"
                                        class="px-2.5 h-7 rounded-lg bg-nyakola-coral/90 hover:bg-nyakola-coral text-white text-[10px] font-extrabold transition">
                                    Ambil alih
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Bottom-Right Manual Resize Handle (Desktop Floating Mode Only) --}}
                    <div x-show="guidedViewMode === 'floating'"
                         @pointerdown.stop="startResize($event)"
                         title="Tarik untuk mengubah ukuran jendela video"
                         class="absolute bottom-0 right-0 w-5 h-5 cursor-nwse-resize touch-none flex items-end justify-end p-1 text-nyakola-yellow/80 hover:text-nyakola-yellow z-20">
                        <svg class="w-3 h-3" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <line x1="11" y1="5" x2="5" y2="11"/>
                            <line x1="11" y1="9" x2="9" y2="11"/>
                        </svg>
                    </div>
                </div>

                {{-- BARA SOCRATIC AI ANCHORED DIRECTLY INSIDE THE 3D STAGE (Fixes Driver.js Step 4!) --}}
                <div x-show="!guidedOpen || guidedViewMode !== 'cover'"
                     x-ref="baraWrap"
                     @nk-bara-open="baraOpen = !!$event.detail.open; keepBaraInView(true)"
                     @nk-bara-scroll="keepBaraInView()"
                     class="absolute bottom-3 right-3 z-20">
                    <x-bara-ai-drawer :module="$module" :chatLogs="$chatLogs" :anchoredInStage="true" />
                </div>

            </div>

            {{-- MOBILE / TABLET STACKED GUIDED MENTOR VIDEO CARD (Zero overlap on <1024px) --}}
            <div x-show="guidedOpen"
                 x-cloak
                 class="lg:hidden mx-3 mt-2 bg-[#0C2C22] text-nyakola-paper rounded-2xl shadow-xl border-2 border-nyakola-yellow/75 overflow-hidden z-20">
                <div class="flex items-center justify-between gap-2 px-3 py-2 bg-[#082018] border-b border-white/10">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-yellow truncate" x-text="stageHeaderLabel"></span>
                    <button type="button" @click="escapeGuidedMode()" class="px-2.5 py-1 rounded-lg bg-nyakola-coral text-white text-[10px] font-extrabold">Ambil alih</button>
                </div>
                <div class="relative aspect-video bg-black flex items-center justify-center">
                    <video x-ref="mentorVideoMobile"
                           x-show="currentStageHasClip"
                           @click="guidedPlaying ? pauseGuidedVideo() : resumeOrReplay()"
                           @loadedmetadata="onVideoMetadata($event)"
                           @timeupdate="onVideoTimeUpdate($event)"
                           @ended="onVideoEnded()"
                           x-on:error="onVideoError()"
                           playsinline preload="metadata"
                           class="w-full h-full object-contain"></video>
                    <div x-show="!currentStageHasClip" class="p-4 text-center space-y-1.5">
                        <div class="text-xs font-extrabold text-nyakola-yellow" x-text="currentStage.title"></div>
                        <p class="text-xs text-white/90 leading-snug" x-text="currentStage.caption"></p>
                    </div>
                </div>
                <div class="p-2.5 bg-[#082018] space-y-2">
                    <div class="w-full h-1.5 rounded-full bg-white/15 overflow-hidden">
                        <div class="h-full bg-nyakola-yellow transition-all duration-150" :style="`width: ${stageProgressPct}%`"></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="prevStage()" :disabled="activeStageIndex <= 0" class="px-2 py-1 rounded bg-white/10 disabled:opacity-35">⏮</button>
                            <button type="button" @click="guidedPlaying ? pauseGuidedVideo() : resumeOrReplay()" class="px-3 py-1 rounded bg-nyakola-yellow text-nyakola-forest font-bold" x-text="guidedPlaying ? '⏸ Jeda' : '▶ Putar'"></button>
                            <button type="button" @click="replayCurrentStage()" class="px-2 py-1 rounded bg-white/10">↺</button>
                            <button type="button" @click="nextStage()" :disabled="isFinalStage" class="px-2 py-1 rounded bg-white/10 disabled:opacity-35">⏭</button>
                        </div>
                        <span class="font-mono text-[10px] text-white/75" x-text="formatSeconds(stageElapsedSec) + ' / ' + formatSeconds(stageDurationSec)"></span>
                    </div>
                </div>
            </div>

            {{-- MOBILE / TABLET NON-OVERLAPPING INSPECTION CARD --}}
            <div x-show="inspectedPart && !guidedOpen" x-cloak class="lg:hidden mx-3 mt-2 bg-nyakola-paper rounded-2xl border border-nyakola-forest/20 shadow p-3.5 hc-panel">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-fresh" x-text="inspectedPart?.badge || 'INSPEKSI'"></span>
                        <h3 class="font-display font-bold text-sm text-nyakola-forest hc-ink" x-text="inspectedPart?.title"></h3>
                        <p class="text-[11px] font-mono font-bold text-nyakola-coral" x-text="inspectedPart?.spec"></p>
                    </div>
                    <button type="button" @click="clearPart()" class="text-xs font-bold text-nyakola-forest/70 hc-ink">Tutup ✕</button>
                </div>
                <p class="text-xs text-nyakola-ink/85 leading-relaxed mt-1 hc-muted" x-text="inspectedPart?.desc"></p>
            </div>

            {{-- ===================================================================== --}}
            {{-- RIGHT INSPECTOR PANEL (3 TABS: Kendali & Kurva | Tips & Alat | Misi)  --}}
            {{-- ===================================================================== --}}
            <aside id="tour-studio-panel" class="lg:w-[410px] xl:w-[435px] shrink-0 p-3 flex flex-col min-h-0 bg-[#E8DFCB]/80 border-t lg:border-t-0 lg:border-l border-nyakola-forest/15 z-20 hc-panel">
                <div class="bg-nyakola-paper rounded-2xl border border-nyakola-forest/15 shadow-lg flex-1 flex flex-col min-h-0 overflow-hidden hc-panel">

                    {{-- Panel Tabs (Kurva embedded directly into Kendali!) --}}
                    <div class="grid grid-cols-3 border-b border-nyakola-forest/10 bg-[#FAF6EC] shrink-0 hc-panel">
                        <button type="button"
                                @click="rightTab = 'kendali'; $nextTick(() => redrawCurve())"
                                :class="rightTab === 'kendali' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition">
                            Kendali &amp; Kurva
                        </button>
                        <button type="button"
                                @click="rightTab = 'tips'"
                                :class="rightTab === 'tips' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition">
                            Tips &amp; Alat
                        </button>
                        <button type="button"
                                @click="rightTab = 'misi'"
                                :class="rightTab === 'misi' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition relative">
                            {{ $isPreviewMode ? 'Pratinjau' : 'Misi' }}
                            <span x-show="missionMet" class="inline-block w-2 h-2 rounded-full bg-nyakola-fresh ml-1"></span>
                        </button>
                    </div>

                    {{-- Tab Body --}}
                    <div class="flex-1 overflow-y-auto p-3.5 space-y-3 text-sm">

                        {{-- Guided Lock Notice inside Kendali --}}
                        <div x-show="isGuidedLocked"
                             x-cloak
                             class="rounded-xl bg-nyakola-cream border border-nyakola-yellow/60 px-3 py-2 flex items-center justify-between gap-2 text-xs text-nyakola-forest">
                            <span class="font-semibold">🔒 Parameter bergerak mengikuti panduan.</span>
                            <button type="button"
                                    @click="escapeGuidedMode()"
                                    class="shrink-0 px-2.5 py-1 rounded-lg bg-nyakola-coral text-white font-bold text-[11px]">
                                Ambil alih (Esc)
                            </button>
                        </div>

                        {{-- TAB 1: KENDALI PARAMETER + TELEMETRI + LIVE CURVE --}}
                        <div x-show="rightTab === 'kendali'" class="space-y-3">
                            @if($isSolar)
                                {{-- Solar Live Metrics --}}
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="rounded-xl bg-nyakola-forest text-white p-2.5">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-yellow/80">Daya Keluaran (P)</div>
                                        <div class="font-display font-bold text-xl mt-0.5"><span x-text="sim.powerOutput.toFixed(1)"></span> <span class="text-xs font-normal">W</span></div>
                                        <div class="text-[10px] text-white/75">Efisiensi: <strong x-text="sim.efficiency.toFixed(1) + '%'"></strong></div>
                                    </div>
                                    <div class="rounded-xl bg-white border border-nyakola-forest/15 p-2.5 hc-panel">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Titik MPPT</div>
                                        <div class="text-xs font-mono font-bold text-nyakola-forest mt-0.5 hc-ink">
                                            Vmp: <span x-text="sim.vmp.toFixed(1)"></span> V
                                        </div>
                                        <div class="text-xs font-mono font-bold text-nyakola-coral">
                                            Imp: <span x-text="sim.imp.toFixed(2)"></span> A
                                        </div>
                                        <div class="text-[10px] text-nyakola-ink/75 hc-muted">G: <span x-text="sim.irradiance.toFixed(0)"></span> W/m²</div>
                                    </div>
                                </div>

                                {{-- Sliders --}}
                                <div class="space-y-2.5 pt-0.5" :class="isGuidedLocked ? 'opacity-65' : ''">
                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-0.5 hc-ink">
                                            <label for="sim-tilt">1. Sudut kemiringan</label>
                                            <span class="font-mono text-nyakola-coral" x-text="Math.round(sim.tiltAngle) + '°'"></span>
                                        </div>
                                        <input id="sim-tilt" type="range" min="0" max="60" step="1"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.tiltAngle" @input="recalculate()"
                                               class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-0.5 hc-ink">
                                            <label for="sim-hour">2. Jam posisi matahari</label>
                                            <span class="font-mono text-nyakola-coral" x-text="formatHour(sim.sunHour)"></span>
                                        </div>
                                        <input id="sim-hour" type="range" min="7" max="17" step="0.25"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.sunHour" @input="recalculate()"
                                               class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-0.5 hc-ink">
                                            <label for="sim-temp">3. Suhu sel silikon</label>
                                            <span class="font-mono" :class="sim.temperature > 45 ? 'text-nyakola-coral font-extrabold' : 'text-nyakola-forest hc-ink'" x-text="Math.round(sim.temperature) + ' °C'"></span>
                                        </div>
                                        <input id="sim-temp" type="range" min="20" max="65" step="1"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.temperature" @input="recalculate()"
                                               class="w-full accent-nyakola-coral cursor-pointer disabled:cursor-not-allowed">
                                    </div>
                                </div>
                            @elseif($isBattery)
                                {{-- Battery ESS Live Metrics --}}
                                <div class="grid grid-cols-2 gap-2">
                                    <div class="rounded-xl bg-nyakola-forest text-white p-2.5">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-yellow/80">Isi baterai (SoC)</div>
                                        <div class="font-display font-bold text-xl mt-0.5"><span x-text="Math.round(sim.soc)"></span> <span class="text-xs font-normal">%</span></div>
                                        <div class="text-[10px] text-white/80">Fase: <strong x-text="sim.chargeStage"></strong></div>
                                    </div>
                                    <div class="rounded-xl bg-white border border-nyakola-forest/15 p-2.5 hc-panel">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Neraca arus</div>
                                        <div class="text-lg font-mono font-bold mt-0.5"
                                             :class="sim.netCurrent >= 0 ? 'text-nyakola-fresh' : 'text-nyakola-coral'">
                                            <span x-text="(sim.netCurrent >= 0 ? '+' : '') + sim.netCurrent.toFixed(1) + ' A'"></span>
                                        </div>
                                        <div class="text-[10px] text-nyakola-ink/75 hc-muted" x-text="sim.timeMode === 'siang' ? 'PV Menyala (Siang)' : 'PV 0W (Malam)'"></div>
                                    </div>
                                </div>

                                <div class="space-y-2.5 pt-0.5" :class="isGuidedLocked ? 'opacity-65' : ''">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <span class="block text-[11px] font-bold mb-1 hc-ink">Siklus waktu</span>
                                            <div class="grid grid-cols-2 gap-1 bg-white p-1 rounded-xl border border-nyakola-forest/15 hc-panel">
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.timeMode = 'siang'; recalculate()"
                                                        :class="sim.timeMode === 'siang' ? 'bg-nyakola-forest text-white font-bold' : 'hc-ink'"
                                                        class="py-1 rounded-lg text-xs disabled:cursor-not-allowed">☀ Siang</button>
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.timeMode = 'malam'; recalculate()"
                                                        :class="sim.timeMode === 'malam' ? 'bg-nyakola-forest text-white font-bold' : 'hc-ink'"
                                                        class="py-1 rounded-lg text-xs disabled:cursor-not-allowed">🌙 Malam</button>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="block text-[11px] font-bold mb-1 hc-ink">Kontroler SCC</span>
                                            <div class="grid grid-cols-2 gap-1 bg-white p-1 rounded-xl border border-nyakola-forest/15 hc-panel">
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.chargerType = 'mppt'; recalculate()"
                                                        :class="sim.chargerType === 'mppt' ? 'bg-nyakola-forest text-white font-bold' : 'hc-ink'"
                                                        class="py-1 rounded-lg text-xs disabled:cursor-not-allowed">MPPT</button>
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.chargerType = 'pwm'; recalculate()"
                                                        :class="sim.chargerType === 'pwm' ? 'bg-nyakola-coral text-white font-bold' : 'hc-ink'"
                                                        class="py-1 rounded-lg text-xs disabled:cursor-not-allowed">PWM</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-0.5 hc-ink">
                                            <label for="sim-soc">Kapasitas Awal Baterai (SoC)</label>
                                            <span class="font-mono text-nyakola-coral" x-text="Math.round(sim.soc) + '%'"></span>
                                        </div>
                                        <input id="sim-soc" type="range" min="5" max="100" step="1"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.soc" @input="recalculate()"
                                               class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-0.5 hc-ink">
                                            <label for="sim-loads">Beban Posyandu Desa (W)</label>
                                            <span class="font-mono text-nyakola-coral" x-text="Math.round(sim.activeLoads) + ' W'"></span>
                                        </div>
                                        <input id="sim-loads" type="range" min="40" max="360" step="10"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.activeLoads" @input="recalculate()"
                                               class="w-full accent-nyakola-coral cursor-pointer disabled:cursor-not-allowed">
                                    </div>
                                </div>
                            @else
                                {{-- Dynamic Interactive Diagram Live Metrics & Inputs --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <template x-for="(out, oIdx) in diagramOutputsMeta" :key="'out-' + oIdx">
                                        <div :class="oIdx === 0 ? 'bg-nyakola-forest text-white' : 'bg-white border border-nyakola-forest/15 text-nyakola-forest hc-panel hc-ink'" class="rounded-xl p-2.5">
                                            <div class="text-[10px] font-bold uppercase tracking-wider opacity-80" x-text="out.label"></div>
                                            <div class="font-display font-bold text-lg mt-0.5">
                                                <span x-text="Number(diagramOutputs[out.key] ?? 0).toFixed(1)"></span>
                                                <span class="text-xs font-normal" x-text="out.unit"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="space-y-2.5 pt-0.5" :class="isGuidedLocked ? 'opacity-65' : ''">
                                    <template x-for="(inp, iIdx) in diagramInputs" :key="'inp-' + inp.key">
                                        <div>
                                            <div class="flex justify-between text-xs font-bold mb-0.5 hc-ink">
                                                <label :for="'dyn-' + inp.key" x-text="(iIdx + 1) + '. ' + inp.label"></label>
                                                <span class="font-mono text-nyakola-coral" x-text="Number(sim[inp.key] ?? 0).toFixed(1) + ' ' + inp.unit"></span>
                                            </div>
                                            <input :id="'dyn-' + inp.key" type="range" :min="inp.min" :max="inp.max" :step="inp.step || 1"
                                                   :disabled="isGuidedLocked"
                                                   x-model.number="sim[inp.key]" @input="recalculate()"
                                                   class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                        </div>
                                    </template>
                                </div>
                            @endif

                            {{-- EMBEDDED REAL-TIME CURVE RIGHT INSIDE KENDALI! --}}
                            <div class="rounded-xl border border-nyakola-forest/15 bg-[#FAF6EC] p-2 space-y-1.5 hc-panel">
                                <div class="flex items-center justify-between px-1">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/80 hc-ink">
                                        {{ $isSolar ? 'Kurva I-V & P-V langsung' : ($isBattery ? 'Kurva Neraca arus (I_net vs SoC)' : 'Kurva respons keluaran') }}
                                    </span>
                                    @if($isSolar)
                                        <span class="text-[10px] font-mono text-nyakola-ink/75 hc-muted">
                                            Voc <strong x-text="sim.voc.toFixed(1) + 'V'"></strong> · Isc <strong x-text="sim.isc.toFixed(1) + 'A'"></strong>
                                        </span>
                                    @elseif($isBattery)
                                        <span class="text-[10px] font-mono text-nyakola-ink/75 hc-muted" x-text="sim.chargerType.toUpperCase() + ' · ' + sim.chargeStage"></span>
                                    @else
                                        <span class="text-[10px] font-mono text-nyakola-ink/75 truncate max-w-[170px] hc-muted" x-text="(diagramOutputsMeta[0]?.key || 'OUT') + ' = ' + (diagramOutputsMeta[0]?.formula || '-')"></span>
                                    @endif
                                </div>
                                <canvas id="nyakola-live-curve" class="w-full h-[155px] rounded-lg block"></canvas>
                            </div>

                            {{-- Instant Feedback & Reset --}}
                            <div class="rounded-xl bg-nyakola-mint/70 border border-nyakola-forest/15 p-2.5 flex items-center justify-between gap-2 hc-panel">
                                <span class="text-[11px] font-medium text-nyakola-forest leading-snug hc-ink" x-text="statusSummary"></span>
                                <button type="button"
                                        :disabled="isGuidedLocked"
                                        @click="resetDefaults()"
                                        class="shrink-0 px-2.5 py-1 rounded-lg bg-white border border-nyakola-forest/20 text-[11px] font-bold hover:bg-nyakola-mint disabled:opacity-40 hc-panel hc-ink">
                                    Setel ulang
                                </button>
                            </div>
                        </div>

                        {{-- TAB 2: TIPS & DAFTAR KOMPONEN --}}
                        <div x-show="rightTab === 'tips'" x-cloak class="space-y-3">
                            <div class="space-y-2">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Panduan percobaan</div>
                                @foreach($tipsList as $tip)
                                    <div class="flex gap-2 items-start bg-white rounded-xl p-2.5 border border-nyakola-forest/10 text-xs hc-panel">
                                        <span class="w-5 h-5 rounded-full bg-nyakola-yellow text-nyakola-forest font-bold flex items-center justify-center shrink-0 text-[10px]">{{ $loop->iteration }}</span>
                                        <p class="text-nyakola-ink/85 leading-relaxed hc-ink">{{ $tip }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="rounded-xl bg-white border border-nyakola-forest/15 p-3 space-y-1.5 text-xs hc-panel">
                                <div class="font-bold text-nyakola-forest uppercase tracking-wider text-[10px] hc-ink">Persamaan fisika</div>
                                @if($isSolar)
                                    <p class="font-mono text-[11px] bg-nyakola-paper px-2.5 py-1.5 rounded-lg hc-panel">P = Vmp × Imp × [1 - 0.0045 × (T - 25)]</p>
                                @elseif($isBattery)
                                    <p class="font-mono text-[11px] bg-nyakola-paper px-2.5 py-1.5 rounded-lg hc-panel">I_net = (P_pv × eff_SCC - P_beban) / 48V</p>
                                @else
                                    <p class="font-mono text-[11px] bg-nyakola-paper px-2.5 py-1.5 rounded-lg hc-panel" x-text="(diagramOutputsMeta[0]?.key || 'OUT') + ' = ' + (diagramOutputsMeta[0]?.formula || '-')"></p>
                                @endif
                            </div>

                            <div class="pt-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 mb-2 hc-muted">Klik untuk fokus ke komponen</div>
                                <div class="flex flex-wrap gap-1.5">
                                    @if($isDiagram)
                                        @foreach($diagramHotspots as $hIdx => $hs)
                                            <button type="button"
                                                    @click="selectDiagramHotspot({{ $hIdx }})"
                                                    :class="inspectedPart?.key === 'hotspot-{{ $hIdx }}' ? 'bg-nyakola-coral text-white' : 'bg-white text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint hc-panel hc-ink'"
                                                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition">{{ $hs['title'] ?? 'Titik ' . ($hIdx + 1) }}</button>
                                        @endforeach
                                    @else
                                        <template x-for="pin in projectedPins" :key="'list-' + pin.key">
                                            <button type="button"
                                                    @click="selectPin(pin.key)"
                                                    :class="pin.selected ? 'bg-nyakola-coral text-white' : 'bg-white text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint hc-panel hc-ink'"
                                                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition"
                                                    x-text="pin.shortLabel"></button>
                                        </template>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- TAB 3: MISI PRAKTIKUM / PRATINJAU STAF --}}
                        <div x-show="rightTab === 'misi'" x-cloak class="space-y-3.5">
                            @if($isPreviewMode)
                                <div class="rounded-xl p-4 border border-nyakola-fresh/25 bg-nyakola-mint space-y-2 hc-panel">
                                    <div class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-fresh">Pratinjau {{ auth()->user()?->isAdmin() ? 'admin' : 'mentor' }}</div>
                                    <h3 class="font-display font-bold text-sm text-nyakola-forest">Uji coba studio tanpa mencatat progres siswa</h3>
                                    <p class="text-xs text-nyakola-ink/85 leading-relaxed">
                                        Kamu bisa mencoba semua pengatur, kurva, komponen 3D, dan video pengiring. Tidak ada progres siswa yang berubah.
                                    </p>
                                </div>

                                <div class="rounded-xl p-3.5 border bg-white border-nyakola-forest/15 space-y-1 hc-panel">
                                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70">Target misi mandiri di modul ini</div>
                                    <div class="text-xs font-bold text-nyakola-forest" x-text="targetText"></div>
                                    <p class="text-xs text-nyakola-ink/80 leading-relaxed">{{ $missionGoalText }}</p>
                                </div>

                                <div class="space-y-2">
                                    @if($canManageModule)
                                        <a href="{{ route('mentor.modules.manage', $module) }}"
                                           class="w-full py-2.5 rounded-xl bg-nyakola-forest text-nyakola-yellow font-display font-bold text-sm flex items-center justify-center gap-2 hover:bg-nyakola-forest/90 transition">
                                            ✎ Ubah bab &amp; soal modul ini
                                        </a>
                                    @endif
                                    <a href="{{ route('learn.overview', $module->slug) }}"
                                       class="w-full py-2.5 rounded-xl bg-white border border-nyakola-forest/20 text-nyakola-forest font-bold text-xs flex items-center justify-center gap-2 hover:bg-nyakola-mint transition">
                                        ← Ringkasan modul
                                    </a>
                                </div>
                            @else
                                <div class="rounded-xl p-4 border hc-panel"
                                     :class="missionMet ? 'bg-nyakola-mint border-nyakola-leaf' : 'bg-white border-nyakola-forest/15'">
                                    <div class="flex items-center gap-2 mb-1.5">
                                        <x-nyakola-art name="raka-celebrate" class="w-10 h-10 object-contain" />
                                        <div>
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 hc-muted">{{ $diagramMission['title'] ?? 'Misi mandiri' }}</span>
                                            <h3 class="font-display font-bold text-sm text-nyakola-forest hc-ink" x-text="missionMet ? 'Syarat misi terpenuhi' : 'Capai target operasi aman'"></h3>
                                        </div>
                                    </div>
                                    <p class="text-xs text-nyakola-ink/85 leading-relaxed hc-muted">{{ $missionGoalText }}</p>
                                </div>

                                <button type="button"
                                        @click="submitMission()"
                                        :disabled="savingMission || !missionMet"
                                        :class="missionMet ? 'bg-nyakola-forest hover:bg-nyakola-forest/90 text-nyakola-yellow shadow-md' : 'bg-nyakola-mint text-nyakola-forest/60 cursor-not-allowed'"
                                        class="w-full py-3 rounded-xl font-display font-bold text-sm transition flex items-center justify-center gap-2">
                                    <span x-show="!savingMission" x-text="missionMet ? 'Simpan misi & lanjut ke Evaluasi →' : 'Target misi belum tercapai'"></span>
                                    <span x-show="savingMission">Menyimpan telemetry...</span>
                                </button>

                                <p x-show="missionFeedback"
                                   x-text="missionFeedback"
                                   :class="missionFeedbackError ? 'text-nyakola-coral' : 'text-nyakola-fresh'"
                                   class="text-xs font-semibold text-center"></p>
                            @endif
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        {{-- ===================================================================== --}}
        {{-- 3. BOTTOM HORIZONTAL CHOREOGRAPHY STRIP                               --}}
        {{-- ===================================================================== --}}
        <footer class="lg:h-20 bg-[#FAF6EC] border-t border-nyakola-forest/15 px-3 sm:px-5 py-2 flex items-center gap-3 overflow-x-auto shrink-0 z-20 hc-panel">
            <div class="hidden md:flex flex-col shrink-0 pr-3 border-r border-nyakola-forest/15">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-forest/70 hc-muted">Video pengiring</span>
                <span class="font-display font-bold text-xs text-nyakola-forest hc-ink" x-text="choreography.length + ' bagian video'"></span>
            </div>

            <div class="flex items-center gap-2 flex-1">
                <template x-for="(stage, idx) in choreography" :key="'stage-' + idx">
                    <button type="button"
                            @click="startGuidedVideo(idx)"
                            :class="activeStageIndex === idx && guidedOpen
                                ? 'bg-white border-nyakola-coral ring-2 ring-nyakola-coral/25 shadow-sm hc-panel'
                                : 'bg-nyakola-paper/80 border-nyakola-forest/15 hover:bg-white hc-panel'"
                            class="flex items-center gap-2 px-2.5 py-1.5 rounded-xl border text-left transition min-w-[175px] max-w-[225px] shrink-0">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] font-extrabold shrink-0"
                              :class="activeStageIndex === idx && guidedPlaying ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-yellow'"
                              x-text="stage.role === 'opening' ? '▶' : (stage.role === 'closing' ? '✓' : (stage.babak || (idx + 1)))"></span>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold text-nyakola-forest truncate hc-ink" x-text="stage.title"></div>
                            <div class="text-[10px] text-nyakola-ink/70 truncate hc-muted"
                                 x-text="activeStageIndex === idx && guidedPlaying ? '▶ Berjalan...' : (stage.role === 'opening' ? 'Perkenalan modul' : (stage.role === 'closing' ? 'Penutupan & misi' : 'Klik putar babak'))"></div>
                        </div>
                    </button>
                </template>
            </div>

            <div class="hidden xl:flex items-center gap-2 shrink-0 pl-2">
                <button type="button"
                        @click="guidedOpen ? escapeGuidedMode() : startGuidedVideo(0)"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition"
                        :class="guidedOpen ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-yellow'">
                    <span x-text="guidedOpen ? 'Ambil alih (Esc)' : '▶ Mulai panduan'"></span>
                </button>
            </div>
        </footer>
    </div>
</div>

@if(!$isDiagram)
<script src="https://cdn.jsdelivr.net/npm/three@0.158.0/build/three.min.js"></script>
{{-- Gaya Studio NYAKOLA yang sama dengan paket modul: toon tiga tingkat, kontur forest, label bagian. --}}
<script src="{{ asset('js/nyakola-studio-look.js') }}"></script>
@endif
<script src="{{ asset('js/nyakola-audio.js') }}?v={{ filemtime(public_path('js/nyakola-audio.js')) }}"></script>
<script src="{{ asset('js/nyakola-studio-3d.js') }}?v={{ filemtime(public_path('js/nyakola-studio-3d.js')) }}"></script>
<script>
function nyakolaSimulationPage() {
    const dynInputs = @js($diagramInputs);
    const dynDefaults = {};
    dynInputs.forEach((inp) => {
        dynDefaults[inp.key] = Number(inp.default ?? inp.min ?? 10);
    });

    const solarTargetWatts = @js($solarTargetWatts);
    const batteryTargetSoc = @js($batteryTargetSoc);

    return {
        engineType: @js($module->engine_type),
        simConfig: @js($simConfig),
        choreography: @js($choreography),
        diagramInputs: dynInputs,
        diagramOutputsMeta: @js($diagramOutputs),
        diagramHotspots: @js($diagramHotspots),
        diagramMission: @js($diagramMission),
        diagramOutputs: {},
        diagramPrimaryOut: 0,
        missionGoal: @js($missionGoalText),
        rightTab: 'kendali',
        activeCam: 'isometrik',
        a11yOpen: false,

        audioActive: false,
        inspectedPart: null,
        projectedPins: [],

        // Guided Mentor Video Pengiring state (Split-clip + Dynamic Duration + Draggable/Resizable)
        guidedOpen: false,
        guidedPlaying: false,
        guidedViewMode: 'floating', // 'cover' | 'floating'
        stageEnded: false,
        baraOpen: false,
        studentOverridden: false,
        showCaption: false,
        videoMuted: false,
        ttsEnabled: false,
        clipBroken: false,
        activeStageIndex: 0,
        stageElapsedSec: 0,
        stageDurationSec: 15,
        stageProgressPct: 0,
        playToken: 0,
        firedCues: {},
        guidedTimer: null,
        sliderAnimRaf: null,

        // Desktop Floating Popup Geometry (clamped inside #tour-studio-canvas)
        popupRect: { x: 14, y: 80, width: 390, height: 270 },
        hasCustomRect: false,
        isDragging: false,
        isResizing: false,
        dragStart: { px: 0, py: 0, x: 0, y: 0, w: 0, h: 0 },
        stageResizeObserver: null,

        savingMission: false,
        missionFeedback: '',
        missionFeedbackError: false,
        warningBanner: '',

        sim: Object.assign({
            tiltAngle: 32,
            sunHour: 10.0,
            irradiance: 720,
            temperature: 36,
            voc: 40.3,
            isc: 6.0,
            vmp: 32.6,
            imp: 5.5,
            powerOutput: 170.0,
            efficiency: 16.3,
            timeMode: 'siang',
            chargerType: 'pwm',
            soc: 55,
            activeLoads: 180,
            chargeStage: 'BULK',
            netCurrent: 1.5,
        }, dynDefaults, @js($initialSimState ?? [])),

        get isSolarEngine() {
            return this.engineType !== 'battery_ess_3d' && this.engineType !== 'interactive_diagram';
        },

        get isGuidedLocked() {
            return this.guidedPlaying && !this.studentOverridden;
        },

        get currentStage() {
            return this.choreography[this.activeStageIndex] || this.choreography[0] || {};
        },

        get currentStageHasClip() {
            return Boolean(this.currentStage && this.currentStage.has_clip && this.currentStage.video_url && !this.clipBroken);
        },

        get isFinalStage() {
            return this.activeStageIndex >= this.choreography.length - 1;
        },

        get stageHeaderLabel() {
            const st = this.currentStage || {};
            if (st.role === 'opening') {
                return 'Pembuka · ' + (st.title || 'Perkenalan modul');
            }
            if (st.role === 'closing') {
                return 'Penutupan · ' + (st.title || 'Misi mandiri');
            }
            const totalBabak = this.choreography.filter((c) => c.role === 'babak').length || this.choreography.length;
            const num = st.babak || (this.activeStageIndex + 1);
            return 'Babak ' + num + '/' + totalBabak + ' · ' + (st.title || '');
        },

        get desktopPopupStyle() {
            if (this.guidedViewMode === 'cover') {
                return '';
            }
            return `left: ${Math.round(this.popupRect.x)}px; top: ${Math.round(this.popupRect.y)}px; width: ${Math.round(this.popupRect.width)}px; height: ${Math.round(this.popupRect.height)}px;`;
        },

        get missionMet() {
            if (this.isSolarEngine) {
                return Number(this.sim.powerOutput) >= solarTargetWatts && Number(this.sim.temperature) <= 50;
            }
            if (this.engineType === 'interactive_diagram') {
                const targetKey = this.diagramMission.target_output || (this.diagramOutputsMeta[0]?.key || 'OUT');
                const targetVal = Number(this.diagramMission.target_value ?? 5000);
                return Number(this.diagramOutputs[targetKey] ?? this.diagramPrimaryOut) >= targetVal;
            }
            return this.sim.chargerType === 'mppt'
                && Number(this.sim.soc) >= batteryTargetSoc
                && Number(this.sim.soc) <= 95
                && !this.warningBanner;
        },

        get targetText() {
            if (this.isSolarEngine) {
                return 'Daya ≥ ' + Math.round(solarTargetWatts) + ' W & T ≤ 50°C';
            }
            if (this.engineType === 'interactive_diagram') {
                const targetKey = this.diagramMission.target_output || (this.diagramOutputsMeta[0]?.key || 'OUT');
                const targetMeta = this.diagramOutputsMeta.find((o) => o.key === targetKey) || this.diagramOutputsMeta[0];
                const unit = targetMeta?.unit || 'Unit';
                return targetKey + ' ≥ ' + Number(this.diagramMission.target_value ?? 5000).toLocaleString('id-ID') + ' ' + unit;
            }
            return 'MPPT · SoC ' + Math.round(batteryTargetSoc) + '–95% & Aman';
        },

        get statusSummary() {
            if (this.isSolarEngine) {
                if (this.sim.temperature > 50) {
                    return 'Suhu tinggi (>50°C) menurunkan tegangan Voc (thermal derating).';
                }
                if (this.sim.powerOutput >= solarTargetWatts) {
                    return 'Optimal! Daya pompa irigasi melampaui target misi ' + Math.round(solarTargetWatts) + ' W.';
                }
                return 'Atur sudut tilt (~12°), jam 12:00, dan suhu sejuk untuk daya ≥ ' + Math.round(solarTargetWatts) + ' W.';
            }
            if (this.engineType === 'interactive_diagram') {
                return this.missionMet
                    ? 'Luar biasa! Konfigurasi variabelmu memenuhi target misi modul.'
                    : 'Sesuaikan parameter masukan hingga mencapai target misi modul.';
            }
            if (this.warningBanner) {
                return this.warningBanner;
            }
            if (this.sim.chargerType !== 'mppt') {
                return 'Aktifkan kontroler MPPT agar efisiensi konversi daya panel lebih optimal.';
            }
            if (this.sim.soc < batteryTargetSoc) {
                return 'Naikkan SoC baterai ke minimal ' + Math.round(batteryTargetSoc) + '% untuk cadangan malam aman.';
            }
            return this.sim.netCurrent >= 0
                ? 'Mikrogrid sehat! Surplus arus pengisian sedang mengisi baterai LiFePO4.'
                : 'Baterai sedang menyuplai kebutuhan listrik Posyandu (mode pelepasan).';
        },

        init() {
            this.sim.timeMode = String(this.sim.timeMode || this.sim.time_of_day || 'siang').toLowerCase() === 'malam' ? 'malam' : 'siang';
            this.sim.chargerType = String(this.sim.chargerType || this.sim.charger_type || 'pwm').toLowerCase() === 'mppt' ? 'mppt' : 'pwm';
            if (Number(this.sim.activeLoads || 0) < 40) {
                const rawUnits = Number(this.sim.activeLoads || 2);
                this.sim.activeLoads = Math.min(360, Math.max(40, rawUnits < 15 ? rawUnits * 60 : rawUnits));
            }
            this.recalculate(false);

            this.$nextTick(() => {
                if (this.engineType !== 'interactive_diagram' && window.NyakolaStudio) {
                    window.NyakolaStudio.init(
                        'nyakola-3d-viewport',
                        this.engineType,
                        this.sim,
                        (part) => {
                            this.inspectedPart = part;
                        },
                        (pins) => {
                            this.projectedPins = pins;
                        }
                    );
                }
                this.resetPopupRect();
                this.redrawCurve();

                if (typeof ResizeObserver !== 'undefined' && this.$refs.studioStage) {
                    this.stageResizeObserver = new ResizeObserver(() => {
                        this.clampPopupRect();
                        if (this.rightTab === 'kendali') {
                            this.redrawCurve();
                        }
                    });
                    this.stageResizeObserver.observe(this.$refs.studioStage);
                }
            });

            window.addEventListener('resize', () => {
                this.keepBaraInView();
                this.clampPopupRect();
                if (this.rightTab === 'kendali') {
                    this.redrawCurve();
                }
            });

            window.addEventListener('pagehide', () => {
                this.clearGuidedTimers();
                if (window.NyakolaAudio && typeof window.NyakolaAudio.setDucked === 'function') {
                    window.NyakolaAudio.setDucked(false);
                }
                if (window.NyakolaStudio && typeof window.NyakolaStudio.dispose === 'function') {
                    window.NyakolaStudio.dispose();
                }
            });

            window.getNyakolaSimSnapshot = () => ({
                module: @js($module->code),
                engine: this.engineType,
                ...this.sim,
                loadWatts: this.sim.activeLoads,
                diagramOutputs: this.diagramOutputs,
                blackout: Boolean(this.warningBanner),
                missionMet: this.missionMet,
            });
        },

        selectDiagramHotspot(idx) {
            const hs = this.diagramHotspots[idx];
            if (!hs) return;
            this.inspectedPart = {
                key: 'hotspot-' + idx,
                title: hs.title || 'Komponen',
                badge: 'KOMPONEN SISTEM',
                spec: 'Titik inspeksi #' + (idx + 1),
                desc: hs.desc || '',
            };
        },

        recalculate(syncAudio = true) {
            if (this.isSolarEngine) {
                const tilt = Number(this.sim.tiltAngle || 0);
                const hour = Number(this.sim.sunHour || 12);
                const temp = Number(this.sim.temperature || 25);

                const hourDelta = Math.abs(hour - 12);
                const sunFactor = Math.max(0.08, Math.cos((hourDelta / 5.5) * (Math.PI / 2)));
                const tiltFactor = Math.max(0.45, Math.cos(((tilt - 12) * Math.PI) / 180));
                const rawIrr = 1040 * sunFactor * tiltFactor;

                this.sim.irradiance = Number(Math.max(50, rawIrr).toFixed(1));
                const tempDerate = 1 - Math.max(0, temp - 25) * 0.0045;
                const vocBase = 41.8 * (1 - (temp - 25) * 0.0032);
                const iscBase = 8.4 * (this.sim.irradiance / 1000);

                this.sim.voc = Number(Math.max(12, vocBase).toFixed(1));
                this.sim.isc = Number(iscBase.toFixed(2));
                this.sim.vmp = Number((this.sim.voc * 0.81).toFixed(1));
                this.sim.imp = Number((this.sim.isc * 0.91).toFixed(2));

                const power = this.sim.vmp * this.sim.imp * Math.max(0.5, tempDerate);
                this.sim.powerOutput = Number(Math.max(0, power).toFixed(1));
                this.sim.efficiency = Number(Math.min(24, (this.sim.powerOutput / Math.max(1, this.sim.irradiance * 1.45)) * 100).toFixed(1));
                this.warningBanner = temp > 50 ? 'Suhu sel ' + Math.round(temp) + '°C: tegangan turun (thermal derating)' : '';
            } else if (this.engineType === 'interactive_diagram') {
                const resMap = {};
                this.diagramOutputsMeta.forEach((out) => {
                    const val = window.NyakolaSafeMath ? window.NyakolaSafeMath.eval(out.formula || '0', this.sim) : 0;
                    resMap[out.key] = Number(Number.isFinite(val) ? val.toFixed(2) : 0);
                });
                this.diagramOutputs = resMap;
                const firstKey = this.diagramOutputsMeta[0]?.key;
                this.diagramPrimaryOut = firstKey ? Number(resMap[firstKey] ?? 0) : 0;
                this.warningBanner = '';
            } else {
                const isDay = this.sim.timeMode === 'siang';
                const eff = this.sim.chargerType === 'mppt' ? 0.96 : 0.74;
                const pvWatts = isDay ? 340 * eff : 0;
                const loads = Number(this.sim.activeLoads || 0);
                const netWatts = pvWatts - loads;

                this.sim.netCurrent = Number((netWatts / 48).toFixed(2));
                const soc = Number(this.sim.soc || 50);

                if (this.sim.netCurrent < 0) {
                    this.sim.chargeStage = 'DISCHARGE';
                } else if (soc < 80) {
                    this.sim.chargeStage = 'BULK';
                } else if (soc < 95) {
                    this.sim.chargeStage = 'ABSORPTION';
                } else {
                    this.sim.chargeStage = 'FLOAT';
                }

                if (!isDay && soc <= 10) {
                    this.warningBanner = 'Posyandu padam! SoC kritis ≤ 10% di malam hari';
                } else if (!isDay && soc <= 15 && loads >= 240) {
                    this.warningBanner = 'Risiko padam! SoC kritis ≤ 15% dan beban berat di malam hari';
                } else if (soc >= 96 && this.sim.netCurrent > 0.8) {
                    this.warningBanner = 'Risiko kelebihan isi! SoC > 95%, aktifkan pembatasan BMS';
                } else {
                    this.warningBanner = '';
                }
            }

            if (this.engineType !== 'interactive_diagram' && window.NyakolaStudio) {
                window.NyakolaStudio.updateState(this.sim);
            }
            if (this.rightTab === 'kendali') {
                this.redrawCurve();
            }
            if (syncAudio && window.NyakolaAudio) {
                window.NyakolaAudio.update({
                    irradiance: this.engineType === 'interactive_diagram' ? 850 : this.sim.irradiance,
                    powerWatts: this.engineType === 'interactive_diagram' ? Math.min(260, this.diagramPrimaryOut / 50) : this.sim.powerOutput,
                    currentAmps: this.isSolarEngine ? this.sim.imp : (this.engineType === 'battery_ess_3d' ? this.sim.netCurrent : 6),
                    temperature: this.sim.temperature,
                    timeMode: this.sim.timeMode,
                    warning: Boolean(this.warningBanner),
                });
            }
        },

        redrawCurve() {
            if (window.NyakolaStudio) {
                const payload = this.engineType === 'interactive_diagram'
                    ? {
                        ...this.sim,
                        _diagramMeta: {
                            primaryInput: this.diagramInputs[0] || null,
                            primaryOutput: this.diagramOutputsMeta[0] || null,
                            currentOut: this.diagramPrimaryOut,
                        },
                    }
                    : this.sim;
                window.NyakolaStudio.drawCurve('nyakola-live-curve', this.engineType, payload);
            }
        },

        formatHour(val) {
            const totalMins = Math.round(Number(val) * 60);
            const hrs = Math.floor(totalMins / 60);
            const mins = totalMins % 60;
            return String(hrs).padStart(2, '0') + ':' + String(mins).padStart(2, '0');
        },

        formatSeconds(sec) {
            const s = Math.max(0, Math.floor(Number(sec) || 0));
            const m = Math.floor(s / 60);
            const r = s % 60;
            return m + ':' + String(r).padStart(2, '0');
        },

        setCam(preset) {
            this.activeCam = preset;
            if (window.NyakolaStudio) {
                window.NyakolaStudio.setCameraPreset(preset);
            }
        },

        selectPin(key) {
            if (window.NyakolaStudio) {
                window.NyakolaStudio.focusByKey(key);
            }
        },

        hoverPin(key) {
            if (window.NyakolaStudio) {
                window.NyakolaStudio.setHoveredKey(key);
            }
        },

        clearPart() {
            this.inspectedPart = null;
            if (window.NyakolaStudio) {
                window.NyakolaStudio.clearInspection();
            }
        },

        togglePhysicsAudio() {
            this.audioActive = !this.audioActive;
            if (window.NyakolaAudio) {
                window.NyakolaAudio.setMuted(!this.audioActive);
                if (this.audioActive) {
                    this.recalculate(true);
                }
            }
        },

        // =====================================================================
        // ACTIVE VIDEO ELEMENT HELPER (desktop vs mobile breakpoint)
        // =====================================================================
        getActiveVideoEl() {
            return window.innerWidth >= 1024 ? this.$refs.mentorVideo : this.$refs.mentorVideoMobile;
        },

        stopAllVideoElements() {
            [this.$refs.mentorVideo, this.$refs.mentorVideoMobile].forEach((v) => {
                if (v) {
                    try { v.pause(); } catch (_) {}
                }
            });
            if (window.NyakolaAudio && typeof window.NyakolaAudio.setDucked === 'function') {
                window.NyakolaAudio.setDucked(false);
            }
        },

        // =====================================================================
        // DESKTOP FLOATING POPUP DRAG & RESIZE (Strictly Clamped to Stage)
        // =====================================================================
        getStageBounds() {
            const el = this.$refs.studioStage;
            if (!el) return { w: 800, h: 520 };
            return { w: el.clientWidth || 800, h: el.clientHeight || 520 };
        },

        resetPopupRect() {
            const { w, h } = this.getStageBounds();
            const pad = 12;
            const defaultW = Math.max(300, Math.min(410, Math.round(w * 0.44)));
            const defaultH = Math.max(220, Math.min(315, Math.round(defaultW * 0.62 + 86)));
            this.popupRect = {
                x: pad,
                y: Math.max(64, h - defaultH - pad),
                width: Math.min(defaultW, Math.max(280, w - pad * 2)),
                height: Math.min(defaultH, Math.max(200, h - pad * 2)),
            };
            this.hasCustomRect = false;
        },

        clampPopupRect() {
            const { w, h } = this.getStageBounds();
            const pad = 12;
            const minW = 280;
            const minH = 210;
            const maxW = Math.max(minW, w - pad * 2);
            const maxH = Math.max(minH, h - pad * 2);

            const clampedW = Math.max(minW, Math.min(maxW, this.popupRect.width));
            const clampedH = Math.max(minH, Math.min(maxH, this.popupRect.height));
            const clampedX = Math.max(pad, Math.min(w - clampedW - pad, this.popupRect.x));
            const clampedY = Math.max(pad, Math.min(h - clampedH - pad, this.popupRect.y));

            this.popupRect = { x: clampedX, y: clampedY, width: clampedW, height: clampedH };
        },

        togglePopupCover() {
            if (this.guidedViewMode === 'cover') {
                this.guidedViewMode = 'floating';
                if (!this.hasCustomRect) {
                    this.resetPopupRect();
                } else {
                    this.clampPopupRect();
                }
            } else {
                this.guidedViewMode = 'cover';
            }
        },

        startDrag(e) {
            if (this.guidedViewMode !== 'floating' || window.innerWidth < 1024) return;
            if (e.button !== 0) return;

            this.isDragging = true;
            this.dragStart = {
                px: e.clientX,
                py: e.clientY,
                x: this.popupRect.x,
                y: this.popupRect.y,
                w: this.popupRect.width,
                h: this.popupRect.height,
            };

            const target = e.currentTarget;
            try { target.setPointerCapture(e.pointerId); } catch (_) {}

            const onMove = (ev) => {
                if (!this.isDragging) return;
                this.popupRect.x = this.dragStart.x + (ev.clientX - this.dragStart.px);
                this.popupRect.y = this.dragStart.y + (ev.clientY - this.dragStart.py);
                this.clampPopupRect();
                this.hasCustomRect = true;
            };
            const onUp = () => {
                this.isDragging = false;
                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', onUp);
                window.removeEventListener('pointercancel', onUp);
            };
            window.addEventListener('pointermove', onMove);
            window.addEventListener('pointerup', onUp);
            window.addEventListener('pointercancel', onUp);
        },

        startResize(e) {
            if (this.guidedViewMode !== 'floating' || window.innerWidth < 1024) return;
            if (e.button !== 0) return;

            this.isResizing = true;
            this.dragStart = {
                px: e.clientX,
                py: e.clientY,
                x: this.popupRect.x,
                y: this.popupRect.y,
                w: this.popupRect.width,
                h: this.popupRect.height,
            };

            const target = e.currentTarget;
            try { target.setPointerCapture(e.pointerId); } catch (_) {}

            const onMove = (ev) => {
                if (!this.isResizing) return;
                this.popupRect.width = this.dragStart.w + (ev.clientX - this.dragStart.px);
                this.popupRect.height = this.dragStart.h + (ev.clientY - this.dragStart.py);
                this.clampPopupRect();
                this.hasCustomRect = true;
            };
            const onUp = () => {
                this.isResizing = false;
                window.removeEventListener('pointermove', onMove);
                window.removeEventListener('pointerup', onUp);
                window.removeEventListener('pointercancel', onUp);
            };
            window.addEventListener('pointermove', onMove);
            window.addEventListener('pointerup', onUp);
            window.addEventListener('pointercancel', onUp);
        },

        // =====================================================================
        // INTERACTIVE SPLIT-VIDEO GUIDED CHOREOGRAPHY ENGINE
        // =====================================================================
        toggleGuidedVideo() {
            if (this.guidedOpen) {
                this.escapeGuidedMode();
            } else {
                this.startGuidedVideo(0);
            }
        },

        /** Di ponsel, gulir halaman secukupnya supaya kepala, kolom tulis, dan tombol panel Bara tampak penuh. */
        keepBaraInView(force = false) {
            const run = () => {
                const wrap = this.$refs.baraWrap;
                if (!this.baraOpen || !wrap || window.innerWidth >= 1024) return;
                const box = wrap.getBoundingClientRect();
                if (force || box.top < 0 || box.bottom > window.innerHeight) {
                    window.scrollBy({ top: Math.round(box.bottom + 12 - window.innerHeight), behavior: 'instant' });
                }
            };
            this.$nextTick(() => requestAnimationFrame(() => {
                run();
                setTimeout(run, 120); // sesudah tinggi panel menetap, misalnya saat papan ketik terbuka
            }));
        },

        startGuidedVideo(stageIndex = 0) {
            if (!this.choreography.length) return;
            const bounded = Math.max(0, Math.min(this.choreography.length - 1, stageIndex));
            this.guidedOpen = true;
            this.studentOverridden = false;
            this.activeStageIndex = bounded;
            this.loadAndPlayStage(bounded);
        },

        loadAndPlayStage(stageIndex) {
            const stage = this.choreography[stageIndex];
            if (!stage) return;

            this.playToken++;
            const myToken = this.playToken;

            this.clearGuidedTimers();
            this.stopAllVideoElements();
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }

            this.activeStageIndex = stageIndex;
            this.stageEnded = false;
            this.clipBroken = false;
            this.guidedPlaying = true;
            this.stageElapsedSec = 0;
            this.stageDurationSec = Math.max(3, Number(stage.duration) || 15);
            this.stageProgressPct = 0;
            this.firedCues = {};

            // Dynamic Cover vs Floating view mode!
            if (stage.role === 'opening' || stage.role === 'closing') {
                this.guidedViewMode = 'cover';
            } else {
                this.guidedViewMode = 'floating';
                if (!this.hasCustomRect) {
                    this.$nextTick(() => this.resetPopupRect());
                } else {
                    this.$nextTick(() => this.clampPopupRect());
                }
            }

            // Focus 3D / Diagram hotspot for this babak (or reset to full isometric on opening!)
            if (stage.focusKey) {
                if (this.engineType === 'interactive_diagram' && String(stage.focusKey).startsWith('hotspot-')) {
                    this.selectDiagramHotspot(Number(stage.focusKey.replace('hotspot-', '')));
                } else if (window.NyakolaStudio) {
                    window.NyakolaStudio.focusByKey(stage.focusKey);
                }
            } else if (stage.role === 'opening' && window.NyakolaStudio) {
                window.NyakolaStudio.clearInspection();
                window.NyakolaStudio.setCameraPreset('isometrik');
                this.activeCam = 'isometrik';
            }

            // Smoothly interpolate simulation parameters to match mentor narration
            const target = stage.params || {};
            if (target.timeMode) this.sim.timeMode = target.timeMode;
            if (target.chargerType) this.sim.chargerType = target.chargerType;
            if (Object.keys(target).length > 0) {
                this.smoothInterpolateTo(target, 2200);
            }

            if (stage.has_clip && stage.video_url) {
                this.$nextTick(() => {
                    if (myToken !== this.playToken) return;
                    const v = this.getActiveVideoEl();
                    if (!v) {
                        this.runFallbackStageTimer(myToken, 0);
                        return;
                    }
                    v.muted = this.videoMuted;
                    if (v.getAttribute('data-stage-src') !== stage.video_url) {
                        v.setAttribute('data-stage-src', stage.video_url);
                        v.src = stage.video_url;
                        v.load();
                    }
                    try { v.currentTime = 0; } catch (_) {}

                    if (window.NyakolaAudio && typeof window.NyakolaAudio.setDucked === 'function') {
                        window.NyakolaAudio.setDucked(!this.videoMuted);
                    }

                    const playPromise = v.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch((err) => {
                            if (myToken !== this.playToken) return;
                            if (err && err.name === 'NotAllowedError') {
                                // Browser blocked unmuted autoplay; retry muted cleanly
                                this.videoMuted = true;
                                v.muted = true;
                                v.play().catch(() => {
                                    if (myToken === this.playToken) {
                                        this.clipBroken = true;
                                        this.runFallbackStageTimer(myToken, 0);
                                    }
                                });
                            }
                        });
                    }
                });
            } else {
                // No video clip yet: optional TTS only if user turned it on, plus smooth timed caption progress
                if (this.ttsEnabled && 'speechSynthesis' in window && stage.caption) {
                    const u = new SpeechSynthesisUtterance(stage.caption);
                    u.lang = 'id-ID';
                    u.rate = 1.02;
                    window.speechSynthesis.speak(u);
                }
                this.runFallbackStageTimer(myToken, 0);
            }
        },

        processStageCues(progressFrac) {
            const stage = this.currentStage;
            if (!stage || !Array.isArray(stage.cues) || !stage.cues.length) return;
            stage.cues.forEach((cue, idx) => {
                if (this.firedCues[idx]) return;
                const threshold = Number(cue.atPct ?? 0.5);
                if (progressFrac >= threshold) {
                    this.firedCues[idx] = true;
                    if (cue.focusKey) {
                        if (this.engineType === 'interactive_diagram' && String(cue.focusKey).startsWith('hotspot-')) {
                            this.selectDiagramHotspot(Number(cue.focusKey.replace('hotspot-', '')));
                        } else if (window.NyakolaStudio) {
                            window.NyakolaStudio.focusByKey(cue.focusKey);
                        }
                    }
                    if (cue.params && Object.keys(cue.params).length > 0) {
                        if (cue.params.timeMode) this.sim.timeMode = cue.params.timeMode;
                        if (cue.params.chargerType) this.sim.chargerType = cue.params.chargerType;
                        this.smoothInterpolateTo(cue.params, 1600);
                    }
                }
            });
        },

        runFallbackStageTimer(token, resumeFromSec = 0) {
            this.clearGuidedTimers();
            const durationMs = Math.max(3, this.stageDurationSec) * 1000;
            const startedAt = performance.now() - (resumeFromSec * 1000);

            this.guidedTimer = setInterval(() => {
                if (token !== this.playToken || !this.guidedPlaying || this.studentOverridden) {
                    this.clearGuidedTimers();
                    return;
                }
                const elapsedMs = performance.now() - startedAt;
                this.stageElapsedSec = Math.min(this.stageDurationSec, elapsedMs / 1000);
                const frac = Math.min(1, elapsedMs / durationMs);
                this.stageProgressPct = frac * 100;
                this.processStageCues(frac);

                if (elapsedMs >= durationMs) {
                    this.clearGuidedTimers();
                    this.finishCurrentStage(token);
                }
            }, 80);
        },

        onVideoMetadata(e) {
            const v = e.target;
            if (v && Number.isFinite(v.duration) && v.duration > 0) {
                this.stageDurationSec = v.duration;
            }
        },

        onVideoTimeUpdate(e) {
            if (!this.guidedPlaying) return;
            const v = e.target;
            if (!v || !Number.isFinite(v.duration) || v.duration <= 0) return;
            this.stageDurationSec = v.duration;
            this.stageElapsedSec = v.currentTime;
            const frac = Math.min(1, v.currentTime / v.duration);
            this.stageProgressPct = frac * 100;
            this.processStageCues(frac);
        },

        onVideoEnded() {
            this.finishCurrentStage(this.playToken);
        },

        onVideoError() {
            if (!this.guidedOpen || !this.guidedPlaying) return;
            this.clipBroken = true;
            this.runFallbackStageTimer(this.playToken, this.stageElapsedSec || 0);
        },

        finishCurrentStage(token) {
            if (token !== this.playToken) return;
            this.guidedPlaying = false;
            this.stageEnded = true;
            this.stageProgressPct = 100;
            this.stageElapsedSec = this.stageDurationSec;
            this.clearGuidedTimers();
            this.stopAllVideoElements();

            // At the end of the final babak, automatically expand into Penutup & tantangan!
            if (this.isFinalStage) {
                this.guidedViewMode = 'cover';
            }
        },

        pauseGuidedVideo() {
            this.guidedPlaying = false;
            this.clearGuidedTimers();
            this.stopAllVideoElements();
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        },

        resumeOrReplay() {
            if (this.stageEnded || this.stageProgressPct >= 99) {
                this.replayCurrentStage();
                return;
            }
            this.guidedPlaying = true;
            this.studentOverridden = false;
            const myToken = this.playToken;

            if (this.currentStageHasClip) {
                const v = this.getActiveVideoEl();
                if (v) {
                    v.muted = this.videoMuted;
                    if (window.NyakolaAudio && typeof window.NyakolaAudio.setDucked === 'function') {
                        window.NyakolaAudio.setDucked(!this.videoMuted);
                    }
                    v.play().catch(() => {});
                }
            } else {
                this.runFallbackStageTimer(myToken, this.stageElapsedSec || 0);
            }
        },

        replayCurrentStage() {
            this.loadAndPlayStage(this.activeStageIndex);
        },

        prevStage() {
            if (this.activeStageIndex > 0) {
                this.loadAndPlayStage(this.activeStageIndex - 1);
            }
        },

        nextStage() {
            if (this.activeStageIndex + 1 < this.choreography.length) {
                this.loadAndPlayStage(this.activeStageIndex + 1);
            }
        },

        toggleVideoMute() {
            this.videoMuted = !this.videoMuted;
            const v = this.getActiveVideoEl();
            if (v) {
                v.muted = this.videoMuted;
            }
            if (window.NyakolaAudio && typeof window.NyakolaAudio.setDucked === 'function') {
                window.NyakolaAudio.setDucked(this.guidedPlaying && !this.videoMuted);
            }
        },

        toggleVoiceOver() {
            if (this.currentStageHasClip) return;
            this.ttsEnabled = !this.ttsEnabled;
            if (!this.ttsEnabled && 'speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            } else if (this.ttsEnabled && this.guidedPlaying && 'speechSynthesis' in window && this.currentStage.caption) {
                window.speechSynthesis.cancel();
                const u = new SpeechSynthesisUtterance(this.currentStage.caption);
                u.lang = 'id-ID';
                u.rate = 1.02;
                window.speechSynthesis.speak(u);
            }
        },

        escapeGuidedMode() {
            if (!this.guidedOpen && !this.guidedPlaying) return;
            this.playToken++;
            this.guidedPlaying = false;
            this.stageEnded = false;
            this.studentOverridden = true;
            this.guidedOpen = false;
            this.clearGuidedTimers();
            this.stopAllVideoElements();
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
            if (window.NyakolaAudio && typeof window.NyakolaAudio.playEscape === 'function') {
                window.NyakolaAudio.playEscape();
            }
        },

        smoothInterpolateTo(targetParams, durationMs = 1500) {
            if (this.sliderAnimRaf) {
                cancelAnimationFrame(this.sliderAnimRaf);
            }
            const numericKeys = Array.from(new Set([
                'tiltAngle', 'sunHour', 'temperature', 'soc', 'activeLoads',
                ...this.diagramInputs.map((i) => i.key),
            ]));
            const startVals = {};
            numericKeys.forEach((k) => {
                if (targetParams[k] !== undefined) {
                    startVals[k] = Number(this.sim[k]);
                }
            });

            const startTime = performance.now();
            const step = (now) => {
                if (!this.guidedPlaying || this.studentOverridden) {
                    return;
                }
                const t = Math.min(1, (now - startTime) / durationMs);
                const ease = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;

                numericKeys.forEach((k) => {
                    if (startVals[k] !== undefined) {
                        this.sim[k] = startVals[k] + (Number(targetParams[k]) - startVals[k]) * ease;
                    }
                });
                this.recalculate(true);

                if (t < 1) {
                    this.sliderAnimRaf = requestAnimationFrame(step);
                }
            };
            this.sliderAnimRaf = requestAnimationFrame(step);
        },

        clearGuidedTimers() {
            if (this.guidedTimer) {
                clearInterval(this.guidedTimer);
                this.guidedTimer = null;
            }
            if (this.sliderAnimRaf) {
                cancelAnimationFrame(this.sliderAnimRaf);
                this.sliderAnimRaf = null;
            }
        },

        resetDefaults() {
            if (this.isGuidedLocked) return;
            if (this.isSolarEngine) {
                this.sim.tiltAngle = 32;
                this.sim.sunHour = 10.0;
                this.sim.temperature = 36;
            } else if (this.engineType === 'interactive_diagram') {
                this.diagramInputs.forEach((inp) => {
                    this.sim[inp.key] = Number(inp.default ?? inp.min ?? 10);
                });
            } else {
                this.sim.timeMode = 'siang';
                this.sim.chargerType = 'pwm';
                this.sim.soc = 55;
                this.sim.activeLoads = 180;
            }
            this.recalculate(true);
        },

        async submitMission() {
            if (!this.missionMet || this.savingMission) return;
            this.savingMission = true;
            this.missionFeedback = '';
            this.missionFeedbackError = false;
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch("{{ route('learn.mission', $module->slug) }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        simulation_state: {
                            ...this.sim,
                            diagramOutputs: this.diagramOutputs,
                            blackout: Boolean(this.warningBanner),
                        },
                    }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) {
                    this.missionFeedbackError = true;
                    this.missionFeedback = data.message || 'Target eksperimen belum diverifikasi server. Cek kembali parameter simulasimu.';
                    return;
                }
                if (window.NyakolaAudio) {
                    window.NyakolaAudio.playChime();
                }
                this.missionFeedback = data.message || 'Misi tercapai! Membuka Evaluasi…';
                if (data.redirect) {
                    setTimeout(() => {
                        window.location.href = data.redirect;
                    }, 900);
                }
            } catch (e) {
                this.missionFeedbackError = true;
                this.missionFeedback = 'Gagal menyimpan progres misi. Periksa koneksi lalu coba lagi.';
            } finally {
                this.savingMission = false;
            }
        },
    };
}
</script>

{{-- Tidak terbuka sendiri, sama dengan studio topik. Buka lewat tombol "?". --}}
<x-page-guide key="studio-v3" :auto="false"
    title="Studio: buktikan sendiri yang kamu baca"
    intro="Di sini kamu mengubah keadaan dan melihat akibatnya. Tujuannya satu: mencapai target misi, lalu lanjut ke Evaluasi."
    :steps="[
        ['title' => 'Tonton video pengiring (boleh dilewati)', 'body' => 'Tombol video memutar penjelasan per babak. Model 3D dan pengatur ikut bergerak sesuai video, jadi kamu bisa melihat apa yang dimaksud.'],
        ['title' => 'Ubah satu pengatur setiap kali', 'body' => 'Di tab Kendali, geser satu pengatur lalu amati angka dan kurva. Mengubah satu hal saja membuatmu tahu persis apa penyebabnya.'],
        ['title' => 'Klik komponen di model 3D', 'body' => 'Setiap komponen punya penjelasan singkat. Seret untuk memutar model, gulir untuk memperbesar.'],
        ['title' => 'Capai target di tab Misi', 'body' => 'Tombol simpan baru aktif ketika target terpenuhi. Setelah disimpan, kamu diarahkan ke Evaluasi.'],
        ['title' => 'Bingung? Tanya Bara', 'body' => 'Bara membaca posisi pengaturmu dan membantu dengan pertanyaan balik, bukan langsung memberi jawaban.'],
    ]" />

@push('scripts')
<script>
    // Tombol "?" dan tautan lama memanggil fungsi ini; panduannya kini komponen x-page-guide.
    window.startNyakolaStudioTour = () => window.dispatchEvent(new CustomEvent('nyakola-guide'));
</script>
@endpush
@endsection
