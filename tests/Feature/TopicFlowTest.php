<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\LearningJourney;
use App\Services\TopicFlow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Langkah studio modul topik ditulis server dengan urutan yang dijaga, dan "langkah berikutnya" mengikuti urutan itu. */
class TopicFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function module(): Module
    {
        return Module::with('chapters')->where('code', 'E10-02')->firstOrFail();
    }

    private function student(): User
    {
        $user = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
        UserModuleProgress::where('user_id', $user->id)->delete();

        return $user;
    }

    /** Ubah state langsung, seperti progres lama yang disimpan pemutar paket. */
    private function state(User $user, Module $module, callable $mutate): UserModuleProgress
    {
        return app(TopicFlow::class)->apply($module, $user, function (array $s) use ($module, $mutate) {
            $diag = QuestionItem::where('module_id', $module->id)->where('source', 'package')->where('origin_phase', 'diagnostik')->get();
            $s['diag'] = [
                'answers' => $diag->mapWithKeys(fn ($q) => [$q->external_id => $q->answer_json['key']])->all(),
                'conf' => $diag->mapWithKeys(fn ($q) => [$q->external_id => 'medium'])->all(),
                'done' => true,
            ];

            return $mutate($s);
        });
    }

    private function step(Module $module, ?UserModuleProgress $progress): array
    {
        return app(LearningJourney::class)->moduleStep($module, $progress?->fresh());
    }

    private function studioDone(): array
    {
        return ['learnDone' => true, 'trialA' => ['ok' => '1'], 'trialB' => ['ok' => '1'], 'cmpChecked' => true, 'missionPassed' => true, 'refChecked' => true];
    }

    public function test_existing_package_progress_continues_in_native_flow(): void
    {
        $module = $this->module();
        $user = $this->student();
        $progress = $this->state($user, $module, function (array $s) {
            $s['topics'][0] = ['learnDone' => true, 'trialA' => ['ok' => '1'], 'trialB' => ['ok' => '1'], 'cmpChecked' => true] + $s['topics'][0];

            return $s;
        });

        $step = $this->step($module, $progress);
        $this->assertSame(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]), $step['url']);
        $this->actingAs($user)->get(route('learn.overview', $module->slug))
            ->assertOk()
            ->assertSee($module->chapters->first()->title)
            ->assertSee(e($step['url']), false);
    }

    public function test_journey_walks_topic_steps_in_order(): void
    {
        $module = $this->module();
        $user = $this->student();
        $titles = $module->topicTitles();

        $this->assertSame(route('learn.diagnostic', $module->slug), $this->step($module, null)['url']);

        $p = $this->state($user, $module, fn ($s) => $s);
        $this->assertSame(route('learn.chapter', [$module->slug, 1]), $this->step($module, $p)['url']);

        $p = $this->state($user, $module, function ($s) {
            $s['topics'][0]['learnDone'] = true;

            return $s;
        });
        $this->assertSame(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]), $this->step($module, $p)['url']);

        $p = $this->state($user, $module, function ($s) {
            $s['topics'][0] = $this->studioDone() + $s['topics'][0];

            return $s;
        });
        $this->assertSame(route('learn.chapter', [$module->slug, 1]).'#latihan', $this->step($module, $p)['url']);

        $quiz = app(TopicFlow::class)->quizItems($module, 0);
        $p = $this->state($user, $module, function ($s) use ($quiz) {
            $s['topics'][0]['quizChecked'] = $quiz->mapWithKeys(fn ($q) => [$q->external_id => true])->all();

            return $s;
        });
        $next = $this->step($module, $p);
        $this->assertSame(route('learn.chapter', [$module->slug, 2]), $next['url']);
        $this->assertStringContainsString($titles[1], $next['title']);

        $p = $this->state($user, $module, function ($s) {
            foreach (array_keys($s['topics']) as $k) {
                $s['topics'][$k] = $this->studioDone() + $s['topics'][$k];
            }

            return $s;
        });
        // Latihan topik II dan III belum: tetap diarahkan ke latihan dulu, Evaluasi menunggu.
        $this->assertSame(route('learn.chapter', [$module->slug, 2]).'#latihan', $this->step($module, $p)['url']);
    }

    public function test_steps_out_of_order_are_refused(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->state($user, $module, fn ($s) => $s);
        $t = fn (string $name, array $extra = []) => route($name, ['slug' => $module->slug, 'topik' => 1] + $extra);

        $this->actingAs($user)->postJson($t('learn.topic.trial', ['which' => 'A']), ['summary' => ['gaya' => '60 N']])->assertStatus(409);
        $this->actingAs($user)->postJson($t('learn.topic.compare'), ['choice' => 0])->assertStatus(409);
        $this->actingAs($user)->postJson($t('learn.topic.mission'), ['value' => 1])->assertStatus(409);
        $this->actingAs($user)->postJson($t('learn.topic.reflect'), ['choice' => 0])->assertStatus(409);

        $this->actingAs($user)->post(route('learn.topic.read', [$module->slug, 1]));
        $this->actingAs($user)->postJson($t('learn.topic.predict'), ['choice' => 1])->assertOk();
        $this->actingAs($user)->postJson($t('learn.topic.trial', ['which' => 'B']), ['summary' => []])->assertStatus(409);
        $this->actingAs($user)->postJson($t('learn.topic.trial', ['which' => 'A']), ['summary' => ['gaya' => '60 N']])->assertOk()->assertJsonStructure(['result']);
        $this->actingAs($user)->postJson($t('learn.topic.trial', ['which' => 'B']), ['summary' => ['gaya' => '40 N']])->assertOk();

        $cmp = $module->chapters->first()->content()['studio']['cmp'];
        $wrong = $cmp['ans'] === 0 ? 1 : 0;
        $this->actingAs($user)->postJson($t('learn.topic.compare'), ['choice' => $wrong])
            ->assertOk()
            ->assertJson(['correct' => false, 'answer' => $cmp['ans'], 'explanation' => $cmp['exp']])
            ->assertJsonStructure(['prediction' => ['correct', 'answer']]);

        $this->actingAs($user)->postJson($t('learn.topic.reflect'), ['choice' => 0])->assertStatus(409);
        // Misi I: gaya 120/l_k ≤ 40 N dengan lengan ≤ 3,5 m. Lengan 1 m gagal, 3 m berhasil.
        $this->actingAs($user)->postJson($t('learn.topic.mission'), ['value' => 1, 'device_ok' => false])->assertOk()->assertJson(['passed' => false, 'tries' => 1]);
        $this->actingAs($user)->postJson($t('learn.topic.mission'), ['value' => 3, 'device_ok' => true])->assertOk()->assertJson(['passed' => true, 'tries' => 2]);
        $ref = $module->chapters->first()->content()['studio']['ref'];
        $this->actingAs($user)->postJson($t('learn.topic.reflect'), ['choice' => $ref['ans']])
            ->assertOk()
            ->assertJson(['correct' => true, 'explanation' => $ref['exp']]);

        $topic = app(TopicFlow::class)->topicState($module, $user, 0);
        $this->assertSame(['gaya' => '60 N'], $topic['trialA']);
        $this->assertTrue($topic['cmpChecked'] && $topic['missionPassed'] && $topic['refChecked']);
        $this->assertSame(1, $topic['pred']);
    }

    public function test_staff_preview_opens_every_topic_step_without_progress(): void
    {
        $module = $this->module();
        $admin = User::where('role', 'admin')->firstOrFail();
        $t = fn (string $name, array $extra = []) => route($name, ['slug' => $module->slug, 'topik' => 2] + $extra);

        $this->actingAs($admin)->postJson($t('learn.topic.predict'), ['choice' => 0])->assertOk();
        $this->actingAs($admin)->postJson($t('learn.topic.trial', ['which' => 'B']), ['summary' => []])->assertOk();
        $this->actingAs($admin)->postJson($t('learn.topic.compare'), ['choice' => 0])->assertOk()->assertJsonStructure(['correct', 'answer', 'explanation']);
        $this->actingAs($admin)->postJson($t('learn.topic.mission'), ['value' => 3, 'device_ok' => true])->assertOk()->assertJson(['passed' => true]);
        $this->actingAs($admin)->postJson($t('learn.topic.reflect'), ['choice' => 0])->assertOk();

        $this->assertSame(0, UserModuleProgress::where('user_id', $admin->id)->count());
        $this->assertSame(0, TetesEvent::where('user_id', $admin->id)->count());
    }

    public function test_tetes_awarded_once_per_step(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->state($user, $module, function ($s) {
            $s['topics'][0]['learnDone'] = true;

            return $s;
        });
        $url = route('learn.topic.trial', ['slug' => $module->slug, 'topik' => 1, 'which' => 'A']);

        $this->actingAs($user)->postJson($url, ['summary' => ['gaya' => '60 N']])->assertOk();
        $this->actingAs($user)->postJson($url, ['summary' => ['gaya' => '80 N']])->assertOk();

        $this->assertSame(1, TetesEvent::where('user_id', $user->id)->where('key', "paket:{$module->id}:t0:trialA")->count());
    }

    public function test_player_route_redirects_to_overview(): void
    {
        $module = $this->module();

        $this->get(route('learn.player', $module->slug))->assertRedirect(route('learn.overview', $module->slug));
        $this->actingAs($this->student())->get(route('learn.player', $module->slug))->assertRedirect(route('learn.overview', $module->slug));
    }

    public function test_client_state_cannot_be_saved_from_the_browser_anymore(): void
    {
        $module = $this->module();

        $this->actingAs($this->student())->postJson('/modul/'.$module->slug.'/progres', ['state' => ['topics' => [['missionPassed' => true]]]])
            ->assertNotFound();
    }
}
