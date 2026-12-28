<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket T12-06 Sistem Tertanam (Embedded Systems) terhadap brief (docs/brief/T12-06.md). */
class SistemTertanamPackageTest extends TestCase
{
    use DraftPackageChecks;

    /** [lama sinyal ms, batas tanggapan ms] */
    private const SIGNALS = [
        [400, 1000], [3, 2000], [600, 5], [0.02, 1000], [80, 150], [200, 0.01],
    ];

    /** [tegangan V, jeda s, [d1, d2, d3], pemeriksa] */
    private const LOGS = [
        [3.2, 1.2, [120, 90, 60], 14],
        [2.4, 9.5, [10, 20, 30], 60],
        [3.1, 12.0, [200, 40, 30], 14],
        [3.3, 2.0, [150, 100, 50], 45],
        [3.0, 7.5, [100, 100, 100], 44],
        [2.6, 1.0, [90, 80, 70], 239],
    ];

    protected function code(): string
    {
        return 'T12-06';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-teknologi-12/sistem-tertanam.html';
    }

    protected function artKey(): string
    {
        return 'tertanam';
    }

    protected function expectedPasses(): array
    {
        return [[[0, 1, 1, 2, 0, 2]], [[2, 2, 1, 1]], [[3, 0, 1, 2, 3, 0]]];
    }

    private static function signalVerdict(float $lama, float $tanggap): int
    {
        if ($lama >= 50 - 1e-9 && $tanggap >= 100 - 1e-9) {
            return 0;
        }
        if ($lama >= 0.1 - 1e-9 && $tanggap >= 0.1 - 1e-9) {
            return 1;
        }

        return 2;
    }

    private static function logVerdict(float $v, float $jeda, array $d, int $cek): int
    {
        if ($v < 2.7 - 1e-9) {
            return 0;
        }
        if ($jeda > 8.0 + 1e-9) {
            return 1;
        }
        if (array_sum($d) % 256 !== $cek) {
            return 2;
        }

        return 3;
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach (self::SIGNALS as $j => [$lama, $tanggap]) {
                if ($v[$j] !== self::signalVerdict($lama, $tanggap)) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            $selang = [1, 5, 10, 20, 30][$v[0]];
            $kirim = [1, 2, 3, 6, 12][$v[1]];
            $bita = [8, 16, 32][$v[2]];
            $bat = [1200, 2500, 5000][$v[3]];
            $arus = 0.05 + (30 + 600 / $kirim) / ($selang * 60);
            $hari = (0.8 * $bat) / $arus / 24;

            return $hari >= 180 - 1e-9
                && $selang <= 10 + 1e-9
                && $selang * $kirim <= 30 + 1e-9
                && $kirim * $bita <= 80 + 1e-9
                && $bita >= 16 - 1e-9
                && $bat <= 2500 + 1e-9;
        }
        foreach (self::LOGS as $j => [$volt, $jeda, $d, $cek]) {
            if ($v[$j] !== self::logVerdict($volt, $jeda, $d, $cek)) {
                return false;
            }
        }

        return true;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'hanya melihat batas tanggapan' => array_map(fn ($s) => $s[1] >= 100 ? 0 : ($s[1] >= 0.1 ? 1 : 2), self::SIGNALS),
                'hanya melihat lama sinyal' => array_map(fn ($s) => $s[0] >= 50 ? 0 : ($s[0] >= 0.1 ? 1 : 2), self::SIGNALS),
                'semua diberi interupsi' => [1, 1, 1, 1, 1, 1],
                'yang penting selalu interupsi sisanya putaran utama' => [1, 1, 1, 0, 0, 0],
            ],
            1 => [
                'kirim setiap ukuran supaya aman' => [2, 0, 1, 1],
                'hanya memperjarang ukuran' => [3, 0, 1, 1],
                'memori penyangga dilupakan' => [2, 3, 2, 1],
                'memilih baterai terbesar' => [2, 2, 1, 2],
            ],
            2 => [
                'angka pemeriksa tidak dihitung' => array_map(fn ($l) => $l[0] < 2.7 ? 0 : ($l[1] > 8 ? 1 : 3), self::LOGS),
                'jumlah tidak dikurangi 256' => array_map(fn ($l) => $l[0] < 2.7 ? 0 : ($l[1] > 8 ? 1 : (array_sum($l[2]) !== $l[3] ? 2 : 3)), self::LOGS),
                'urutan pemeriksaan dibalik' => array_map(fn ($l) => array_sum($l[2]) % 256 !== $l[3] ? 2 : ($l[1] > 8 ? 1 : ($l[0] < 2.7 ? 0 : 3)), self::LOGS),
            ],
        ];
    }

    protected function forbiddenInPackage(): array
    {
        return ['Kunci indeks', '"key"', 'onMissionSlide(', '.evaluateMission(', '192 hari'];
    }

    public function test_hidden_quantities_only_appear_after_passing(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        foreach ([
            "if(buka)metrics.push(['Cara tepat'",
            "if(buka)metrics.push(['Arus'",
            "if(buka)metrics.push(['Sisa ÷ 256'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_power_tests_differ_only_in_send_schedule(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        $second = array_values($lessons)[1];
        $this->assertStringContainsString('tiap 5 menit', $second['testA']['desc']);
        $this->assertStringContainsString('setiap ukuran', $second['testA']['desc']);
        $this->assertStringContainsString('tiap 6 ukuran', $second['testB']['desc']);
        $this->assertStringContainsString('39 hari', $second['testA']['result']);
        $this->assertStringContainsString('172 hari', $second['testB']['result']);
    }
}
