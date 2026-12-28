<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\BankImporter;
use App\Services\MissionCheck;
use App\Services\PackageImporter;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MomentumIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function momentum(): Module
    {
        return Module::where('code', 'S11-01')->firstOrFail();
    }

    private function reject(string $message): void
    {
        try {
            $this->seed(CurriculumSeeder::class);
            $this->fail('Seeder menerima slot atau impor yang tidak valid.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_mentor_slot_never_receives_official_content(): void
    {
        $module = $this->momentum();
        $module->forceFill(['author_id' => User::factory()->create()->id, 'status' => 'coming_soon',
            'package_path' => null, 'title' => 'Karya mentor'])->save();
        QuestionItem::where('module_id', $module->id)->delete();
        $this->reject('Slot S11-01');
        $this->assertSame('Karya mentor', $module->refresh()->title);
        $this->assertDatabaseMissing('question_items', ['module_id' => $module->id]);
    }

    public function test_invalid_package_and_failed_bank_roll_back_before_publication(): void
    {
        $module = $this->momentum();
        $module->forceFill(['status' => 'coming_soon', 'package_path' => null])->save();
        QuestionItem::where('module_id', $module->id)->delete();
        foreach ([PackageImporter::class, BankImporter::class] as $service) {
            $mock = \Mockery::mock($service, $service === PackageImporter::class
                ? [app(\App\Services\PackageInspector::class), app(\App\Services\SavedAnswerRemapper::class)]
                : [app(\App\Services\SavedAnswerRemapper::class)])->makePartial();
            $mock->shouldReceive('import')->once()->withArgs(fn ($m, $path) => $m->is($module))
                ->andReturn(['ok' => false, 'errors' => ['uji gagal']]);
            $this->app->instance($service, $mock);
            $this->reject('uji gagal');
            $this->app->forgetInstance($service);
            $this->assertSame('coming_soon', $module->refresh()->status);
            $this->assertNull($module->package_path);
            $this->assertDatabaseMissing('question_items', ['module_id' => $module->id]);
        }
    }

    public function test_repeat_preserves_ids_and_missions(): void
    {
        $module = $this->momentum();
        $snapshot = fn () => [
            $module->chapters()->pluck('id')->all(),
            QuestionItem::where('module_id', $module->id)->orderBy('id')->pluck('id')->all(),
            Module::whereIn('code', ['E11-06', 'E11-07', 'E12-02'])->get()->toArray(),
        ];
        $before = $snapshot();
        $this->seed(CurriculumSeeder::class);
        $this->assertSame($before, $snapshot());
        $this->assertCount(3, $before[0]);
        $this->assertCount(100, $before[1]);
        $this->assertSame('published', $module->refresh()->status);
        foreach ([[2, 2.5], [0.25, 0.3, 0.35, 0.4], [-2]] as $k => $values) {
            $this->assertEquals($values, app(MissionCheck::class)->passSet($module, $k));
        }
    }
}
