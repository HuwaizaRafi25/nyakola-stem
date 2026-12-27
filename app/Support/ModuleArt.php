<?php

namespace App\Support;

use App\Models\Module;

/**
 * Pemilihan adegan ilustrasi modul (komponen x-module-art).
 * Semua adegan memakai satu bingkai: langit krem, pulau awan megamendung, dan satu benda utama dari isi modulnya.
 * Gayanya sama dengan hero 3D di beranda (public/js/nyakola-hero-world.js). Aturannya ada di DESIGN.md bagian 4.
 */
class ModuleArt
{
    /** Adegan yang tersedia. Kunci dipakai di kolom modules.illustration dan pilihan di Studio Modul. */
    public const SCENES = [
        'pengukuran' => 'Pengukuran (jangka sorong)',
        'vektor' => 'Vektor dan perpindahan',
        'kinematika' => 'Gerak lurus (angkot dan motor)',
        'newton' => 'Gaya dan dorongan (gerobak)',
        'momentum' => 'Momentum dan impuls (tumbukan troli)',
        'rotasi' => 'Dinamika rotasi (dudukan putar dengan dua beban)',
        'elastis' => 'Elastisitas (bangku pegas dan penggaris)',
        'fluida' => 'Fluida (tandon, keran, dan pipa berleher)',
        'limit' => 'Limit fungsi (rel berlubang dan penunjuk tinggi)',
        'tertanam' => 'Sistem tertanam (papan kontrol, tombol, dan baterai)',
        'kalor' => 'Suhu dan kalor (termometer, es, dan celah jembatan)',
        'struktur' => 'Struktur dan material (balok tumpuan, uji tarik, dan rangka tandon)',
        'turunan' => 'Turunan (kurva bukit dan garis singgung)',
        'mekanik' => 'Sistem mekanik (motor, poros, transmisi roda gigi, dan kerekan)',
        'termo' => 'Termodinamika (tabung berpiston, alat ukur, dan mesin kalor)',
        'iotlanjut' => 'Internet of Things lanjutan (perantara pesan, gembok, dan tiga simpul alat)',
        'listrik' => 'Listrik statis (bola bermuatan dan kapasitor keping sejajar)',
        'otomasi' => 'Sistem otomasi dasar (konveyor pengisi, tombol pengaman, dan tandon dua pelampung)',
        'robotika' => 'Robotika dasar (lengan dua sendi dan sensor jarak)',
        'turbinangin' => 'Energi angin (turbin tiga bilah dan anemometer)',
        'airhidro' => 'Energi air (bendungan, pipa pesat, dan turbin)',
        'manajenergi' => 'Sistem manajemen energi (bus daya, panel surya, baterai, dan beban)',
        'robotlanjut' => 'Robotika lanjutan (lengan dua sendi menuju titik target dan jalur berhalangan)',
        'kontrolpid' => 'Sistem kontrol dan otomasi (diagram blok PID dan kurva respons)',
        'smartfarm' => 'Smart farming (bedeng tanaman, sensor tanah, dan tetes irigasi)',
        'smarthome' => 'Smart home (denah rumah kecil, lampu otomatis, dan meteran kWh)',
        'lestari' => 'Sustainable engineering (siklus daur hidup produk, daun, dan neraca karbon)',
        'integral' => 'Integral (kurva dan pias luas)',
        'optimasi' => 'Optimasi (puncak bukit keuntungan dan daerah layak berarsir)',
        'binomial' => 'Probabilitas lanjutan (papan peluang dan kurva lonceng)',
        'pemodelan' => 'Pemodelan matematika (titik data, kurva cocok, dan batang galat residual)',
        'gelombang' => 'Gelombang dan bunyi (tali bergetar dan pengeras suara)',
        'setimbang' => 'Kesetimbangan kimia (bejana dua arah dan timbangan molekul)',
        'organ' => 'Sistem organ manusia (jantung, paru, dan jalur koordinasi)',
        'dinamis' => 'Listrik dinamis (baterai, lampu, dan amperemeter)',
        'magnet' => 'Medan magnet (solenoida, kompas, dan kawat berarus)',
        'induksi' => 'Induksi elektromagnetik (kumparan, magnet gerak, dan transformator)',
        'spektrum' => 'Gelombang elektromagnetik (medan E-B tegak lurus dan pita spektrum)',
        'fisikamodern' => 'Fisika modern (foton mengenai logam, orbit atom Bohr, dan inti radioaktif)',
        'elektrokimia' => 'Elektrokimia (dua gelas sel volta, jembatan garam, dan voltmeter)',
        'biotek' => 'Bioteknologi (heliks DNA, plasmid cincin, dan bejana fermentasi)',
        'kecerdasan' => 'Artificial Intelligence (pohon keputusan dan jaringan simpul)',
        'machinelearning' => 'Machine learning dasar (titik data, garis model, dan pemisah latih-uji)',
        'monitoring' => 'Sistem monitoring (panel pantau grafik, garis ambang, dan lonceng alarm)',
        'analitika' => 'Analisis data (kaca pembesar, sampel, dan selang kepercayaan)',
        'sains' => 'Sains umum (atom)',
        'parsel' => 'Pemecahan masalah (ban berjalan)',
        'alur' => 'Algoritma (diagram alir)',
        'teknologi' => 'Pemrograman (layar kode)',
        'logika' => 'Logika digital (gerbang AND)',
        'siklus' => 'Proses desain (siklus rancang-uji)',
        'tuas' => 'Pesawat sederhana (tuas)',
        'rekayasa' => 'Mekanisme (roda gigi dan batang bergerigi)',
        'angin' => 'Energi terbarukan (kincir angin)',
        'surya' => 'Energi surya',
        'baterai' => 'Penyimpanan energi',
        'tumbuh' => 'Pertumbuhan berlipat (eksponen)',
        'timbangan' => 'Persamaan (timbangan)',
        'matematika' => 'Fungsi dan grafik',
        'trigono' => 'Trigonometri (mengukur tinggi)',
        'statistik' => 'Statistika (diagram batang)',
        'dadu' => 'Peluang (dua dadu)',
        'komposisi' => 'Komposisi dan invers (tiga kios fungsi)',
        'matriks' => 'Matriks (rak gudang 2×2)',
        'transformasi' => 'Geometri dan transformasi (pola batik)',
        'sudutrangkap' => 'Trigonometri lanjutan (roda bersabuk)',
        'barisan' => 'Barisan dan deret (tribun bertingkat)',
        'regresi' => 'Analisis data (garis tren regresi)',
        'fungsi' => 'Pemrograman lanjutan (alur fungsi)',
        'sensor' => 'Sensor dan aktuator (suhu & pompa)',
        'mikrokontroler' => 'Mikrokontroler (chip & LED)',
        'iot' => 'Internet of Things (stasiun telemetri)',
        'visualisasi' => 'Pengolahan data (kartu & pembersihan)',
    ];

