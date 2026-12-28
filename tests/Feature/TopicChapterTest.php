<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\TopicFlow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Modul topik (asal paket) dibaca di halaman bab NYAKOLA, dengan latihan topik yang dinilai server. */
class TopicChapterTest extends TestCase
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

    /** Cek awal selesai lewat state, supaya bab terbuka. */
    private function afterCekAwal(User $user, Module $module, array $topic0 = []): void
    {
        $diag = QuestionItem::where('module_id', $module->id)->where('source', 'package')->where('origin_phase', 'diagnostik')->get();
        app(TopicFlow::class)->apply($module, $user, function (array $s) use ($diag, $topic0) {
            $s['diag'] = [
                'answers' => $diag->mapWithKeys(fn ($q) => [$q->external_id => $q->answer_json['key']])->all(),
                'conf' => $diag->mapWithKeys(fn ($q) => [$q->external_id => 'medium'])->all(),
                'done' => true,
            ];
            $s['topics'][0] = $topic0 + $s['topics'][0];

            return $s;
        });
    }

    public function test_topic_chapter_renders_package_content(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->afterCekAwal($user, $module);
        $content = $module->chapters->first()->content();

        $this->actingAs($user)->get(route('learn.chapter', [$module->slug, 1]))
            ->assertOk()
            ->assertSee('Topik I')
            ->assertSee(strip_tags($content['formula']))
            ->assertSee('Istilah penting')
            ->assertSee('<svg viewBox', false)
            ->assertSee('Analogi dari sekitar kita')
            ->assertSee('Hati-hati salah paham')
            ->assertSee('Lanjut ke studio topik ini');
    }

    public function test_topic_chapter_waits_for_cek_awal(): void
    {
        $module = $this->module();

        $this->actingAs($this->student())->get(route('learn.chapter', [$module->slug, 1]))
            ->assertRedirect(route('learn.diagnostic', $module->slug));
    }

    public function test_reading_a_topic_marks_it_once_and_opens_its_studio(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->afterCekAwal($user, $module);

        foreach ([1, 2] as $_) {
            $this->actingAs($user)->post(route('learn.topic.read', [$module->slug, 1]))
                ->assertRedirect(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]));
        }

        $this->assertTrue(app(TopicFlow::class)->topicState($module, $user, 0)['learnDone']);
        $this->assertSame(1, TetesEvent::where('user_id', $user->id)->where('key', "paket:{$module->id}:t0:learnDone")->count());
    }

    public function test_topic_quiz_opens_after_the_mission_and_is_graded_on_the_server(): void
    {
        $module = $this->module();
        $user = $this->student();
        [$item, $second] = app(TopicFlow::class)->quizItems($module, 0)->all();
        $this->afterCekAwal($user, $module, ['learnDone' => true]);

        $this->actingAs($user)->postJson(route('learn.topic.quiz', [$module->slug, 1, $item->id]), ['answer' => $item->answer_json['key'], 'confidence' => 'high'])
            ->assertStatus(409);

        $this->afterCekAwal($user, $module, ['learnDone' => true, 'trialA' => ['read' => 'ok'], 'trialB' => ['read' => 'ok'], 'cmpChecked' => true, 'missionPassed' => true, 'refChecked' => true]);
        $this->actingAs($user)->postJson(route('learn.topic.quiz', [$module->slug, 1, $item->id]), ['answer' => $item->answer_json['key'], 'confidence' => 'high'])
            ->assertOk()
            ->assertJson(['correct' => true, 'quadrant' => 'mastery', 'explanation' => $item->explanation]);

        $wrong = fn ($q) => collect(['A', 'B', 'C', 'D'])->first(fn ($k) => $k !== $q->answer_json['key']);
        $this->actingAs($user)->postJson(route('learn.topic.quiz', [$module->slug, 1, $second->id]), ['answer' => $wrong($second), 'confidence' => 'high'])
            ->assertOk()
            ->assertJson(['correct' => false, 'quadrant' => 'critical_misconception', 'key' => $second->answer_json['key']]);

        // Soal yang sudah diperiksa terkunci: kiriman kedua tidak mengubah hasilnya.
        $this->postJson(route('learn.topic.quiz', [$module->slug, 1, $item->id]), ['answer' => $wrong($item), 'confidence' => 'low'])
            ->assertOk()->assertJson(['correct' => true, 'quadrant' => 'mastery']);

        $this->assertTrue(app(TopicFlow::class)->topicState($module, $user, 0)['quizChecked'][$item->external_id]);
    }

    public function test_topic_pages_never_ship_answer_keys(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->afterCekAwal($user, $module, ['learnDone' => true, 'trialA' => ['read' => 'ok'], 'trialB' => ['read' => 'ok'], 'cmpChecked' => true, 'missionPassed' => true, 'refChecked' => true]);

        $page = $this->actingAs($user)->get(route('learn.chapter', [$module->slug, 1]))->assertOk()->assertSee('Latihan topik ini');
        foreach (app(TopicFlow::class)->quizItems($module, 0) as $item) {
            $page->assertSee($item->stem);
            $page->assertDontSee($item->explanation);
        }
        $page->assertDontSee('"answer_json"', false)->assertDontSee('"ans":', false)->assertDontSee('cmpAns');
    }

    public function test_staff_preview_shows_the_topic_without_progress(): void
    {
        $module = $this->module();
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('learn.chapter', [$module->slug, 2]))
            ->assertOk()
            ->assertSee('Topik II')
            ->assertSee('Latihan topik ini');
        $this->actingAs($admin)->post(route('learn.topic.read', [$module->slug, 2]))->assertRedirect();

        $this->assertSame(0, UserModuleProgress::where('user_id', $admin->id)->count());
    }
}
