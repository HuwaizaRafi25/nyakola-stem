@extends('layouts.app')

@section('content')
@php
    $simConfig = $module->simulation_config_json ?? [];
    $choreography = $module->video_choreography_json ?? [];
    $is3D = in_array($module->engine_type, ['solar_pv_3d', 'battery_ess_3d'], true);
    $mission = $simConfig['mission'] ?? ['title' => 'Misi Eksperimen', 'description' => 'Uji perubahan parameter simulasi.', 'target_value' => 100];
    $hasLocalVideo = $module->video_url && file_exists(public_path(ltrim($module->video_url, '/')));
@endphp

<div
    x-data="nyakolaSimulationPage()"
    x-init="initStudio()"
    class="max-w-7xl mx-auto px-5 sm:px-8 py-8 lg:py-12 space-y-8"
>
    <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-nyakola-forest/10 pb-6">
        <div class="space-y-1">
            <div class="flex items-center gap-2 text-xs font-semibold text-nyakola-forest/65 hc-muted">
                <a href="{{ route('learn.overview', $module->slug) }}" class="hover:text-nyakola-forest transition">Peta Modul {{ $module->code }}</a>
                <span>/</span>
                <span class="text-nyakola-fresh font-bold">Studio Simulasi</span>
            </div>
            <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-nyakola-forest hc-ink">{{ $module->title }}</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <button
                type="button"
                id="tour-sim-audio"
                @click="togglePhysicsAudio()"
                :class="audioActive ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-paper text-nyakola-forest border border-nyakola-forest/15 hover:bg-nyakola-mint'"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-bold transition hc-panel"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H3v6h3l5 4V5zM15.54 8.46a5 5 0 010 7.07"/>
                </svg>
                <span x-text="audioActive ? 'Audio Fisika: Aktif' : 'Audio Fisika: Hening'"></span>
            </button>

            <button
                type="button"
                @click="startStudioTour()"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full bg-nyakola-paper border border-nyakola-forest/15 text-xs font-bold text-nyakola-forest hover:bg-nyakola-mint transition hc-panel"
            >
                <svg class="w-4 h-4 text-nyakola-fresh" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" d="M12 8h.01M11 12h1v4h1"/>
                </svg>
                <span>Panduan Studio</span>
            </button>

            <a href="{{ url('/modul/' . $module->slug . '/diskusi') }}" class="inline-flex items-center px-5 py-2.5 rounded-full nyakola-btn-secondary text-xs">
                Ruang Karsa
            </a>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-8 space-y-6">
            @if($is3D)
                <section id="tour-sim-viewport" class="rounded-[2rem] bg-[#0B241B] text-nyakola-cream p-3.5 sm:p-4 shadow-2xl border border-nyakola-fresh/30 space-y-3 relative">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-nyakola-mint/70 mr-1.5">Sudut Kamera:</span>
                            <button type="button" @click="setCam('isometrik')" :class="activeCam === 'isometrik' ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white/10 text-nyakola-mint hover:bg-white/20'" class="px-3 py-1 rounded-full text-[11px] font-bold transition">Isometrik</button>
                            <button type="button" @click="setCam('atas')" :class="activeCam === 'atas' ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white/10 text-nyakola-mint hover:bg-white/20'" class="px-3 py-1 rounded-full text-[11px] font-bold transition">Tampak Atas</button>
                            <button type="button" @click="setCam('komponen')" :class="activeCam === 'komponen' ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white/10 text-nyakola-mint hover:bg-white/20'" class="px-3 py-1 rounded-full text-[11px] font-bold transition">Fokus Komponen</button>
                            <button type="button" @click="setCam('sirkuit')" :class="activeCam === 'sirkuit' ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white/10 text-nyakola-mint hover:bg-white/20'" class="px-3 py-1 rounded-full text-[11px] font-bold transition">Aliran Sirkuit</button>
                        </div>
                        <span class="text-[11px] text-nyakola-mint/65">Putar 360° • Zoom • Klik objek untuk inspeksi</span>
                    </div>

                    <div class="relative rounded-2xl overflow-hidden bg-[#081C15]">
                        <div id="nyakola-studio-canvas" class="w-full h-[380px] sm:h-[450px] cursor-grab active:cursor-grabbing"></div>

                        <div x-show="webglFailed" class="absolute inset-0 flex flex-col items-center justify-center p-8 text-center bg-[#0B241B] space-y-3" style="display: none;">
                            <p class="font-display font-bold text-lg text-nyakola-yellow">Mode Skema Hemat Daya Aktif</p>
                            <p class="text-xs text-nyakola-mint/80 max-w-md">Perangkat sedang membatasi akselerasi WebGL. Seluruh kontrol fisika dan kurva grafik di bawah tetap berfungsi 100% secara real-time.</p>
                        </div>

                        <div
                            x-show="inspectedPart !== null"
                            x-transition
                            class="absolute bottom-4 left-4 right-4 sm:right-auto sm:max-w-sm rounded-2xl bg-nyakola-forest/95 backdrop-blur-md border border-nyakola-yellow/50 p-4 shadow-xl space-y-1.5"
                            style="display: none;"
                        >
                            <template x-if="inspectedPart">
                                <div class="space-y-1">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-nyakola-yellow" x-text="inspectedPart.spec"></span>
                                            <h4 class="font-display font-bold text-sm text-white" x-text="inspectedPart.title"></h4>
                                        </div>
                                        <button type="button" @click="inspectedPart = null" class="text-xs text-nyakola-mint/70 hover:text-white">Tutup</button>
                                    </div>
                                    <p class="text-xs text-nyakola-mint/85 leading-relaxed" x-text="inspectedPart.desc"></p>
                                </div>
                            </template>
                        </div>
                    </div>
                </section>

                <section class="rounded-[2rem] bg-[#0B241B] text-nyakola-cream p-5 border border-nyakola-fresh/25 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-nyakola-yellow">
                            {{ $module->engine_type === 'solar_pv_3d' ? 'Kurva Karakteristik I-V & Titik Daya Maksimum (MPP)' : 'Kurva Pengisian Baterai Tiga Tahap (CC-CV)' }}
                        </span>
                        <span class="text-[11px] font-mono text-nyakola-mint/70">Plotter Fisika Real-Time</span>
                    </div>
                    <canvas id="nyakola-curve-canvas" width="720" height="205" class="w-full h-auto rounded-xl"></canvas>
                </section>
            @else
                <section id="tour-sim-viewport" class="nyakola-surface rounded-[2rem] p-6 sm:p-8 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">Diagram Skematik & Hotspot Interaktif</span>
                            <h2 class="font-display font-bold text-xl text-nyakola-forest hc-ink">Klik Titik Nomor pada Skema untuk Inspeksi Komponen</h2>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-nyakola-mint text-nyakola-forest text-xs font-bold">Mode Modul Dinamis</span>
                    </div>

                    <div class="relative rounded-3xl bg-[#0B241B] overflow-hidden aspect-[16/9] border border-nyakola-fresh/30">
                        <svg viewBox="0 0 800 450" fill="none" class="w-full h-full">
                            <path d="M0 140 Q180 120 340 240 T800 350 L800 450 L0 450 Z" fill="#1E4D37"/>
                            <path d="M40 130 H185 V165 H40 Z" fill="#38BDF8" fill-opacity="0.75"/>
                            <path d="M180 155 L580 318" stroke="#94A3B8" stroke-width="18" stroke-linecap="round"/>
                            <path d="M180 155 L580 318" stroke="#38BDF8" stroke-width="8" stroke-dasharray="14 10" stroke-linecap="round"/>
                            <circle cx="608" cy="326" r="36" fill="#123F30" stroke="#FED13A" stroke-width="5"/>
                            <rect x="655" y="292" width="90" height="68" rx="8" fill="#FDF4E3" stroke="#123F30" stroke-width="3"/>
                        </svg>

                        <template x-for="(spot, idx) in dynamicHotspots" :key="idx">
                            <button
                                type="button"
                                @click="activeHotspot = spot"
                                :style="'left:' + spot.x + '%; top:' + spot.y + '%;'"
                                :class="activeHotspot && activeHotspot.title === spot.title ? 'bg-nyakola-yellow text-nyakola-forest scale-110' : 'bg-nyakola-forest text-nyakola-yellow border-nyakola-yellow'"
                                class="absolute -translate-x-1/2 -translate-y-1/2 w-9 h-9 rounded-full border-2 font-display font-extrabold text-xs shadow-lg transition flex items-center justify-center"
                                x-text="idx + 1"
                            ></button>
                        </template>
                    </div>

                    <div x-show="activeHotspot" class="p-5 rounded-2xl bg-nyakola-mint/70 border border-nyakola-fresh/20 space-y-1 hc-panel" style="display: none;">
                        <template x-if="activeHotspot">
                            <div>
                                <h4 class="font-display font-bold text-base text-nyakola-forest hc-ink" x-text="activeHotspot.title"></h4>
                                <p class="text-sm text-nyakola-forest/80 mt-1 leading-relaxed hc-muted" x-text="activeHotspot.desc"></p>
                            </div>
                        </template>
                    </div>
                </section>
            @endif

            @if(!empty($choreography))
                <section id="tour-sim-video" class="nyakola-surface rounded-[2rem] p-6 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-nyakola-fresh">{{ $module->video_mentor_name }}</span>
                            <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink" x-text="activeStage.title"></h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                :class="studentOverridden ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-nyakola-mint text-nyakola-forest'"
                                class="px-3.5 py-1.5 rounded-full text-[11px] font-bold"
                                x-text="studentOverridden ? 'Kendali Mandiri Aktif' : 'Tersinkronisasi ke 3D'"
                            ></span>
                            <button
                                type="button"
                                x-show="studentOverridden"
                                @click="resumeChoreography()"
                                class="px-3.5 py-1.5 rounded-full bg-nyakola-forest text-nyakola-cream text-[11px] font-bold hover:bg-nyakola-fresh transition"
                                style="display: none;"
                            >
                                Sinkronkan Kembali
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
                        <div class="md:col-span-5">
                            @if($hasLocalVideo)
                                <video
                                    id="mentor-sync-video"
                                    src="{{ asset(ltrim($module->video_url, '/')) }}"
                                    controls
                                    @timeupdate="onVideoTimeUpdate($event)"
                                    @play="studentOverridden = false"
                                    class="w-full rounded-2xl bg-black aspect-video border border-nyakola-forest/15"
                                ></video>
                            @else
                                <div class="rounded-2xl bg-nyakola-forest text-nyakola-cream p-5 aspect-video flex flex-col justify-between">
                                    <div class="flex items-center justify-between text-[11px] text-nyakola-mint/80">
                                        <span class="font-bold text-nyakola-yellow">Panduan Terkoreografi</span>
                                        <span class="font-mono" x-text="formatSeconds(choreoTimer) + ' / 03:00'"></span>
                                    </div>
                                    <div class="flex items-center gap-3 my-auto">
                                        <div class="w-12 h-12 shrink-0">
                                            <x-nyakola-art name="bara-badak" alt="Bara" class="w-full h-full" />
                                        </div>
                                        <p class="text-xs text-nyakola-mint/90 leading-relaxed line-clamp-3" x-text="activeStage.caption"></p>
                                    </div>
                                    <button
                                        type="button"
                                        @click="toggleChoreoTimer()"
                                        class="w-full py-2 rounded-xl nyakola-btn-primary text-xs"
                                        x-text="choreoRunning ? 'Jeda Panduan Otomatis' : 'Putar Panduan Gerak 3D'"
                                    ></button>
                                </div>
                            @endif
                        </div>

                        <div class="md:col-span-7 space-y-3">
                            <p class="text-xs sm:text-sm text-nyakola-forest/80 leading-relaxed hc-muted" x-text="activeStage.caption"></p>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="(st, idx) in choreography" :key="idx">
                                    <button
                                        type="button"
                                        @click="jumpToStage(st)"
                                        :class="activeStage.start === st.start && !studentOverridden ? 'bg-nyakola-forest text-nyakola-cream border-nyakola-forest' : 'bg-nyakola-cream/80 text-nyakola-forest border-nyakola-forest/10 hover:bg-nyakola-mint'"
                                        class="p-3 rounded-xl border text-left transition"
                                    >
                                        <span class="block text-[10px] font-mono opacity-75" x-text="formatSeconds(st.start) + ' - ' + formatSeconds(st.end)"></span>
                                        <span class="block text-xs font-bold line-clamp-1 mt-0.5" x-text="st.title"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <aside class="lg:col-span-4 space-y-6">
            <section id="tour-sim-controls" class="nyakola-surface rounded-[2rem] p-6 sm:p-7 space-y-6">
                <div class="flex items-center justify-between border-b border-nyakola-forest/10 pb-4">
                    <h2 class="font-display font-bold text-lg text-nyakola-forest hc-ink">Kendali Variabel Fisika</h2>
                    <span class="text-[11px] font-bold text-nyakola-fresh uppercase tracking-wider">Real-Time</span>
                </div>

                @if($module->engine_type === 'solar_pv_3d')
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                            <span class="text-[11px] text-nyakola-forest/65 block hc-muted">Tegangan (Vmp)</span>
                            <span class="font-mono font-bold text-lg text-nyakola-forest hc-ink" x-text="sim.vmp.toFixed(1) + ' V'"></span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                            <span class="text-[11px] text-nyakola-forest/65 block hc-muted">Arus (Imp)</span>
                            <span class="font-mono font-bold text-lg text-nyakola-forest hc-ink" x-text="sim.imp.toFixed(2) + ' A'"></span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-nyakola-yellow/45 border border-nyakola-forest/15">
                            <span class="text-[11px] font-bold text-nyakola-forest block">Daya Output</span>
                            <span class="font-mono font-extrabold text-xl text-nyakola-forest" x-text="sim.powerOutput + ' W'"></span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                            <span class="text-[11px] text-nyakola-forest/65 block hc-muted">Efisiensi Sel</span>
                            <span class="font-mono font-bold text-lg text-nyakola-forest hc-ink" x-text="sim.efficiency + '%'"></span>
                        </div>
                    </div>

                    <div class="space-y-5 text-xs">
                        <div class="space-y-1.5">
                            <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                <span>Sudut Kemiringan Panel (θ)</span>
                                <span class="font-mono text-nyakola-fresh" x-text="sim.tiltAngle + '°'"></span>
                            </div>
                            <input type="range" min="0" max="60" step="1" x-model.number="sim.tiltAngle" @input="onManualInput()" class="w-full accent-nyakola-forest">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                <span>Posisi Waktu Matahari</span>
                                <span class="font-mono text-nyakola-fresh" x-text="sim.sunHour.toFixed(1) + ' WIB'"></span>
                            </div>
                            <input type="range" min="6" max="18" step="0.5" x-model.number="sim.sunHour" @input="onManualInput()" class="w-full accent-nyakola-forest">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                <span>Intensitas Cahaya (Irradiance G)</span>
                                <span class="font-mono text-nyakola-fresh" x-text="sim.irradiance + ' W/m2'"></span>
                            </div>
                            <input type="range" min="0" max="1000" step="25" x-model.number="sim.irradiance" @input="onManualInput()" class="w-full accent-nyakola-forest">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                <span>Suhu Permukaan Sel (T_cell)</span>
                                <span class="font-mono" :class="sim.temperature > 45 ? 'text-rose-700 font-extrabold' : 'text-nyakola-fresh'" x-text="sim.temperature + ' °C'"></span>
                            </div>
                            <input type="range" min="20" max="75" step="1" x-model.number="sim.temperature" @input="onManualInput()" class="w-full accent-nyakola-forest">
                            <p x-show="sim.temperature > 45" class="text-[11px] font-semibold text-rose-800 bg-rose-50 px-3 py-2 rounded-xl border border-rose-200">
                                Penurunan termal aktif: suhu di atas 45°C menyusutkan tegangan Voc.
                            </p>
                        </div>
                    </div>
                @elseif($module->engine_type === 'battery_ess_3d')
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3.5 rounded-2xl bg-nyakola-yellow/45 border border-nyakola-forest/15">
                            <span class="text-[11px] font-bold text-nyakola-forest block">Kapasitas (SoC)</span>
                            <span class="font-mono font-extrabold text-xl text-nyakola-forest" x-text="Math.round(sim.soc) + '%'"></span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                            <span class="text-[11px] text-nyakola-forest/65 block hc-muted">Kurasan (DoD)</span>
                            <span class="font-mono font-bold text-lg text-nyakola-forest hc-ink" x-text="Math.round(100 - sim.soc) + '%'"></span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                            <span class="text-[11px] text-nyakola-forest/65 block hc-muted">Tahap Charger</span>
                            <span class="font-mono font-bold text-xs text-nyakola-forest hc-ink" x-text="sim.chargeStage"></span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-nyakola-cream/80 border border-nyakola-forest/10 hc-panel">
                            <span class="text-[11px] text-nyakola-forest/65 block hc-muted">Arus Bersih</span>
                            <span class="font-mono font-bold text-lg text-nyakola-forest hc-ink" x-text="(sim.netCurrent >= 0 ? '+' : '') + sim.netCurrent.toFixed(1) + ' A'"></span>
                        </div>
                    </div>

                    <div class="space-y-5 text-xs">
                        <div class="space-y-2">
                            <span class="font-bold text-nyakola-forest block hc-ink">Siklus Operasional</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="sim.timeMode = 'day'; onManualInput()" :class="sim.timeMode === 'day' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-2.5 rounded-xl font-bold transition">Siang (Isi Daya)</button>
                                <button type="button" @click="sim.timeMode = 'night'; onManualInput()" :class="sim.timeMode === 'night' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-2.5 rounded-xl font-bold transition">Malam (Beban)</button>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <span class="font-bold text-nyakola-forest block hc-ink">Solar Charge Controller</span>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" @click="sim.chargerType = 'mppt'; onManualInput()" :class="sim.chargerType === 'mppt' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-2 rounded-xl font-bold transition">MPPT</button>
                                <button type="button" @click="sim.chargerType = 'pwm'; onManualInput()" :class="sim.chargerType === 'pwm' ? 'bg-nyakola-forest text-nyakola-yellow' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-2 rounded-xl font-bold transition">PWM</button>
                                <button type="button" @click="sim.chargerType = 'direct'; onManualInput()" :class="sim.chargerType === 'direct' ? 'bg-rose-700 text-white' : 'bg-nyakola-mint/70 text-nyakola-forest'" class="py-2 rounded-xl font-bold transition">Direct</button>
                            </div>
                            <p x-show="sim.chargerType === 'direct' && sim.timeMode === 'day' && sim.soc > 85" class="text-[11px] font-semibold text-rose-800 bg-rose-50 px-3 py-2 rounded-xl border border-rose-200">
                                Peringatan bahaya: tanpa controller, baterai mengalami overcharge pada SoC tinggi.
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                <span>State of Charge (SoC)</span>
                                <span class="font-mono text-nyakola-fresh" x-text="Math.round(sim.soc) + '%'"></span>
                            </div>
                            <input type="range" min="10" max="100" step="1" x-model.number="sim.soc" @input="onManualInput()" class="w-full accent-nyakola-forest">
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                <span>Beban Aktif Posyandu (2.5A/unit)</span>
                                <span class="font-mono text-nyakola-fresh" x-text="sim.activeLoads + ' Unit'"></span>
                            </div>
                            <input type="range" min="1" max="3" step="1" x-model.number="sim.activeLoads" @input="onManualInput()" class="w-full accent-nyakola-forest">
                        </div>
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-3">
                        <template x-for="out in dynamicOutputs" :key="out.key">
                            <div class="p-4 rounded-2xl bg-nyakola-yellow/40 border border-nyakola-forest/15 flex items-center justify-between">
                                <span class="text-xs font-bold text-nyakola-forest" x-text="out.label"></span>
                                <span class="font-mono font-extrabold text-lg text-nyakola-forest" x-text="out.value + ' ' + out.unit"></span>
                            </div>
                        </template>
                    </div>

                    <div class="space-y-4 text-xs">
                        <template x-for="inp in dynamicInputs" :key="inp.key">
                            <div class="space-y-1.5">
                                <div class="flex justify-between font-bold text-nyakola-forest hc-ink">
                                    <span x-text="inp.label"></span>
                                    <span class="font-mono text-nyakola-fresh" x-text="dynamicVars[inp.key] + ' ' + inp.unit"></span>
                                </div>
                                <input type="range" :min="inp.min" :max="inp.max" :step="inp.step || 1" x-model.number="dynamicVars[inp.key]" @input="recalcDynamic()" class="w-full accent-nyakola-forest">
                            </div>
                        </template>
                    </div>
                @endif
            </section>

            <section id="tour-sim-mission" class="rounded-[2rem] bg-nyakola-forest text-nyakola-cream p-6 sm:p-7 space-y-4 shadow-lg">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-nyakola-yellow">Misi Lapangan</span>
                    <span :class="missionReached ? 'bg-nyakola-yellow text-nyakola-forest' : 'bg-white/10 text-nyakola-mint'" class="px-3 py-1 rounded-full text-[11px] font-bold" x-text="missionReached ? 'Target Tercapai' : 'Dalam Eksperimen'"></span>
                </div>
                <h3 class="font-display font-bold text-lg text-white">{{ $mission['title'] ?? 'Tantangan Eksperimen' }}</h3>
                <p class="text-xs text-nyakola-mint/85 leading-relaxed">{{ $mission['description'] ?? '' }}</p>

                <button
                    type="button"
                    x-show="missionReached"
                    @click="saveMission()"
                    :disabled="missionSaving"
                    class="w-full py-3.5 rounded-full nyakola-btn-primary text-xs"
                    style="display: none;"
                >
                    <span x-text="missionSaved ? 'Misi Tercatat Tuntas — Lanjut ke Ruang Karsa' : (missionSaving ? 'Menyimpan...' : 'Simpan Ketuntasan Misi')"></span>
                </button>
            </section>
        </aside>
    </div>
