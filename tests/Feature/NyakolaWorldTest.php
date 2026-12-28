<?php

namespace Tests\Feature;

use App\Models\EmailLog;
use App\Models\Module;
use App\Models\StudySession;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\BankImporter;
use App\Services\Gamification;
use App\Services\LearningJourney;
use App\Support\PackageScene;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Dunia NYAKOLA: tetes dan runtut, profil, Papan Pekan, pendamping, Ruang Bersama,
 * bank soal, pemutar paket, dan alur modul native.
 */
class NyakolaWorldTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function student(): User
    {
        return User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
    }

    private function freshStudent(): User
    {
        return User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
    }

    // ---------- Tetes dan runtut ----------

    public function test_tetes_are_awarded_once_per_key(): void
    {
        $user = $this->freshStudent();
        $g = app(Gamification::class);
        $before = (int) $user->fresh()->tetes_total;

        $this->assertSame(5, $g->award($user, 'tes:satu', 5, 'tes', 'Tes'));
        $this->assertSame(0, $g->award($user, 'tes:satu', 5, 'tes', 'Tes'));
        $this->assertSame($before + 5, (int) $user->fresh()->tetes_total);
    }

    public function test_staff_never_receive_tetes(): void
    {
        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
        $this->assertSame(0, app(Gamification::class)->award($mentor, 'tes:staf', 5, 'tes', 'Tes'));
    }

    public function test_runtut_grows_daily_is_protected_by_a_hari_jeda_and_breaks_after_long_gaps(): void
    {
        $user = $this->freshStudent();
        $user->forceFill(['streak_current' => 0, 'streak_longest' => 0, 'streak_last_day' => null, 'streak_freezes' => 1])->save();
        $g = app(Gamification::class);

        $this->travelTo(now()->setDate(2027, 3, 1)->setTime(10, 0));
        $g->award($user, 'r:1', 1, 'tes', 'Tes');
        $this->travelTo(now()->addDay());
        $g->award($user, 'r:2', 1, 'tes', 'Tes');
        $this->assertSame(2, (int) $user->fresh()->streak_current);

        // Satu hari kosong ditutup satu hari jeda.
        $this->travelTo(now()->addDays(2));
        $g->award($user, 'r:3', 1, 'tes', 'Tes');
        $user->refresh();
        $this->assertSame(3, (int) $user->streak_current);
        $this->assertSame(0, (int) $user->streak_freezes);
        $this->assertTrue(TetesEvent::where('user_id', $user->id)->where('key', 'like', 'jeda:%')->exists());

        // Tanpa hari jeda, tiga hari kosong memutus runtut.
        $this->travelTo(now()->addDays(4));
        $this->assertTrue($g->streak($user->fresh())['broken']);
        $g->award($user, 'r:4', 1, 'tes', 'Tes');
        $this->assertSame(1, (int) $user->fresh()->streak_current);
        $this->assertSame(3, (int) $user->fresh()->streak_longest);
    }

    // ---------- Profil, papan, pendamping ----------

    public function test_profile_board_and_public_profile_render_for_a_student(): void
    {
        $user = $this->student();
        $this->actingAs($user)->get(route('profile.show'))->assertOk()->assertSee($user->firstName());
        $this->actingAs($user)->get(route('board'))->assertOk()->assertSee('Papan Pekan');
        // Profil sendiri lewat tautan publik diarahkan ke halaman profil biasa; orang lain melihat versi publik.
        $this->actingAs($user)->get(route('profile.public', $user))->assertRedirect(route('profile.show'));
        $user->forceFill(['leaderboard_visible' => true])->save();
        $this->actingAs($this->freshStudent())->get(route('profile.public', $user))->assertOk()->assertSee($user->firstName());
    }

    public function test_guardian_link_shows_progress_without_login_and_dies_when_revoked(): void
    {
        $user = $this->student();
        $this->actingAs($user)->post(route('profile.guardian.create'))->assertRedirect();
        $token = $user->fresh()->guardian_token;
        $this->assertNotEmpty($token);

        auth()->logout();
        $page = $this->get(route('guardian.show', $token))->assertOk();
        $page->assertSee($user->firstName());
        $page->assertDontSee($user->email);

        $this->actingAs($user)->delete(route('profile.guardian.revoke'))->assertRedirect();
        auth()->logout();
        $this->get(route('guardian.show', $token))->assertNotFound();
    }

    // ---------- Ruang Bersama ----------

    public function test_student_can_host_a_session_and_others_can_join_and_report_it(): void
    {
        $host = $this->student();
        $start = now()->addDay()->setTime(19, 30);
        $this->actingAs($host)->post(route('sessions.store'), [
            'title' => 'Bahas soal Hukum Newton bareng',
            'module_id' => Module::where('slug', 'hukum-newton')->value('id'),
            'agenda' => 'Kita kerjakan bareng soal aksi-reaksi yang sering bikin bingung, siapkan catatan bab 3.',
            'date' => $start->format('Y-m-d'),
            'time' => $start->format('H:i'),
            'duration_minutes' => 60,
            'capacity' => 6,
        ])->assertRedirect();
        $session = StudySession::where('host_id', $host->id)->latest('id')->firstOrFail();

        $guest = User::where('role', 'student')->where('id', '!=', $host->id)->whereNotNull('onboarded_at')->firstOrFail();
        $this->actingAs($guest)->post(route('sessions.toggle', $session))->assertRedirect();
        $this->assertTrue($session->fresh()->participants()->where('users.id', $guest->id)->exists());

        $this->actingAs($guest)->post(route('sessions.report', $session), ['reason' => 'Tuan rumah membagikan tautan yang tidak pantas.'])->assertRedirect();
        $this->assertTrue(EmailLog::where('subject', 'like', 'Laporan sesi Ruang Bersama:%')->exists());
    }

    // ---------- Akun ----------

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = $this->student();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123',
        ])->assertRedirect();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'sandi-baru-123'])->assertRedirect();
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_quick_demo_login_is_closed_when_disabled(): void
    {
        config(['nyakola.demo_login_enabled' => false]);
        $this->post(route('auth.demo', 'siswa'))->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee('Masuk cepat');
    }

    // ---------- Bank soal ----------

    public function test_every_bank_file_is_valid(): void
    {
        $bank = app(BankImporter::class);
        foreach (File::glob($bank->directory().'/*.json') as $file) {
            $r = $bank->validateFile($file);
            $this->assertSame([], $r['errors'], basename($file));
            $this->assertGreaterThanOrEqual(30, $r['stats']['hots_pct'], basename($file).' butuh minimal 30% HOTS');
            $this->assertGreaterThanOrEqual(5, $r['stats']['essay'], basename($file).' butuh minimal 5 uraian');
        }
    }

    public function test_bank_validator_rejects_a_wrong_option_without_reason(): void
    {
        $path = storage_path('framework/testing-bank.json');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(['items' => [
            ['t' => 0, 'y' => 'mcq', 'l' => 'C2', 'q' => 'Soal?', 'o' => [['A', ''], ['B', ''], ['C', 'alasan']], 'a' => 'A', 'e' => 'Pembahasan.'],
        ]]));

        $r = app(BankImporter::class)->validateFile($path);
        File::delete($path);

        $this->assertNotEmpty($r['errors']);
        $this->assertStringContainsString('opsi salah B', $r['errors'][0]);
    }

    public function test_curriculum_seeder_never_overwrites_a_slot_a_mentor_has_claimed(): void
    {
        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
        $outside = Module::create([
            'code' => 'S12-09', 'slug' => 's12-09-mentor', 'author_id' => $mentor->id, 'status' => 'draft',
            'grade' => 12, 'strand' => 'science', 'category' => 'Sains',
            'title' => 'Judul versi mentor', 'subtitle' => 'Subjudul mentor', 'summary' => '',
        ]);

        $this->seed(CurriculumSeeder::class);

        $outside->refresh();
        $this->assertSame('draft', $outside->status);
        $this->assertSame('Judul versi mentor', $outside->title);
        $this->assertSame('Subjudul mentor', $outside->subtitle);

        // Bila mentor memegang slot resmi, seeder menolak menimpa dan melempar galat.
        $slot = Module::where('code', 'S11-05')->firstOrFail();
        $slot->update(['author_id' => $mentor->id, 'status' => 'draft', 'title' => 'Karya mentor resmi']);
        try {
            $this->seed(CurriculumSeeder::class);
            $this->fail('Seeder seharusnya menolak menimpa karya mentor.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('S11-05', $e->getMessage());
        }
        $this->assertSame('Karya mentor resmi', $slot->fresh()->title);
    }

    // ---------- Pemutar paket dan modul native ----------

    public function test_package_scene_carries_the_nyakola_studio_look(): void
    {
        $student = $this->student();
        $module = Module::where('slug', 'hukum-newton')->firstOrFail();
        $html = $this->actingAs($student)->get(PackageScene::url($module, $student, 1))->assertOk()->getContent();

        $this->assertStringContainsString('body > header{display:none', $html); // tema
        $this->assertStringContainsString('NYAKOLA_STUDIO', $html);             // bahan toon, kontur, panggung, label
        $this->assertStringContainsString('.nk-card > .scene', $html);          // hanya kartu studio yang tampil
    }

    public function test_native_module_steps_follow_cek_awal_then_chapters_then_studio(): void
    {
        $user = $this->freshStudent();
        $module = Module::with('chapters')->where('slug', 'battery-energy-storage')->firstOrFail();
        $journey = app(LearningJourney::class);
        UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->delete();

        $this->assertSame(route('learn.diagnostic', $module->slug), $journey->moduleStep($module, null)['url']);

        $progress = UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 50, 'last_chapter_order' => 2]);
        $this->assertSame(route('learn.chapter', [$module->slug, 3]), $journey->moduleStep($module, $progress)['url']);

        $progress->update(['last_chapter_order' => $module->chapters->max('order_index')]);
        $this->assertSame(route('learn.simulation', $module->slug), $journey->moduleStep($module, $progress->fresh())['url']);
    }

    public function test_native_chapter_shows_deeper_material(): void
    {
        $this->actingAs($this->student())
            ->get(route('learn.chapter', ['battery-energy-storage', 1]))
            ->assertOk()
            ->assertSee('Baca lebih dalam')
            ->assertSee('Contoh soal lain');
    }
}
