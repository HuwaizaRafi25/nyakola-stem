<?php

namespace Tests\Feature;

use App\Models\DiagnosticQuestion;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NyakolaFullSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_all_public_pages_render_properly(): void
    {
        $this->get('/')->assertStatus(200)->assertSee('NYAKOLA');
        $this->get('/modul')->assertStatus(200)->assertSee('Solar Cell');
        $this->get('/balai-karsa')->assertStatus(200)->assertSee('Balai Karsa');
        $this->get('/tentang')->assertStatus(200)->assertSee('Belajar dari pemahaman, bukan tebakan');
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
        $native = Module::where('slug', 'battery-energy-storage')->firstOrFail();
        // Modul bab (native) yang tersisa: E12-01. Pilih pengecoh pertama yang membawa tag miskonsepsi.
        $q1 = $native->phaseQuestions('pre')->get()
            ->first(fn ($q) => collect($q->options_json)->whereNotNull('misconception_tag')->isNotEmpty());
        $wrong = collect($q1->options_json)->whereNotNull('misconception_tag')->first();
        $emailsBefore = EmailLog::count();

        $questions = $native->phaseQuestions('pre')->get();
        $res = $this->postJson("/modul/{$native->slug}/cek", [
            'phase' => 'pre',
            'answers' => [$q1->id => $wrong['key']] + $questions->pluck('correct_option', 'id')->all(),
            'confidences' => $questions->mapWithKeys(fn ($q) => [$q->id => 'high'])->all(),
        ]);

        $res->assertStatus(200)
            ->assertJsonFragment(['detected_misconceptions' => [$wrong['misconception_tag']]])
            ->assertJsonFragment(['email_dispatched' => true]);

        $this->assertGreaterThan($emailsBefore, EmailLog::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'diagnostic.completed']);
    }

    public function test_publishing_a_ready_module_sends_a_notification_email(): void
    {
        $this->post('/auth/demo/admin');
        $mentorId = User::where('email', 'mentor.ebt@nyakola.id')->value('id');
        // Modul lengkap yang diajukan mentor. Draf Mikrohidro tidak dipakai lagi: ia arsip dan tidak bisa terbit.
        $archived = Module::where('slug', 'pembelajaran-mikrohidro')->first();
        $emailsBefore = EmailLog::count();
        if ($archived) {
            $this->post("/admin/modul/{$archived->id}/setujui", ['tinjauan' => '1']);
            $this->assertNotEquals('published', $archived->fresh()->status);
            $this->assertSame($emailsBefore, EmailLog::count());
        }

        $complete = Module::where('code', 'S10-04')->firstOrFail();
        $complete->update(['is_flagship' => false, 'status' => 'pending_review', 'author_id' => $mentorId]);
        $this->post("/admin/modul/{$complete->id}/setujui", ['tinjauan' => '1'])->assertRedirect();

        $this->assertEquals('published', $complete->fresh()->status);
        $this->assertGreaterThan($emailsBefore, EmailLog::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'module.published']);
    }

    public function test_bara_ai_socratic_tutor_and_balai_karsa_forum_work_properly(): void
    {
        $this->post('/auth/demo/siswa_aktif');
        $native = Module::where('slug', 'battery-energy-storage')->firstOrFail();

        $aiRes = $this->postJson("/modul/{$native->slug}/bara-ai", [
            'message' => 'Mengapa baterai tidak boleh dikuras sampai SoC 0% setiap malam?',
            'simulation_state' => ['chargerType' => 'mppt', 'soc' => 55, 'load' => 180, 'mode' => 'malam'],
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
        $this->get('/modul/battery-energy-storage')->assertStatus(200);
        $this->get('/modul/battery-energy-storage/bab/1')->assertStatus(200);
        $this->get('/modul/battery-energy-storage/bab/5')->assertStatus(200);
        $this->get('/modul/battery-energy-storage/simulasi')->assertStatus(200);
        $this->get('/modul/battery-energy-storage/diskusi')->assertRedirect(route('forum.index', ['modul' => 'battery-energy-storage']));
        $this->get('/halaman-yang-tidak-ada')->assertStatus(404)->assertSee('Raka');

        // Student cannot access pending_review module diagnostic directly
        $this->get('/modul/mikrohidro-pltmh-desa/cek')->assertRedirect('/modul');

        // Completing simulation mission without post-test should not grant nyakola_tuntas
        $this->post('/auth/demo/siswa_baru');
        $siswaBaru = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
        $native = Module::where('slug', 'battery-energy-storage')->firstOrFail();
        UserModuleProgress::updateOrCreate(['user_id' => $siswaBaru->id, 'module_id' => $native->id], ['pre_score' => 50]);
        $this->postJson("/modul/{$native->slug}/misi", ['simulation_state' => ['chargerType' => 'mppt', 'soc' => 80, 'blackout' => false]])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'status' => 'ok'])
            ->assertJsonStructure(['redirect']);
        $prog = UserModuleProgress::where('user_id', $siswaBaru->id)->where('module_id', $native->id)->firstOrFail();
        $this->assertTrue((bool) $prog->mission_completed);
        $this->assertNotEquals('nyakola_tuntas', $prog->mastery_level);

        // Interactive diagram module renders its own schematic & inputs in Mentor Preview Mode
        $this->post('/auth/demo/mentor');
        $this->get('/modul/mikrohidro-pltmh-desa/simulasi')
            ->assertStatus(200)
            ->assertSee('Pratinjau mentor')
            ->assertSee('Debit Aliran Sungai');

        // Official modules belong to "Tim NYAKOLA": a mentor cannot edit them...
        $qNative = DiagnosticQuestion::where('module_id', $native->id)->firstOrFail();
        $this->patch("/mentor/soal/{$qNative->id}", ['question_text' => 'Diubah tanpa hak'])->assertForbidden();

        // ...not even when the module carries their name: official modules are managed by the team.
        $native->update(['author_id' => User::where('email', 'mentor.ebt@nyakola.id')->value('id')]);
        $qNative = DiagnosticQuestion::where('module_id', $native->id)->firstOrFail();
        $this->patch("/mentor/soal/{$qNative->id}", ['question_text' => 'Diubah langsung'])->assertForbidden();
        $this->get("/mentor/modul/{$native->id}/kelola")->assertRedirect(route('mentor.studio.show', $native));

        // An admin can.
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $this->patch("/mentor/soal/{$qNative->id}", [
            'question_text' => $qNative->question_text,
            'option_a' => 'Opsi A diperbarui',
            'option_b' => 'Opsi B diperbarui',
            'option_c' => 'Opsi C diperbarui',
            'option_d' => 'Opsi D diperbarui',
            'correct_option' => 'B',
            'misconception_tag' => 'TEMP_PARADOX',
            'misconception_title' => 'Paradoks Panas',
            'scientific_explanation' => 'Penjelasan ilmiah teruji.',
        ])->assertRedirect();
        $this->assertEquals('Penjelasan ilmiah teruji.', $qNative->fresh()->scientific_explanation);

        // Mentor IDOR protection: a second mentor cannot manage or verify Ir. Hendra's module
        $otherMentor = User::create([
            'name' => 'Mentor Lain',
            'email' => 'mentor.lain@nyakola.id',
            'password' => Hash::make('secret123'),
            'role' => 'mentor',
            'institution' => 'SMK Lain',
        ]);
        $this->actingAs($otherMentor);
        $this->get("/mentor/modul/{$native->id}/kelola")->assertStatus(403);
        $this->get('/modul/mikrohidro-pltmh-desa/simulasi')->assertRedirect('/modul');

    }

    public function test_hardened_rbac_inbox_isolation_mission_validation_and_mentor_approval(): void
    {
        // 1. Guest blocked on auth-only mutation endpoints
        $native = Module::where('slug', 'battery-energy-storage')->firstOrFail();
        $this->postJson("/modul/{$native->slug}/bara-ai", ['message' => 'Halo'])->assertStatus(401);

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
        $this->get("/modul/{$native->slug}/cek")
            ->assertStatus(200)
            ->assertDontSee('"correct_option"')
            ->assertDontSee('"scientific_explanation"');

        // 4. Simulation mission rejects unmet telemetry (422) and accepts valid telemetry (200)
        $this->postJson("/modul/{$native->slug}/misi", [
            'simulation_state' => ['chargerType' => 'pwm', 'soc' => 40],
        ])->assertStatus(422);

        // 5. Mentor preview does NOT write UserModuleProgress or UserQuestionAttempt
        $this->post('/auth/demo/mentor');
        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
        $attemptsBefore = UserQuestionAttempt::where('user_id', $mentor->id)->count();
        $this->get("/modul/{$native->slug}/bab/1")->assertStatus(200);
        $this->postJson("/modul/{$native->slug}/misi", ['simulation_state' => ['chargerType' => 'mppt', 'soc' => 80, 'blackout' => false]])
            ->assertStatus(200)
            ->assertJson(['status' => 'preview']);
        $this->assertEquals($attemptsBefore, UserQuestionAttempt::where('user_id', $mentor->id)->count());
        $this->assertDatabaseMissing('user_module_progress', [
            'user_id' => $mentor->id,
            'module_id' => $native->id,
        ]);

        // 6. Pengajuan mentor lama (akun siswa berstatus pending) masih bisa disetujui admin
        $this->post('/logout');
        $calon = User::factory()->create(['name' => 'Calon Mentor Lama', 'role' => 'student', 'mentor_request_status' => 'pending']);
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
