<?php

namespace App\Support;

use App\Models\Module;

/** Pemilihan adegan ilustrasi modul (komponen x-module-art). */
class ModuleArt
{
    /** Adegan yang tersedia. Kunci dipakai di kolom modules.illustration dan pilihan di Studio Modul. */
    public const SCENES = [
        'pengukuran' => 'Pengukuran (jangka sorong)',
        'vektor' => 'Vektor dan resultan',
        'kinematika' => 'Gerak dan kecepatan',
        'newton' => 'Gaya dan dorongan',
        'surya' => 'Energi surya',
        'baterai' => 'Penyimpanan energi',
        'sains' => 'Sains umum (atom)',
        'teknologi' => 'Teknologi (sirkuit & kode)',
        'rekayasa' => 'Rekayasa (roda gigi)',
        'matematika' => 'Matematika (grafik fungsi)',
    ];

    private const KEYWORDS = [
        'pengukuran' => ['ukur', 'besaran', 'satuan'],
        'vektor' => ['vektor', 'resultan'],
        'kinematika' => ['kinematika', 'gerak', 'kecepatan', 'percepatan'],
        'newton' => ['newton', 'gaya', 'dinamika'],
        'surya' => ['surya', 'solar', 'fotovoltaik', 'cahaya'],
        'baterai' => ['baterai', 'battery', 'penyimpanan', 'listrik'],
        'matematika' => ['fungsi', 'peluang', 'statistika', 'trigonometri', 'grafik', 'barisan', 'limit', 'turunan', 'integral'],
        'teknologi' => ['komputasi', 'program', 'algoritma', 'data', 'jaringan', 'digital', 'sensor', 'iot', 'mikrokontroler'],
        'rekayasa' => ['rancang', 'pesawat', 'mesin', 'struktur', 'jembatan', 'kontrol'],
    ];

    private const BACKGROUNDS = [
        'pengukuran' => '#F6EEDB', 'vektor' => '#EEF3E7', 'kinematika' => '#E4EFF4', 'newton' => '#F8EBD7',
        'surya' => '#E7F0F8', 'baterai' => '#EEF3E7', 'sains' => '#E9F2DF', 'teknologi' => '#E6EEF1',
        'rekayasa' => '#FBEBD8', 'matematika' => '#F4EEDB',
    ];

    public static function sceneFor(?Module $module, ?string $scene = null): string
    {
        if ($scene && isset(self::SCENES[$scene])) {
            return $scene;
        }
        if (! $module) {
            return 'sains';
        }
        if ($module->illustration && isset(self::SCENES[$module->illustration])) {
            return $module->illustration;
        }

        $haystack = mb_strtolower($module->title.' '.$module->slug);
        foreach (self::KEYWORDS as $key => $words) {
            foreach ($words as $w) {
                if (str_contains($haystack, $w)) {
                    return $key;
                }
            }
        }

        return match ($module->strand) {
            'technology' => 'teknologi',
            'engineering' => 'rekayasa',
            'mathematics' => 'matematika',
            default => 'sains',
        };
    }

    public static function background(string $scene): string
    {
        return self::BACKGROUNDS[$scene] ?? '#E9F2DF';
    }
}
