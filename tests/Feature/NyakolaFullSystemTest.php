<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DiagnosticQuestion;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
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
        $this->get('/tentang')->assertStatus(200)->assertSee('Confidence-Based Marking');
        $this->get('/kotak-surat')->assertStatus(200);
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
        $this->postJson("/modul/{$solar->slug}/misi", ['simulation_state' => ['powerOutput' => 280]])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'status' => 'ok'])
            ->assertJsonStructure(['redirect']);
        $prog = UserModuleProgress::where('user_id', $siswaBaru->id)->where('module_id', $solar->id)->firstOrFail();
        $this->assertTrue((bool) $prog->mission_completed);
        $this->assertNotEquals('nyakola_tuntas', $prog->mastery_level);

        // Interactive diagram module renders its own schematic & inputs
        $this->post('/auth/demo/mentor');
        $this->get('/modul/mikrohidro-pltmh-desa/simulasi')
            ->assertStatus(200)
            ->assertSee('Diagram Lab Interaktif')
            ->assertSee('Debit Aliran Sungai');

        // Mentor can update a diagnostic question cleanly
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

        // Mentor IDOR protection: a second mentor cannot manage Ir. Hendra's module
        $otherMentor = User::create([
            'name' => 'Mentor Lain',
            'email' => 'mentor.lain@nyakola.id',
            'password' => Hash::make('secret123'),
            'role' => 'mentor',
            'institution' => 'SMK Lain',
        ]);
        $this->actingAs($otherMentor);
        $this->get("/mentor/modul/{$solar->id}/kelola")->assertStatus(403);
    }
}