    /**
     * Adegan umum per rumpun. Dipakai bila tidak ada adegan khusus yang cocok dengan isi modul,
     * supaya kartu tidak memamerkan benda yang tidak ada di modulnya.
     */
    public const GENERIC = [
        'sains' => 'Sains (umum)',
        'teknologi' => 'Teknologi (umum)',
        'rekayasa' => 'Rekayasa (umum)',
        'matematika' => 'Matematika (umum)',
    ];

    /** Modul resmi: adegan dipilih sesuai pertanyaan pemantik modulnya. */
    private const BY_CODE = [
        'M12-01' => 'limit',
        'T12-06' => 'tertanam',
        'S11-05' => 'kalor',
        'E11-01' => 'struktur',
        'M12-02' => 'turunan',
        'E11-02' => 'mekanik',
        'S11-06' => 'termo',
        'T12-03' => 'iotlanjut',
        'S12-01' => 'listrik',
        'E11-04' => 'otomasi',
        'E11-03' => 'robotika',
        'E11-06' => 'turbinangin',
        'E11-07' => 'airhidro',
        'E12-02' => 'manajenergi',
        'E12-03' => 'robotlanjut',
        'E12-04' => 'kontrolpid',
        'E12-05' => 'smartfarm',
        'E12-06' => 'smarthome',
        'E12-07' => 'lestari',
        'M12-03' => 'integral',
        'M12-04' => 'optimasi',
        'M12-05' => 'binomial',
        'M12-06' => 'pemodelan',
        'S11-07' => 'gelombang',
        'S11-08' => 'setimbang',
        'S11-09' => 'organ',
        'S12-02' => 'dinamis',
        'S12-03' => 'magnet',
        'S12-04' => 'induksi',
        'S12-05' => 'spektrum',
        'S12-06' => 'fisikamodern',
        'S12-07' => 'elektrokimia',
        'S12-08' => 'biotek',
        'T12-01' => 'kecerdasan',
        'T12-02' => 'machinelearning',
        'T12-04' => 'monitoring',
        'T12-05' => 'analitika',
        'S11-01' => 'momentum', 'S11-02' => 'rotasi', 'S11-03' => 'elastis', 'S11-04' => 'fluida',
        'S10-01' => 'pengukuran', 'S10-02' => 'vektor', 'S10-03' => 'kinematika', 'S10-04' => 'newton',
        'T10-01' => 'parsel', 'T10-02' => 'alur', 'T10-03' => 'teknologi', 'T10-04' => 'logika',
        'E10-01' => 'siklus', 'E10-02' => 'tuas', 'E10-03' => 'rekayasa', 'E10-04' => 'angin',
        'E11-05' => 'surya', 'E12-01' => 'baterai',
        'M10-01' => 'tumbuh', 'M10-02' => 'timbangan', 'M10-03' => 'matematika', 'M10-04' => 'trigono',
        'M10-05' => 'statistik', 'M10-06' => 'dadu',
        'M11-01' => 'komposisi', 'M11-02' => 'matriks', 'M11-03' => 'transformasi',
        'M11-04' => 'sudutrangkap', 'M11-05' => 'barisan', 'M11-06' => 'regresi',
        'T11-01' => 'fungsi', 'T11-02' => 'sensor', 'T11-03' => 'mikrokontroler',
        'T11-04' => 'iot', 'T11-05' => 'visualisasi',
    ];

