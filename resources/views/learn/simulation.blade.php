@extends('layouts.app')

@section('title', 'Studio 3D Interaktif — ' . $module->title)

@section('content')
@php
    $simConfig = is_array($module->simulation_config_json) ? $module->simulation_config_json : [];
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

    $videoPath = ltrim((string) ($module->video_url ?? ''), '/');
    $landscapeCandidate = preg_replace('/\.mp4$/i', '-landscape.mp4', $videoPath);
    if ($landscapeCandidate && $landscapeCandidate !== $videoPath && file_exists(public_path($landscapeCandidate))) {
        $videoPath = $landscapeCandidate;
    }
    $hasRealVideo = $videoPath !== '' && file_exists(public_path($videoPath));
    $hasAnidaAvatar = file_exists(public_path('images/nyakola/anida_mentor.webp'))
        || file_exists(public_path('images/nyakola/anida_mentor.png'));

    $tipsList = $simConfig['tips'] ?? [];
    if (!is_array($tipsList) || count($tipsList) === 0) {
        $tipsList = $isBattery
            ? [
                'Jaga State of Charge (SoC) berada pada rentang sehat 20%–90% agar umur siklus sel LiFePO4 awet bertahun-tahun.',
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
                    'Panel tidak mendingin otomatis saat iradiasi tinggi; kenaikan suhu >45°C menurunkan tegangan Voc sekitar -0,45%/°C.',
                    'Coba klik setiap objek di area 3D (Matahari, Sel P-N, Junction Box, Kontroler MPPT, Pompa) untuk membaca fungsi fisika komponennya.',
                ]);
    }

    $choreography = $simConfig['choreography'] ?? null;
    if (!is_array($choreography) || count($choreography) === 0) {
        if ($isSolar) {
            $choreography = [
                [
                    'babak' => 1,
                    'title' => 'Orientasi & Panen Foton',
                    'duration' => 7,
                    'focusKey' => 'sun',
                    'caption' => 'Babak 1: Foton pagi hingga tengah hari menumbuk sel silikon P-N. Atur tilt 15° pada pukul 12:00 untuk menangkap iradiasi puncak ~960 W/m².',
                    'params' => ['tiltAngle' => 15, 'sunHour' => 12.0, 'temperature' => 26],
                ],
                [
                    'babak' => 2,
                    'title' => 'Efek Iradiasi vs Arus (Isc)',
                    'duration' => 7,
                    'focusKey' => 'pv_surface',
                    'caption' => 'Babak 2: Saat iradiasi turun (sore / mendung), arus hubung singkat Isc ikut turun drastis dan putaran pompa air melambat.',
                    'params' => ['tiltAngle' => 38, 'sunHour' => 16.0, 'temperature' => 28],
                ],
                [
                    'babak' => 3,
                    'title' => 'Thermal Derating (60°C)',
                    'duration' => 8,
                    'focusKey' => 'junction_box',
                    'caption' => 'Babak 3: Peringatan! Jika suhu panel melonjak hingga 60°C di atap panas tanpa celah ventilasi, tegangan Voc anjlok & daya output ikut tergerus.',
                    'params' => ['tiltAngle' => 15, 'sunHour' => 12.5, 'temperature' => 60],
                ],
                [
                    'babak' => 4,
                    'title' => 'Titik MPPT Optimal Misi',
                    'duration' => 7,
                    'focusKey' => 'mppt_inverter',
                    'caption' => 'Babak 4: Dengan pendinginan pasif 25°C, tilt 12°, dan pelacakan MPPT, daya mencapai ≥ 210 W — pompa irigasi desa mengalir penuh!',
                    'params' => ['tiltAngle' => 12, 'sunHour' => 12.0, 'temperature' => 25],
                ],
            ];
        } elseif ($isBattery) {
            $choreography = [
                [
                    'babak' => 1,
                    'title' => 'Panen Siang & Arsitektur ESS',
                    'duration' => 7,
                    'focusKey' => 'ess_sun_pv',
                    'caption' => 'Babak 1: Di siang cerah, PV atap menyuplai beban Posyandu sekaligus mengirim surplus arus pengisian ke bank baterai LiFePO4.',
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'mppt', 'soc' => 45, 'activeLoads' => 120],
                ],
                [
                    'babak' => 2,
                    'title' => 'Duel MPPT vs PWM',
                    'duration' => 7,
                    'focusKey' => 'scc_controller',
                    'caption' => 'Babak 2: Kontroler PWM memotong kelebihan tegangan menjadi rugi panas, membuat arus bersih ke baterai jauh lebih kecil dibanding MPPT.',
                    'params' => ['timeMode' => 'siang', 'chargerType' => 'pwm', 'soc' => 52, 'activeLoads' => 180],
                ],
                [
                    'babak' => 3,
                    'title' => 'Otonomi Malam & Risiko Blackout',
                    'duration' => 8,
                    'focusKey' => 'posyandu_load',
                    'caption' => 'Babak 3: Saat malam tiba (PV 0 W) dengan beban berat 320 W dan SoC tipis 12%, kulkas vaksin dan lampu Posyandu terancam padam total!',
                    'params' => ['timeMode' => 'malam', 'chargerType' => 'mppt', 'soc' => 12, 'activeLoads' => 320],
                ],
                [
                    'babak' => 4,
                    'title' => 'Keseimbangan Mikrogrid Aman',
                    'duration' => 7,
                    'focusKey' => 'battery_bank',
                    'caption' => 'Babak 4: Atur beban Posyandu efisien (140 W) dengan SoC sehat ~78% dan mode MPPT agar pasokan malam tetap menyala stabil.',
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
            $choreography = [
                [
                    'babak' => 1,
                    'title' => 'Kondisi Aliran Rendah',
                    'duration' => 6,
                    'focusKey' => 'hotspot-0',
                    'caption' => 'Babak 1: Mengamati keluaran sistem saat variabel masukan masih rendah di tahap awal.',
                    'params' => $lowParams,
                ],
                [
                    'babak' => 2,
                    'title' => 'Kalibrasi Operasi Normal',
                    'duration' => 6,
                    'focusKey' => 'hotspot-1',
                    'caption' => 'Babak 2: Memasuki kondisi normal—perhatikan bagaimana kurva naik seiring variabel utama dinaikkan.',
                    'params' => $midParams,
                ],
                [
                    'babak' => 3,
                    'title' => 'Keluaran Tinggi Menuju Target',
                    'duration' => 7,
                    'focusKey' => 'hotspot-2',
                    'caption' => 'Babak 3: Mengoptimalkan seluruh masukan hingga target misi lapangan terpenuhi!',
                    'params' => $highParams,
                ],
            ];
        }
    }
@endphp

<style>
    .nyakola-studio-bara-host > div {
        bottom: 1rem !important;
        right: 1rem !important;
        z-index: 40;
    }
    @media (min-width: 1024px) {
        .nyakola-studio-bara-host > div {
            bottom: 6.75rem !important;
            right: 26.75rem !important;
        }
        .nyakola-studio-bara-host > div > div {
            max-width: 360px;
        }
    }
    @media (min-width: 1280px) {
        .nyakola-studio-bara-host > div {
            right: 28rem !important;
        }
    }
</style>

<div id="nyakola-studio-root"
     x-data="nyakolaSimulationPage()"
     @keydown.window.escape="a11yOpen = false; escapeGuidedMode()"
     class="min-h-screen lg:h-screen lg:overflow-hidden bg-[#F3EDE0] text-nyakola-forest flex flex-col lg:flex-row relative select-none">

    {{-- ===================================================================== --}}
    {{-- 1. LEFT SLIM NAVIGATION RAIL (Backcountry 101 Style)                  --}}
    {{-- ===================================================================== --}}
    <aside class="lg:w-16 bg-nyakola-forest text-nyakola-paper flex lg:flex-col items-center justify-between px-3 py-2.5 lg:py-4 shrink-0 z-30 shadow-lg">
        <div class="flex lg:flex-col items-center gap-3">
            <a href="{{ route('learn.overview', $module->slug) }}"
               title="Kembali ke Ringkasan Modul"
               class="w-10 h-10 rounded-xl bg-white/10 hover:bg-nyakola-yellow hover:text-nyakola-forest flex items-center justify-center transition font-bold text-sm">
                ←
            </a>

            <div class="hidden lg:block w-8 h-px bg-white/15 my-1"></div>

            <a href="{{ route('learn.overview', $module->slug) }}"
               title="Beranda Modul"
               class="w-10 h-10 rounded-xl hover:bg-white/10 flex flex-col items-center justify-center transition text-white/80 hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            </a>

            <a href="{{ route('learn.chapter', ['slug' => $module->slug, 'order' => 1]) }}"
               title="Baca Materi Bab"
               class="w-10 h-10 rounded-xl hover:bg-white/10 flex flex-col items-center justify-center transition text-white/80 hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </a>

            <span title="Studio Lab 3D Aktif"
                  class="w-10 h-10 rounded-xl bg-nyakola-coral text-white flex items-center justify-center shadow-md ring-2 ring-nyakola-yellow/60">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </span>

            <a href="{{ url('/modul/' . $module->slug . '/diskusi') }}"
               title="Ruang Diskusi Karsa"
               class="w-10 h-10 rounded-xl hover:bg-white/10 flex flex-col items-center justify-center transition text-white/80 hover:text-white">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"/></svg>
            </a>
        </div>

        <div class="flex lg:flex-col items-center gap-2.5 relative">
            <button type="button"
                    onclick="if (window.startNyakolaStudioTour) window.startNyakolaStudioTour(true)"
                    title="Panduan Singkat Studio"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-nyakola-yellow hover:text-nyakola-forest flex items-center justify-center text-xs font-extrabold transition">
                ?
            </button>

            {{-- Relocated Accessibility Trigger inside Studio Rail --}}
            <button type="button"
                    @click="a11yOpen = !a11yOpen"
                    title="Aksesibilitas Studio"
                    class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-xs font-extrabold transition"
                    :class="a11yOpen ? 'bg-nyakola-yellow text-nyakola-forest' : ''">
                Aa
            </button>

            <a href="{{ route('modules.index') }}"
               title="Semua Modul Nyakola"
               class="w-10 h-10 rounded-xl hover:bg-white/10 flex items-center justify-center text-white/75 hover:text-white transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            </a>

            {{-- Studio Aksesibilitas Popover --}}
            <div x-show="a11yOpen"
                 x-cloak
                 @click.away="a11yOpen = false"
                 role="dialog"
                 aria-modal="true"
                 class="fixed left-4 bottom-16 lg:left-20 lg:bottom-6 w-72 bg-white text-nyakola-forest rounded-2xl shadow-2xl border border-nyakola-forest/15 p-4 z-50 text-left space-y-3 hc-panel">
                <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-2">
                    <span class="font-bold text-xs uppercase tracking-wider hc-ink">Aksesibilitas Lab</span>
                    <button type="button" @click="a11yOpen = false" class="text-xs font-bold opacity-60 hover:opacity-100 hc-ink">✕</button>
                </div>
                <label class="flex items-center justify-between text-xs font-semibold cursor-pointer hc-ink">
                    <span>Font Ramah Disleksia</span>
                    <input type="checkbox" x-model="prefs.dyslexia" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                </label>
                <label class="flex items-center justify-between text-xs font-semibold cursor-pointer hc-ink">
                    <span>Mode Kontras Tinggi</span>
                    <input type="checkbox" x-model="prefs.highContrast" @change="savePrefs()" class="w-4 h-4 accent-nyakola-forest rounded">
                </label>
                <label class="flex items-center justify-between text-xs font-semibold cursor-pointer hc-ink">
                    <span>Kurangi Animasi Gerak</span>
                    <input type="checkbox" x-model="prefs.reducedMotion" @change="savePrefs(); syncMotionRuntime()" class="w-4 h-4 accent-nyakola-forest rounded">
                </label>
                <div class="flex items-center justify-between text-xs font-semibold">
                    <span>Ukuran Teks</span>
                    <div class="flex gap-1">
                        <button type="button" @click="setFontScale(0.92)" class="px-2 py-1 rounded border text-[11px]" :class="prefs.fontScale <= 0.94 ? 'bg-nyakola-forest text-white' : ''">A-</button>
                        <button type="button" @click="setFontScale(1)" class="px-2 py-1 rounded border text-[11px]" :class="prefs.fontScale === 1 ? 'bg-nyakola-forest text-white' : ''">A</button>
                        <button type="button" @click="setFontScale(1.12)" class="px-2 py-1 rounded border text-[11px]" :class="prefs.fontScale >= 1.1 ? 'bg-nyakola-forest text-white' : ''">A+</button>
                    </div>
                </div>
                <div class="flex gap-2 pt-1">
                    <button type="button" @click="speakPage()" class="flex-1 py-1.5 rounded-lg bg-nyakola-mint text-[11px] font-bold">Bacakan</button>
                    <button type="button" @click="resetA11y()" class="px-3 py-1.5 rounded-lg bg-nyakola-paper text-[11px] font-bold">Reset</button>
                </div>
            </div>
        </div>
    </aside>

    {{-- ===================================================================== --}}
    {{-- 2. MAIN WORKSPACE COLUMN (Canvas + Right Panel + Bottom Strip)        --}}
    {{-- ===================================================================== --}}
    <div class="flex-1 flex flex-col min-w-0 lg:h-full relative">

        {{-- UPPER WORKSPACE: 3D STAGE (left/center) + FLOATING INSPECTOR CARD (right) --}}
        <div class="flex-1 flex flex-col lg:flex-row min-h-0 relative">

            {{-- FULL-BLEED 3D OR INTERACTIVE DIAGRAM STAGE --}}
            <div id="tour-studio-canvas" class="relative flex-1 min-h-[380px] lg:min-h-0 overflow-hidden bg-[#F3EDE0] hc-panel">
                @if($isDiagram)
                    {{-- Dynamic Interactive Diagram Stage (PLTMH / Biogas / Custom STEM Mentor Module) --}}
                    <div class="w-full h-full flex flex-col justify-between p-4 sm:p-6 pt-20 lg:pt-20 pb-6 relative overflow-hidden">
                        <div class="flex-1 rounded-3xl bg-gradient-to-b from-[#E9F2DF] via-[#F7EFE0] to-[#E2EBD7] border border-nyakola-forest/15 relative overflow-hidden flex items-center justify-center p-4 hc-panel">
                            @if($diagramStyle === 'microhydro_schematic')
                                <svg viewBox="0 0 900 420" class="w-full h-full max-h-[360px] select-none" fill="none">
                                    {{-- Highland Terrain Slope --}}
                                    <path d="M0 110 L260 110 L590 310 L900 310 L900 420 L0 420 Z" fill="#C9DEC0"/>
                                    <path d="M0 135 L250 135 L580 335 L900 335 L900 420 L0 420 Z" fill="#9BBF92" fill-opacity="0.55"/>
                                    {{-- Reservoir Forebay Water --}}
                                    <rect x="45" y="72" width="165" height="58" rx="12" fill="#0EA5E9" fill-opacity="0.85" stroke="#123F30" stroke-width="3"/>
                                    <text x="128" y="60" text-anchor="middle" fill="#123F30" font-size="13" font-weight="bold">Bak Penenang (Q)</text>
                                    {{-- Penstock Pipe --}}
                                    <path d="M210 108 L595 305" stroke="#334155" stroke-width="24" stroke-linecap="round"/>
                                    <path d="M210 108 L595 305" stroke="#38BDF8" stroke-width="11" stroke-linecap="round" class="nyakola-flow-dash"/>
                                    {{-- Powerhouse & Spinning Turbine --}}
                                    <rect x="575" y="245" width="120" height="82" rx="14" fill="#FFFDF8" stroke="#123F30" stroke-width="3"/>
                                    <g transform="translate(612, 305)">
                                        <g class="nyakola-spin-wheel" :style="`animation-duration: ${Math.max(0.4, 5 - Math.min(4.4, (diagramPrimaryOut / 3500)))}s`">
                                            <circle cx="0" cy="0" r="24" stroke="#854D27" stroke-width="5" fill="#FED13A" fill-opacity="0.35"/>
                                            <line x1="-24" y1="0" x2="24" y2="0" stroke="#123F30" stroke-width="3"/>
                                            <line x1="0" y1="-24" x2="0" y2="24" stroke="#123F30" stroke-width="3"/>
                                            <circle cx="0" cy="0" r="5" fill="#FED13A"/>
                                        </g>
                                    </g>
                                    <text x="635" y="234" text-anchor="middle" fill="#123F30" font-size="13" font-weight="bold">Turbin Crossflow</text>
                                    {{-- Transmission to Village --}}
                                    <path d="M695 275 Q755 245 815 272" stroke="#FED13A" stroke-width="4" class="nyakola-flow-dash"/>
                                    <g transform="translate(790, 240)">
                                        <polygon points="0,35 38,6 76,35" fill="#E66858"/>
                                        <rect x="8" y="35" width="60" height="44" rx="4" fill="#FFFDF8" stroke="#123F30" stroke-width="2.5"/>
                                        <rect x="24" y="48" width="28" height="18" rx="3" :fill="missionMet ? '#FED13A' : '#CBD5E1'"/>
                                    </g>
                                    <text x="828" y="336" text-anchor="middle" fill="#123F30" font-size="12" font-weight="bold">15 Rumah Desa</text>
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
                    <div id="nyakola-3d-viewport" class="w-full h-full"></div>
                @endif

                {{-- TOP FLOATING HEADER PILLS (Backcountry 101 Inspired) --}}
                <div class="absolute top-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 pointer-events-none z-20">
                    <div class="pointer-events-auto flex items-center gap-2.5 bg-nyakola-paper/95 backdrop-blur px-3.5 py-2 rounded-2xl border border-nyakola-forest/15 shadow-sm hc-panel">
                        <x-nyakola-art name="logo-mark" alt="NYAKOLA" class="w-8 h-8 object-contain" />
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-[10px] font-extrabold uppercase tracking-widest px-1.5 py-0.5 rounded bg-nyakola-forest text-nyakola-yellow">{{ $module->code }}</span>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">{{ $isDiagram ? 'Diagram Lab Interaktif' : 'Studio Lab 3D Interaktif' }}</span>
                            </div>
                            <h1 class="font-display font-bold text-sm sm:text-base leading-tight text-nyakola-forest hc-ink">{{ $module->title }}</h1>
                        </div>
                    </div>

                    <div class="pointer-events-auto flex flex-wrap items-center gap-2">
                        {{-- Mission Status Pill --}}
                        <div class="px-3 py-1.5 rounded-full text-xs font-extrabold border shadow-sm flex items-center gap-1.5 transition"
                             :class="missionMet ? 'bg-emerald-600 text-white border-emerald-700' : 'bg-nyakola-paper/95 text-nyakola-forest border-nyakola-forest/15 hc-panel hc-ink'">
                            <span class="w-2 h-2 rounded-full" :class="missionMet ? 'bg-nyakola-yellow animate-ping' : 'bg-nyakola-coral'"></span>
                            <span x-text="missionMet ? 'Misi Lab Tercapai!' : 'Target: ' + targetText"></span>
                        </div>

                        @if(!$isDiagram)
                            {{-- Camera Presets Pill --}}
                            <div class="hidden xl:flex items-center bg-nyakola-paper/95 backdrop-blur rounded-full border border-nyakola-forest/15 p-0.5 shadow-sm hc-panel">
                                @foreach(['isometrik' => 'Iso', 'atas' => 'Atas', 'komponen' => 'Panel', 'sirkuit' => 'Sirkuit'] as $presetKey => $presetLabel)
                                    <button type="button"
                                            @click="setCam('{{ $presetKey }}')"
                                            :class="activeCam === '{{ $presetKey }}' ? 'bg-nyakola-forest text-nyakola-yellow' : 'text-nyakola-forest hover:bg-nyakola-mint hc-ink'"
                                            class="px-2.5 py-1 rounded-full text-[11px] font-bold transition">
                                        {{ $presetLabel }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        {{-- Audio Toggle --}}
                        <button type="button"
                                id="tour-sim-audio"
                                @click="togglePhysicsAudio()"
                                :class="audioActive ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper/95 text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint hc-panel hc-ink'"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold shadow-sm transition">
                            <span x-text="audioActive ? '🔊 Suara Aktif' : '🔇 Suara Foton/Arus'"></span>
                        </button>

                        {{-- Guided Mentor Video / Choreography Popup Trigger --}}
                        <button type="button"
                                id="tour-studio-video-btn"
                                @click="toggleGuidedVideo()"
                                :class="guidedPlaying ? 'bg-nyakola-coral text-white ring-2 ring-nyakola-yellow' : 'bg-nyakola-yellow text-nyakola-forest hover:brightness-95'"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-extrabold shadow-sm transition">
                            <span x-text="guidedPlaying ? '🎬 Panduan Aktif' : '{{ $hasRealVideo ? '▶ Video Pengiring' : '▶ Panduan Simulasi' }}'"></span>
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
                     class="hidden sm:flex absolute top-16 left-3 items-center gap-2 bg-red-600 text-white px-3 py-1.5 rounded-xl text-xs font-bold shadow-lg z-20">
                    <span>⚠</span>
                    <span x-text="warningBanner"></span>
                </div>

                {{-- FLOATING INSPECTED COMPONENT POPUP CARD (Desktop bottom-left, never overlaps guidedOpen!) --}}
                <div x-show="inspectedPart && !guidedOpen"
                     x-cloak
                     x-transition
                     class="hidden lg:block absolute bottom-3 left-3 max-w-sm bg-nyakola-paper/95 backdrop-blur-md rounded-2xl border border-nyakola-forest/20 shadow-xl p-3.5 z-20 hc-panel">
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

            </div>

            {{-- UNIFIED FLOATING / STACKED GUIDED MENTOR VIDEO CARD (Enlarged Nida 16:9 frame, zero overlap on desktop & mobile) --}}
            <div x-show="guidedOpen"
                 x-cloak
                 x-transition
                 :class="videoExpanded ? 'lg:w-[500px] xl:w-[540px]' : '{{ $hasRealVideo ? 'lg:w-[376px] xl:w-[410px]' : 'lg:w-[340px]' }}'"
                 class="mx-3 mt-2 lg:mx-0 lg:mt-0 lg:absolute lg:bottom-3 lg:left-3 lg:max-w-[calc(100%-28rem)] bg-nyakola-forest text-nyakola-paper rounded-2xl shadow-2xl border-2 border-nyakola-yellow/70 p-3.5 z-30 transition-all duration-200">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full" :class="guidedPlaying ? 'bg-emerald-400 animate-pulse' : 'bg-nyakola-yellow'"></span>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-nyakola-yellow">
                            {{ $hasRealVideo ? 'Video Pengiring Mentor' : 'Panduan Terkoreografi Mentor' }}
                        </span>
                    </div>
                    <button type="button"
                            @click="escapeGuidedMode()"
                            class="px-2.5 py-1 rounded-full bg-nyakola-coral hover:brightness-110 text-white text-[10px] font-extrabold tracking-wide shadow">
                        Escape / Ambil Alih (Esc)
                    </button>
                </div>

                @if($hasRealVideo)
                    <div class="rounded-xl bg-[#09221b] border border-white/10 overflow-hidden">
                        <div class="relative bg-black">
                            <video x-ref="mentorVideo"
                                   @click="guidedPlaying ? pauseGuidedVideo() : startGuidedVideo(activeStageIndex)"
                                   class="w-full aspect-video object-cover object-top bg-black cursor-pointer"
                                   playsinline preload="metadata" src="{{ asset($videoPath) }}"></video>
                            <span x-show="guidedPlaying" class="absolute top-2 left-2 text-[9px] px-2 py-0.5 rounded-full bg-emerald-500 text-white font-extrabold tracking-wider shadow">LIVE</span>
                            <button type="button"
                                    @click="videoExpanded = !videoExpanded"
                                    class="hidden lg:inline-flex items-center gap-1 absolute top-2 right-2 px-2.5 py-1 rounded-full bg-black/65 hover:bg-black/85 text-white text-[10px] font-bold border border-white/20 transition"
                                    x-text="videoExpanded ? '⤡ Perkecil' : '⤢ Perbesar'"></button>
                        </div>
                        <div class="p-2.5 sm:p-3">
                            <div class="text-[10px] font-bold uppercase text-nyakola-yellow/90"
                                 x-text="'Babak ' + (currentStage.babak || 1) + ' / ' + choreography.length + ' · ' + (currentStage.title || '')"></div>
                            <p class="text-xs text-white/95 leading-snug mt-1" x-text="currentStage.caption || ''"></p>
                        </div>
                    </div>
                @else
                    <div class="rounded-xl bg-[#09221b] border border-white/10 p-3 flex items-center gap-3 relative overflow-hidden">
                        <div class="relative shrink-0">
                            @if($hasAnidaAvatar)
                                <x-nyakola-art name="anida_mentor" alt="Anida Mentor Nyakola" class="w-16 h-16 rounded-xl object-cover" />
                            @else
                                <x-nyakola-art name="raka-teaching" class="w-16 h-16 object-contain" />
                            @endif
                            <span x-show="guidedPlaying" class="absolute -bottom-1 right-0 text-[9px] px-1.5 py-0.5 rounded bg-emerald-500 text-white font-bold">LIVE</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[10px] font-bold uppercase text-nyakola-yellow/90"
                                 x-text="'Babak ' + (currentStage.babak || 1) + ' / ' + choreography.length + ' · ' + (currentStage.title || '')"></div>
                            <p class="text-xs text-white/95 leading-snug mt-1" x-text="currentStage.caption || ''"></p>
                        </div>
                    </div>
                @endif

                <div class="mt-2.5 space-y-2">
                    <div class="w-full h-1.5 rounded-full bg-white/15 overflow-hidden">
                        <div class="h-full bg-nyakola-yellow transition-all duration-200" :style="`width: ${guidedProgressPct}%`"></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click="guidedPlaying ? pauseGuidedVideo() : startGuidedVideo(activeStageIndex)"
                                    class="px-2.5 py-1 rounded-lg bg-white/15 hover:bg-white/25 font-bold">
                                <span x-text="guidedPlaying ? '⏸ Jeda' : '▶ Lanjut'"></span>
                            </button>
                            <button type="button"
                                    @click="toggleVoiceOver()"
                                    class="px-2 py-1 rounded-lg bg-white/10 hover:bg-white/20 font-semibold">
                                <span x-text="ttsEnabled ? '🗣 Suara Mentor: On' : '💬 Teks Saja'"></span>
                            </button>
                        </div>
                        <span class="text-white/75 font-mono text-[10px]" x-text="guidedPlaying ? 'Input terkunci' : 'Bebas'"></span>
                    </div>
                </div>
            </div>

            {{-- MOBILE / TABLET NON-OVERLAPPING INSPECTION CARD (Below canvas so zero overlap on small screens) --}}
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

            {{-- RIGHT FLOATING TABBED INSPECTOR PANEL --}}
            <aside id="tour-studio-panel" class="lg:w-[410px] xl:w-[430px] shrink-0 p-3 flex flex-col min-h-0 bg-[#E8DFCB]/80 border-t lg:border-t-0 lg:border-l border-nyakola-forest/15 z-20 hc-panel">
                <div class="bg-nyakola-paper rounded-2xl border border-nyakola-forest/15 shadow-lg flex-1 flex flex-col min-h-0 overflow-hidden hc-panel">

                    {{-- Panel Tabs --}}
                    <div class="grid grid-cols-4 border-b border-nyakola-forest/10 bg-[#FAF6EC] shrink-0 hc-panel">
                        <button type="button"
                                @click="rightTab = 'kendali'"
                                :class="rightTab === 'kendali' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition">
                            Kendali
                        </button>
                        <button type="button"
                                @click="rightTab = 'kurva'; $nextTick(() => redrawCurve())"
                                :class="rightTab === 'kurva' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition">
                            Kurva
                        </button>
                        <button type="button"
                                @click="rightTab = 'tips'"
                                :class="rightTab === 'tips' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition">
                            Tips & Alat
                        </button>
                        <button type="button"
                                @click="rightTab = 'misi'"
                                :class="rightTab === 'misi' ? 'text-nyakola-coral border-b-2 border-nyakola-coral bg-white hc-panel' : 'text-nyakola-forest/70 hover:text-nyakola-forest hc-muted'"
                                class="py-3 text-[11px] font-extrabold uppercase tracking-wider transition relative">
                            Misi
                            <span x-show="missionMet" class="inline-block w-2 h-2 rounded-full bg-emerald-500 ml-1"></span>
                        </button>
                    </div>

                    {{-- Tab Body (internally scrollable ONLY if tiny laptop height; normal desktop fits zero-scroll!) --}}
                    <div class="flex-1 overflow-y-auto p-4 space-y-3.5 text-sm">

                        {{-- Guided Lock Notice inside Kendali --}}
                        <div x-show="isGuidedLocked"
                             x-cloak
                             class="rounded-xl bg-amber-50 border border-amber-300 px-3 py-2 flex items-center justify-between gap-2 text-xs text-amber-950">
                            <span class="font-semibold">🔒 Parameter bergerak otomatis mengikuti video.</span>
                            <button type="button"
                                    @click="escapeGuidedMode()"
                                    class="shrink-0 px-2.5 py-1 rounded-lg bg-nyakola-coral text-white font-bold text-[11px]">
                                Ambil Alih (Esc)
                            </button>
                        </div>

                        {{-- TAB 1: KENDALI PARAMETER + TELEMETRI --}}
                        <div x-show="rightTab === 'kendali'" class="space-y-3.5">
                            @if($isSolar)
                                {{-- Solar Live Metrics --}}
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div class="rounded-xl bg-nyakola-forest text-white p-3">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-yellow/80">Daya Keluaran (P)</div>
                                        <div class="font-display font-bold text-2xl mt-0.5"><span x-text="sim.powerOutput.toFixed(1)"></span> <span class="text-xs font-normal">W</span></div>
                                        <div class="text-[11px] text-white/75 mt-0.5">Efisiensi: <strong x-text="sim.efficiency.toFixed(1) + '%'"></strong></div>
                                    </div>
                                    <div class="rounded-xl bg-white border border-nyakola-forest/15 p-3 hc-panel">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Titik MPPT</div>
                                        <div class="text-xs font-mono font-bold text-nyakola-forest mt-1 hc-ink">
                                            Vmp: <span x-text="sim.vmp.toFixed(1)"></span> V
                                        </div>
                                        <div class="text-xs font-mono font-bold text-nyakola-coral">
                                            Imp: <span x-text="sim.imp.toFixed(2)"></span> A
                                        </div>
                                        <div class="text-[11px] text-nyakola-ink/75 mt-0.5 hc-muted">G: <span x-text="sim.irradiance.toFixed(0)"></span> W/m²</div>
                                    </div>
                                </div>

                                {{-- Sliders (Locked while Guided Video Plays) --}}
                                <div class="space-y-3 pt-1" :class="isGuidedLocked ? 'opacity-65' : ''">
                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1 hc-ink">
                                            <label for="sim-tilt">1. Sudut Kemiringan Panel (Tilt)</label>
                                            <span class="font-mono text-nyakola-coral" x-text="Math.round(sim.tiltAngle) + '°'"></span>
                                        </div>
                                        <input id="sim-tilt" type="range" min="0" max="60" step="1"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.tiltAngle" @input="recalculate()"
                                               class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1 hc-ink">
                                            <label for="sim-hour">2. Jam Posisi Matahari</label>
                                            <span class="font-mono text-nyakola-coral" x-text="formatHour(sim.sunHour)"></span>
                                        </div>
                                        <input id="sim-hour" type="range" min="7" max="17" step="0.25"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.sunHour" @input="recalculate()"
                                               class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1 hc-ink">
                                            <label for="sim-temp">3. Suhu Sel Silikon (Thermal)</label>
                                            <span class="font-mono" :class="sim.temperature > 45 ? 'text-red-600 font-extrabold' : 'text-nyakola-forest hc-ink'" x-text="Math.round(sim.temperature) + ' °C'"></span>
                                        </div>
                                        <input id="sim-temp" type="range" min="20" max="65" step="1"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.temperature" @input="recalculate()"
                                               class="w-full accent-nyakola-coral cursor-pointer disabled:cursor-not-allowed">
                                        <p class="text-[11px] text-nyakola-ink/75 mt-0.5 hc-muted">Kenaikan di atas 25°C mengaktifkan <em>Thermal Derating</em> pada tegangan Voc.</p>
                                    </div>
                                </div>
                            @elseif($isBattery)
                                {{-- Battery ESS Live Metrics --}}
                                <div class="grid grid-cols-2 gap-2.5">
                                    <div class="rounded-xl bg-nyakola-forest text-white p-3">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-yellow/80">State of Charge (SoC)</div>
                                        <div class="font-display font-bold text-2xl mt-0.5"><span x-text="Math.round(sim.soc)"></span> <span class="text-xs font-normal">%</span></div>
                                        <div class="text-[11px] text-white/80 mt-0.5">Fase: <strong x-text="sim.chargeStage"></strong></div>
                                    </div>
                                    <div class="rounded-xl bg-white border border-nyakola-forest/15 p-3 hc-panel">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Neraca Arus</div>
                                        <div class="text-lg font-mono font-bold mt-0.5"
                                             :class="sim.netCurrent >= 0 ? 'text-emerald-700' : 'text-red-600'">
                                            <span x-text="(sim.netCurrent >= 0 ? '+' : '') + sim.netCurrent.toFixed(1) + ' A'"></span>
                                        </div>
                                        <div class="text-[11px] text-nyakola-ink/75 hc-muted" x-text="sim.timeMode === 'siang' ? 'PV Menyala (Siang)' : 'PV 0W (Malam)'"></div>
                                    </div>
                                </div>

                                <div class="space-y-3 pt-1" :class="isGuidedLocked ? 'opacity-65' : ''">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <span class="block text-[11px] font-bold mb-1 hc-ink">Siklus Waktu</span>
                                            <div class="grid grid-cols-2 gap-1 bg-white p-1 rounded-xl border border-nyakola-forest/15 hc-panel">
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.timeMode = 'siang'; recalculate()"
                                                        :class="sim.timeMode === 'siang' ? 'bg-nyakola-yellow text-nyakola-forest font-bold' : 'hc-ink'"
                                                        class="py-1.5 rounded-lg text-xs disabled:cursor-not-allowed">☀ Siang</button>
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.timeMode = 'malam'; recalculate()"
                                                        :class="sim.timeMode === 'malam' ? 'bg-nyakola-forest text-white font-bold' : 'hc-ink'"
                                                        class="py-1.5 rounded-lg text-xs disabled:cursor-not-allowed">🌙 Malam</button>
                                            </div>
                                        </div>
                                        <div>
                                            <span class="block text-[11px] font-bold mb-1 hc-ink">Kontroler SCC</span>
                                            <div class="grid grid-cols-2 gap-1 bg-white p-1 rounded-xl border border-nyakola-forest/15 hc-panel">
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.chargerType = 'mppt'; recalculate()"
                                                        :class="sim.chargerType === 'mppt' ? 'bg-nyakola-forest text-white font-bold' : 'hc-ink'"
                                                        class="py-1.5 rounded-lg text-xs disabled:cursor-not-allowed">MPPT</button>
                                                <button type="button" :disabled="isGuidedLocked" @click="sim.chargerType = 'pwm'; recalculate()"
                                                        :class="sim.chargerType === 'pwm' ? 'bg-nyakola-coral text-white font-bold' : 'hc-ink'"
                                                        class="py-1.5 rounded-lg text-xs disabled:cursor-not-allowed">PWM</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1 hc-ink">
                                            <label for="sim-soc">Kapasitas Awal Baterai (SoC)</label>
                                            <span class="font-mono text-nyakola-coral" x-text="Math.round(sim.soc) + '%'"></span>
                                        </div>
                                        <input id="sim-soc" type="range" min="5" max="100" step="1"
                                               :disabled="isGuidedLocked"
                                               x-model.number="sim.soc" @input="recalculate()"
                                               class="w-full accent-nyakola-forest cursor-pointer disabled:cursor-not-allowed">
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs font-bold mb-1 hc-ink">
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
                                {{-- Dynamic Interactive Diagram Live Metrics & Authoring Inputs --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <template x-for="(out, oIdx) in diagramOutputsMeta" :key="'out-' + oIdx">
                                        <div :class="oIdx === 0 ? 'bg-nyakola-forest text-white' : 'bg-white border border-nyakola-forest/15 text-nyakola-forest hc-panel hc-ink'" class="rounded-xl p-3">
                                            <div class="text-[10px] font-bold uppercase tracking-wider opacity-80" x-text="out.label"></div>
                                            <div class="font-display font-bold text-xl mt-0.5">
                                                <span x-text="Number(diagramOutputs[out.key] ?? 0).toFixed(1)"></span>
                                                <span class="text-xs font-normal" x-text="out.unit"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="space-y-3 pt-1" :class="isGuidedLocked ? 'opacity-65' : ''">
                                    <template x-for="(inp, iIdx) in diagramInputs" :key="'inp-' + inp.key">
                                        <div>
                                            <div class="flex justify-between text-xs font-bold mb-1 hc-ink">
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

                            {{-- Instant Feedback & Reset --}}
                            <div class="rounded-xl bg-nyakola-mint/70 border border-nyakola-forest/15 p-3 flex items-center justify-between gap-2 hc-panel">
                                <span class="text-xs font-medium text-nyakola-forest hc-ink" x-text="statusSummary"></span>
                                <button type="button"
                                        :disabled="isGuidedLocked"
                                        @click="resetDefaults()"
                                        class="shrink-0 px-2.5 py-1 rounded-lg bg-white border border-nyakola-forest/20 text-[11px] font-bold hover:bg-nyakola-yellow disabled:opacity-40 hc-panel hc-ink">
                                    Reset
                                </button>
                            </div>
                        </div>

                        {{-- TAB 2: KURVA & PERSAMAAN FISIKA --}}
                        <div x-show="rightTab === 'kurva'" x-cloak class="space-y-3">
                            <div class="rounded-xl border border-nyakola-forest/15 bg-[#FAF6EC] p-2">
                                <canvas id="nyakola-live-curve" width="350" height="210" class="w-full h-auto rounded-lg"></canvas>
                            </div>
                            <div class="rounded-xl bg-white border border-nyakola-forest/15 p-3 space-y-1.5 text-xs hc-panel">
                                <div class="font-bold text-nyakola-forest uppercase tracking-wider text-[10px] hc-ink">Model Matematika Nyata</div>
                                @if($isSolar)
                                    <p class="font-mono text-[11px] bg-nyakola-paper px-2.5 py-1.5 rounded-lg hc-panel">P = Vmp × Imp × [1 - 0.0045 × (T - 25)]</p>
                                    <p class="text-nyakola-ink/80 hc-muted">Voc terukur: <strong x-text="sim.voc.toFixed(1) + ' V'"></strong> · Isc terukur: <strong x-text="sim.isc.toFixed(2) + ' A'"></strong></p>
                                @elseif($isBattery)
                                    <p class="font-mono text-[11px] bg-nyakola-paper px-2.5 py-1.5 rounded-lg hc-panel">I_net = (P_pv × eff_SCC - P_beban) / 48V</p>
                                    <p class="text-nyakola-ink/80 hc-muted">Efisiensi konversi <strong x-text="sim.chargerType.toUpperCase()"></strong> saat ini mengolah arus bersih <strong x-text="sim.netCurrent.toFixed(1) + ' A'"></strong>.</p>
                                @else
                                    <p class="font-mono text-[11px] bg-nyakola-paper px-2.5 py-1.5 rounded-lg hc-panel" x-text="(diagramOutputsMeta[0]?.key || 'OUT') + ' = ' + (diagramOutputsMeta[0]?.formula || '-')"></p>
                                    <p class="text-nyakola-ink/80 hc-muted">Dievaluasi aman secara real-time oleh parser matematika Nyakola tanpa eval().</p>
                                @endif
                            </div>
                        </div>

                        {{-- TAB 3: TIPS & DAFTAR KOMPONEN --}}
                        <div x-show="rightTab === 'tips'" x-cloak class="space-y-3">
                            <div class="space-y-2">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 hc-muted">Panduan Eksperimen Modul</div>
                                @foreach($tipsList as $tip)
                                    <div class="flex gap-2 items-start bg-white rounded-xl p-2.5 border border-nyakola-forest/10 text-xs hc-panel">
                                        <span class="w-5 h-5 rounded-full bg-nyakola-yellow text-nyakola-forest font-bold flex items-center justify-center shrink-0 text-[10px]">{{ $loop->iteration }}</span>
                                        <p class="text-nyakola-ink/85 leading-relaxed hc-ink">{{ $tip }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="pt-1">
                                <div class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 mb-2 hc-muted">Klik Untuk Fokus Komponen</div>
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

                        {{-- TAB 4: MISI PRAKTIKUM & PENYELESAIAN --}}
                        <div x-show="rightTab === 'misi'" x-cloak class="space-y-3.5">
                            <div class="rounded-xl p-4 border hc-panel"
                                 :class="missionMet ? 'bg-emerald-50 border-emerald-300' : 'bg-white border-nyakola-forest/15'">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <x-nyakola-art name="raka-celebrate" class="w-10 h-10 object-contain" />
                                    <div>
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-nyakola-forest/70 hc-muted">{{ $diagramMission['title'] ?? 'Misi Tantangan Studio' }}</span>
                                        <h3 class="font-display font-bold text-sm text-nyakola-forest hc-ink" x-text="missionMet ? 'Luar Biasa! Syarat Terpenuhi' : 'Capai Target Operasi Aman'"></h3>
                                    </div>
                                </div>
                                <p class="text-xs text-nyakola-ink/85 leading-relaxed hc-muted">{{ $missionGoalText }}</p>
                            </div>

                            <button type="button"
                                    @click="submitMission()"
                                    :disabled="savingMission || !missionMet"
                                    :class="missionMet ? 'bg-nyakola-forest hover:bg-nyakola-forest/90 text-nyakola-yellow shadow-md' : 'bg-gray-200 text-gray-500 cursor-not-allowed'"
                                    class="w-full py-3 rounded-xl font-display font-bold text-sm transition flex items-center justify-center gap-2">
                                <span x-show="!savingMission" x-text="missionMet ? 'Simpan Eksperimen & Buka Post-Test →' : 'Belum Memenuhi Syarat Target Misi'"></span>
                                <span x-show="savingMission">Menyimpan telemetry...</span>
                            </button>

                            <p x-show="missionFeedback" x-text="missionFeedback" class="text-xs font-semibold text-center text-emerald-700"></p>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        {{-- ===================================================================== --}}
        {{-- 3. BOTTOM HORIZONTAL CHOREOGRAPHY STRIP (Backcountry 101 Bottom Bar)  --}}
        {{-- ===================================================================== --}}
        <footer class="lg:h-24 bg-[#FAF6EC] border-t border-nyakola-forest/15 px-3 sm:px-5 pt-2 pb-16 lg:pb-2 flex items-center gap-3 overflow-x-auto shrink-0 z-20 hc-panel">
            <div class="hidden md:flex flex-col shrink-0 pr-3 border-r border-nyakola-forest/15">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-nyakola-forest/70 hc-muted">Koreografi Panduan</span>
                <span class="font-display font-bold text-xs text-nyakola-forest hc-ink" x-text="choreography.length + ' Babak Praktik'"></span>
            </div>

            <div class="flex items-center gap-2.5 flex-1">
                <template x-for="(stage, idx) in choreography" :key="'stage-' + idx">
                    <button type="button"
                            @click="startGuidedVideo(idx)"
                            :class="activeStageIndex === idx && guidedOpen
                                ? 'bg-white border-nyakola-coral ring-2 ring-nyakola-coral/25 shadow-sm hc-panel'
                                : 'bg-nyakola-paper/80 border-nyakola-forest/15 hover:bg-white hc-panel'"
                            class="flex items-center gap-2.5 px-3 py-2 rounded-xl border text-left transition min-w-[190px] max-w-[235px] shrink-0">
                        <span class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-extrabold shrink-0"
                              :class="activeStageIndex === idx && guidedPlaying ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-yellow'"
                              x-text="stage.babak || (idx + 1)"></span>
                        <div class="min-w-0">
                            <div class="text-[11px] font-bold text-nyakola-forest truncate hc-ink" x-text="stage.title"></div>
                            <div class="text-[10px] text-nyakola-ink/70 truncate hc-muted" x-text="activeStageIndex === idx && guidedPlaying ? '▶ Berjalan...' : 'Klik putar panduan'"></div>
                        </div>
                    </button>
                </template>
            </div>

            <div class="hidden xl:flex items-center gap-2 shrink-0 pl-2">
                <button type="button"
                        @click="guidedPlaying ? escapeGuidedMode() : startGuidedVideo(activeStageIndex)"
                        class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition"
                        :class="guidedPlaying ? 'bg-nyakola-coral text-white' : 'bg-nyakola-forest text-nyakola-yellow'">
                    <span x-text="guidedPlaying ? 'Ambil Alih (Esc)' : '▶ Putar Semua'"></span>
                </button>
            </div>
        </footer>
    </div>

    {{-- Bara Socratic AI Floating Assistant cleanly positioned over bottom-right of 3D Stage on desktop --}}
    <div id="tour-studio-bara-btn" class="nyakola-studio-bara-host">
        <x-bara-ai-drawer :module="$module" :chatLogs="$chatLogs" />
    </div>
</div>

@if(!$isDiagram)
<script src="https://cdn.jsdelivr.net/npm/three@0.158.0/build/three.min.js"></script>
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

        // Guided Mentor Video Pengiring state
        guidedOpen: false,
        guidedPlaying: false,
        videoExpanded: false,
        studentOverridden: false,
        ttsEnabled: false,
        activeStageIndex: 0,
        guidedProgressPct: 0,
        guidedTimer: null,
        sliderAnimRaf: null,
        targetSimParams: null,

        savingMission: false,
        missionFeedback: '',
        warningBanner: '',

        sim: Object.assign({
            tiltAngle: 25,
            sunHour: 11.0,
            irradiance: 850,
            temperature: 28,
            voc: 41.2,
            isc: 7.4,
            vmp: 32.8,
            imp: 6.4,
            powerOutput: 195.0,
            efficiency: 18.2,
            timeMode: 'siang',
            chargerType: 'mppt',
            soc: 55,
            activeLoads: 150,
            chargeStage: 'BULK',
            netCurrent: 4.5,
        }, dynDefaults, @js($initialSimState ?? [])),

        get isGuidedLocked() {
            return this.guidedPlaying && !this.studentOverridden;
        },

        get currentStage() {
            return this.choreography[this.activeStageIndex] || this.choreography[0] || {};
        },

        get missionMet() {
            if (this.engineType === 'solar_pv_3d') {
                return Number(this.sim.powerOutput) >= 185 && Number(this.sim.temperature) <= 50;
            }
            if (this.engineType === 'interactive_diagram') {
                const targetKey = this.diagramMission.target_output || (this.diagramOutputsMeta[0]?.key || 'OUT');
                const targetVal = Number(this.diagramMission.target_value ?? 5000);
                return Number(this.diagramOutputs[targetKey] ?? this.diagramPrimaryOut) >= targetVal;
            }
            return Number(this.sim.soc) >= 20 && Number(this.sim.soc) <= 92 && !this.warningBanner;
        },

        get targetText() {
            if (this.engineType === 'solar_pv_3d') {
                return 'Daya ≥ 185 W & T ≤ 50°C';
            }
            if (this.engineType === 'interactive_diagram') {
                const unit = this.diagramOutputsMeta[0]?.unit || 'Unit';
                return (this.diagramMission.target_output || 'Output') + ' ≥ ' + Number(this.diagramMission.target_value ?? 5000).toLocaleString('id-ID') + ' ' + unit;
            }
            return 'SoC 20–92% & Beban Aman';
        },

        get statusSummary() {
            if (this.engineType === 'solar_pv_3d') {
                if (this.sim.temperature > 50) {
                    return 'Suhu tinggi (>50°C) menurunkan tegangan Voc (Thermal Derating).';
                }
                if (this.sim.powerOutput >= 185) {
                    return 'Optimal! Daya pompa irigasi melampaui target misi 185 W.';
                }
                return 'Sesuaikan sudut tilt & jam matahari untuk mendorong daya ≥ 185 W.';
            }
            if (this.engineType === 'interactive_diagram') {
                return this.missionMet
                    ? 'Luar biasa! Konfigurasi variabelmu memenuhi target misi modul.'
                    : 'Sesuaikan parameter masukan hingga mencapai target misi modul.';
            }
            if (this.sim.timeMode === 'malam' && this.sim.soc <= 12) {
                return 'Darurat! Baterai hampir habis saat malam — kurangi beban Posyandu.';
            }
            if (this.sim.netCurrent >= 0) {
                return 'Surplus arus pengisian sedang mengisi baterai LiFePO4.';
            }
            return 'Baterai menyuplai kebutuhan listrik Posyandu (mode pelepasan).';
        },

        init() {
            this.sim.timeMode = String(this.sim.timeMode || this.sim.time_of_day || 'siang').toLowerCase() === 'malam' ? 'malam' : 'siang';
            this.sim.chargerType = String(this.sim.chargerType || this.sim.charger_type || 'mppt').toLowerCase() === 'pwm' ? 'pwm' : 'mppt';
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
                this.redrawCurve();
            });

            window.getNyakolaSimSnapshot = () => ({
                module: @js($module->code),
                engine: this.engineType,
                ...this.sim,
                diagramOutputs: this.diagramOutputs,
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
                spec: 'Titik Inspeksi #' + (idx + 1),
                desc: hs.desc || '',
            };
        },

        recalculate(syncAudio = true) {
            if (this.engineType === 'solar_pv_3d') {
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
                this.warningBanner = temp > 50 ? 'Thermal Derating Aktif (' + Math.round(temp) + '°C): Tegangan Sel Menurun' : '';
            } else if (this.engineType === 'interactive_diagram') {
                const resMap = {};
                this.diagramOutputsMeta.forEach((out) => {
                    const val = window.NyakolaSafeMath ? window.NyakolaSafeMath.eval(out.formula || '0', this.sim) : 0;
                    resMap[out.key] = Number(Math.max(0, val).toFixed(2));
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
                if (soc < 80) {
                    this.sim.chargeStage = this.sim.netCurrent >= 0 ? 'BULK' : 'DISCHARGE';
                } else if (soc < 95) {
                    this.sim.chargeStage = 'ABSORPTION';
                } else {
                    this.sim.chargeStage = 'FLOAT';
                }

                if (!isDay && soc <= 10) {
                    this.warningBanner = 'BLACKOUT POSYANDU! SoC Kritis ≤ 10% di Malam Hari';
                } else if (soc >= 96 && this.sim.netCurrent > 0.8) {
                    this.warningBanner = 'RISIKO OVERCHARGE! SoC > 95%, Aktifkan Pembatasan BMS';
                } else {
                    this.warningBanner = '';
                }
            }

            if (this.engineType !== 'interactive_diagram' && window.NyakolaStudio) {
                window.NyakolaStudio.updateState(this.sim);
            }
            if (this.rightTab === 'kurva') {
                this.redrawCurve();
            }
            if (syncAudio && window.NyakolaAudio) {
                window.NyakolaAudio.update({
                    irradiance: this.engineType === 'interactive_diagram' ? 850 : this.sim.irradiance,
                    powerWatts: this.engineType === 'interactive_diagram' ? Math.min(260, this.diagramPrimaryOut / 50) : this.sim.powerOutput,
                    currentAmps: this.engineType === 'solar_pv_3d' ? this.sim.imp : (this.engineType === 'battery_ess_3d' ? this.sim.netCurrent : 6),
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
        // GUIDED VIDEO PENGIRING + SMOOTH SLIDER CHOREOGRAPHY + ESCAPE UNLOCK
        // =====================================================================
        toggleGuidedVideo() {
            if (this.guidedOpen && this.guidedPlaying) {
                this.escapeGuidedMode();
            } else {
                this.startGuidedVideo(this.activeStageIndex || 0);
            }
        },

        startGuidedVideo(stageIndex = 0) {
            if (!this.choreography.length) {
                return;
            }
            this.clearGuidedTimers();
            this.guidedOpen = true;
            this.guidedPlaying = true;
            this.studentOverridden = false;
            this.activeStageIndex = stageIndex % this.choreography.length;
            this.runCurrentStage();
        },

        runCurrentStage() {
            const stage = this.choreography[this.activeStageIndex];
            if (!stage) {
                this.finishGuidedVideo();
                return;
            }

            if (stage.focusKey) {
                if (this.engineType === 'interactive_diagram' && String(stage.focusKey).startsWith('hotspot-')) {
                    this.selectDiagramHotspot(Number(stage.focusKey.replace('hotspot-', '')));
                } else if (window.NyakolaStudio) {
                    window.NyakolaStudio.focusByKey(stage.focusKey);
                }
            }

            if (this.$refs.mentorVideo) {
                this.$refs.mentorVideo.play().catch(() => {});
            }

            if (this.ttsEnabled && 'speechSynthesis' in window && stage.caption) {
                window.speechSynthesis.cancel();
                const u = new SpeechSynthesisUtterance(stage.caption);
                u.lang = 'id-ID';
                u.rate = 1.02;
                window.speechSynthesis.speak(u);
            }

            // Smoothly glide numeric/mode inputs over time to match what mentor is saying!
            const target = stage.params || {};
            if (target.timeMode) {
                this.sim.timeMode = target.timeMode;
            }
            if (target.chargerType) {
                this.sim.chargerType = target.chargerType;
            }
            this.smoothInterpolateTo(target, 1800);

            const durationMs = (Number(stage.duration) || 7) * 1000;
            const started = performance.now();

            this.guidedTimer = setInterval(() => {
                if (!this.guidedPlaying || this.studentOverridden) {
                    this.clearGuidedTimers();
                    return;
                }
                const elapsed = performance.now() - started;
                const stageFrac = Math.min(1, elapsed / durationMs);
                this.guidedProgressPct = ((this.activeStageIndex + stageFrac) / this.choreography.length) * 100;

                if (elapsed >= durationMs) {
                    clearInterval(this.guidedTimer);
                    this.guidedTimer = null;
                    if (this.activeStageIndex + 1 < this.choreography.length) {
                        this.activeStageIndex++;
                        this.runCurrentStage();
                    } else {
                        this.finishGuidedVideo();
                    }
                }
            }, 80);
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

        pauseGuidedVideo() {
            this.guidedPlaying = false;
            this.clearGuidedTimers();
            if (this.$refs.mentorVideo) {
                this.$refs.mentorVideo.pause();
            }
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        },

        escapeGuidedMode() {
            if (!this.guidedOpen && !this.guidedPlaying) {
                return;
            }
            this.guidedPlaying = false;
            this.studentOverridden = true;
            this.guidedOpen = false;
            this.clearGuidedTimers();
            if (this.$refs.mentorVideo) {
                this.$refs.mentorVideo.pause();
            }
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
            if (window.NyakolaAudio && typeof window.NyakolaAudio.playEscape === 'function') {
                window.NyakolaAudio.playEscape();
            }
        },

        finishGuidedVideo() {
            this.guidedPlaying = false;
            this.guidedProgressPct = 100;
            this.clearGuidedTimers();
            if (this.$refs.mentorVideo) {
                this.$refs.mentorVideo.pause();
            }
        },

        toggleVoiceOver() {
            this.ttsEnabled = !this.ttsEnabled;
            if (!this.ttsEnabled && 'speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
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
            if (this.isGuidedLocked) {
                return;
            }
            if (this.engineType === 'solar_pv_3d') {
                this.sim.tiltAngle = 25;
                this.sim.sunHour = 11.0;
                this.sim.temperature = 28;
            } else if (this.engineType === 'interactive_diagram') {
                this.diagramInputs.forEach((inp) => {
                    this.sim[inp.key] = Number(inp.default ?? inp.min ?? 10);
                });
            } else {
                this.sim.timeMode = 'siang';
                this.sim.chargerType = 'mppt';
                this.sim.soc = 55;
                this.sim.activeLoads = 150;
            }
            this.recalculate(true);
        },

        async submitMission() {
            if (!this.missionMet || this.savingMission) {
                return;
            }
            this.savingMission = true;
            this.missionFeedback = '';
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
                        simulation_state: this.sim,
                    }),
                });
                const data = await res.json();
                if (data && data.ok) {
                    if (window.NyakolaAudio) {
                        window.NyakolaAudio.playChime();
                    }
                    this.missionFeedback = data.message || 'Misi tercapai! Mengarahkan ke Post-Test...';
                    if (data.redirect) {
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 900);
                    }
                }
            } catch (e) {
                this.missionFeedback = 'Gagal menyimpan progres misi. Coba ulangi.';
            } finally {
                this.savingMission = false;
            }
        },
    };
}
</script>

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.css"/>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/driver.js@1.3.1/dist/driver.js.iife.js"></script>
<script>
    (function () {
        const tourKey = 'nyakola_tour_studio_v1_' + @json((string) (auth()->id() ?? 'guest'));
        window.startNyakolaStudioTour = function (force = false) {
            if (typeof window.driver === 'undefined') return;
            if (!force && localStorage.getItem(tourKey)) return;
            if (!force && document.body.classList.contains('reduced-motion')) return;

            localStorage.setItem(tourKey, '1');
            const steps = [
                {
                    element: '#tour-studio-canvas',
                    popover: {
                        title: 'Area Eksperimen Interaktif',
                        description: 'Putar model 3D dengan mouse/jari atau klik titik pin komponen untuk membaca fungsi fisikanya.'
                    }
                },
                {
                    element: '#tour-studio-panel',
                    popover: {
                        title: 'Panel Kendali, Kurva & Misi',
                        description: 'Geser parameter, pantau grafik respons secara real-time, lalu selesaikan target di tab Misi.'
                    }
                },
                {
                    element: '#tour-studio-video-btn',
                    popover: {
                        title: 'Video Pengiring Mentor',
                        description: 'Putar penjelasan Anida yang otomatis menggerakkan simulasi, lalu tekan Esc kapan saja untuk ambil alih kendali.'
                    }
                },
                {
                    element: '#tour-studio-bara-btn',
                    popover: {
                        title: 'Bara AI — Pendamping Sokrates',
                        description: 'Bingung kenapa grafik berubah? Klik Tanya Bara AI — Bara membaca posisi slider simulasimu langsung.'
                    }
                }
            ].filter((s) => document.querySelector(s.element));

            if (!steps.length) return;
            const d = window.driver.js.driver({
                showProgress: true,
                nextBtnText: 'Lanjut',
                prevBtnText: 'Kembali',
                doneBtnText: 'Mulai Praktik',
                popoverClass: 'nyakola-tour-theme',
                steps,
            });
            d.drive();
        };

        document.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => window.startNyakolaStudioTour(false), 750);
        });
    })();
</script>
@endpush
@endsection
