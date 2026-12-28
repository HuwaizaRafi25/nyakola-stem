<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleArchive;
use App\Services\SlotAudit;
use App\Support\Curriculum;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Slot Batch 10 tersimpan untuk modul resmi, tanpa mengubah modul terbit, arsip, atau karya mentor.
 */
class SlotReservationTest extends TestCase
{
    use RefreshDatabase;

    private const WAVE = ['M12-01', 'T12-06', 'S11-05', 'E11-01', 'M12-02', 'E11-02', 'S11-06', 'T12-03', 'S12-01', 'E11-04'];

    private function mentor(): User
    {
        return User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    private function slot(string $code): Module
    {
        return Module::where('code', $code)->firstOrFail();
    }

    /** Semua baris modul tanpa cap waktu. */
    private function rows(array $except = []): array
    {
        return Module::whereNotIn('code', $except)->orderBy('id')->get()->makeHidden('updated_at')->toArray();
    }

    /** Mentor sudah memakai slot sebelum pencadangan berlaku. */
    private function claimed(string $code): Module
    {
        $m = $this->slot($code);
        $m->update(['author_id' => $this->mentor()->id, 'status' => 'draft', 'delivery' => 'package', 'title' => 'Karya mentor']);

        return $m->fresh();
    }

    private function audit(string $code): array
    {
        return collect(app(SlotAudit::class)->run()['slots'])->firstWhere('code', $code);
    }

    public function test_the_list_only_holds_unwritten_slots_with_their_curriculum_titles(): void
    {
        $titles = array_column(app(CurriculumSeeder::class)->curriculumRows(), 'judul', 'kode');
        foreach (self::WAVE as $code) {
            $this->assertArrayHasKey($code, CurriculumSeeder::PACKAGES);
            $this->assertArrayNotHasKey($code, CurriculumSeeder::RESERVED);
        }
        $reserved = array_keys(CurriculumSeeder::RESERVED);
        $this->assertSame([], array_diff($reserved, array_keys($titles)));
        $this->assertSame([], array_intersect($reserved, array_keys(CurriculumSeeder::PACKAGES)));
        $this->assertSame([], array_intersect($reserved, array_values(CurriculumSeeder::LEGACY_MAP)));
    }

    public function test_reserved_slots_cannot_be_claimed_and_other_slots_still_can(): void
    {
        foreach ([$this->mentor(), $this->admin()] as $user) {
            $page = $this->actingAs($user)->get(route('mentor.studio.create'))->assertOk()->assertSee('Modul di luar peta');
            foreach (self::WAVE as $code) {
                $page->assertDontSee($code);
                $this->post(route('mentor.studio.store'), ['code' => strtolower($code), 'title' => 'Mencoba klaim'])->assertSessionHasErrors('code');
                $this->assertSame(['published', null], [$this->slot($code)->status, $this->slot($code)->author_id]);
            }
        }
        $this->actingAs($this->mentor())->post(route('mentor.studio.store'), ['mode' => 'luar', 'grade' => 12, 'strand' => 'mathematics', 'title' => 'Pemodelan Pengayaan'])->assertSessionHasNoErrors();
        $this->assertSame($this->mentor()->id, $this->slot('M12-07')->author_id);
    }

    public function test_seeding_again_changes_nothing(): void
    {
        $before = $this->rows();
        $this->assertCount(72, array_filter($before, fn ($m) => $m['status'] === 'published'));

        $this->seed(CurriculumSeeder::class);
        $this->assertSame($before, $this->rows());
        $this->seed(CurriculumSeeder::class);
        $this->assertSame($before, $this->rows());

        $this->assertSame(72, Module::whereNotNull('grade')->distinct()->count('code'));
        $this->assertTrue(Module::where('code', 'EBT-03')->firstOrFail()->isArchived());
    }

    public function test_a_missing_reserved_slot_is_created_empty(): void
    {
        $others = $this->rows(['M12-01']);
        $this->slot('M12-01')->delete();
        $this->seed(CurriculumSeeder::class);

        $slot = $this->slot('M12-01');
        [$strand, $grade] = Curriculum::parseCode('M12-01');
        $this->assertSame(['m12-01-limit-fungsi', 'published', null, $strand, $grade], [$slot->slug, $slot->status, $slot->author_id, $slot->strand, $slot->grade]);
        $this->assertSame($others, $this->rows(['M12-01']));
    }

    public function test_work_a_mentor_started_before_the_reservation_is_kept(): void
    {
        $before = $this->claimed('M12-01')->makeHidden('updated_at')->toArray();

        $row = $this->audit('M12-01');
        $this->assertSame([SlotAudit::BLOCK, false], [$row['level'], $row['reserved']]);
        $this->assertStringContainsString('Slot dimiliki mentor', $row['plan']);

        try {
            $this->seed(CurriculumSeeder::class);
            $this->fail('Seeder seharusnya menolak menimpa karya mentor di M12-01.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('M12-01', $e->getMessage());
        }
        $this->assertSame($before, $this->slot('M12-01')->makeHidden('updated_at')->toArray());
    }

    public function test_an_archive_from_a_reserved_slot_stays_an_archive(): void
    {
        $m = $this->claimed('M12-01');
        $m->update(['is_flagship' => false]);
        $archive = app(ModuleArchive::class)->archive($m, $this->admin());
        $this->seed(CurriculumSeeder::class);
        $slot = $this->slot('M12-01');
        $this->assertNotSame($archive->id, $slot->id);
        $this->assertSame(['published', null], [$slot->status, $slot->author_id]);

        $this->actingAs($this->admin())->post(route('admin.modules.restore', $archive))
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'sudah dipakai'));
        $this->seed(CurriculumSeeder::class);

        $archive->refresh();
        $this->assertTrue($archive->isArchived());
        $this->assertSame([$this->mentor()->id, 'Karya mentor'], [$archive->author_id, $archive->title]);
        $this->assertSame($slot->id, $this->slot('M12-01')->id);
    }

    public function test_slot_check_reports_every_reservation_without_blocking(): void
    {
        $result = app(SlotAudit::class)->run();
        $this->assertFalse($result['blocked']);
        $this->assertSame(0, $result['counts']['dicadangkan']);
        $this->assertSame(72, $result['counts']['terbit']);
        foreach (self::WAVE as $code) {
            $row = $this->audit($code);
            $this->assertSame([SlotAudit::OK, false], [$row['level'], $row['reserved']]);
            $this->assertStringContainsString('Modul resmi diperbarui', $row['plan']);
        }
    }
}
