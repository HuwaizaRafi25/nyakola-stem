<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\BankImporter;
use App\Services\MissionCheck;
use App\Services\PackageImporter;
use App\Services\PackageInspector;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ReflectionClassConstant;
use Tests\TestCase;

class BatchDIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const BATCH_D = [
        'M11-01', 'M11-02', 'M11-03', 'M11-04', 'M11-05', 'M11-06',
        'T11-01', 'T11-02', 'T11-03', 'T11-04', 'T11-05',
    ];

    /** @return array<string, array{kode:string, kelas:string, rumpun:string, judul:string}> */
    private function csvMap(): array
    {
        $rows = [];
        $lines = file(database_path('data/peta-kurikulum.csv'), FILE_IGNORE_NEW_LINES);
        $header = str_getcsv((string) array_shift($lines), ',', '"', '');
        foreach ($lines as $line) {
            if ($line === '') {
                continue;
            }
            $row = array_combine($header, str_getcsv($line, ',', '"', ''));
            $rows[$row['kode']] = $row;
        }

        return $rows;
    }

    private function reject(string $message): void
    {
        try {
            $this->seed(CurriculumSeeder::class);
            $this->fail('Seeder menerima slot atau impor yang tidak valid: '.$message);
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_curriculum_identity_slugs_and_store_keys_are_valid_and_unique(): void
    {
        $csv = $this->csvMap();
        $packages = (new ReflectionClassConstant(CurriculumSeeder::class, 'PACKAGES'))->getValue();
        $storeKeys = [];

        foreach ($packages as $code => $meta) {
            $module = Module::where('code', $code)->firstOrFail();
            $this->assertSame('published', $module->status, $code);
            $this->assertSame('package', $module->delivery, $code);
            $this->assertTrue((bool) $module->is_flagship, $code);
            $this->assertNotEmpty($module->package_store_key, $code);
            $this->assertArrayNotHasKey($module->package_store_key, $storeKeys, "STORE_KEY duplikat untuk {$code}");
            $storeKeys[$module->package_store_key] = $code;
        }

        foreach (self::BATCH_D as $code) {
            $module = Module::where('code', $code)->firstOrFail();
            $expectedSlug = Str::slug($csv[$code]['kode'].' '.$csv[$code]['judul']);
            $this->assertSame($expectedSlug, $module->slug, "Slug tidak sesuai untuk {$code}");
            $this->assertSame($csv[$code]['judul'], $module->title, "Judul tidak sesuai untuk {$code}");
            $this->assertSame((int) $csv[$code]['kelas'], $module->grade, $code);
            $this->assertSame(strtolower($csv[$code]['rumpun']), $module->strand, $code);

            $bankJson = json_decode((string) file_get_contents(database_path("data/bank/{$code}.json")), true);
            $this->assertSame($code, $bankJson['module'] ?? null, "Identitas bank salah untuk {$code}");
        }

        $this->assertSame('t11-04-internet-of-things-iot', Module::where('code', 'T11-04')->value('slug'));
        $this->assertCount(70, $packages);
        $this->assertCount(72, Module::where('status', 'published')->get());
    }

    public function test_mentor_slot_protection_applies_to_all_batch_d_modules(): void
    {
        $mentor = User::factory()->create();
        foreach (self::BATCH_D as $code) {
            $module = Module::where('code', $code)->firstOrFail();
            $original = $module->only(['author_id', 'status', 'package_path', 'title']);
            $originalQuestions = DB::table('question_items')->where('module_id', $module->id)->get()
                ->map(fn ($row) => (array) $row)->all();

            $module->forceFill([
                'author_id' => $mentor->id,
                'status' => 'coming_soon',
                'package_path' => null,
                'title' => "Karya mentor {$code}",
            ])->save();
            QuestionItem::where('module_id', $module->id)->delete();

            $this->reject("Slot {$code}");
            $this->assertSame("Karya mentor {$code}", $module->refresh()->title);
            $this->assertDatabaseMissing('question_items', ['module_id' => $module->id]);

            // Pulihkan agar iterasi modul berikutnya bersih.
            $module->forceFill($original)->save();
            foreach ($originalQuestions as $attrs) {
                unset($attrs['id']);
                DB::table('question_items')->insert($attrs);
            }
        }
    }

    public function test_invalid_package_and_failed_bank_roll_back_for_all_batch_d_modules(): void
    {
        foreach (self::BATCH_D as $code) {
            $module = Module::where('code', $code)->firstOrFail();
            $original = $module->only(['status', 'package_path']);
            $originalQuestions = DB::table('question_items')->where('module_id', $module->id)->get()
                ->map(fn ($row) => (array) $row)->all();

            $module->forceFill(['status' => 'coming_soon', 'package_path' => null])->save();
            QuestionItem::where('module_id', $module->id)->delete();

            foreach ([PackageImporter::class, BankImporter::class] as $service) {
                $mock = \Mockery::mock(
                    $service,
                    $service === PackageImporter::class
                        ? [app(PackageInspector::class), app(\App\Services\SavedAnswerRemapper::class)]
                        : [app(\App\Services\SavedAnswerRemapper::class)]
                )->makePartial();
                $mock->shouldReceive('import')->once()
                    ->withArgs(fn ($m) => $m->is($module))
                    ->andReturn(['ok' => false, 'imported' => 0, 'skipped' => 0, 'errors' => ["uji gagal {$code}"]]);
                $this->app->instance($service, $mock);

                $this->reject("uji gagal {$code}");

                $this->app->forgetInstance($service);
                $this->assertSame('coming_soon', $module->refresh()->status, "{$code} status tidak rollback");
                $this->assertNull($module->package_path, "{$code} package_path tidak rollback");
                $this->assertDatabaseMissing('question_items', ['module_id' => $module->id]);
            }

            $module->forceFill($original)->save();
            foreach ($originalQuestions as $attrs) {
                unset($attrs['id']);
                DB::table('question_items')->insert($attrs);
            }
        }
    }

    public function test_repeat_seed_is_idempotent_and_all_batch_d_banks_and_missions_pass(): void
    {
        $snapshot = function (): array {
            $chapters = [];
            $questions = [];
            foreach (self::BATCH_D as $code) {
                $m = Module::where('code', $code)->firstOrFail();
                $chapters[$code] = $m->chapters()->orderBy('id')->pluck('id')->all();
                $questions[$code] = QuestionItem::where('module_id', $m->id)->orderBy('id')->pluck('id')->all();
            }

            return [
                'chapters' => $chapters,
                'questions' => $questions,
                'legacy' => Module::whereIn('code', ['E11-06', 'E11-07', 'E12-02'])->orderBy('code')->get()->toArray(),
                's11' => Module::where('code', 'S11-01')->firstOrFail()->only(['id', 'slug', 'status', 'package_path']),
            ];
        };

        $before = $snapshot();
        $this->seed(CurriculumSeeder::class);
        $this->assertSame($before, $snapshot());

        $check = app(MissionCheck::class);
        $totalBank = 0;
        $totalPackage = 0;
        $totalEssay = 0;
        $totalHotsBank = 0;
        $totalSimulations = 0;

        foreach (self::BATCH_D as $code) {
            $m = Module::where('code', $code)->firstOrFail();
            $this->assertCount(3, $before['chapters'][$code], $code);
            $this->assertCount(100, $before['questions'][$code], $code);

            $pkgCount = QuestionItem::where('module_id', $m->id)->where('source', 'package')->count();
            $bankItems = QuestionItem::where('module_id', $m->id)->where('source', 'nyakola');
            $bankCount = (clone $bankItems)->count();
            $essayCount = (clone $bankItems)->where('type', 'essay')->count();
            $hotsBankCount = (clone $bankItems)->where('is_hots', true)->count();

            $this->assertSame(30, $pkgCount, $code);
            $this->assertSame(70, $bankCount, $code);
            $this->assertSame(6, $essayCount, $code);
            $this->assertGreaterThanOrEqual(21, $hotsBankCount, "{$code} HOTS bank < 30%");

            $totalPackage += $pkgCount;
            $totalBank += $bankCount;
            $totalEssay += $essayCount;
            $totalHotsBank += $hotsBankCount;

            $studioPath = $check->path($m);
            $this->assertNotNull($studioPath, $code);
            $this->assertFileExists($studioPath, $code);
            $studioJson = json_decode((string) file_get_contents($studioPath), true);

            foreach ([0, 1, 2] as $k) {
                $passSet = $check->passSet($m, $k);
                $this->assertNotEmpty($passSet, "{$code} topik {$k} tidak punya pass set");
                $this->assertEquals($studioJson['topics'][$k]['passes'] ?? [], $passSet, "{$code} topik {$k} mismatch");
                $totalSimulations++;
            }
        }

        $this->assertSame(330, $totalPackage);
        $this->assertSame(770, $totalBank);
        $this->assertSame(1100, $totalPackage + $totalBank);
        $this->assertSame(66, $totalEssay);
        $this->assertSame(325, $totalHotsBank);
        $this->assertSame(33, $totalSimulations);
    }
}
