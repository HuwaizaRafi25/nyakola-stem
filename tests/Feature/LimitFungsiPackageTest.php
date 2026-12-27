<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket M12-01 Limit Fungsi terhadap brief (docs/brief/M12-01.md). */
class LimitFungsiPackageTest extends TestCase
{
    use DraftPackageChecks;

    protected function code(): string
    {
        return 'M12-01';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-matematika-12/limit-fungsi.html';
    }

    protected function artKey(): string
    {
        return 'limit';
    }

    protected function expectedPasses(): array
    {
        return [
            [[0, 1, 2, 1, 0, 2]],
            [[8, 3, 5]],
            [[0, 2, 1, 1, 0, 0]],
        ];
    }

    private static function extrap(array $pts): float
    {
        return $pts[2] + ($pts[2] - $pts[1]) / 9.0;
    }

    private static function degree(array $terms): int
    {
        return max(array_map(fn ($p) => $p[1], $terms));
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            foreach ($mission['rows'] as $j => $row) {
                $left = self::extrap($row['kiri']);
                $right = self::extrap($row['kanan']);
                $same = abs($left - $right) < 0.05;
                $code = ! $same ? 2 : (($row['f2'] !== null && abs($row['f2'] - $left) < 0.05) ? 0 : 1);
                if ($v[$j] !== $code) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            $a = $mission['aOpts'][$v[0]];
            $b = $mission['bOpts'][$v[1]];
            $f2 = $mission['f2Opts'][$v[2]];
            $numAt2 = 4 + 2 * $a + $b;
            if (abs($numAt2) >= 1e-9) {
                return false;
            }
            $lim = 4 + $a;

            return abs($lim - 5) < 1e-9 && abs($f2 - 5) < 1e-9;
        }
        foreach ($mission['rows'] as $j => $row) {
            $dn = self::degree($row['num']);
            $dd = self::degree($row['den']);
            $code = $dn < $dd ? 0 : ($dn === $dd ? 1 : 2);
            if ($v[$j] !== $code) {
                return false;
            }
        }

        return true;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'limit disamakan dengan f(2)' => [0, 0, 0, 2, 0, 0],
                'hanya melihat dari kiri' => [0, 1, 1, 1, 0, 1],
                'hanya melihat dari kanan' => [0, 1, 0, 1, 0, 1],
                'limit dikira tidak pernah boleh tercapai' => [2, 1, 0, 1, 2, 0],
            ],
            1 => [
                'hanya membuat pembilang nol' => [6, 5, 5],
                'lubang ditambal dengan 0' => [8, 3, 0],
                'pembilang disamakan dengan 5' => [7, 6, 5],
            ],
            2 => [
                'koefisien terbesar dikira menentukan' => [2, 0, 0, 2, 0, 0],
                'bentuk tak hingga per tak hingga selalu dianggap 1' => [1, 1, 1, 1, 1, 1],
                'semua pecahan dianggap menuju 0' => [0, 0, 0, 0, 0, 0],
                'hanya membaca suku pertama' => [0, 2, 1, 1, 0, 1],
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
            "metrics.push(['Limit kiri'",
            "metrics.push(['Pembilang di x = 2'",
            "['Limit di tak hingga'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_required_sentence_and_elective_note_present(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        $this->assertStringContainsString('Tabel memberi dugaan. Kepastian datang dari rumus atau alasan aljabar.', $html);
        $this->assertStringContainsString('pilihan', mb_strtolower($html));
        $this->assertStringContainsString('tidak berlaku selamanya', mb_strtolower($html));
    }

    public function test_studio_tests_differ_only_in_one_thing(): void
    {
        $lessons = array_values((array) \App\Support\JsLiteral::extractConst((string) file_get_contents(base_path($this->packageFile())), 'LESSONS'));
        $this->assertStringContainsString('f(2) = 3', $lessons[0]['testA']['title']);
        $this->assertStringContainsString('f(2) = 1', $lessons[0]['testB']['title']);
        $this->assertStringContainsString('(x² − 4)/(x − 2)', $lessons[1]['testA']['title']);
        $this->assertStringContainsString('(x² − 3)/(x − 2)', $lessons[1]['testB']['title']);
        $this->assertStringContainsString('30t/(t + 5)', $lessons[2]['testA']['title']);
        $this->assertStringContainsString('30t/(t² + 5)', $lessons[2]['testB']['title']);
    }
}
