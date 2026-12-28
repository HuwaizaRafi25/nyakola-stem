<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Support\PackageScene;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Panel admin tidak boleh menjadi jalan pintas menerbitkan modul, dan jalur lama yang sudah dicabut tetap tertutup.
 */
class AdminCurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    public function test_admin_cannot_publish_a_slot_from_the_module_list(): void
    {
        $slot = Module::create([
            'code' => 'S12-90', 'slug' => 's12-90-slot-uji', 'title' => 'Slot uji', 'subtitle' => '', 'summary' => '',
            'grade' => 12, 'strand' => 'science', 'category' => 'Sains', 'status' => 'coming_soon', 'engine_type' => 'coming_soon',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.modules.update', $slot), ['title' => $slot->title, 'status' => 'published'])
            ->assertSessionHasErrors('action');

        $this->assertSame('coming_soon', $slot->fresh()->status);
    }

    public function test_admin_can_unpublish_and_published_modules_cannot_be_archived(): void
    {
        $module = Module::where('code', 'S10-01')->firstOrFail();
        $this->actingAs($this->admin());

        $this->delete(route('admin.modules.archive', $module))->assertStatus(422);
        $this->assertNotNull($module->fresh());

        $this->post(route('admin.modules.update', $module), ['action' => 'unpublish'])->assertRedirect();
        $this->assertSame('draft', $module->fresh()->status);
    }

    public function test_archiving_a_mentor_draft_returns_the_curriculum_slot(): void
    {
        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
        $this->actingAs($mentor)->post(route('mentor.studio.store'), [
            'mode' => 'luar', 'grade' => 12, 'strand' => 'science', 'title' => 'Draf uji coba',
        ])->assertRedirect();
        $draft = Module::where('title', 'Draf uji coba')->firstOrFail();
        $code = $draft->code;
        $this->assertSame('draft', $draft->status);

        $this->actingAs($this->admin())->delete(route('admin.modules.archive', $draft))->assertRedirect();

        $archived = $draft->fresh();
        $this->assertTrue($archived->isArchived());
        $this->assertFalse(Module::where('code', $code)->exists());
    }

    public function test_retired_legacy_paths_stay_closed(): void
    {
        $status = $this->actingAs(User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail())
            ->post('/mentor/modul', ['code' => 'EBT-09', 'title' => 'Modul format lama'])
            ->status();
        $this->assertContains($status, [404, 405]);
        $this->assertFalse(Module::where('code', 'EBT-09')->exists());

        $this->get('/modul/solar-cell-photovoltaic/diskusi')
            ->assertRedirect(route('forum.index', ['modul' => 'solar-cell-photovoltaic']));
    }

    public function test_package_scene_url_differs_per_viewer(): void
    {
        // Paket berisi konfigurasi per penonton (staf, siswa, mode pelan) dan boleh disimpan peramban,
        // jadi alamat adegannya harus berbeda per penonton supaya isi untuk staf tidak terbawa ke tamu.
        $module = Module::where('code', 'E10-01')->firstOrFail();

        $guest = PackageScene::url($module, null, 1);
        $admin = PackageScene::url($module, $this->admin(), 1);

        $this->assertNotSame($guest, $admin);
        $this->assertStringContainsString('adegan=1', $guest);
        $this->assertStringContainsString('topik=1', $guest);
        $this->assertSame($guest, PackageScene::url($module, null, 1));
        $this->get($guest)->assertOk();
    }
}
