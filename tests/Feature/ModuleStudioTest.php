<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleReadiness;
use App\Services\PackageInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Modul biasa buatan mentor lewat Studio Modul memakai mesin yang sama dengan modul resmi:
 * paket diurai menjadi bab per topik, studio dibuka di Studio NYAKOLA, dan siap terbit hanya bila
 * setiap topik punya langkah studio lengkap.
 */
class ModuleStudioTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'uji-modul-mentor';

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/modules/'.self::SLUG));
        parent::tearDown();
    }

    private function mentor(): User
    {
        return User::factory()->create(['role' => 'mentor', 'onboarded_at' => now()]);
    }

    private function draft(User $author, array $extra = []): Module
    {
        return Module::forceCreate($extra + [
            'slug' => self::SLUG, 'code' => 'S12-09', 'title' => 'Gaya di sekitar kita', 'subtitle' => 'Uji', 'summary' => 'Uji',
            'mystery_hook' => 'Mengapa gerobak berat sulit didorong?', 'learning_goals_json' => ['Menjelaskan gaya', 'Menghitung percepatan'],
            'status' => 'draft', 'delivery' => 'package', 'author_id' => $author->id,
        ]);
    }

    private function package(?string $html = null): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('modul.html', $html ?? (string) file_get_contents(resource_path('nyakola-sains-10/hukum-newton.html')));
    }

    private function uploaded(): array
    {
        $mentor = $this->mentor();
        $module = $this->draft($mentor);
        $this->actingAs($mentor)->post(route('mentor.studio.package', $module), ['package' => $this->package()])
            ->assertRedirect()
            ->assertSessionHas('upload_report', fn ($r) => $r['ok'] === true);

        return [$mentor, $module->fresh()];
    }

    public function test_mentor_upload_creates_topic_chapters(): void
    {
        [$mentor, $module] = $this->uploaded();

        $this->assertSame(3, $module->chapters()->count());
        $first = $module->chapters()->orderBy('order_index')->first();
        $this->assertNotSame('', trim((string) ($first->content()['studio']['tests']['A']['desc'] ?? '')));
        $this->assertFalse($module->isFlagship());

        $this->actingAs($mentor)->get(route('learn.chapter', ['slug' => $module->slug, 'order' => 1]))
            ->assertOk()->assertSee($first->title);
        $this->actingAs($mentor)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 2]))
            ->assertOk()->assertSee('Pratinjau mentor')->assertSee('Perbesar studio');
    }

    public function test_readiness_requires_studio_steps(): void
    {
        [, $module] = $this->uploaded();

        $studio = collect(app(ModuleReadiness::class)->check($module)['checks'])->firstWhere('key', 'studio');
        $this->assertNotNull($studio);
        $this->assertTrue($studio['required']);
        $this->assertTrue($studio['ok'], $studio['detail']);

        // Topik II kehilangan Uji B dan tugas misi: siswa tidak bisa menyelesaikan studionya.
        $chapter = $module->chapters()->where('order_index', 2)->firstOrFail();
        $content = $chapter->content_json;
        $content['studio']['tests']['B']['desc'] = '';
        $content['studio']['mission']['task'] = '';
        $chapter->update(['content_json' => $content]);

        $studio = collect(app(ModuleReadiness::class)->check($module->fresh())['checks'])->firstWhere('key', 'studio');
        $this->assertFalse($studio['ok']);
        $this->assertStringContainsString('Topik II', $studio['detail']);
        $this->assertStringContainsString('Uji B', $studio['detail']);
        $this->assertStringContainsString('misi', $studio['detail']);
    }

    public function test_inspector_rejects_package_without_studio_bridge(): void
    {
        $html = (string) file_get_contents(resource_path('nyakola-sains-10/hukum-newton.html'));
        $this->assertTrue(app(PackageInspector::class)->inspect($html)['ok']);

        $report = app(PackageInspector::class)->inspect(preg_replace('/\bfunction\s+openTopic\s*\(/', 'function bukaTopik(', $html));
        $this->assertFalse($report['ok']);
        $this->assertStringContainsString('openTopic', implode(' ', $report['errors']));

        $report = app(PackageInspector::class)->inspect(preg_replace('/\bfunction\s+runStudentTrial\s*\(/', 'function ujiSiswa(', $html));
        $this->assertFalse($report['ok']);
        $this->assertStringContainsString('runStudentTrial', implode(' ', $report['errors']));
    }

    public function test_student_pages_do_not_show_module_tier(): void
    {
        $mentor = $this->mentor();
        $module = $this->draft($mentor, [
            'status' => 'published', 'grade' => 10, 'strand' => 'science', 'category' => 'Sains',
            'package_path' => 'resources/nyakola-sains-10/hukum-newton.html', 'topics_json' => ['Satu', 'Dua', 'Tiga'],
        ]);

        $official = Module::where('code', 'S10-04')->firstOrFail();
        $this->assertFalse($module->isFlagship());
        $this->assertTrue($official->isFlagship());

        $this->get(route('modules.index', ['kelas' => 10]))
            ->assertOk()
            ->assertSee(route('learn.overview', $module->slug))
            ->assertSee(route('learn.overview', $official->slug))
            ->assertDontSee('Modul unggulan')
            ->assertDontSee('Disusun mentor');

        foreach ([$module, $official] as $shown) {
            $this->get(route('learn.overview', $shown->slug))
                ->assertOk()
                ->assertDontSee('Modul unggulan')
                ->assertDontSee('Disusun mentor');
        }

        // is_flagship tetap ada sebagai penanda internal modul resmi; draf arsip contoh bukan modul resmi.
        $this->assertFalse(Module::where('code', 'EBT-03')->firstOrFail()->isFlagship());
        $this->assertTrue(Module::where('code', 'E11-06')->firstOrFail()->isFlagship());
        $this->assertTrue(Module::where('code', 'E12-01')->firstOrFail()->isFlagship());
    }
}
