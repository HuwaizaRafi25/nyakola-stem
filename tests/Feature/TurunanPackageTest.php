<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket M12-02 Turunan terhadap brief (docs/brief/M12-02.md). */
class TurunanPackageTest extends TestCase
{
    use DraftPackageChecks;

    protected function code(): string
    {
        return 'M12-02';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-matematika-12/turunan.html';
    }

    protected function artKey(): string
    {
        return 'turunan';
    }

    protected function expectedPasses(): array
    {
        return [
            [[2, 4, 0, 3, 1]],
            [[1, 2, 0, 3, 0, 1]],
            [[2, 2, 5]],
        ];
    }

    private static function derivQuad(array $p): array
    {
        return [
            (-3 * $p[0] + 4 * $p[1] - $p[2]) / 2,
            ($p[2] - $p[0]) / 2,
            ($p[3] - $p[1]) / 2,
            ($p[4] - $p[2]) / 2,
            (3 * $p[4] - 4 * $p[3] + $p[2]) / 2,
        ];
    }

    private static function closeArr(array $a, array $b, float $tol = 1e-4): bool
    {
        foreach ($a as $i => $val) {
            if (abs($val - $b[$i]) > $tol) {
                return false;
            }
        }

        return true;
    }

    private static function evalExpr(string $id, float $x): float
    {
        return match ($id) {
            'p1_f' => (3 * $x + 1) ** 4,
            'p1_t' => 4 * (3 * $x + 1) ** 3,
            'p2_f' => $x * $x * sin($x),
            'p2_t' => 2 * $x * cos($x),
            'p3_f' => 5 * $x ** 3 - 4 * $x,
            'p3_t' => 15 * $x ** 2 - 4,
            'p4_f' => exp(2 * $x),
            'p4_t' => 2 * $x * exp(2 * $x - 1),
            'p5_f' => $x * exp($x),
            'p5_t' => (1 + $x) * exp($x),
            'p6_f' => cos(5 * $x),
            'p6_t' => -sin(5 * $x),
            default => throw new \InvalidArgumentException("Unknown expr id: {$id}"),
        };
    }

    private static function numDeriv(string $id, float $x): float
    {
        $h = 1e-5;

        return (self::evalExpr($id, $x + $h) - self::evalExpr($id, $x - $h)) / (2 * $h);
    }

    private static function altCode(array $row): int
    {
        $xs = [0.6, 1.15];
        $eq = fn (string $a, string $b) => array_reduce(
            $xs,
            fn (bool $carry, float $x) => $carry && abs(self::numDeriv($row['fId'], $x) - self::evalExpr($b, $x)) < 1e-3,
            true
        );
        if ($eq($row['fId'], $row['tId'])) {
            return 0;
        }
        $t = fn (float $x) => self::evalExpr($row['tId'], $x);
        $d = fn (float $x) => self::numDeriv($row['fId'], $x);
        if ($row['jenis'] === 'rantai') {
            $k = $row['faktorDalam'];
            $ok = array_reduce($xs, fn (bool $c, float $x) => $c && abs($d($x) - $k * $t($x)) < 1e-3, true);

            return $ok ? 1 : -1;
        }
        if ($row['jenis'] === 'kali') {
            $ok = array_reduce($xs, fn (bool $c, float $x) => $c && abs(self::evalExpr('p2_t', $x) - $t($x)) < 1e-3, true);

            return $ok ? 2 : -1;
        }
        if ($row['jenis'] === 'eksponen') {
            $ok = array_reduce($xs, fn (bool $c, float $x) => $c && abs(2 * $x * exp(2 * $x - 1) - $t($x)) < 1e-3, true);

            return $ok ? 3 : -1;
        }

        return -1;
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach ($mission['rows'] as $j => $row) {
                $vel = self::derivQuad($row['pts']);
                $pick = $mission['kartu'][$v[$j]]['vPts'];
                if (! self::closeArr($vel, $pick)) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            foreach ($mission['rows'] as $j => $row) {
                if ($v[$j] !== self::altCode($row)) {
                    return false;
                }
            }

            return true;
        }
        $a = $mission['aOpts'][$v[0]];
        $b = $mission['bOpts'][$v[1]];
        $c = $mission['cOpts'][$v[2]];
        $fp = fn (float $x) => 3 * $a * $x * $x + 2 * $b * $x + $c;

        return abs($fp(0) - 9) < 1e-9
            && abs($fp(1)) < 1e-9 && $fp(0.9) > 0 && $fp(1.1) < 0
            && abs($fp(3)) < 1e-9 && $fp(2.9) < 0 && $fp(3.1) > 0;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'tinggi grafik dikira kecepatan' => [2, 5, 1, 0, 5],
                'grafik datar dikira kecepatan tetap' => [2, 4, 0, 3, 2],
                'tanda arah diabaikan' => [2, 5, 0, 3, 1],
            ],
            1 => [
                'yang bentuknya mirip dianggap benar' => [0, 2, 0, 3, 0, 0],
                'semua hasil kali dianggap salah' => [1, 2, 0, 3, 2, 1],
                'pangkat eksponen dianggap wajar' => [1, 2, 0, 0, 0, 1],
            ],
            2 => [
                'f(1) = 0 dikira syarat puncak' => [2, 3, 2],
                'puncak dan lembah tertukar' => [1, 6, 0],
                'kemiringan awal dilupakan' => [3, 0, 7],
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
            "metrics.push(['Rumus posisi'",
            "metrics.push(['Turunan sejati'",
            "metrics.push(['f′(0)'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_elective_note_and_trig_exp_present(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        $this->assertStringContainsString('pilihan', mb_strtolower($html));
        $this->assertStringContainsString('sin', mb_strtolower($html));
        $this->assertStringContainsString('cos', mb_strtolower($html));
        $this->assertStringContainsString('radian', mb_strtolower($html));
        $this->assertStringContainsString('pengayaan', mb_strtolower($html));
    }

    public function test_studio_tests_differ_only_in_one_thing(): void
    {
        $lessons = array_values((array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS'));
        $this->assertStringContainsString('2 sampai 4 s', $lessons[0]['testA']['title']);
        $this->assertStringContainsString('2 sampai 2,01 s', $lessons[0]['testB']['title']);
        $this->assertStringContainsString('3×', $lessons[1]['testA']['title']);
        $this->assertStringContainsString('5×', $lessons[1]['testB']['title']);
        $this->assertStringContainsString('x = 1', $lessons[2]['testA']['title']);
        $this->assertStringContainsString('x = 3', $lessons[2]['testB']['title']);
    }
}
