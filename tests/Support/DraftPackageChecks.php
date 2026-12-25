<?php

namespace Tests\Support;

use App\Models\Module;
use App\Services\ExtraMaterial;
use App\Services\MissionCheck;
use App\Services\PackageImporter;
use App\Services\PackageInspector;
use App\Support\JsLiteral;
use App\Support\ModuleArt;
use App\Support\PackageContent;

/**
 * Pemeriksaan bersama paket modul draf (batch 10) terhadap brief-nya. Tidak menyentuh database.
 * Kelas tes modul menentukan berkas, kunci misi, dan aturan penilaian yang ditulis ulang di PHP.
 */
trait DraftPackageChecks
{
    /** Kode kurikulum, misalnya "S11-03". */
    abstract protected function code(): string;

    /** Berkas paket relatif dari akar repo, misalnya "resources/nyakola-sains-11/elastisitas.html". */
    abstract protected function packageFile(): string;

    /** Kunci adegan ilustrasi di ModuleArt. */
    abstract protected function artKey(): string;

    /** Himpunan nilai lulus tiap topik menurut brief: [[[...indeks]], ...]. */
    abstract protected function expectedPasses(): array;

    /** Aturan misi ditulis ulang dari brief, terpisah dari JavaScript paket. $mission = LESSONS[k].mission. */
    abstract protected function solves(int $k, array $value, array $mission): bool;

    /** Cara berpikir keliru di brief: [topik => [nama => jawaban]]. */
    abstract protected function misconceptions(): array;

    /** Potongan teks paket yang tidak boleh ada (besaran tersembunyi di angka langsung dan data yang tampil). */
    abstract protected function forbiddenInPackage(): array;

    private function html(): string
    {
        return (string) file_get_contents(base_path($this->packageFile()));
    }

    private function missions(): array
    {
        return array_map(fn ($l) => $l['mission'], array_values((array) JsLiteral::extractConst($this->html(), 'LESSONS')));
    }

    private function sizes(array $mission): array
    {
        return array_map(fn ($row) => count($row['pilihan'] ?? $mission['choices']), $mission['rows']);
    }

    private function combinations(array $sizes): \Generator
    {
        $total = array_product($sizes);
        for ($n = 0; $n < $total; $n++) {
            $value = [];
            for ($j = 0, $rest = $n; $j < count($sizes); $j++, $rest = intdiv($rest, $sizes[$j - 1])) {
                $value[] = $rest % $sizes[$j];
            }
            yield $value;
        }
    }

    private function missionModule(): Module
    {
        $module = new Module(['package_path' => $this->packageFile()]);
        $module->id = 1;

        return $module;
    }

    public function test_package_is_complete_and_readable(): void
    {
        $html = $this->html();
        $report = app(PackageInspector::class)->inspect($html);

        $this->assertTrue($report['ok'], implode('; ', $report['errors']));
        $this->assertSame([], $report['warnings']);
        $this->assertSame(['diagnostik' => 5, 'latihan' => 15, 'evaluasi' => 10], $report['counts']);

        $topics = PackageContent::parse($html)['topics'];
        $this->assertCount(3, $topics);
        foreach ($topics as $topic) {
            $this->assertCount(4, $topic['studio']['aru']);
            $this->assertNotSame('', $topic['studio']['mission']['task']);
            $this->assertNotSame('', $topic['studio']['mission']['hint']);
            $this->assertSame('custom', $topic['studio']['mission']['control']['type']);
            foreach (['A', 'B'] as $test) {
                $this->assertNotSame('', $topic['studio']['tests'][$test]['result']);
            }
        }
        $this->assertStringNotContainsString('.evaluateMission(', $html);
        $this->assertStringNotContainsString('function onMissionSlide', $html);
        $this->assertStringNotContainsString('—', strip_tags(implode(' ', array_column($report['questions'], 'stem'))));
    }

