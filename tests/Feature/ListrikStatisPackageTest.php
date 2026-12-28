<?php

namespace Tests\Feature;

use App\Support\JsLiteral;
use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket S12-01 Listrik Statis terhadap brief (docs/brief/S12-01.md). */
class ListrikStatisPackageTest extends TestCase
{
    use DraftPackageChecks;

    private const EPS0 = 8.85e-12;

    /** [qA, rAB, qB, rBC, qC] dalam nC dan cm */
    private const BALLS = [
        [40, 20, 10, 10, 10],
        [40, 20, -10, 10, 20],
        [60, 20, -30, 10, 10],
        [90, 30, 20, 20, 30],
        [-80, 20, 20, 10, 30],
        [-90, 30, 10, 10, -10],
    ];

    protected function code(): string
    {
        return 'S12-01';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-sains-12/listrik-statis.html';
    }

    protected function artKey(): string
    {
        return 'listrik';
    }

    protected function expectedPasses(): array
    {
        return [[[1, 2, 0, 2, 0, 1]], [[1, 1, 5, 2]], [[2, 2, 1, 2]]];
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach (self::BALLS as $j => [$qA, $rAB, $qB, $rBC, $qC]) {
                $fA = 90 * $qA * $qB / ($rAB * $rAB);
                $fC = -90 * $qC * $qB / ($rBC * $rBC);
                $net = $fA + $fC;
                $ans = abs($net) <= 1e-6 ? 1 : ($net > 0 ? 2 : 0);
                if ($v[$j] !== $ans) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            $qA = $mission['qOpts'][$v[0]];
            $rA = $mission['rOpts'][$v[1]];
            $qB = $mission['qOpts'][$v[2]];
            $rB = $mission['rOpts'][$v[3]];
            $ex = 90000 * $qA / ($rA * $rA);
            $ey = 90000 * $qB / ($rB * $rB);
            $fx = $mission['qUji'] * $ex / 1000;
            $fy = $mission['qUji'] * $ey / 1000;

            return abs($fx - $mission['targetFx']) < 1e-6
                && abs($fy - $mission['targetFy']) < 1e-6;
        }
        $bahan = $mission['bahan'][$v[0]];
        $aM2 = $mission['areaOpts'][$v[1]] * 1e-4;
        $dMm = $mission['dOpts'][$v[2]];
        $dM = $dMm * 1e-3;
        $c1 = $bahan['k'] * self::EPS0 * $aM2 / $dM * 1e9;
        $vbd1 = $bahan['es'] * $dMm;
        $cTot = $v[3] === 0 ? $c1 : ($v[3] === 1 ? $c1 / 2 : $c1 * 2);
        $vbd = $v[3] === 1 ? $vbd1 * 2 : $vbd1;

        return $cTot >= $mission['cMin'] - 1e-9
            && $cTot <= $mission['cMax'] + 1e-9
            && $vbd >= $mission['vMin'] - 1e-9;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'gaya berbanding terbalik jarak bukan kuadrat' => array_map(function ($b) {
                    $net = ($b[0] * $b[2] / $b[1]) - ($b[4] * $b[2] / $b[3]);

                    return abs($net) <= 1e-6 ? 1 : ($net > 0 ? 2 : 0);
                }, self::BALLS),
                'jarak diabaikan' => array_map(function ($b) {
                    $net = ($b[0] * $b[2]) - ($b[4] * $b[2]);

                    return abs($net) <= 1e-6 ? 1 : ($net > 0 ? 2 : 0);
                }, self::BALLS),
                'semua muatan dikira saling menolak' => array_map(function ($b) {
                    $net = (abs($b[0] * $b[2]) / ($b[1] * $b[1])) - (abs($b[4] * $b[2]) / ($b[3] * $b[3]));

                    return abs($net) <= 1e-6 ? 1 : ($net > 0 ? 2 : 0);
                }, self::BALLS),
                'bola selalu tertarik ke muatan lebih besar' => array_map(fn ($b) => abs($b[0]) > abs($b[4]) ? 0 : (abs($b[4]) > abs($b[0]) ? 2 : 1), self::BALLS),
            ],
            1 => [
                'butir negatif dikira searah medan' => [4, 1, 2, 2],
                'hanya arahnya diperiksa' => [0, 0, 3, 0],
                'kuadrat jarak dilupakan' => [1, 0, 5, 0],
                'muatan B positif dikira mendorong ke atas' => [1, 1, 2, 2],
            ],
            2 => [
                'konstanta dielektrik terbesar pasti terbaik' => [3, 2, 1, 2],
                'susunan seri dikira menambah kapasitansi' => [2, 2, 1, 1],
                'kuat tembus bahan dilupakan' => [3, 1, 1, 0],
                'jarak keping lebar selalu lebih baik' => [2, 2, 4, 2],
            ],
        ];
    }

    protected function forbiddenInPackage(): array
    {
        return ['Kunci indeks', '"key"', 'onMissionSlide('];
    }

    public function test_hidden_quantities_only_appear_after_passing(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        foreach ([
            "metrics.push(['Gaya A pada B'",
            "metrics.push(['Medan x'",
            "metrics.push(['Kapasitansi total'",
            'if(buka){',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_mission_syarat_has_no_literal_less_than(): void
    {
        $lessons = (array) JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        foreach ($lessons as $lesson) {
            foreach ($lesson['mission']['syarat'] ?? [] as $line) {
                $this->assertStringNotContainsString('<', $line);
            }
        }
    }

    public function test_tests_differ_only_in_one_variable(): void
    {
        $lessons = array_values((array) JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS'));
        $this->assertStringContainsString('30 cm', $lessons[0]['testA']['title']);
        $this->assertStringContainsString('60 cm', $lessons[0]['testB']['title']);
        $this->assertStringContainsString('1,5 mN', $lessons[0]['testB']['result']);
        $this->assertStringContainsString('0 N/C', $lessons[1]['testA']['result']);
        $this->assertStringContainsString('18.000 N/C', $lessons[1]['testB']['result']);
        $this->assertStringContainsString('177 pF', $lessons[2]['testA']['result']);
        $this->assertStringContainsString('88,5 pF', $lessons[2]['testB']['result']);
    }
}
