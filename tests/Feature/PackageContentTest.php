<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Services\PackageImporter;
use App\Support\JsLiteral;
use App\Support\PackageContent;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClassConstant;
use Tests\TestCase;

/** Isi paket dibaca server lalu menjadi bab, supaya semua modul dirender oleh halaman yang sama. */
class PackageContentTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> kode => berkas paket */
    private function officialPackages(): array
    {
        $packages = (new ReflectionClassConstant(CurriculumSeeder::class, 'PACKAGES'))->getValue();

        return array_map(fn (array $meta) => $meta['file'], $packages);
    }

    public function test_parse_reads_every_official_package(): void
    {
        $packages = $this->officialPackages();
        $codes = collect(file(database_path('data/peta-kurikulum.csv'), FILE_IGNORE_NEW_LINES))
            ->skip(1)->map(fn ($line) => str_getcsv($line, ',', '"', ''))
            ->filter(fn ($row) => $row[1] === '10')->pluck(0)
            ->merge(['S11-01', 'M11-01', 'M11-02', 'M11-03', 'M11-04', 'M11-05', 'M11-06', 'T11-01', 'T11-02', 'T11-03', 'T11-04', 'T11-05']);
        $this->assertSame([], $codes->diff(array_keys($packages))->values()->all());
        $files = array_map(fn ($path) => realpath(base_path($path)), array_values($packages));
        $this->assertCount(count($packages), array_unique($files));
        $this->assertEqualsCanonicalizing(array_keys($packages), Module::where('delivery', 'package')
            ->where('is_flagship', true)->where('status', 'published')->pluck('code')->all());

        foreach ($packages as $code => $file) {
            $content = PackageContent::parse((string) file_get_contents(base_path($file)));
            $this->assertCount(3, $content['titles'], $code);
            $this->assertCount(3, $content['topics'], $code);
            foreach ($content['topics'] as $k => $t) {
                $where = "{$code} topik {$k}";
                $this->assertNotSame('', $t['big_idea'], $where);
                $this->assertNotSame('', $t['formula'], $where);
                $this->assertNotSame('', $t['studio']['observe'], $where);
                // Kalimat "amati" adalah instruksi studio, bukan pengulangan pembuka topik.
                $this->assertFalse(
                    $t['hook'] !== '' && str_starts_with(PackageContent::plain($t['studio']['observe']), PackageContent::plain($t['hook'])),
                    $where.': kalimat amati mengulang pembuka topik'
                );
                $this->assertNotEmpty($t['studio']['pred']['opts'], $where);
                $this->assertNotSame('', $t['studio']['tests']['A']['desc'], $where);
                $this->assertNotSame('', $t['studio']['tests']['B']['desc'], $where);
                $this->assertIsInt($t['studio']['cmp']['ans'], $where);
                $this->assertCount(count($t['studio']['cmp']['opts']), $t['studio']['cmp']['why'], $where);
                $this->assertIsInt($t['studio']['ref']['ans'], $where);
                $this->assertNotSame('', $t['studio']['mission']['title'], $where);
                $this->assertNotSame('', $t['studio']['mission']['task'], $where);
                $this->assertContains($t['studio']['mission']['control']['type'], ['range', 'custom'], $where);
                $this->assertNotEmpty($t['studio']['aru'], $where);
                // Ilustrasi: SVG, atau diagram alur (templat Teknologi) yang dirender sebagai urutan proses.
                $this->assertTrue($t['svg'] !== '' || count($t['flow']) >= 2, $where.' tanpa ilustrasi');
            }
        }
    }

    public function test_range_control_comes_from_the_lesson_mission(): void
    {
        $html = (string) file_get_contents(base_path('resources/nyakola-sains-10/hukum-newton.html'));
        $control = PackageContent::parse($html)['topics'][1]['studio']['mission']['control'];
        $mission = JsLiteral::extractConst($html, 'LESSONS')[1]['mission'];

        $this->assertSame('range', $control['type']);
        $this->assertEquals([$mission['min'], $mission['max'], $mission['step'], $mission['start']], [$control['min'], $control['max'], $control['step'], $control['start']]);
        $this->assertSame($mission['label'], $control['label']);
    }

    public function test_svg_keeps_drawing_and_drops_script(): void
    {
        $clean = PackageContent::svg('<svg viewBox="0 0 4 4" onload="steal()"><script>alert(1)</script><a href="javascript:steal()"><circle r="2" onclick="x()"/></a><foreignObject><p>x</p></foreignObject></svg>');

        $this->assertStringContainsString('<circle r="2"', $clean);
        foreach (['<script', 'onload', 'onclick', 'javascript:', 'foreignObject'] as $bad) {
            $this->assertStringNotContainsStringIgnoringCase($bad, $clean);
        }
        $this->assertSame('', PackageContent::svg('<div>bukan gambar</div>'));
        $this->assertStringStartsWith('<svg', PackageContent::svg('<div class="pair"><svg viewBox="0 0 2 2"><rect width="1"/></svg></div>'));
    }

    public function test_import_writes_one_chapter_per_topic(): void
    {
        $module = Module::with('chapters')->where('code', 'E10-02')->firstOrFail();
        $lessons = JsLiteral::extractConst((string) file_get_contents(base_path($module->package_path)), 'LESSONS');
        $first = $module->chapters->first();

        $this->assertSame([1, 2, 3], $module->chapters->pluck('order_index')->all());
        $this->assertSame($module->topicTitles()[0], $first->title);
        // Label topik cukup nomornya: tag paket ("Topik I", "Topik 1 dari 3") hanya mengulang.
        $this->assertSame('Topik I', $first->badge_label);
        $this->assertSame($lessons[0]['formula'], $first->content()['formula']);
        $this->assertSame($lessons[0]['takeaway'], $first->key_takeaway);
        // Cerita paket adalah situasi studio, bukan analogi Raka. Rumus dan intisari sudah tampil di bagiannya sendiri.
        $this->assertNull($first->local_analogy);
        $this->assertSame(['steps'], array_keys($first->worked_example_json));
        $this->assertCount(count($lessons[0]['worked']), $first->worked_example_json['steps']);
        $this->assertTrue($module->isFlagship());
        $this->assertTrue(Module::where('code', 'E11-05')->firstOrFail()->isFlagship());
    }

    public function test_reimport_keeps_chapter_ids(): void
    {
        $module = Module::where('code', 'E10-02')->firstOrFail();
        $ids = $module->chapters()->orderBy('order_index')->pluck('id')->all();
        $this->assertCount(3, $ids);

        app(PackageImporter::class)->import($module, $module->package_path);

        $this->assertSame($ids, $module->chapters()->orderBy('order_index')->pluck('id')->all());
    }

    public function test_client_content_hides_answer_keys(): void
    {
        $studio = Module::where('code', 'E10-02')->firstOrFail()->chapters()->orderBy('order_index')->first()->clientContent()['studio'];

        foreach (['ans', 'exp', 'why'] as $key) {
            $this->assertArrayNotHasKey($key, $studio['cmp']);
            $this->assertArrayNotHasKey($key, $studio['ref']);
        }
        $this->assertArrayNotHasKey('ans', $studio['pred']);
        $this->assertArrayNotHasKey('result', $studio['tests']['A']);
    }
}
