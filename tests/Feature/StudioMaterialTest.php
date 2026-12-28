<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\ExtraMaterial;
use App\Services\ModuleReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Studio Modul: mentor mengunggah materi pendalaman dan mengimpor bank soal dari berkas JSON.
 * Sengaja tanpa DatabaseSeeder agar cepat.
 */
class StudioMaterialTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'uji-studio-materi';

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/modules/'.self::SLUG));
        parent::tearDown();
    }

    private function mentor(): User
    {
        return User::factory()->create(['role' => 'mentor', 'onboarded_at' => now()]);
    }

    private function module(User $author, string $packagePath = 'storage:modules/'.self::SLUG.'/index.html'): Module
    {
        return Module::forceCreate([
            'slug' => self::SLUG, 'code' => 'E12-09', 'title' => 'Modul uji', 'subtitle' => 'Uji', 'summary' => 'Uji',
            'status' => 'draft', 'delivery' => 'package', 'author_id' => $author->id, 'package_path' => $packagePath,
            'topics_json' => ['Topik satu', 'Topik dua', 'Topik tiga'],
        ]);
    }

    private function topic(int $sections = 4, int $examples = 2): array
    {
        return [
            'sections' => array_map(fn ($i) => ['h' => 'Mengapa '.$i, 'p' => ['Paragraf <b>tebal</b> <script>alert(1)</script><a href="x" onclick="y">tautan</a>.']], range(1, $sections)),
            'examples' => array_map(fn ($i) => ['q' => 'Soal '.$i, 'steps' => ['Langkah 1', 'Langkah 2'], 'ans' => '42 V'], range(1, $examples)),
            'life' => 'Panel surya di atap sekolah.',
        ];
    }

    private function upload(array $data, string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, json_encode($data));
    }

    public function test_mentor_uploads_deeper_material_that_is_cleaned_and_counted_in_readiness(): void
    {
        $mentor = $this->mentor();
        $module = $this->module($mentor);

        $this->actingAs($mentor)->post(route('mentor.studio.extra', $module), ['extra' => $this->upload(['topics' => [$this->topic(), $this->topic()]], 'm.json')])
            ->assertRedirect()->assertSessionHas('extra_report', fn ($r) => $r['ok'] === false);
        $this->assertFileDoesNotExist(app(ExtraMaterial::class)->path($module));

        $this->actingAs($mentor)->post(route('mentor.studio.extra', $module), ['extra' => $this->upload(['topics' => [$this->topic(), $this->topic(), $this->topic(3, 1)]], 'm.json')])
            ->assertSessionHas('extra_report', fn ($r) => $r['ok'] === true && count($r['warnings']) === 2);

        $path = app(ExtraMaterial::class)->path($module);
        $this->assertSame(storage_path('app/modules/'.self::SLUG.'/extra/index.json'), $path);
        $saved = (string) file_get_contents($path);
        $this->assertStringContainsString('<b>tebal</b>', $saved);
        $this->assertStringNotContainsString('script', $saved);
        $this->assertStringNotContainsString('onclick', $saved);

        $extra = collect(app(ModuleReadiness::class)->check($module)['checks'])->firstWhere('key', 'extra');
        $this->assertFalse($extra['ok']);
        $this->assertTrue($extra['required'], 'Materi pendalaman wajib untuk modul mentor (kit modul, berkas pendamping wajib).');

        $this->actingAs($mentor)->post(route('mentor.studio.extra', $module), ['extra' => $this->upload(['topics' => [$this->topic(), $this->topic(), $this->topic()]], 'm.json')]);
        $this->assertTrue(collect(app(ModuleReadiness::class)->check($module)['checks'])->firstWhere('key', 'extra')['ok']);

        // Bagian materi pendalaman tampil setelah paket yang lolos pemeriksaan ada di tempatnya.
        File::copy(resource_path('nyakola-sains-10/hukum-newton.html'), storage_path('app/modules/'.self::SLUG.'/index.html'));
        $this->actingAs($mentor)->get(route('mentor.studio.show', $module))->assertOk()
            ->assertSee('Materi pendalaman')->assertSee('Lengkap untuk 3 topik');
    }

    public function test_official_repo_packages_are_not_overwritten_from_studio(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'onboarded_at' => now()]);
        $module = $this->module($admin, 'resources/nyakola-sains-10/hukum-newton.html');
        $before = (string) file_get_contents(resource_path('nyakola-sains-10/extra/hukum-newton.json'));

        $this->actingAs($admin)->post(route('mentor.studio.extra', $module), ['extra' => $this->upload(['topics' => [$this->topic(), $this->topic(), $this->topic()]], 'm.json')])
            ->assertSessionMissing('extra_report');
        $this->assertSame($before, (string) file_get_contents(resource_path('nyakola-sains-10/extra/hukum-newton.json')));
    }

    public function test_bank_import_is_all_or_nothing_and_does_not_duplicate_on_reupload(): void
    {
        $mentor = $this->mentor();
        $module = $this->module($mentor);
        $good = fn (int $t, string $q) => ['t' => $t, 'y' => 'mcq', 'l' => 'C4', 'c' => 'T1-konsep', 'q' => $q, 'o' => [['Benar', ''], ['Salah satu', 'Alasan 1'], ['Salah dua', 'Alasan 2']], 'a' => 'A', 'e' => 'Pembahasan.'];
        $items = [$good(0, 'Soal pertama?'), $good(1, 'Soal kedua?'), ['t' => null, 'y' => 'truefalse', 'l' => 'C2', 'q' => 'Pernyataan.', 'a' => 'B', 'e' => 'Pembahasan.']];

        // Satu soal rusak (topik di luar paket, pengecoh tanpa alasan): tidak ada yang masuk.
        $bad = $items;
        $bad[] = ['t' => 5, 'y' => 'mcq', 'l' => 'C3', 'q' => 'Rusak?', 'o' => [['A', ''], ['B', ''], ['C', 'x']], 'a' => 'A', 'e' => 'P'];
        $this->actingAs($mentor)->post(route('mentor.studio.questions.import', $module), ['bank' => $this->upload(['items' => $bad], 'b.json')])
            ->assertSessionHas('import_report', fn ($r) => $r['ok'] === false && count($r['errors']) === 2);
        $this->assertSame(0, QuestionItem::where('module_id', $module->id)->count());

        $this->actingAs($mentor)->post(route('mentor.studio.questions.import', $module), ['bank' => $this->upload(['items' => $items], 'b.json')])
            ->assertSessionHas('import_report', fn ($r) => $r['ok'] && $r['created'] === 3 && $r['updated'] === 0);
        $this->assertSame(3, QuestionItem::where('module_id', $module->id)->where('source', 'mentor')->where('review_status', 'verified')->where('created_by', $mentor->id)->count());
        $this->assertSame([0, 1, null], QuestionItem::where('module_id', $module->id)->orderBy('id')->pluck('topic_index')->all());

        $items[0]['e'] = 'Pembahasan yang diperbaiki.';
        $this->actingAs($mentor)->post(route('mentor.studio.questions.import', $module), ['bank' => $this->upload(['items' => $items], 'b.json')])
            ->assertSessionHas('import_report', fn ($r) => $r['ok'] && $r['created'] === 0 && $r['updated'] === 3);
        $this->assertSame(3, QuestionItem::where('module_id', $module->id)->count());
        $this->assertSame(1, QuestionItem::where('module_id', $module->id)->where('explanation', 'Pembahasan yang diperbaiki.')->count());
    }

    public function test_other_mentors_cannot_touch_the_module_and_kit_files_download(): void
    {
        $owner = $this->mentor();
        $module = $this->module($owner);
        $other = $this->mentor();

        $this->actingAs($other)->post(route('mentor.studio.extra', $module), ['extra' => $this->upload(['topics' => []], 'm.json')])->assertForbidden();
        $this->actingAs($other)->post(route('mentor.studio.questions.import', $module), ['bank' => $this->upload(['items' => []], 'b.json')])->assertForbidden();

        foreach (['format-bank-soal', 'contoh-bank-soal', 'contoh-materi-pendalaman'] as $file) {
            $this->actingAs($owner)->get(route('mentor.studio.kit', $file))->assertOk()->assertDownload();
        }
    }
}
