<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket E11-01 Struktur dan Material terhadap brief (docs/brief/E11-01.md). */
class StrukturMaterialPackageTest extends TestCase
{
    use DraftPackageChecks;

    /** [bentang m, batas kN, daftar [gaya kN, x dari kiri m]] */
    private const BENTANG = 6.0;

    private const BATAS = 5.0;

    private const BALOK = [
        [[6, 3], [3, 5]],
        [[6, 1], [2, 3]],
        [[3, 4], [4, 5]],
        [[1, 3], [3, 8]],
        [[7, 2.5], [2, 1]],
        [[2, 2], [2, 7.5]],
    ];

    protected function code(): string
    {
        return 'E11-01';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-engineering-11/struktur-material.html';
    }

    protected function artKey(): string
    {
        return 'struktur';
    }

    protected function expectedPasses(): array
    {
        return [[[2, 1, 2, 3, 1, 0]], [[0, 1, 2, 4, 3]], [[2, 0, 3]]];
    }

    private static function putusanBalok(array $beban): int
    {
        $sumF = 0.0;
        $sumM = 0.0;
        foreach ($beban as [$f, $x]) {
            $sumF += $f;
            $sumM += $f * $x;
        }
        $rR = $sumM / self::BENTANG;
        $rL = $sumF - $rR;
        if ($rL < -1e-9) {
            return 3;
        }
        if ($rL > self::BATAS + 1e-9) {
            return 1;
        }
        if ($rR > self::BATAS + 1e-9) {
            return 2;
        }

        return 0;
    }

    private static function cocokTugas(array $row, array $bahan, array $semua): bool
    {
        $e = 1e-9;
        if (isset($row['minSigma']) && $bahan['sigma'] < $row['minSigma'] - $e) {
            return false;
        }
        if (isset($row['minEps']) && $bahan['eps'] < $row['minEps'] - $e) {
            return false;
        }
        if (isset($row['elasticEps']) && $bahan['sigma'] < $bahan['E'] * 1000 * $row['elasticEps'] - $e) {
            return false;
        }
        if (isset($row['maxRho']) && $bahan['rho'] >= $row['maxRho'] - $e) {
            return false;
        }
        if (isset($row['minE']) && $bahan['E'] < $row['minE'] - $e) {
            return false;
        }
        if (isset($row['redam']) && $bahan['redam'] !== $row['redam']) {
            return false;
        }
        if (! empty($row['maxRatio'])) {
            $mx = max(array_map(fn ($b) => $b['E'] / $b['rho'], $semua));
            if ($bahan['E'] / $bahan['rho'] < $mx - $e) {
                return false;
            }
        }

        return true;
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach (self::BALOK as $j => $beban) {
                if ($v[$j] !== self::putusanBalok($beban)) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            $semua = $mission['kartu'];
            foreach ($mission['rows'] as $j => $row) {
                if (! self::cocokTugas($row, $semua[$v[$j]], $semua)) {
                    return false;
                }
            }

            return true;
        }
        $H = [0.5, 1.0, 1.5, 2.0, 3.0][$v[0]];
        $Ab = [100, 150, 200, 250, 300, 400][$v[1]];
        $Am = [100, 150, 200, 250, 300, 400][$v[2]];
        $cMap = [100 => 13, 150 => 31, 200 => 59, 250 => 108, 300 => 158, 400 => 270];
        $W = 4.0;
        $F = 10.0;
        $L = hypot($W / 2, $H);
        $fTekan = ($F / 2) * $L / $H;
        $fTarik = ($F / 2) * ($W / 2) / $H;
        $fkTarik = 240.0 / ($fTarik * 1000.0 / $Ab);
        $fkLuluhMiring = 240.0 / ($fTekan * 1000.0 / $Am);
        $fkTekuk = ($cMap[$Am] / ($L * $L)) / $fTekan;
        $massa = 7.8e-3 * (2 * $L * $Am + $W * $Ab);
        $e = 1e-9;

        return $H <= 2.0 + $e && $massa <= 13.2 + $e && $fkTarik >= 2.0 - $e && min($fkLuluhMiring, $fkTekuk) >= 2.0 - $e;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'beban selalu dibagi dua sama rata' => [0, 0, 0, 0, 0, 0],
                'hanya jumlah beban yang dilihat' => [1, 1, 1, 0, 1, 0],
                'beban di luar tumpuan dianggap biasa' => [2, 1, 2, 0, 1, 0],
                'tumpuan terdekat memikul seluruh beban' => [2, 1, 2, 0, 1, 0],
            ],
            1 => [
                'yang paling kuat dipakai di mana-mana' => [1, 1, 1, 1, 1],
                'kaku disamakan dengan kuat' => [0, 1, 0, 1, 0],
                'ulet disamakan dengan lentur' => [0, 1, 2, 1, 3],
            ],
            2 => [
                'rangka serendah mungkin supaya hemat' => [0, 0, 0],
                'tekuk dilupakan' => [2, 0, 0],
                'batang bawah dan miring disamakan' => [2, 3, 3],
                'semua profil terbesar' => [2, 5, 5],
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
            "if(buka){\n        metrics.push(['Tumpuan kiri'",
            "if(buka){\n        metrics.push(['ε putus'",
            "if(buka){\n        metrics.push(['FK tarik'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_usage_boundary_and_sample_values_are_stated(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        $this->assertStringContainsString('Ini model latihan. Bangunan sungguhan mengikuti standar dan dihitung ahlinya.', $html);
        $this->assertStringContainsString('nilai contoh', $html);
        $this->assertStringContainsString('angka latihan', $html);
    }
}
