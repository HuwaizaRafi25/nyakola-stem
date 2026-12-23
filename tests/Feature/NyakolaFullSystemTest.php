<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DiagnosticQuestion;
use App\Models\Discussion;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NyakolaFullSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_all_public_pages_render_properly(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('NYAKOLA');
        $this->get('/modul')->assertStatus(200)->assertSee('Solar Cell');
        $this->get('/balai-karsa')->assertStatus(200)->assertSee('Balai Karsa');
        $this->get('/tentang')->assertStatus(200)->assertSee('Belajar dari Pemahaman, Bukan Sekadar Tebakan');
        $this->get('/kotak-surat')->assertRedirect('/login');
    }

    public function test_three_tier_rbac_middleware_blocks_unauthorized_roles(): void
    {
        $this->post('/auth/demo/siswa_aktif')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertStatus(200);
        $this->get('/mentor')->assertStatus(403);
        $this->get('/admin')->assertStatus(403);

        $this->post('/auth/demo/mentor')->assertRedirect('/mentor');
        $this->get('/mentor')->assertStatus(200);
        $this->get('/admin')->assertStatus(403);

        $this->post('/auth/demo/admin')->assertRedirect('/admin');
        $this->get('/admin')->assertStatus(200);
    }

    public function test_cbm_diagnostic_detects_misconception_and_dispatches_email_report(): void
    {
        $this->post('/auth/demo/siswa_baru');
        $solar = Module::where('slug', 'solar-cell-photovoltaic')->firstOrFail();
        $q1 = DiagnosticQuestion::where('module_id', $solar->id)->where('order_index', 1)->firstOrFail();
        $emailsBefore = EmailLog::count();

        $res = $this->postJson("/modul/{$solar->slug}/cek", [
            'phase' => 'pre',
            'answers' => [$q1->id => 'A'],
            'confidences' => [$q1->id => 'high'],
        ]);

        $res->assertStatus(200)
            ->assertJsonFragment(['detected_misconceptions' => ['TEMP_PARADOX']])
            ->assertJsonFragment(['email_dispatched' => true]);

        $this->assertGreaterThan($emailsBefore, EmailLog::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'diagnostic.completed']);
    }

    public function test_admin_can_approve_mentor_module_and_trigger_notification_email(): void
    {
        $this->post('/auth/demo/admin');
        $microhydro = Module::where('slug', 'mikrohidro-pltmh-desa')->firstOrFail();
        $this->assertEquals('pending_review', $microhydro->status);

        $emailsBefore = EmailLog::count();
        $this->post("/admin/modul/{$microhydro->id}/setujui")->assertRedirect();

        $this->assertEquals('published', $microhydro->fresh()->status);
        $this->assertGreaterThan($emailsBefore, EmailLog::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'module.published']);
    }

    public function test_bara_ai_socratic_tutor_and_balai_karsa_forum_work_properly(): void
    {
        $this->post('/auth/demo/siswa_aktif');
        $solar = Module::where('slug', 'solar-cell-photovoltaic')->firstOrFail();

        $aiRes = $this->postJson("/modul/{$solar->slug}/bara-ai", [
            'message' => 'Mengapa suhu panas menurunkan daya panel surya?',
            'simulation_state' => ['tiltAngle' => 18, 'irradiance' => 950, 'temperature' => 65, 'powerOutput' => 240],
        ]);
        $aiRes->assertStatus(200)->assertJsonStructure(['status', 'reply']);

        $category = ForumCategory::firstOrFail();
        $this->post('/balai-karsa', [
            'forum_category_id' => $category->id,
            'title' => 'Pengujian Panel Surya 320Wp pada Cuaca Mendung Bandung',
            'body' => 'Apakah pemasangan dua panel secara paralel lebih stabil saat sebagian atap tertutup bayangan pohon?',
        ])->assertRedirect();

        $this->assertDatabaseHas('forum_threads', [
            'title' => 'Pengujian Panel Surya 320Wp pada Cuaca Mendung Bandung',
        ]);
    }

    public function test_learning_flow_pages_render_and_security_guards_enforce_boundaries(): void
    {
        $this->post('/auth/demo/siswa_aktif');
        $this->get('/modul/solar-cell-photovoltaic')->assertStatus(200);
        $this->get('/modul/solar-cell-photovoltaic/bab/1')->assertStatus(200);
        $this->get('/modul/solar-cell-photovoltaic/bab/5')->assertStatus(200);
        $this->get('/modul/solar-cell-photovoltaic/simulasi')->assertStatus(200);
        $this->get('/modul/solar-cell-photovoltaic/diskusi')->assertStatus(200);
        $this->get('/halaman-yang-tidak-ada')->assertStatus(404)->assertSee('Raka');

        // Student cannot access pending_review module diagnostic directly
        $this->get('/modul/mikrohidro-pltmh-desa/cek')->assertRedirect('/modul');

        // Completing simulation mission without post-test should not grant nyakola_tuntas
        $this->post('/auth/demo/siswa_baru');
        $siswaBaru = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
        $solar = Module::where('slug', 'solar-cell-photovoltaic')->firstOrFail();
        UserModuleProgress::updateOrCreate(['user_id' => $siswaBaru->id, 'module_id' => $solar->id], ['pre_score' => 50]);
        $this->postJson("/modul/{$solar->slug}/misi", ['simulation_state' => ['powerOutput' => 280]])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'status' => 'ok'])
            ->assertJsonStructure(['redirect']);
        $prog = UserModuleProgress::where('user_id', $siswaBaru->id)->where('module_id', $solar->id)->firstOrFail();
        $this->assertTrue((bool) $prog->mission_completed);
        $this->assertNotEquals('nyakola_tuntas', $prog->mastery_level);

        // Interactive diagram module renders its own schematic & inputs in Mentor Preview Mode
        $this->post('/auth/demo/mentor');
        $this->get('/modul/mikrohidro-pltmh-desa/simulasi')
            ->assertStatus(200)
            ->assertSee('Mode Pratinjau Mentor')
            ->assertSee('Debit Aliran Sungai');

        // Official modules belong to "Tim NYAKOLA": a mentor cannot edit them...
        $qSolar = DiagnosticQuestion::where('module_id', $solar->id)->firstOrFail();
        $this->patch("/mentor/soal/{$qSolar->id}", ['question_text' => 'Diubah tanpa hak'])->assertForbidden();

        // ...but can edit questions of a module they own.
        $solar->update(['author_id' => User::where('email', 'mentor.ebt@nyakola.id')->value('id')]);
        $qSolar = DiagnosticQuestion::where('module_id', $solar->id)->firstOrFail();
        $this->patch("/mentor/soal/{$qSolar->id}", [
            'question_text' => $qSolar->question_text,
            'option_a' => 'Opsi A diperbarui',
            'option_b' => 'Opsi B diperbarui',
            'option_c' => 'Opsi C diperbarui',
            'option_d' => 'Opsi D diperbarui',
            'correct_option' => 'B',
            'misconception_tag' => 'TEMP_PARADOX',
            'misconception_title' => 'Paradoks Panas',
            'scientific_explanation' => 'Penjelasan ilmiah teruji.',
        ])->assertRedirect();
        $this->assertEquals('Penjelasan ilmiah teruji.', $qSolar->fresh()->scientific_explanation);

        // Mentor IDOR protection: a second mentor cannot manage or verify Ir. Hendra's module
        $otherMentor = User::create([
            'name' => 'Mentor Lain',
            'email' => 'mentor.lain@nyakola.id',
            'password' => Hash::make('secret123'),
            'role' => 'mentor',
            'institution' => 'SMK Lain',
        ]);
        $this->actingAs($otherMentor);
        $this->get("/mentor/modul/{$solar->id}/kelola")->assertStatus(403);
        $this->get('/modul/mikrohidro-pltmh-desa/simulasi')->assertRedirect('/modul');

        $discussion = Discussion::where('module_id', $solar->id)->first();
        if ($discussion) {
            $this->post("/mentor/diskusi/{$discussion->id}/verifikasi")->assertStatus(403);
        }
    }

    public function test_hardened_rbac_inbox_isolation_mission_validation_and_mentor_approval(): void
    {
        // 1. Guest blocked on auth-only mutation endpoints
        $solar = Module::where('slug', 'solar-cell-photovoltaic')->firstOrFail();
        $this->postJson("/modul/{$solar->slug}/bara-ai", ['message' => 'Halo'])->assertStatus(401);

        // 2. Demo student inbox strictly shows only their own emails (no cross-user leak)
        $this->post('/auth/demo/siswa_aktif');
        $siswaAktif = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        $siswaBaru = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
        EmailLog::create([
            'user_id' => $siswaBaru->id,
            'recipient_email' => $siswaBaru->email,
            'recipient_name' => $siswaBaru->name,
            'category' => 'welcome',
            'subject' => 'RAHASIA SISWA BARU UNIK 9981',
            'body_html' => '<p>Private</p>',
            'delivery_status' => 'logged_local',
            'sent_at' => now(),
        ]);
        $this->get('/kotak-surat')
            ->assertStatus(200)
            ->assertDontSee('RAHASIA SISWA BARU UNIK 9981');

        // 3. Diagnostic HTML never leaks correct_option or scientific_explanation before submission
        $this->get("/modul/{$solar->slug}/cek")
            ->assertStatus(200)
            ->assertDontSee('"correct_option"')
            ->assertDontSee('"scientific_explanation"');

        // 4. Simulation mission rejects unmet telemetry (422) and accepts valid telemetry (200)
        $this->postJson("/modul/{$solar->slug}/misi", [
            'simulation_state' => ['powerOutput' => 110, 'temperature' => 60],
        ])->assertStatus(422);

        // 5. Mentor preview does NOT write UserModuleProgress or UserQuestionAttempt
        $this->post('/auth/demo/mentor');
        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
        $attemptsBefore = UserQuestionAttempt::where('user_id', $mentor->id)->count();
        $this->get("/modul/{$solar->slug}/bab/1")->assertStatus(200);
        $this->postJson("/modul/{$solar->slug}/misi", ['simulation_state' => ['powerOutput' => 280]])
            ->assertStatus(200)
            ->assertJson(['status' => 'preview']);
        $this->assertEquals($attemptsBefore, UserQuestionAttempt::where('user_id', $mentor->id)->count());
        $this->assertDatabaseMissing('user_module_progress', [
            'user_id' => $mentor->id,
            'module_id' => $solar->id,
        ]);

        // 6. Mentor self-registration starts as pending student until Admin approves
        $this->post('/logout');
        $this->post('/daftar', [
            'name' => 'Calon Mentor Baru',
            'email' => 'calon.mentor@nyakola.id',
            'institution' => 'SMK Negeri 2 Bandung',
            'role' => 'mentor',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'prior_exposure' => 'praktisi_vokasi',
        ])->assertRedirect('/dashboard');

        $calon = User::where('email', 'calon.mentor@nyakola.id')->firstOrFail();
        $this->assertEquals('student', $calon->role);
        $this->assertEquals('pending', $calon->mentor_request_status);

        // Admin approves mentor request & cannot demote self
        $this->post('/logout');
        $this->post('/auth/demo/admin');
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        $this->post("/admin/pengguna/{$calon->id}/setujui-mentor")->assertRedirect();
        $this->assertEquals('mentor', $calon->fresh()->role);
        $this->assertEquals('approved', $calon->fresh()->mentor_request_status);

        $this->post("/admin/pengguna/{$admin->id}/peran", ['role' => 'student'])->assertRedirect();
        $this->assertEquals('admin', $admin->fresh()->role);

        // 7. Demo login is off by default; when off the route does not exist.
        config(['nyakola.demo_login_enabled' => false]);
        $this->post('/logout');
        $this->post('/auth/demo/admin')->assertNotFound();
    }
}