    private const KEYWORDS = [
        'pengukuran' => ['ukur', 'besaran', 'satuan'],
        'vektor' => ['vektor', 'resultan'],
        'kinematika' => ['kinematika', 'gerak', 'kecepatan', 'percepatan'],
        'newton' => ['newton', 'gaya', 'dinamika'],
        'surya' => ['surya', 'solar', 'fotovoltaik', 'cahaya'],
        'baterai' => ['baterai', 'battery', 'penyimpanan', 'listrik'],
        'angin' => ['terbarukan', 'angin', 'turbin'],
        'tuas' => ['pesawat sederhana', 'tuas', 'katrol'],
        'siklus' => ['rancang', 'desain', 'design'],
        'logika' => ['logika', 'gerbang', 'bilangan biner'],
        'alur' => ['algoritma', 'diagram alir'],
        'dadu' => ['peluang', 'probabilitas'],
        'statistik' => ['statistika'],
        'trigono' => ['trigonometri', 'sudut'],
        'timbangan' => ['persamaan', 'pertidaksamaan'],
        'tumbuh' => ['eksponen', 'logaritma', 'barisan', 'deret'],
        'matematika' => ['fungsi', 'grafik', 'limit', 'turunan', 'integral'],
        'teknologi' => ['komputasi', 'program', 'jaringan', 'digital', 'sensor', 'iot', 'mikrokontroler'],
        'rekayasa' => ['mesin', 'mekanisme', 'struktur', 'jembatan', 'kontrol'],
    ];

    /** Warna rumpun untuk lingkaran latar, diambil dari palet. */
    private const STRAND_TINT = [
        'science' => ['#398B60', '.13'], 'technology' => ['#3B8EC9', '.13'],
        'engineering' => ['#E66858', '.12'], 'mathematics' => ['#FED13A', '.22'],
    ];

