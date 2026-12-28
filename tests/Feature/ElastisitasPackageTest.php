<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket S11-03 Elastisitas terhadap brief (docs/brief/S11-03.md). */
class ElastisitasPackageTest extends TestCase
{
    use DraftPackageChecks;

    protected function code(): string
    {
        return 'S11-03';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-sains-11/elastisitas.html';
    }

    protected function artKey(): string
    {
        return 'elastis';
    }

    protected function expectedPasses(): array
    {
        return [[[0, 1, 0, 1, 2, 0]], [[0, 3, 1, 1, 3, 1]], [[1, 1, 2, 1, 4, 1]]];
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            // Enam kawat: [gaya N, panjang m, luas mm², pertambahan mm]; 0 baja, 1 aluminium, 2 lain.
            foreach ([[210, 2, 1, 2], [140, 1, 1, 2], [105, 4, 0.5, 4], [70, 2, 2, 1], [110, 2, 1, 2], [420, 1.5, 2, 1.5]] as $j => [$f, $l, $a, $d]) {
                $e = ($f / ($a * 1e-6)) / ($d * 1e-3 / $l) / 1e9;
                if ($v[$j] !== (abs($e - 210) < 1 ? 0 : (abs($e - 70) < 1 ? 1 : 2))) {
                    return false;
                }
            }

            return true;
        }
        if ($k === 1) {
            $side = function (int $i, float $load) use ($v): array {
                $spring = [200, 300, 400, 600][$v[$i]];
                $n = [1, 2, 3, 4][$v[$i + 1]];
                $series = $v[$i + 2] === 0;

                return [100 * $load / ($series ? $spring / $n : $spring * $n), $series ? $load : $load / $n];
            };
            [$front, $frontForce] = $side(0, 60);
            [$back, $backForce] = $side(3, 90);

            return abs($front - $back) < 1e-9 && $front >= 5 - 1e-9 && $front <= 8 + 1e-9 && $frontForce <= 25 && $backForce <= 25;
        }
        foreach ([4, 6, 9] as $i => $mass) {
            $spring = [60, 90, 120, 150, 200, 240][$v[2 * $i]];
            $amplitude = [4, 8, 12][$v[2 * $i + 1]] / 100;
            $period = 2 * M_PI * sqrt($mass / $spring);
            $speed = $amplitude * sqrt($spring / $mass);
            if ($period < 1.3 || $period > 1.45 || $speed < 0.35 || $speed > 0.5) {
                return false;
            }
        }

        return true;
    }

    protected function misconceptions(): array
    {
        $wire = [[210, 2, 1, 2], [140, 1, 1, 2], [105, 4, 0.5, 4], [70, 2, 2, 1], [110, 2, 1, 2], [420, 1.5, 2, 1.5]];
        $pick = fn (float $e): int => abs($e - 210) < 1 ? 0 : (abs($e - 70) < 1 ? 1 : 2);

        return [
            0 => [
                'mulur sedikit pasti baja' => array_map(fn ($w) => $w[3] < 2 ? 0 : ($w[3] > 2 ? 1 : 2), $wire),
                'luas diabaikan' => array_map(fn ($w) => $pick($w[0] / ($w[3] / 1000 / $w[1]) / 1e3), $wire),
                'panjang awal diabaikan' => array_map(fn ($w) => $pick($w[0] / $w[2] / $w[3]), $wire),
                'tegangan dikira modulus' => array_map(fn ($w) => $w[0] / $w[2] > 200 ? 0 : 1, $wire),
            ],
            1 => [
                // Siswa mengira seri yang menambah kekakuan, jadi memilih seri di tempat paralel.
                'seri dikira menambah kekakuan' => [0, 3, 0, 1, 3, 0],
                'kedua sisi pegas sama' => [0, 3, 1, 0, 3, 1],
                'batas gaya dilupakan' => [3, 1, 1, 3, 2, 1],
            ],
            2 => [
                'semua ayunan pegas sama' => [1, 1, 1, 1, 1, 1],
                'simpangan besar memperlama' => [1, 0, 2, 2, 4, 0],
                'beban berat diberi pegas lunak' => [1, 1, 2, 1, 0, 1],
            ],
        ];
    }

    protected function forbiddenInPackage(): array
    {
        return ['Kunci indeks', '"key"', 'onMissionSlide('];
    }

    public function test_hidden_numbers_only_appear_after_passing(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        foreach (["if(buka)metrics.push(['Modulus Young'", "if(buka)metrics.push(['Turun depan'", "if(buka)metrics.push(['Periode'", "const hasil=text=>buka&&text"] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }
}
