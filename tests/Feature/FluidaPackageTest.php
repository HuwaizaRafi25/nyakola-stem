<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket S11-04 Fluida Statis dan Dinamis terhadap brief (docs/brief/S11-04.md). */
class FluidaPackageTest extends TestCase
{
    use DraftPackageChecks;

    /** [muka air dari tanah m, keran dari tanah m, isi L, luas alas m²] */
    private const TAPS = [[6, 2, 300, 0.3], [6, 3.5, 2000, 1.6], [8, 1, 250, 0.25], [5, 1, 1000, 1], [9, 6.5, 1500, 1.2], [4.5, 1, 250, 0.25]];

    /** [bacaan udara N, bacaan cairan N, massa jenis cairan kg/m³] */
    private const METALS = [[5.4, 3.4, 1000], [5.4, 3.0, 1000], [5.4, 3.8, 800], [8.1, 5.1, 1000], [8.9, 7.9, 1000], [2.7, 1.5, 800]];

    protected function code(): string
    {
        return 'S11-04';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-sains-11/fluida-statis-dinamis.html';
    }

    protected function artKey(): string
    {
        return 'fluida';
    }

    protected function expectedPasses(): array
    {
        return [[[0, 1, 2, 0, 1, 0]], [[0, 1, 0, 0, 2, 1]], [[2, 2, 1, 1], [2, 2, 2, 0], [2, 3, 1, 1]]];
    }

    private static function tapVerdict(float $kpa): int
    {
        return $kpa < 30 - 1e-9 ? 1 : ($kpa > 60 + 1e-9 ? 2 : 0);
    }

    private static function metalVerdict(float $density): int
    {
        return abs($density - 2700) <= 2700 * 0.03 + 1e-9 ? 0 : ($density < 2700 ? 1 : 2);
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach (self::TAPS as $j => [$surface, $tap]) {
                if ($v[$j] !== self::tapVerdict(1000 * 10 * ($surface - $tap) / 1000)) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            foreach (self::METALS as $j => [$air, $liquid, $rho]) {
                $volume = ($air - $liquid) / ($rho * 10);
                if ($v[$j] !== self::metalVerdict($air / 10 / $volume)) {
                    return false;
                }
            }

            return true;
        }
        $flow = [1, 1.5, 2, 2.5][$v[0]];
        $pipe = $flow * 1e-3 / ([6, 8, 10, 12][$v[1]] * 1e-4);
        $neck = $flow * 1e-3 / ([1.5, 2, 2.5, 3][$v[2]] * 1e-4);
        $pressure = [20, 40, 60, 80][$v[3]] - 0.5 * 1000 * ($neck ** 2 - $pipe ** 2) / 1000;

        return $pressure >= -10.5 - 1e-9 && $pressure <= -5 + 1e-9 && $flow >= 2 && $pipe <= 2 + 1e-9 && $neck <= 10 + 1e-9;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'isi tandon dikira menentukan tekanan' => array_map(fn ($t) => $t[2] >= 1500 ? 2 : ($t[2] >= 1000 ? 0 : 1), self::TAPS),
                'kedalaman diukur dari tanah' => array_map(fn ($t) => self::tapVerdict(10 * $t[0]), self::TAPS),
                'tinggi keran dikira menentukan tekanan' => array_map(fn ($t) => self::tapVerdict(10 * $t[1]), self::TAPS),
            ],
            1 => [
                'cairan selalu dianggap air' => array_map(fn ($m) => self::metalVerdict($m[0] / ($m[0] - $m[1]) * 1000), self::METALS),
                'yang berat di cairan pasti lebih rapat' => [0, 1, 2, 0, 2, 1],
                'gaya apung besar berarti berongga' => array_map(fn ($m) => $m[0] - $m[1] > 2 + 1e-9 ? 1 : 0, self::METALS),
            ],
            2 => [
                'leher sempit dikira menaikkan tekanan' => [2, 2, 1, 0],
                'kelajuan pipa dilupakan' => [2, 0, 1, 1],
                'hanya mengejar isapan terbesar' => [3, 0, 0, 0],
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
            "if(buka)metrics.push(['Tekanan di keran'",
            "if(buka)metrics.push(['Massa jenis benda'",
            "if(buka)metrics.push(['Kelajuan di pipa'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_tank_tests_differ_only_in_tank_content(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        $first = array_values($lessons)[0];
        $this->assertStringContainsString('250 L', $first['testA']['title']);
        $this->assertStringContainsString('1.000 L', $first['testB']['title']);
        $this->assertStringContainsString('50 kPa', $first['testA']['result']);
        $this->assertStringContainsString('50 kPa', $first['testB']['result']);
    }
}