    private const SCENE_STRAND = [
        'limit' => 'mathematics',
        'tertanam' => 'technology',
        'kalor' => 'science',
        'struktur' => 'engineering',
        'turunan' => 'mathematics',
        'mekanik' => 'engineering',
        'termo' => 'science',
        'iotlanjut' => 'technology',
        'listrik' => 'science',
        'otomasi' => 'engineering',
        'robotika' => 'engineering',
        'turbinangin' => 'engineering',
        'airhidro' => 'engineering',
        'manajenergi' => 'engineering',
        'robotlanjut' => 'engineering',
        'kontrolpid' => 'engineering',
        'smartfarm' => 'engineering',
        'smarthome' => 'engineering',
        'lestari' => 'engineering',
        'integral' => 'mathematics',
        'optimasi' => 'mathematics',
        'binomial' => 'mathematics',
        'pemodelan' => 'mathematics',
        'gelombang' => 'science',
        'setimbang' => 'science',
        'organ' => 'science',
        'dinamis' => 'science',
        'magnet' => 'science',
        'induksi' => 'science',
        'spektrum' => 'science',
        'fisikamodern' => 'science',
        'elektrokimia' => 'science',
        'biotek' => 'science',
        'kecerdasan' => 'technology',
        'machinelearning' => 'technology',
        'monitoring' => 'technology',
        'analitika' => 'technology',
        'momentum' => 'science', 'rotasi' => 'science', 'elastis' => 'science', 'fluida' => 'science',
        'pengukuran' => 'science', 'vektor' => 'science', 'kinematika' => 'science', 'newton' => 'science', 'sains' => 'science',
        'parsel' => 'technology', 'alur' => 'technology', 'teknologi' => 'technology', 'logika' => 'technology',
        'siklus' => 'engineering', 'tuas' => 'engineering', 'rekayasa' => 'engineering', 'angin' => 'engineering',
        'surya' => 'engineering', 'baterai' => 'engineering',
        'tumbuh' => 'mathematics', 'timbangan' => 'mathematics', 'matematika' => 'mathematics', 'trigono' => 'mathematics',
        'statistik' => 'mathematics', 'dadu' => 'mathematics',
        'komposisi' => 'mathematics', 'matriks' => 'mathematics', 'transformasi' => 'mathematics',
        'sudutrangkap' => 'mathematics', 'barisan' => 'mathematics', 'regresi' => 'mathematics',
        'fungsi' => 'technology', 'sensor' => 'technology', 'mikrokontroler' => 'technology',
        'iot' => 'technology', 'visualisasi' => 'technology',
    ];

    public const SKY = '#FDF4E3';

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
        if ($module->code && isset(self::BY_CODE[$module->code])) {
            return self::BY_CODE[$module->code];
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

    /** Warna latar di sekitar ilustrasi (untuk wadah yang lebih besar dari gambarnya). */
    public static function background(string $scene): string
    {
        return self::SKY;
    }

    /** @return array{0: string, 1: string} warna dan opasitas lingkaran rumpun */
    public static function tint(string $scene): array
    {
        return self::STRAND_TINT[self::SCENE_STRAND[$scene] ?? 'science'];
    }

    /** Garis tepi pulau awan bergerigi, seperti alas pulau di hero 3D. */
    public static function islandPath(float $cx, float $cy, float $rx, float $ry, int $bumps = 9, float $depth = 0.09): string
    {
        static $cache = [];
        $key = "$cx|$cy|$rx|$ry|$bumps|$depth";
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $points = [];
        for ($i = 0; $i < 108; $i++) {
            $a = $i / 108 * 2 * M_PI;
            $r = 1 - $depth + $depth * abs(cos($a * $bumps / 2));
            $points[] = round($cx + cos($a) * $rx * $r, 1).' '.round($cy + sin($a) * $ry * $r, 1);
        }

        return $cache[$key] = 'M'.implode('L', $points).'Z';
    }
}
