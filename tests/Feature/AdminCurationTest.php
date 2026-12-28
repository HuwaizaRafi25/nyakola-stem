<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\Module;
use App\Models\StudySession;
use App\Models\User;
use App\Services\NyakolaSystemService;
use App\Support\PackageScene;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_admin_can_fully_update_user_profile_role_and_password(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create([
            'name' => 'Siswa Lama',
            'email' => 'siswa.lama@contoh.id',
            'institution' => 'SMA 1',
            'grade' => 10,
            'role' => 'student',
            'password' => Hash::make('sandilama123'),
        ]);

        $this->actingAs($admin)->patch(route('admin.users.update', $student), [
            'name' => 'Siswa Baru',
            'email' => 'SISWA.BARU2@contoh.id',
            'institution' => 'SMK Negeri 2 Bandung',
            'grade' => 11,
            'role' => 'student',
            'password' => 'sandibaru99',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame(['Siswa Baru', 'siswa.baru2@contoh.id', 'SMK Negeri 2 Bandung', 11, 'student'], [
            $student->name, $student->email, $student->institution, $student->grade, $student->role,
        ]);
        $this->assertTrue(Hash::check('sandibaru99', $student->password));
        $this->assertTrue(ActivityLog::where('action', 'user.updated')->where('target_id', $student->id)->exists());

        // Admin tidak boleh menurunkan perannya sendiri.
        $this->patch(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'student',
        ])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_mailbox_button_opens_system_email_log_with_matching_count(): void
    {
        $admin = $this->admin();
        $student = User::where('role', 'student')->firstOrFail();
        NyakolaSystemService::sendAndLogEmail($student, 'welcome', 'Surat Uji Sistem', '<p>Isi surat</p>');
        $total = EmailLog::count();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee("Log email sistem ({$total})")
            ->assertSee(route('emails.index', ['cakupan' => 'sistem']), false);

        $this->get(route('emails.index', ['cakupan' => 'sistem']))
            ->assertOk()
            ->assertSee("Log email sistem ({$total})")
            ->assertSee('Surat Uji Sistem');

        $this->get(route('emails.index'))
            ->assertOk()
            ->assertSee('Kotak suratku (0)')
            ->assertSee("Buka Log email sistem ({$total})");
    }

    public function test_admin_can_edit_forum_category_and_cancel_reported_study_session(): void
    {
        $admin = $this->admin();
        $category = ForumCategory::firstOrFail();
        $this->actingAs($admin)->patch(route('admin.forum.categories.update', $category), [
            'name' => 'Fisika Terapan',
            'description' => 'Diskusi konsep fisika dan penerapannya.',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['Fisika Terapan', 'Diskusi konsep fisika dan penerapannya.'], [
            $category->fresh()->name, $category->fresh()->description,
        ]);

        $host = User::where('role', 'student')->firstOrFail();
        $session = StudySession::create([
            'host_id' => $host->id,
            'kind' => 'bareng',
            'title' => 'Belajar Gelombang Bareng',
            'agenda' => 'Bahas soal latihan gelombang elektromagnetik bersama.',
            'starts_at' => now()->addHours(2),
            'duration_minutes' => 45,
            'capacity' => 10,
            'room_code' => 'Nyakola-UJI1-UJI2-UJI3',
            'status' => 'scheduled',
        ]);
        NyakolaSystemService::logActivity($host, 'session.reported', 'Melaporkan sesi uji.', 'StudySession', $session->id);

        $this->get(route('admin.dashboard', ['tab' => 'forum']))
            ->assertOk()
            ->assertSee('Belajar Gelombang Bareng')
            ->assertSee('Dilaporkan');

        $this->post(route('admin.sessions.cancel', $session))->assertRedirect();
        $this->assertSame('cancelled', $session->fresh()->status);
        $this->assertTrue(ActivityLog::where('action', 'session.cancelled')->where('target_id', $session->id)->exists());
    }
}
