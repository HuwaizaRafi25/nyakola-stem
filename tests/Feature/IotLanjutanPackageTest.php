<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket T12-03 Internet of Things Lanjutan terhadap brief (docs/brief/T12-03.md). */
class IotLanjutanPackageTest extends TestCase
{
    use DraftPackageChecks;

    private const TOPIK_BEREDAR = [
        'sma/kebun/suhu',
        'sma/kebun/pompa',
        'sma/lab/suhu',
        'sma/lab/pintu',
        'sma/lab/lemari/suhu',
        'smp/kebun/suhu',
    ];

    private const HARAPAN_MISI1 = [
        [0, 2],
        [2, 3, 4],
        [0, 5],
        [0, 1, 2, 3, 4],
        [0, 2, 5],
    ];

    /** [sandi, versi, batas, jalur] */
    private const PERANGKAT = [
        ['Unik', '1.10.0', '1.9.3', 'Terenkripsi'],
        ['Bawaan pabrik', '2.1.0', '2.0.4', 'Teks terbuka'],
        ['Unik', '1.4.12', '1.5.0', 'Terenkripsi'],
        ['Unik', '3.0.1', '3.0.1', 'Teks terbuka'],
        ['Bawaan pabrik', '1.2.0', '1.9.3', 'Terenkripsi'],
        ['Unik', '2.0.10', '2.0.4', 'Terenkripsi'],
    ];

    protected function code(): string
    {
        return 'T12-03';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-teknologi-12/iot-lanjutan.html';
    }

    protected function artKey(): string
    {
        return 'iotlanjut';
    }

    protected function expectedPasses(): array
    {
        return [
            [[1, 2, 3, 0, 6]],
            [[3, 0, 1, 2, 0, 3]],
            [[2, 1, 2, 1], [2, 2, 2, 1], [2, 3, 2, 1]],
        ];
    }

    private static function matchTopic(string $pola, string $topik): bool
    {
        $p = explode('/', $pola);
        $t = explode('/', $topik);
        for ($i = 0; $i < count($p); $i++) {
            if ($p[$i] === '#') {
                return $i <= count($t);
            }
            if ($i >= count($t)) {
                return false;
            }
            if ($p[$i] !== '+' && $p[$i] !== $t[$i]) {
                return false;
            }
        }

        return count($p) === count($t);
    }

    private static function compareVersion(string $a, string $b): int
    {
        $pa = array_map('intval', explode('.', $a));
        $pb = array_map('intval', explode('.', $b));
        $n = max(count($pa), count($pb));
        for ($i = 0; $i < $n; $i++) {
            $va = $pa[$i] ?? 0;
            $vb = $pb[$i] ?? 0;
            if ($va < $vb) {
                return -1;
            }
            if ($va > $vb) {
                return 1;
            }
        }

        return 0;
    }

    private static function deviceAction(string $sandi, string $versi, string $batas, string $jalur): int
    {
        if ($sandi === 'Bawaan pabrik') {
            return 0;
        }
        if (self::compareVersion($versi, $batas) < 0) {
            return 1;
        }
        if ($jalur === 'Teks terbuka') {
            return 2;
        }

        return 3;
    }

    private static function countStages(int $total, int $g1, int $kali): int
    {
        $sisa = $total;
        $ukuran = $g1;
        $tahap = 0;
        while ($sisa > 0) {
            $tahap++;
            $sisa -= $ukuran;
            $ukuran *= $kali;
        }

        return $tahap;
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            $choices = $mission['choices'];
            foreach (self::HARAPAN_MISI1 as $j => $expected) {
                $matched = [];
                foreach (self::TOPIK_BEREDAR as $idx => $topik) {
                    if (self::matchTopic($choices[$v[$j]], $topik)) {
                        $matched[] = $idx;
                    }
                }
                if ($matched !== $expected) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            foreach (self::PERANGKAT as $j => [$sandi, $versi, $batas, $jalur]) {
                if ($v[$j] !== self::deviceAction($sandi, $versi, $batas, $jalur)) {
                    return false;
                }
            }

            return true;
        }
        $g1 = [5, 10, 20, 50, 100][$v[0]];
        $kali = [2, 3, 5, 10][$v[1]];
        $tunggu = [2, 6, 12, 24][$v[2]];
        $ambang = [1, 5, 15, 30][$v[3]];
        $tahap = self::countStages(600, $g1, $kali);

        return $g1 <= 30
            && ($g1 * 0.10) >= 2.0 - 1e-9
            && $tunggu > 8
            && $ambang > 2
            && $ambang < 10
            && ($tahap * $tunggu) <= 48;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'tanda + dikira mencakup semua tingkat' => [4, 5, 3, 0, 6],
                'berlangganan semua lalu disaring sendiri' => [0, 0, 0, 0, 0],
                'tanda # dikira satu tingkat' => [1, 5, 3, 0, 6],
            ],
            1 => [
                'versi dibaca seperti bilangan desimal' => [1, 0, 1, 2, 0, 1],
                'enkripsi dianggap menutup semua celah' => [3, 2, 3, 2, 3, 3],
                'versi sama dianggap usang' => [3, 0, 1, 1, 0, 3],
            ],
            2 => [
                'langsung ke kelompok besar' => [4, 1, 2, 1],
                'tidak menunggu gejala muncul' => [2, 1, 1, 1],
                'ambang terlalu peka' => [2, 1, 2, 0],
                'kelompok pertama terlalu kecil' => [1, 1, 2, 1],
            ],
        ];
    }

    protected function forbiddenInPackage(): array
    {
        return ['Kunci indeks', '"key"', 'onMissionSlide(', '.evaluateMission('];
    }

    public function test_hidden_quantities_only_appear_after_passing(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        foreach ([
            "if(mode==='mission'&&buka)metrics.push(['Topik cocok'",
            "if(mode==='mission'&&buka)metrics.push(['Tindakan pertama'",
            "if(mode==='mission'&&buka){",
            "metrics.push(['Jumlah tahap'",
            "const hasil=text=>buka&&text",
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_no_literal_less_than_in_mission_requirements(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        foreach ($lessons as $lesson) {
            foreach ($lesson['mission']['syarat'] ?? [] as $line) {
                $this->assertStringNotContainsString('<', $line);
            }
        }
    }

    public function test_subscription_tests_differ_only_in_wildcard_sign(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        $first = array_values($lessons)[0];
        $this->assertStringContainsString('desa/pos1/+', $first['testA']['title']);
        $this->assertStringContainsString('2 dari 3 topik', $first['testA']['result']);
        $this->assertStringContainsString('desa/pos1/#', $first['testB']['title']);
        $this->assertStringContainsString('3 dari 3 topik', $first['testB']['result']);
    }

    public function test_safety_disclaimer_present(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        $this->assertStringContainsString('bukan panduan menyerang', $html);
    }
}