    public function test_bank_and_extra_match_standard(): void
    {
        $items = json_decode((string) file_get_contents(base_path('database/data/bank/'.$this->code().'.json')), true, 512, JSON_THROW_ON_ERROR)['items'];
        $this->assertCount(72, $items);
        foreach ([0, 1, 2] as $topic) {
            $own = array_filter($items, fn ($i) => $i['t'] === $topic);
            $this->assertEquals(['mcq' => 10, 'multi' => 4, 'truefalse' => 3, 'short' => 4, 'essay' => 3], array_count_values(array_column($own, 'y')));
            $this->assertEquals(['C1' => 1, 'C2' => 4, 'C3' => 8, 'C4' => 7, 'C5' => 3, 'C6' => 1], array_count_values(array_column($own, 'l')));
        }
        foreach ($items as $item) {
            if ($item['y'] === 'essay') {
                $this->assertCount(4, $item['a']['rubric']);
            }
        }

        $name = basename($this->packageFile(), '.html');
        $extra = app(ExtraMaterial::class)->validate((string) file_get_contents(base_path(dirname($this->packageFile()).'/extra/'.$name.'.json')), 3);
        $this->assertSame([], $extra['errors']);
        foreach ($extra['data']['topics'] as $topic) {
            $this->assertCount(5, $topic['sections']);
            $this->assertGreaterThanOrEqual(3, count($topic['examples']));
        }
    }

    public function test_pass_sets_match_brief_and_independent_rules(): void
    {
        $check = new MissionCheck(app(PackageImporter::class));
        $module = $this->missionModule();

        foreach ($this->missions() as $k => $mission) {
            $expected = $this->expectedPasses()[$k];
            $this->assertEquals($expected, $check->passSet($module, $k), 'berkas nilai lulus topik '.($k + 1));
            $this->assertLessThanOrEqual(20000, array_product($this->sizes($mission)));

            $byRules = [];
            foreach ($this->combinations($this->sizes($mission)) as $value) {
                if ($this->solves($k, $value, $mission)) {
                    $byRules[] = $value;
                }
                $this->assertSame(in_array($value, $expected, true), $check->passes($module, $k, ['type' => 'custom'], $value, true), implode(',', $value));
            }
            $this->assertEqualsCanonicalizing($expected, $byRules, 'aturan PHP topik '.($k + 1));
        }
    }

    public function test_initial_choice_single_errors_and_device_rejection_fail(): void
    {
        $check = new MissionCheck(app(PackageImporter::class));
        $module = $this->missionModule();
        $passes = fn (int $k, array $v, bool $device = true) => $check->passes($module, $k, ['type' => 'custom'], $v, $device);

        foreach ($this->missions() as $k => $mission) {
            $this->assertSame(array_fill(0, count($mission['rows']), 0), $mission['start']);
            $this->assertFalse($passes($k, $mission['start']), 'pilihan awal gagal');
            $expected = $this->expectedPasses()[$k];
            foreach ($expected as $key) {
                $this->assertFalse($passes($k, $key, false), 'ditolak bila adegan belum lulus');
                foreach ($this->sizes($mission) as $j => $size) {
                    for ($other = 0; $other < $size; $other++) {
                        $near = array_replace($key, [$j => $other]);
                        if (! in_array($near, $expected, true)) {
                            $this->assertFalse($passes($k, $near), implode(',', $near));
                        }
                    }
                }
            }
        }
    }

    public function test_common_misconceptions_do_not_pass(): void
    {
        $missions = $this->missions();
        foreach ($this->misconceptions() as $k => $list) {
            foreach ($list as $name => $answer) {
                $this->assertFalse($this->solves($k, $answer, $missions[$k]), 'topik '.($k + 1).': '.$name);
            }
        }
        $this->assertNotEmpty($this->misconceptions());
    }

    public function test_package_does_not_expose_hidden_quantities(): void
    {
        $html = $this->html();
        foreach ($this->forbiddenInPackage() as $text) {
            $this->assertStringNotContainsString($text, $html);
        }
        foreach ($this->missions() as $mission) {
            $this->assertArrayNotHasKey('key', $mission);
            $this->assertArrayNotHasKey('kunci', $mission);
        }
    }

    public function test_module_has_its_own_artwork(): void
    {
        $byCode = (new \ReflectionClassConstant(ModuleArt::class, 'BY_CODE'))->getValue();
        $this->assertSame($this->artKey(), $byCode[$this->code()]);
        $this->assertSame(1, array_count_values($byCode)[$this->artKey()]);
        $this->assertArrayHasKey($this->artKey(), ModuleArt::SCENES);
        $this->assertStringContainsString("@case('".$this->artKey()."')", (string) file_get_contents(resource_path('views/components/module-art.blade.php')));
    }
}
