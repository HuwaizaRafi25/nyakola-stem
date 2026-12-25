<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\PackageInspector;
use App\Support\PackageContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tanda "<", "<=", ">" dan ">=" pada soal dan materi paket harus sampai ke siswa secara utuh. */
class PackageSignsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_six_cut_questions_are_complete_in_the_database(): void
    {
        $item = fn (string $code, string $id) => QuestionItem::where('module_id', Module::where('code', $code)->value('id'))->where('external_id', $id)->firstOrFail();
        $options = fn (string $code, string $id) => array_column($item($code, $id)->options_json, 'text');

        $this->assertContains('Butuh 5 tahap penuh, karena 2⁴=16<20', $options('M10-01', 'P10'));
        $this->assertStringContainsString('4 + 5x <= 25. Seorang anggota mengusulkan pembelian sebanyak 5 kit', $item('M10-02', 'P10')->stem);
        $this->assertContains('x<1', $options('M11-01', 'MF114'));
        $this->assertStringEndsWith('Bagaimana memperbaiki <= 4?', $item('T10-03', 'T3K2Q4')->stem);
        $this->assertStringEndsWith('stok <= 7. Saat stok 5, berapa blok berjalan?', $item('T10-03', 'T3K2Q6')->stem);
        $this->assertSame(['stok <= 3', 'stok == 2', 'stok <= 2'], $options('T10-03', 'T3K2Q10'));
        $this->assertSame('C', $item('T10-03', 'T3K2Q10')->answer_json['key']);
    }

    public function test_topic_page_and_studio_show_the_signs_to_students(): void
    {
        $module = Module::where('code', 'T10-03')->firstOrFail();
        $topic = $module->chapters()->where('order_index', 2)->firstOrFail()->content();

        $this->assertSame('if stok <= 4', $topic['studio']['tests']['B']['desc']);
        $this->assertContains('Tanda <= menerima nilai sama.', $topic['studio']['cmp']['opts']);
        $this->assertStringContainsString('<= untuk kurang dari atau sama dengan', $topic['formula_desc']);

        $this->actingAs(User::where('role', 'admin')->firstOrFail())->get('/modul/'.$module->slug.'/bab/2')->assertOk()
            ->assertSee('Bagaimana memperbaiki <= 4?')
            ->assertSee('stok >= 2 dan stok <= 7.');
    }

    public function test_no_package_text_loses_a_sign(): void
    {
        $packages = array_filter(glob(resource_path('nyakola-*/*.html')), fn ($f) => basename($f) !== 'index.html');
        $this->assertGreaterThanOrEqual(30, count($packages));

        foreach ($packages as $file) {
            $html = file_get_contents($file);
            $read = json_encode([app(PackageInspector::class)->inspect($html)['questions'], PackageContent::parse($html)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            // Setiap potongan "<" yang bukan tag di data paket harus muncul lagi di hasil bacaan.
            $data = '';
            foreach (['DIAGNOSTIC_Q', 'LESSONS', 'POST_Q', 'cases'] as $const) {
                try {
                    $data .= json_encode(\App\Support\JsLiteral::extractConst($html, $const), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                } catch (\RuntimeException) {
                    $this->assertSame('cases', $const, basename($file));
                }
            }
            preg_match_all('/[^<>"]{0,12}<(?![\/a-zA-Z!])[^<>"]{0,12}/u', $data, $m);
            foreach (array_unique($m[0]) as $piece) {
                $this->assertStringContainsString($piece, $read, basename($file));
            }
        }
    }

    public function test_uploaded_package_text_cannot_inject_html(): void
    {
        $html = file_get_contents(resource_path('nyakola-matematika-11/matriks.html'));
        $evil = '"<img src=x onerror=alert(1)> x<=3 <b onclick=alert(2)>tebal</b>"';
        $html = preg_replace_callback('/("?bigIdea"?\s*:\s*)("(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\')/', fn ($m) => $m[1].$evil, $html, 1, $count);

        $this->assertSame(1, $count);
        $this->assertSame('x<=3 <b>tebal</b>', PackageContent::parse($html)['topics'][0]['big_idea']);
    }
}