</div>
<x-bara-ai-drawer :module="$module" :chatLogs="$chatLogs" />
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
<script src="{{ asset('js/nyakola-audio.js') }}?v={{ filemtime(public_path('js/nyakola-audio.js')) }}"></script>
<script src="{{ asset('js/nyakola-studio-3d.js') }}?v={{ filemtime(public_path('js/nyakola-studio-3d.js')) }}"></script>
<script>
    function nyakolaSimulationPage() {
        return {
            engineType: @js($module->engine_type),
            simConfig: @js($simConfig),
            choreography: @js($choreography),
            activeStage: { title: 'Eksplorasi Mandiri', caption: 'Atur variabel fisika untuk mengamati reaksi sistem secara langsung.' },
            choreoTimer: 0,
            choreoRunning: false,
            choreoHandle: null,
            studentOverridden: false,
            activeCam: 'isometrik',
            inspectedPart: null,
            webglFailed: false,
            audioActive: false,
            missionReached: @js((bool) ($progress->mission_completed ?? false)),
            missionSaved: @js((bool) ($progress->mission_completed ?? false)),
            missionSaving: false,
            dynamicInputs: [],
            dynamicOutputs: [],
            dynamicHotspots: [],
            dynamicVars: {},
            activeHotspot: null,
            sim: {
                tiltAngle: 18,
                sunHour: 11.5,
                irradiance: 850,
                temperature: 31,
                voc: 38.6,
                isc: 8.0,
                vmp: 31.6,
                imp: 7.3,
                powerOutput: 230,
                efficiency: '18.5',
                timeMode: 'day',
                chargerType: 'mppt',
                soc: 60,
                activeLoads: 2,
                chargeStage: 'Bulk (CC)',
                netCurrent: 13.1
            },

            initStudio() {
                window.getNyakolaSimSnapshot = () => {
    return this.engineType === 'interactive_diagram' ? this.dynamicVars : this.sim;
};
                if (this.choreography.length > 0) {
                    this.activeStage = this.choreography[0];
                }

                if (this.engineType === 'interactive_diagram') {
                    this.dynamicInputs = this.simConfig.inputs || [];
                    this.dynamicHotspots = this.simConfig.hotspots || [];
                    if (this.dynamicHotspots.length > 0) {
                        this.activeHotspot = this.dynamicHotspots[0];
                    }
                    this.dynamicInputs.forEach((inp) => {
                        this.dynamicVars[inp.key] = inp.default ?? inp.min ?? 10;
                    });
                    this.recalcDynamic();
                } else {
                    this.recalc3DPhysics();
                    this.$nextTick(() => {
                        const ok = window.NyakolaStudio && window.NyakolaStudio.init(
                            'nyakola-studio-canvas',
                            this.engineType,
                            this.sim,
                            (partInfo) => { this.inspectedPart = partInfo; }
                        );
                        if (!ok) {
                            this.webglFailed = true;
                        }
                        if (window.NyakolaStudio) {
                            window.NyakolaStudio.drawCurve('nyakola-curve-canvas');
                        }
                    });
                }

                window.addEventListener('beforeunload', () => {
                    if (window.NyakolaStudio) window.NyakolaStudio.dispose();
                });
            },

            setCam(preset) {
                this.activeCam = preset;
                if (window.NyakolaStudio) window.NyakolaStudio.setCameraPreset(preset);
            },

            togglePhysicsAudio() {
                this.audioActive = !this.audioActive;
                if (window.NyakolaAudio) {
                    window.NyakolaAudio.setMuted(!this.audioActive);
                    if (this.audioActive) {
                        window.NyakolaAudio.playChime();
                        this.syncAudio();
                    }
                }
            },

            syncAudio() {
                if (!this.audioActive || !window.NyakolaAudio || typeof window.NyakolaAudio.update !== 'function') return;
                window.NyakolaAudio.update({
                    irradiance: this.engineType === 'solar_pv_3d' ? this.sim.irradiance : (this.sim.timeMode === 'day' ? 850 : 40),
                    powerWatts: this.sim.powerOutput
                });
            },

            recalc3DPhysics() {
                if (this.engineType === 'solar_pv_3d') {
                    if (this.sim.irradiance <= 0) {
                        this.sim.voc = 0;
                        this.sim.isc = 0;
                        this.sim.vmp = 0;
                        this.sim.imp = 0;
                        this.sim.powerOutput = 0;
                        this.sim.efficiency = '0.0';
                    } else {
                        const dt = this.sim.temperature - 25;
                        const tempFactor = Math.max(0.55, 1 - 0.0042 * dt);
                        const optTilt = Math.abs(this.sim.sunHour - 12) * 5 + 12;
                        const cosFactor = Math.max(
                            0.2,
                            Math.cos(((this.sim.tiltAngle - optTilt) * Math.PI) / 180) *
                            Math.cos((((this.sim.sunHour - 12) * 15 * Math.PI) / 180) * 0.45)
                        );
                        const effG = this.sim.irradiance * cosFactor;
                        const logAdj = 1 + 0.04 * Math.log(Math.max(0.05, effG / 1000));
                        this.sim.voc = Math.max(12, 39.6 * tempFactor * logAdj);
                        this.sim.isc = Math.max(0, 9.4 * (effG / 1000) * (1 + 0.0005 * dt));
                        this.sim.vmp = this.sim.voc * 0.82;
                        this.sim.imp = this.sim.isc * 0.91;
                        this.sim.powerOutput = Math.round(this.sim.vmp * this.sim.imp);
                        this.sim.efficiency = (19.8 * tempFactor * cosFactor).toFixed(1);
                    }
                    const targetW = (this.simConfig.mission && this.simConfig.mission.target_value) || 265;
                    if (this.sim.powerOutput >= targetW && !this.missionReached) {
                        this.missionReached = true;
                        if (window.nyakolaToast) window.nyakolaToast('Target Misi Tercapai', 'Daya panel surya berhasil mencapai target pompa irigasi desa.');
                    }
                } else {
                    const isDay = this.sim.timeMode === 'day';
                    let chargeI = 0;
                    if (isDay) {
                        if (this.sim.chargerType === 'mppt') {
                            chargeI = this.sim.soc < 80 ? 18.1 : Math.max(0.8, 18.1 * Math.exp(-(this.sim.soc - 80) / 8.5));
                        } else if (this.sim.chargerType === 'pwm') {
                            chargeI = this.sim.soc < 80 ? 8.1 : Math.max(0.6, 8.1 * Math.exp(-(this.sim.soc - 80) / 10));
                        } else {
                            chargeI = 15.5;
                        }
                    }
                    const loadI = this.sim.activeLoads * 2.5;
                    this.sim.netCurrent = chargeI - loadI;
                    if (!isDay) {
                        this.sim.chargeStage = 'Discharging';
                    } else if (this.sim.chargerType === 'direct') {
                        this.sim.chargeStage = this.sim.soc > 85 ? 'OVERCHARGE' : 'Unregulated';
                    } else if (this.sim.soc < 80) {
                        this.sim.chargeStage = 'Bulk (CC)';
                    } else if (this.sim.soc < 98) {
                        this.sim.chargeStage = 'Absorption (CV)';
                    } else {
                        this.sim.chargeStage = 'Float';
                    }
                    this.sim.powerOutput = Math.round(Math.abs(this.sim.netCurrent) * 13.8);

                    const targetSoc = (this.simConfig.mission && this.simConfig.mission.target_value) || 75;
                    if (this.sim.chargerType === 'mppt' && this.sim.soc >= targetSoc && !this.missionReached) {
                        this.missionReached = true;
                        if (window.nyakolaToast) window.nyakolaToast('Target Misi Tercapai', 'Sistem baterai MPPT sudah berada pada batas kapasitas aman.');
                    }
                }

                if (window.NyakolaStudio) {
                    window.NyakolaStudio.updateState(this.sim);
                    window.NyakolaStudio.drawCurve('nyakola-curve-canvas');
                }
                this.syncAudio();
            },

            recalcDynamic() {
                const defs = this.simConfig.outputs || [];
                const targetKey = this.simConfig.mission ? this.simConfig.mission.target_output : null;
                const targetVal = this.simConfig.mission ? Number(this.simConfig.mission.target_value) : null;

                this.dynamicOutputs = defs.map((d) => {
                    const val = window.NyakolaSafeMath ? window.NyakolaSafeMath.eval(d.formula, this.dynamicVars) : 0;
                    if (targetKey && d.key === targetKey && targetVal !== null && val >= targetVal) {
                        this.missionReached = true;
                    }
                    return { key: d.key, label: d.label, unit: d.unit, value: val.toFixed(1) };
                });
            },

            onManualInput() {
                this.studentOverridden = true;
                if (this.choreoRunning) this.stopChoreoTimer();
                const v = document.getElementById('mentor-sync-video');
                if (v && !v.paused) v.pause();
                this.recalc3DPhysics();
            },

            onVideoTimeUpdate(ev) {
                if (this.studentOverridden) return;
                this.applyStageAt(ev.target.currentTime);
            },

            toggleChoreoTimer() {
                if (this.choreoRunning) {
                    this.stopChoreoTimer();
                    return;
                }
                this.studentOverridden = false;
                this.choreoRunning = true;
                this.choreoHandle = setInterval(() => {
                    this.choreoTimer = this.choreoTimer >= 180 ? 0 : this.choreoTimer + 2;
                    this.applyStageAt(this.choreoTimer);
                }, 480);
            },

            stopChoreoTimer() {
                this.choreoRunning = false;
                if (this.choreoHandle) { clearInterval(this.choreoHandle); this.choreoHandle = null; }
            },

            applyStageAt(sec) {
                const found = this.choreography.find((s) => sec >= s.start && sec <= s.end);
                if (found) {
                    this.activeStage = found;
                    if (found.params) Object.assign(this.sim, found.params);
                    this.recalc3DPhysics();
                }
            },

            jumpToStage(stage) {
                this.studentOverridden = false;
                this.activeStage = stage;
                this.choreoTimer = stage.start;
                const v = document.getElementById('mentor-sync-video');
                if (v) v.currentTime = stage.start;
                if (stage.params) Object.assign(this.sim, stage.params);
                this.recalc3DPhysics();
            },

            resumeChoreography() {
                this.studentOverridden = false;
                this.applyStageAt(this.choreoTimer);
            },

            formatSeconds(sec) {
                const m = String(Math.floor(sec / 60)).padStart(2, '0');
                const s = String(Math.floor(sec % 60)).padStart(2, '0');
                return m + ':' + s;
            },

            async saveMission() {
                if (this.missionSaved) {
                    window.location.href = @js(url('/modul/' . $module->slug . '/diskusi'));
                    return;
                }
                this.missionSaving = true;
                try {
                    await fetch(@js(route('learn.mission', $module->slug)), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ simulation_state: this.engineType === 'interactive_diagram' ? this.dynamicVars : this.sim })
                    });
                    this.missionSaved = true;
                    if (window.NyakolaAudio && this.audioActive) window.NyakolaAudio.playChime();
                    if (window.nyakolaToast) window.nyakolaToast('Misi Tersimpan', 'Status ketuntasan modul dan rapor emailmu telah diperbarui.');
                } catch (e) {} finally {
                    this.missionSaving = false;
                }
            },

            startStudioTour() {
                if (typeof window.driver === 'undefined') return;
                const tour = window.driver.js.driver({
                    showProgress: true,
                    nextBtnText: 'Lanjut',
                    prevBtnText: 'Kembali',
                    doneBtnText: 'Mulai Eksperimen',
                    popoverClass: 'nyakola-tour-theme',
                    steps: [
                        { element: '#tour-sim-viewport', popover: { title: 'Ruang Visualisasi 3D Bebas Perspektif', description: 'Putar kamera 360 derajat, perbesar, gunakan 4 preset sudut kamera, atau klik komponen 3D untuk melihat spesifikasi tekniknya.' } },
                        { element: '#tour-sim-controls', popover: { title: 'Kendali Variabel Fisika', description: 'Geser parameter fisika untuk melihat dampaknya seketika pada objek 3D, kurva grafik, dan suara fisika.' } },
                        { element: '#tour-sim-mission', popover: { title: 'Selesaikan Misi Lapangan', description: 'Capai target daya atau kapasitas baterai yang diminta untuk menuntaskan modul ini.' } }
                    ]
                });
                tour.drive();
            }
        }
    }
</script>
@endpush
