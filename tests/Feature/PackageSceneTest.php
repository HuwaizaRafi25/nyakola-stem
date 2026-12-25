<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Support\JsLiteral;
use App\Support\PackageScene;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Paket modul topik hanya disajikan sebagai adegan Studio NYAKOLA: terisolasi di sandbox, tanpa jalur belajar
 * bawaan paket, dan tanpa kunci jawaban soal.
 */
class PackageSceneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function scene(Module $module, int $topic = 1, ?User $viewer = null): string
    {
        $request = $viewer ? $this->actingAs($viewer) : $this;

        return $request->get(PackageScene::url($module, $viewer, $topic))
            ->assertOk()
            ->assertHeader('Content-Security-Policy', 'sandbox allow-scripts allow-modals')
            ->getContent();
    }

    public function test_every_package_is_served_as_a_scene_without_answer_keys(): void
    {
        $modules = Module::where('delivery', 'package')->where('status', 'published')->get();
        $this->assertGreaterThanOrEqual(18, $modules->count());

        foreach ($modules as $module) {
            $html = $this->scene($module);
            $this->assertSame(1, substr_count($html, 'Mode adegan paket NYAKOLA'), $module->code);
            // Jalur belajar bawaan paket (jembatan progres, alur tahap, bar studio lama) tidak lagi disisipkan.
            foreach (['window.NYAKOLA_FLOW', 'Alur NYAKOLA untuk paket modul', 'window.NYAKOLA_STUDIO_CFG'] as $old) {
                $this->assertStringNotContainsString($old, $html, $module->code);
            }

            $this->assertSame([], JsLiteral::extractConst($html, 'DIAGNOSTIC_Q'), $module->code);
            $this->assertSame([], JsLiteral::extractConst($html, 'POST_Q'), $module->code);
            $lessons = JsLiteral::extractConst($html, 'LESSONS');
            $this->assertCount(3, $lessons, $module->code);
            foreach ($lessons as $lesson) {
                $this->assertSame([], $lesson['quiz'] ?? [], $module->code);
                foreach (['predAns', 'cmpAns', 'cmpExp', 'cmpWhy'] as $key) {
                    $this->assertArrayNotHasKey($key, $lesson, $module->code.' '.$key);
                }
                $this->assertArrayNotHasKey('refAns', (array) ($lesson['mission'] ?? []), $module->code);
                $this->assertArrayNotHasKey('refExp', (array) ($lesson['mission'] ?? []), $module->code);
            }
            // Paket Teknologi kelas 10 (templat misi pilihan) menyimpan pertanyaan di konstanta cases.
            if (in_array($module->code, ['T10-01', 'T10-02', 'T10-03', 'T10-04'], true) || preg_match('/\bconst\s+cases\s*=/', $html)) {
                foreach (JsLiteral::extractConst($html, 'cases') as $case) {
                    $this->assertLessThanOrEqual(4, count($case['cmp']), $module->code);
                    $this->assertLessThanOrEqual(4, count($case['ref']), $module->code);
                }
            }
        }
    }

    public function test_scene_opens_the_requested_topic(): void
    {
        $module = Module::where('slug', 'hukum-newton')->firstOrFail();

        $this->assertStringContainsString('"topic":1', $this->scene($module, 2));
        $this->assertStringContainsString('"topic":0', $this->scene($module, 1));
        // Nomor topik di luar jangkauan tidak membuka adegan.
        $this->get(route('learn.player.package', ['slug' => $module->slug, 'topik' => 9]))->assertNotFound();
    }

    public function test_draft_package_scene_is_only_open_to_its_staff(): void
    {
        $module = Module::where('slug', 'hukum-newton')->firstOrFail();
        $module->update(['status' => 'draft']);

        $this->get(PackageScene::url($module, null, 1))->assertNotFound();
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        $this->scene($module, 1, $admin);
    }
    public function test_shared_package_images_are_served_as_files_not_inline(): void
    {
        $module = Module::where('slug', 'hukum-newton')->firstOrFail();
        $html = $this->scene($module);

        // Pose Aru yang sama di setiap paket (±1 MB) dikirim sebagai berkas yang di-cache browser, bukan base64.
        $this->assertDoesNotMatchRegularExpression('#data:image/png;base64,[A-Za-z0-9+/=]{20000,}#', $html);
        $this->assertStringContainsString('/images/paket/', $html);
        $this->assertLessThan(900 * 1024, strlen($html));
        preg_match('#/images/paket/([a-f0-9]{12})\.png#', $html, $m);
        $this->assertFileExists(public_path('images/paket/'.$m[1].'.png'));
    }
}
