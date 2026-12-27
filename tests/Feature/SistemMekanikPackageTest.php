<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket E11-02 Sistem Mekanik terhadap brief (docs/brief/E11-02.md). */
class SistemMekanikPackageTest extends TestCase
{
    use DraftPackageChecks;

    protected function code(): string
    {
        return 'E11-02';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-engineering-11/sistem-mekanik.html';
    }

    protected function artKey(): string
    {
        return 'mekanik';
    }

    protected function expectedPasses(): array
    {
        return [[[0, 1, 2, 0, 1, 0]], [[0, 2, 2, 2]], [[2, 0, 3, 4, 1]]];
    }

    private static function putusanPoros(array $row): int
    {
        $omega = 2.0 * M_PI * $row['rpm'] / 60.0;
        $torsi = $row['daya'] / $omega;
        if ($torsi > $row['torsiIzin'] + 1e-9) {
            return 1;
        }
        if ($row['rpm'] > $row['batasRpm'] + 1e-9) {
            return 2;
        }

        return 0;
    }

    private static function cekTransmisi(array $v, array $mission): bool
    {
        $jenis = $mission['jenisData'];
        $rasioOpts = $mission['rasioOpts'];
        $j1 = $jenis[$v[0]];
        $r1 = $rasioOpts[$v[1]];
        $j2 = $jenis[$v[2]];
        $r2 = $rasioOpts[$v[3]];
        if (! $j1['selip']) {
            return false;
        }
        if ($r1 > $j1['maks'] || $r2 > $j2['maks']) {
            return false;
        }
        $iTotal = $r1 * $r2;
        $nAkhir = $mission['rpmMotor'] / $iTotal;
        $tAkhir = $mission['torsiMotor'] * $iTotal * $j1['eta'] * $j2['eta'];
        $e = 1e-9;

        return $nAkhir >= $mission['nMin'] - $e
            && $nAkhir <= $mission['nMax'] + $e
            && $tAkhir >= $mission['torsiMin'] - $e;
    }

    private static function dayaButuhMesin(array $row): float
    {
        $g = 10.0;
        if ($row['jenis'] === 'angkat') {
            $pBeban = $row['massa'] * $g * $row['v'];
        } elseif ($row['jenis'] === 'tarik') {
            $pBeban = $row['gaya'] * $row['v'];
        } else {
            $pBeban = $row['torsi'] * (2.0 * M_PI * $row['rpm'] / 60.0);
        }

        return $pBeban / $row['eta'];
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach ($mission['rows'] as $j => $row) {
                if ($v[$j] !== self::putusanPoros($row)) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            return self::cekTransmisi($v, $mission);
        }

        $motors = $mission['kartu'];
        foreach ($mission['rows'] as $j => $row) {
            $butuh = self::dayaButuhMesin($row);
            $kandidat = [];
            foreach ($motors as $idx => $m) {
                if ($m['daya'] + 1e-9 >= $butuh && (! $row['butuhRem'] || $m['rem'])) {
                    $kandidat[] = $idx;
                }
            }
            usort($kandidat, fn ($a, $b) => $motors[$a]['daya'] <=> $motors[$b]['daya']);
            if (empty($kandidat) || $v[$j] !== $kandidat[0]) {
                return false;
            }
        }

        return true;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'daya besar dikira torsi besar' => [1, 1, 2, 1, 0, 1],
                'putaran tidak diubah ke rad/s' => [0, 0, 2, 0, 0, 0],
                'putaran cepat dikira torsi besar' => [1, 0, 1, 0, 0, 1],
            ],
            1 => [
                'rasio dijumlahkan bukan dikalikan' => [0, 3, 2, 3],
                'efisiensi dilupakan' => [0, 2, 0, 2],
                'satu tingkat besar saja' => [0, 5, 2, 0],
                'selip pelindung dilupakan' => [2, 2, 0, 2],
            ],
            2 => [
                'efisiensi dilupakan' => [1, 0, 3, 2, 1],
                'rem dilupakan' => [2, 0, 3, 3, 1],
                'selalu motor terbesar' => [4, 4, 4, 4, 4],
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
            "if(buka){\n        metrics.push(['Torsi poros'",
            "if(buka){\n        metrics.push(['Putaran akhir'",
            "if(buka){\n        metrics.push(['Daya beban'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_sample_values_and_safety_boundary_are_stated(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        $this->assertStringContainsString('angka latihan', $html);
        $this->assertStringContainsString('lift orang', $html);
    }
}
