<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket S11-06 Termodinamika terhadap brief (docs/brief/S11-06.md). */
class TermodinamikaPackageTest extends TestCase
{
    use DraftPackageChecks;

    /** [p1g kPa, v1 L, t1 C, p2g kPa, v2 L, t2 C] */
    private const TABUNG = [
        [200, 10, 27, 220, 10, 47],
        [200, 10, 27, 200, 10, 127],
        [100, 6, 27, 300, 3, 27],
        [50, 4, 27, 100, 4, 27],
        [140, 5, 7, 100, 6, 7],
        [100, 3, 27, 140, 4, 127],
    ];

    /** [tH C, tC C, qIn J, w J, qOut J] */
    private const BROSUR = [
        [327, 27, 1000, 400, 600],
        [327, 27, 1000, 600, 400],
        [227, 27, 1000, 350, 550],
        [127, 27, 800, 240, 560],
        [527, 127, 1000, 450, 550],
        [427, 77, 600, 280, 380],
    ];

    protected function code(): string
    {
        return 'S11-06';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-sains-11/termodinamika.html';
    }

    protected function artKey(): string
    {
        return 'termo';
    }

    protected function expectedPasses(): array
    {
        return [
            [[0, 1, 0, 2, 0, 2]],
            [[2, 0, 3, 1]],
            [[0, 2, 1, 2, 0, 1]],
        ];
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach (self::TABUNG as $j => [$p1g, $v1, $t1c, $p2g, $v2, $t2c]) {
                $r1 = ($p1g + 100) * $v1 / ($t1c + 273);
                $r2 = ($p2g + 100) * $v2 / ($t2c + 273);
                $rasio = $r2 / $r1;
                $ans = abs($rasio - 1.0) < 1e-6 ? 0 : ($rasio < 1.0 ? 1 : 2);
                if ($v[$j] !== $ans) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            $p = (float) $mission['p0'];
            $vol = (float) $mission['v0'];
            $t = (float) $mission['t0'];
            $w = 0.0;
            foreach ($v as $step) {
                if ($step === 0) {
                    $w += $p * $vol;
                    $vol *= 2.0;
                    $t *= 2.0;
                } elseif ($step === 1) {
                    $w += $p * ($vol * 0.5 - $vol);
                    $vol *= 0.5;
                    $t *= 0.5;
                } elseif ($step === 2) {
                    $p *= 2.0;
                    $t *= 2.0;
                } elseif ($step === 3) {
                    $p *= 0.5;
                    $t *= 0.5;
                } elseif ($step === 4) {
                    $w += $p * $vol * log(2.0);
                    $vol *= 2.0;
                    $p *= 0.5;
                } elseif ($step === 5) {
                    $w -= $p * $vol * log(2.0);
                    $vol *= 0.5;
                    $p *= 2.0;
                } else {
                    return false;
                }
            }

            return abs($p - $mission['p0']) < 1e-6
                && abs($vol - $mission['v0']) < 1e-6
                && abs($t - $mission['t0']) < 1e-6
                && abs($w - $mission['targetW']) < 0.5;
        }
        foreach (self::BROSUR as $j => [$tHC, $tCC, $qIn, $w, $qOut]) {
            $h1 = abs(($w + $qOut) - $qIn) < 1e-6;
            $eta = $w / $qIn;
            $etaC = 1.0 - ($tCC + 273) / ($tHC + 273);
            $ans = ! $h1 ? 1 : ($eta > $etaC + 1e-9 ? 2 : 0);
            if ($v[$j] !== $ans) {
                return false;
            }
        }

        return true;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'suhu tetap dalam Celsius' => array_map(function ($t) {
                    $r = (($t[3] + 100) * $t[4] / $t[5]) / (($t[0] + 100) * $t[1] / $t[2]);

                    return abs($r - 1.0) < 0.02 ? 0 : ($r < 1.0 ? 1 : 2);
                }, self::TABUNG),
                'tekanan alat ukur dikira tekanan mutlak' => array_map(function ($t) {
                    $r = ($t[3] * $t[4] / ($t[5] + 273)) / ($t[0] * $t[1] / ($t[2] + 273));

                    return abs($r - 1.0) < 0.02 ? 0 : ($r < 1.0 ? 1 : 2);
                }, self::TABUNG),
                'tekanan naik dikira gas bertambah' => array_map(fn ($t) => $t[3] > $t[0] ? 2 : ($t[3] < $t[0] ? 1 : 0), self::TABUNG),
            ],
            1 => [
                'siklus diputar terbalik' => [0, 2, 1, 3],
                'kembali ke awal lewat jalan yang sama' => [2, 3, 0, 1],
                'kerja dikira hanya bergantung awal dan akhir' => [4, 5, 2, 3],
                'berakhir di suhu awal bukan keadaan awal' => [4, 0, 3, 5],
            ],
            2 => [
                'suhu tetap dalam Celsius' => array_map(function ($b) {
                    if (abs($b[3] + $b[4] - $b[2]) >= 1e-6) {
                        return 1;
                    }

                    return $b[3] / $b[2] > (1 - $b[1] / $b[0]) + 1e-9 ? 2 : 0;
                }, self::BROSUR),
                'hanya memeriksa kekekalan energi' => array_map(fn ($b) => abs($b[3] + $b[4] - $b[2]) < 1e-6 ? 0 : 1, self::BROSUR),
                'efisiensi di bawah 100% selalu mungkin' => array_map(fn ($b) => ($b[3] / $b[2]) < 1.0 ? 0 : 2, self::BROSUR),
                'efisiensi di atas 50% dianggap mustahil' => array_map(fn ($b) => abs($b[3] + $b[4] - $b[2]) >= 1e-6 ? 1 : (($b[3] / $b[2]) > 0.5 ? 2 : 0), self::BROSUR),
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
            "if(buka)metrics.push(['n akhir ÷ n awal'",
            "if(buka)metrics.push(['Total kerja'",
            "if(buka)metrics.push(['Efisiensi'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_mission_syarat_has_no_literal_less_than(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        foreach ($lessons as $lesson) {
            foreach ($lesson['mission']['syarat'] ?? [] as $syarat) {
                $this->assertStringNotContainsString('<', $syarat);
            }
        }
    }

    public function test_topic_one_tests_differ_only_in_piston_lock(): void
    {
        $lessons = (array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS');
        $first = array_values($lessons)[0];
        $this->assertStringContainsString('dikunci', mb_strtolower($first['testA']['title']));
        $this->assertStringContainsString('bebas', mb_strtolower($first['testB']['title']));
        $this->assertStringContainsString('240 kPa', $first['testA']['result']);
        $this->assertStringContainsString('12 L', $first['testB']['result']);
    }
}
