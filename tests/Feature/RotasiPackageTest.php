<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Services\ExtraMaterial;
use App\Services\MissionCheck;
use App\Services\PackageInspector;
use App\Support\JsLiteral;
use App\Support\ModuleArt;
use App\Support\PackageContent;
use Tests\TestCase;

/**
 * Isi paket S11-02 Dinamika Rotasi terhadap brief (docs/brief/S11-02.md). Tidak menyentuh database, jadi berjalan
 * walau modulnya belum didaftarkan. Nilai lulus dibangkitkan dari rumus paket oleh tools/studio_pass_sets.mjs,
 * sehingga tabel gagal, lulus, dan batas di brief menguji rumus itu.
 */
class RotasiPackageTest extends TestCase
{
    private const DIR = 'resources/nyakola-sains-11/';

    private function readJson(string $path): array
    {
        return json_decode((string) file_get_contents(base_path($path)), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_package_is_complete_and_readable(): void
    {
        $html = (string) file_get_contents(base_path(self::DIR.'dinamika-rotasi.html'));
        $report = app(PackageInspector::class)->inspect($html);

        $this->assertTrue($report['ok'], implode('; ', $report['errors']));
        $this->assertSame([], $report['warnings']);
        $this->assertSame(['diagnostik' => 5, 'latihan' => 15, 'evaluasi' => 10], $report['counts']);

        $topics = PackageContent::parse($html)['topics'];
        $this->assertCount(3, $topics);
        foreach ($topics as $topic) {
            $this->assertCount(4, $topic['studio']['aru']);
            $this->assertNotSame('', $topic['studio']['mission']['task']);
        }
    }

    public function test_bank_and_extra_match_brief(): void
    {
        $items = $this->readJson('database/data/bank/S11-02.json')['items'];
        $this->assertCount(72, $items);
        foreach ([0, 1, 2] as $topic) {
            $own = array_filter($items, fn ($i) => $i['t'] === $topic);
            $this->assertEquals(['mcq' => 10, 'multi' => 4, 'truefalse' => 3, 'short' => 4, 'essay' => 3], array_count_values(array_column($own, 'y')));
            $this->assertEquals(['C1' => 1, 'C2' => 4, 'C3' => 8, 'C4' => 7, 'C5' => 3, 'C6' => 1], array_count_values(array_column($own, 'l')));
        }

        $extra = app(ExtraMaterial::class)->validate((string) file_get_contents(base_path(self::DIR.'extra/dinamika-rotasi.json')), 3);
        $this->assertSame([], $extra['errors']);
        foreach ($extra['data']['topics'] as $topic) {
            $this->assertCount(5, $topic['sections']);
            $this->assertCount(3, $topic['examples']);
        }
    }

    /** Data baris misi di paket sama dengan tabel rancangan (docs/brief/S11-02-misi-I-III.md). */
    private function rows(int $k): array
    {
        $html = (string) file_get_contents(base_path(self::DIR.'dinamika-rotasi.html'));

        return array_values((array) JsLiteral::extractConst($html, 'LESSONS'))[$k]['mission']['rows'];
    }

    /** Misi I, dihitung terpisah dari kode adegan: 0 biarkan, 1 geser menjauhi, 2 geser mendekati. */
    private static function palangKey(array $row, float $g = 10, bool $board = true, ?float $boardAt = 2.5): int
    {
        [, $mass, $sign, $counter, $x] = $row;
        $force = ($g * $mass * 1.0 + ($board ? $g * $sign * $boardAt : 0) - $g * $counter * $x) / 2.5;

        return $force > 5 + 1e-9 ? 1 : ($force < 2 - 1e-9 ? 2 : 0);
    }

    /** Misi III: 0 momen gaya luar, 1 terlalu lambat, 2 kerja berlebih, 3 sesuai rencana. */
    private static function rekamanKey(array $row, bool $checkL = true, bool $checkWork = true, ?\Closure $inertia = null): int
    {
        [, $w0, $r, $w] = $row;
        $inertia ??= fn (float $d): float => 1.44 + 2 * 2 * $d * $d;
        $before = $inertia(0.8);
        $after = $inertia($r);
        if ($checkL && abs($after * $w - $before * $w0) / ($before * $w0) > 0.02) {
            return 0;
        }
        if (2 * M_PI / $w > 2 + 1e-9) {
            return 1;
        }

        return $checkWork && (0.5 * $after * $w * $w - 0.5 * $before * $w0 * $w0) > 5.5 + 1e-9 ? 2 : 3;
    }

    public function test_mission_data_matches_design_tables(): void
    {
        $this->assertEquals([[1, 6, 0, 20, 0.25], [2, 6, 0, 20, 0.2], [3, 6, 0, 25, 0.25], [4, 5, 1, 25, 0.24], [5, 5, 1, 20, 0.34], [6, 4, 0, 20, 0.2]], $this->rows(0));
        $this->assertEquals([[1, 1.8, 0.3, 4], [2, 1.3, 0.2, 3.25], [3, 1.5, 0.3, 4], [4, 1.2, 0.2, 3], [5, 2, 0.4, 3.2], [6, 1.4, 0.25, 3.31]], $this->rows(2));

        // Keputusan sama dengan g = 10 maupun 9,8, dan tiap palang bisa diperbaiki di rentang 0 sampai 0,5 m.
        $this->assertSame([0, 1, 2, 1, 0, 2], array_map(fn ($r) => self::palangKey($r), $this->rows(0)));
        $this->assertSame([0, 1, 2, 1, 0, 2], array_map(fn ($r) => self::palangKey($r, 9.8), $this->rows(0)));
        foreach ($this->rows(0) as [, $mass, $sign, $counter]) {
            $moment = 10 * $mass + 25 * $sign;
            $this->assertGreaterThanOrEqual(0, ($moment - 12.5) / (10 * $counter));
            $this->assertLessThanOrEqual(0.5, ($moment - 5) / (10 * $counter));
        }
        $this->assertSame([2, 3, 0, 1, 0, 3], array_map(fn ($r) => self::rekamanKey($r), $this->rows(2)));

        // Tidak ada kasus di garis batas: selisih L jelas, dan waktu serta kerja tidak menempel pada batas.
        foreach ($this->rows(2) as [, $w0, $r, $w]) {
            $before = 1.44 + 4 * 0.8 ** 2;
            $after = 1.44 + 4 * $r * $r;
            $change = abs($after * $w - $before * $w0) / ($before * $w0);
            $this->assertTrue($change < 0.005 || $change > 0.1, 'momentum sudut '.$change);
            // Jarak terkecil ke batas 2,0 s ada di rekaman 5 (1,96 s); pembulatan π ke 3,14 tidak mengubah putusan.
            $this->assertGreaterThan(0.03, abs(2 * M_PI / $w - 2));
            $this->assertSame(2 * M_PI / $w > 2, 2 * 3.14 / $w > 2);
            $this->assertGreaterThan(0.1, abs(0.5 * $after * $w * $w - 0.5 * $before * $w0 * $w0 - 5.5));
        }
    }

    public function test_every_combination_is_judged_and_only_the_key_passes(): void
    {
        $module = new Module(['package_path' => self::DIR.'dinamika-rotasi.html']);
        $module->id = 1;
        $check = new MissionCheck(app(\App\Services\PackageImporter::class));

        foreach ([0 => [3, 729, [0, 1, 2, 1, 0, 2]], 1 => [3, 729, [0, 1, 0, 1, 2, 1]], 2 => [4, 4096, [2, 3, 0, 1, 0, 3]]] as $k => [$choices, $total, $key]) {
            $passed = [];
            for ($n = 0; $n < $total; $n++) {
                $value = [];
                for ($j = 0, $rest = $n; $j < 6; $j++, $rest = intdiv($rest, $choices)) {
                    $value[] = $rest % $choices;
                }
                if ($check->passes($module, $k, ['type' => 'custom'], $value, true)) {
                    $passed[] = $value;
                }
            }
            $this->assertSame([$key], $passed, 'topik '.($k + 1));
            $this->assertFalse($check->passes($module, $k, ['type' => 'custom'], $key, false), 'ditolak bila adegan belum lulus');
            $this->assertFalse($check->passes($module, $k, ['type' => 'custom'], [0, 0, 0, 0, 0, 0], true), 'pilihan awal gagal');
            foreach ($key as $j => $right) {
                for ($other = 0; $other < $choices; $other++) {
                    if ($other !== $right) {
                        $this->assertFalse($check->passes($module, $k, ['type' => 'custom'], array_replace($key, [$j => $other]), true));
                    }
                }
            }
        }
    }

    public function test_common_misconceptions_do_not_pass(): void
    {
        $palang = $this->rows(0);
        $key = [0, 1, 2, 1, 0, 2];
        $mistakes = [
            'papan diabaikan' => array_map(fn ($r) => self::palangKey($r, 10, false), $palang),
            'papan di titik berat palang' => array_map(fn ($r) => self::palangKey($r, 10, true, 1.0), $palang),
            'seimbang tepat dianggap tujuan' => array_map(function ($r) {
                $moment = 10 * $r[1] + 25 * $r[2] - 10 * $r[3] * $r[4];

                return $moment > 1e-9 ? 1 : ($moment < -1e-9 ? 2 : 0);
            }, $palang),
            'momen sisa dikira gaya' => array_map(function ($r) {
                $moment = 10 * $r[1] + 25 * $r[2] - 10 * $r[3] * $r[4];

                return $moment > 5 ? 1 : ($moment < 2 ? 2 : 0);
            }, $palang),
            'hanya membandingkan berat' => array_map(fn ($r) => $r[3] > $r[1] + $r[2] ? 2 : 1, $palang),
            'arah geser terbalik' => array_map(fn ($c) => [0, 2, 1][$c], $key),
        ];
        foreach ($mistakes as $name => $answer) {
            $this->assertNotSame($key, $answer, 'misi I: '.$name);
        }

        $rekaman = $this->rows(2);
        $key = [2, 3, 0, 1, 0, 3];
        $mistakes = [
            'momentum sudut tidak diperiksa' => array_map(fn ($r) => self::rekamanKey($r, false), $rekaman),
            'energi dianggap tetap' => array_map(fn ($r) => self::rekamanKey($r, true, false), $rekaman),
            'hanya melihat tempo' => array_map(fn ($r) => 2 * M_PI / $r[3] > 2 ? 1 : 3, $rekaman),
            'makin cepat berarti didorong' => array_map(fn ($r) => $r[3] > $r[1] ? 0 : 3, $rekaman),
            'I sebanding r' => array_map(fn ($r) => self::rekamanKey($r, true, true, fn ($d) => 1.44 + 4 * $d), $rekaman),
        ];
        foreach ($mistakes as $name => $answer) {
            $this->assertNotSame($key, $answer, 'misi III: '.$name);
        }
    }

    public function test_failure_messages_and_locked_scene_reveal_nothing(): void
    {
        $html = (string) file_get_contents(base_path(self::DIR.'dinamika-rotasi.html'));

        // Angka yang harus dihitung siswa tidak ada di angka langsung sebelum lulus.
        foreach (["metric('Gaya angkat di ujung'", "metric('Momen sisa'", "metric('Momen pengimbang'"] as $hidden) {
            $this->assertStringNotContainsString($hidden, $html);
        }
        foreach (['pasak terpasang', 'r.mission&&!r.buka'] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_module_has_its_own_artwork(): void
    {
        $byCode = (new \ReflectionClassConstant(ModuleArt::class, 'BY_CODE'))->getValue();
        $this->assertSame('rotasi', $byCode['S11-02']);
        $this->assertSame(1, array_count_values($byCode)['rotasi']);
        $this->assertArrayHasKey('rotasi', ModuleArt::SCENES);
    }
}
