<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\DiagnosticQuestion;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\LearningJourney;
use App\Support\DiagnosticGate;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dasbor tanpa tips statis, ringkasan modul tamu/masuk, dan penguncian cek awal. */
class ModuleFlowTest extends TestCase
{
    use RefreshDatabase;

    private const BESS = 'battery-energy-storage';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
        $this->seed(DatabaseSeeder::class);
    }

    private function student(): User
    {
        $user = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        UserModuleProgress::where('user_id', $user->id)->delete();
        AssessmentAttempt::where('user_id', $user->id)->delete();

        return $user;
    }

    private function module(string $slug = self::BESS): Module
    {
        return Module::with('chapters')->where('slug', $slug)->firstOrFail();
    }

    private function answers(Module $module, string $phase = 'pre'): array
    {
        $ids = DiagnosticQuestion::where('module_id', $module->id)->pluck('id');

        return ['phase' => $phase, 'answers' => $ids->mapWithKeys(fn ($id) => [$id => 'A'])->all(), 'confidences' => $ids->mapWithKeys(fn ($id) => [$id => 'low'])->all()];
    }

    public function test_dashboard_never_shows_static_tips_and_only_shows_a_due_recall(): void
    {
        $user = $this->student();
        $user->update(['learner_profile_json' => ['obstacles' => ['bingung_mulai', 'terlalu_cepat', 'bosan', 'sendirian', 'lupa', 'takut_salah']]]);

        $page = $this->actingAs($user)->get('/dashboard')->assertOk();
        foreach (['Tidak perlu memilih', 'Mode pelan aktif', 'Mulai dari mencoba', 'Belajar bareng', 'Salah itu bagian dari belajar', 'Diuji ulang supaya melekat'] as $tip) {
            $page->assertDontSee($tip);
        }

        // Uji ingatan yang jatuh tempo tampil untuk semua akun, apa pun jawaban perkenalannya.
        $user->update(['learner_profile_json' => []]);
        $module = $this->module('hukum-newton');
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'module_passed' => true, 'mastered_at' => now()->subDays(4)]);
        $this->get('/dashboard')->assertSeeInOrder(['Diuji ulang supaya melekat', route('assess.start', [$module->slug, 'mastery'])]);
    }

    public function test_guest_overview_is_a_clean_preview_with_a_locked_practice_card(): void
    {
        foreach (['besaran-dan-pengukuran', self::BESS] as $slug) {
            $this->get(route('learn.overview', $slug))->assertOk()
                ->assertSeeInOrder(['Alur modul', 'Coba sekarang, tanpa daftar', 'Latihan Asah', 'soal</strong> di bank soal modul ini', 'Masuk gratis untuk latihan'], false)
                ->assertSee('Ilustrasi modul')
                ->assertDontSee('Tangga penguasaan')
                ->assertDontSee('Kamu di sini')
                ->assertDontSee('Langkahmu sekarang')
                ->assertDontSee('Tanya di Balai Karsa');
        }
    }

    public function test_student_overview_goes_straight_to_the_current_step(): void
    {
        $user = $this->student();
        foreach (['besaran-dan-pengukuran', self::BESS] as $slug) {
            $module = $this->module($slug);
            $this->actingAs($user)->get(route('learn.overview', $slug))->assertOk()
                ->assertSeeInOrder(['Alur modul', 'Kamu di sini', 'Langkahmu sekarang', 'Mulai cek awal', 'Latihan Asah', 'Tanya di Balai Karsa'])
                ->assertDontSee('Tangga penguasaan')
                ->assertDontSee('Masuk gratis untuk latihan')
                ->assertSeeInOrder(['Ilustrasi modul '.$module->title, $module->mystery_hook, 'Langkahmu sekarang']);
        }

        $module = $this->module();
        $this->postJson(route('learn.diagnostic.submit', $module->slug), $this->answers($module))->assertOk();
        $first = $module->chapters->first();
        $this->get(route('learn.overview', $module->slug))
            ->assertSee('Ulangi')
            ->assertSeeInOrder(['Langkahmu sekarang', $first->title, '0 dari 5 bab dibaca', 'Baca bab ini']);
    }

    public function test_package_overview_describes_each_topic_with_its_own_content(): void
    {
        $module = $this->module('besaran-dan-pengukuran');
        $page = $this->get(route('learn.overview', $module->slug))->assertDontSee('tebak dulu, uji A dan B');
        foreach ($module->topics_json as $topic) {
            $page->assertSee($topic['summary']);
        }
    }

    public function test_native_module_is_locked_until_cek_awal_then_opens_freely_for_students(): void
    {
        $module = $this->module();
        $diagnostic = route('learn.diagnostic', $module->slug);
        $last = route('learn.chapter', [$module->slug, $module->chapters->last()->order_index]);
        $studio = route('learn.simulation', $module->slug);
        $evaluation = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
        $user = $this->student();
        $this->actingAs($user);

        foreach ([$last, $studio, $evaluation] as $url) {
            $this->get($url)->assertRedirect($diagnostic);
        }
        $this->postJson(route('learn.diagnostic.submit', $module->slug), $this->answers($module, 'post'))->assertForbidden();
        $this->postJson(route('learn.mission', $module->slug), ['simulation_state' => ['powerOutput' => 280]])->assertForbidden();
        $this->assertSame(0, UserModuleProgress::where('user_id', $user->id)->count());
        $this->get(route('learn.overview', $module->slug))->assertDontSee($last);

        $this->postJson(route('learn.diagnostic.submit', $module->slug), $this->answers($module))->assertOk();
        foreach ([$last, $studio, $evaluation, $diagnostic] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_native_module_lock_also_applies_to_guests_but_not_to_staff(): void
    {
        $module = $this->module();
        $chapter = route('learn.chapter', [$module->slug, 3]);

        $this->get($chapter)->assertRedirect(route('learn.diagnostic', $module->slug));
        $this->postJson(route('learn.diagnostic.submit', $module->slug), $this->answers($module))
            ->assertOk()->assertCookie(DiagnosticGate::COOKIE, (string) $module->id);
        $this->withCookie(DiagnosticGate::COOKIE, (string) $module->id)->get($chapter)->assertOk();
        // Cek awal modul lain tetap harus dikerjakan.
        $this->withCookie(DiagnosticGate::COOKIE, (string) $module->id)->get(route('learn.chapter', ['solar-cell-photovoltaic', 1]))->assertRedirect();

        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail())->withCookie(DiagnosticGate::COOKIE, '')->get($chapter)->assertOk();
    }

    public function test_package_state_that_skips_cek_awal_earns_nothing_on_the_server(): void
    {
        $user = $this->student();
        $module = $this->module('vektor');
        $topic = ['learnDone' => true, 'trialA' => 'x', 'trialB' => 'x', 'cmpChecked' => true, 'missionPassed' => true, 'refChecked' => true];
        $state = ['mainStage' => 4, 'diag' => ['answers' => [], 'done' => false], 'post' => ['answers' => [], 'done' => true], 'topics' => [$topic, $topic, $topic]];
        $before = $user->fresh()->tetes_total;

        $this->actingAs($user)->postJson(route('learn.player.save', $module->slug), ['state' => $state])->assertOk();
        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->firstOrFail();
        $this->assertSame([0, null], [(int) $progress->missions_passed, $progress->post_score]);
        $this->assertSame($before, $user->fresh()->tetes_total);

        $state['diag']['done'] = true;
        $this->postJson(route('learn.player.save', $module->slug), ['state' => $state])->assertOk();
        $this->assertSame(3, (int) $progress->fresh()->missions_passed);

        // Mengulang cek awal tidak mengembalikan siswa ke belakang gerbang.
        $state['diag']['done'] = false;
        $state['opened'] = ['diag' => true];
        $progress->update(['package_state_json' => json_encode($state)]);
        $this->assertStringNotContainsString('Cek awal', app(LearningJourney::class)->moduleStep($module, $progress->fresh())['title']);
    }

    public function test_every_package_gets_the_flow_script_and_the_player_owns_accessibility(): void
    {
        foreach (Module::where('delivery', 'package')->where('status', 'published')->pluck('slug') as $slug) {
            $html = $this->get(route('learn.player.package', $slug))->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'Alur NYAKOLA untuk paket modul'), $slug);
            $this->assertStringContainsString('footer.a11y-bar{display:none!important}', $html);
            $this->assertStringContainsString('"staff":false', $html);
        }
        // Widget aksesibilitas Ruang Belajar persis sama dengan Beranda.
        $dock = view('components.a11y-dock')->render();
        $this->get(route('home'))->assertSee($dock, false);
        $this->get(route('learn.player', 'vektor'))->assertSee($dock, false)->assertDontSee('id="a11y-btn"', false);

        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        $this->assertStringContainsString('"staff":true', $this->actingAs($admin)->get(route('learn.player.package', 'vektor'))->getContent());
    }

    public function test_learning_guide_opens_once_per_account(): void
    {
        $user = $this->student();
        $this->assertTrue($this->actingAs($user)->get(route('learn.player', 'vektor'))->viewData('autoGuide'));
        $this->get(route('learn.diagnostic', self::BESS))->assertSee('Cara belajar di modul ini');

        $this->postJson(route('learn.guide-seen'))->assertOk();
        $this->assertFalse($user->fresh()->needsModuleGuide());
        $this->actingAs($user->fresh())->get(route('learn.player', 'hukum-newton'))->assertViewHas('autoGuide', false);
    }
}
