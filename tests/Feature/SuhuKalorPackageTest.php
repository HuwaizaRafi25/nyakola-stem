<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket S11-05 Suhu dan Kalor terhadap brief (docs/brief/S11-05.md). */
class SuhuKalorPackageTest extends TestCase
{
    use DraftPackageChecks;

    /** [es g, suhu es °C, air g, suhu air °C] */
    private const CUPS = [
        [50, -10, 200, 30], [100, 0, 200, 30], [60, 0, 300, 25], [150, -20, 250, 40],
        [100, -5, 300, 30], [40, 0, 100, 25], [80, 0, 150, 50], [120, 0, 300, 25],
    ];

    protected function code(): string
    {
        return 'S11-05';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-sains-11/suhu-kalor.html';
    }

    protected function artKey(): string
    {
        return 'kalor';
    }

    protected function expectedPasses(): array
    {
        return [[[0, 2, 2, 1]], [[0, 1, 0, 1, 0, 1, 0, 1]], [[1, 2, 2, 1]]];
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            $alpha = $mission['alphaOpts'][$v[0]];
            $len = $mission['lenOpts'][$v[1]];
            $gap = $mission['gapOpts'][$v[2]];
            $t0 = $mission['tOpts'][$v[3]];
            $c60 = $gap - $alpha * $len * ($mission['tMax'] - $t0) * 1000;
            $c15 = $gap + $alpha * $len * ($t0 - $mission['tMin']) * 1000;

            return $c60 >= $mission['gapMin'] - 1e-9
                && $c15 <= $mission['gapMax'] + 1e-9
                && $len >= $mission['lenMin'] - 1e-9
                && in_array($t0, $mission['installTs'], true);
        }
        if ($k === 1) {
            foreach (self::CUPS as $j => [$me, $te, $ma, $ta]) {
                $qAir = $ma * 4.2 * $ta;
                $qNeed = $me * 2.1 * (0 - $te) + $me * 334;
                $ans = $qAir > $qNeed + 1e-9 ? 0 : 1;
                if ($v[$j] !== $ans) {
                    return false;
                }
            }

            return true;
        }
        $kVal = $mission['kOpts'][$v[0]];
        $dCm = $mission['dOpts'][$v[1]];
        $mEs = $mission['mOpts'][$v[2]];
        $size = $mission['sizeOpts'][$v[3]];
        $laju = $kVal * $size['A'] * ($mission['tMax'] - $mission['tMin']) / ($dCm / 100);
        $jam = $mEs * 1000 * 334 / $laju / 3600;
        $ruang = $size['V'] * (1 - $mission['rugiPerCm'] * $dCm) - ($mEs / $mission['rhoEs']);

        return $jam >= $mission['jamMin'] - 1e-9
            && $ruang >= $mission['ruangMin'] - 1e-9
            && $mEs <= $mission['mMax'] + 1e-9
            && $v[3] !== 2;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'celah selebar mungkin supaya aman' => [0, 2, 4, 1],
                'hanya memeriksa suhu terpanas' => [0, 2, 3, 2],
                'bahan dikira tidak berpengaruh' => [1, 2, 2, 1],
            ],
            1 => [
                'suhu akhir dikira rata-rata' => [0, 0, 0, 0, 0, 0, 0, 0],
                'kalor lebur dilupakan' => [0, 0, 0, 0, 0, 0, 0, 0],
                'es bersuhu 0 °C dikira langsung meleleh' => array_map(fn ($c) => $c[1] === 0 ? 0 : 1, self::CUPS),
                'es lebih dari 40% massa air berarti tersisa' => array_map(fn ($c) => $c[0] > 0.4 * $c[2] ? 1 : 0, self::CUPS),
            ],
            2 => [
                'dinding setebal mungkin' => [1, 4, 2, 1],
                'es sebanyak mungkin' => [1, 2, 4, 2],
                'kayu dikira lebih menahan dingin karena berat' => [2, 2, 3, 1],
                'bahan terbaik dikira cukup setipis apa pun' => [1, 0, 3, 1],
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
            "if(buka)metrics.push(['Celah 60 °C'",
            "if(buka)metrics.push(['Suhu akhir'",
            "if(buka)metrics.push(['Laju kalor'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_bridge_tests_differ_only_in_material(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        $first = array_values($lessons)[0];
        $this->assertStringContainsString('baja', mb_strtolower($first['testA']['title']));
        $this->assertStringContainsString('aluminium', mb_strtolower($first['testB']['title']));
        $this->assertStringContainsString('5,6 mm', $first['testA']['result']);
        $this->assertStringContainsString('habis', mb_strtolower($first['testB']['result']));
    }
}
