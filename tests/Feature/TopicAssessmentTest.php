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

/** Cek awal dan Evaluasi modul topik memakai halaman NYAKOLA yang sama dengan modul bab, dinilai server. */
class TopicAssessmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function module(): Module
    {
        return Module::where('code', 'E10-02')->firstOrFail();
    }

    private function student(): User
    {
        $user = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
        UserModuleProgress::where('user_id', $user->id)->delete();

        return $user;
    }

    private function items(Module $module, string $phase)
    {
        return QuestionItem::where('module_id', $module->id)->where('source', 'package')->where('origin_phase', $phase)->orderBy('id')->get();
    }

    /** Jawaban kunci untuk semua soal satu fase, dengan keyakinan yang sama. */
    private function payload(Module $module, string $origin, string $phase, string $confidence): array
    {
        $items = $this->items($module, $origin);

        return [
            'phase' => $phase,
            'answers' => $items->mapWithKeys(fn ($q) => [$q->id => $q->answer_json['key']])->all(),
            'confidences' => $items->mapWithKeys(fn ($q) => [$q->id => $confidence])->all(),
        ];
    }

    public function test_topic_cek_awal_scores_on_server(): void
    {
        $module = $this->module();
        $user = $this->student();
        $diag = $this->items($module, 'diagnostik');

        $page = $this->actingAs($user)->get(route('learn.diagnostic', $module->slug))->assertOk()->assertSee('Cek awal ini tidak dinilai');
        foreach ($diag as $q) {
            $page->assertSee($q->stem);
            $page->assertDontSee($q->explanation);
        }
        $page->assertDontSee('answer_json');

        $this->actingAs($user)->postJson(route('learn.diagnostic.submit', $module->slug), $this->payload($module, 'diagnostik', 'pre', 'medium'))
            ->assertOk()
            ->assertJson(['status' => 'ok', 'phase' => 'pre', 'score' => 100, 'correct_count' => $diag->count(), 'total_questions' => $diag->count()])
            ->assertJsonPath('feedback.0.quadrant_label', 'Tepat, tapi masih ragu');

        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->firstOrFail();
        $this->assertSame(100, (int) $progress->pre_score);
        $this->assertTrue(app(TopicFlow::class)->state($module, $user)['diag']['done']);
        $this->assertSame(1, TetesEvent::where('user_id', $user->id)->where('key', "paket:{$module->id}:cek")->count());

        // Setelah Cek awal, topik pertama terbuka.
        $this->actingAs($user)->get(route('learn.chapter', [$module->slug, 1]))->assertOk();
    }

    public function test_answer_keys_from_another_module_are_ignored(): void
    {
        $module = $this->module();
        $other = QuestionItem::where('module_id', '!=', $module->id)->where('source', 'package')->where('origin_phase', 'diagnostik')->firstOrFail();

        $this->actingAs($this->student())->postJson(route('learn.diagnostic.submit', $module->slug), [
            'phase' => 'pre',
            'answers' => [$other->id => $other->answer_json['key']],
            'confidences' => [$other->id => 'high'],
        ])->assertStatus(422);
    }

    public function test_evaluasi_locked_until_every_topic_is_done(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->actingAs($user)->postJson(route('learn.diagnostic.submit', $module->slug), $this->payload($module, 'diagnostik', 'pre', 'medium'))->assertOk();

        $this->actingAs($user)->get(route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']))
            ->assertOk()
            ->assertSee('Evaluasi terbuka setelah misi mandiri di semua topik berhasil')
            ->assertDontSee($this->items($module, 'evaluasi')->first()->stem);
        $this->actingAs($user)->postJson(route('learn.diagnostic.submit', $module->slug), $this->payload($module, 'evaluasi', 'post', 'high'))
            ->assertStatus(403);

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']))
            ->assertOk()
            ->assertSee($this->items($module, 'evaluasi')->first()->stem);
    }

    public function test_evaluasi_passing_sets_paham(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->actingAs($user)->postJson(route('learn.diagnostic.submit', $module->slug), $this->payload($module, 'diagnostik', 'pre', 'low'))->assertOk();
        app(TopicFlow::class)->apply($module, $user, function (array $s) use ($module) {
            foreach (array_keys($s['topics']) as $k) {
                $s['topics'][$k]['quizChecked'] = app(TopicFlow::class)->quizItems($module, $k)->mapWithKeys(fn ($q) => [$q->external_id => true])->all();
                $s['topics'][$k] = ['learnDone' => true, 'trialA' => ['read' => 'ok'], 'trialB' => ['read' => 'ok'], 'cmpChecked' => true, 'missionPassed' => true, 'refChecked' => true] + $s['topics'][$k];
            }

            return $s;
        });

        $this->actingAs($user)->postJson(route('learn.diagnostic.submit', $module->slug), $this->payload($module, 'evaluasi', 'post', 'high'))
            ->assertOk()
            ->assertJson(['status' => 'ok', 'phase' => 'post', 'score' => 100, 'previous_pre_score' => 100])
            ->assertJsonPath('next.primary.label', 'Ujian Ketuntasan →');

        $progress = UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->firstOrFail();
        $this->assertTrue((bool) $progress->module_passed);
        $this->assertSame(100, (int) $progress->post_score);
        $this->assertSame(1, TetesEvent::where('user_id', $user->id)->where('key', "paket:{$module->id}:paham")->count());
    }

    public function test_guest_cek_awal_is_scored_but_not_saved(): void
    {
        $module = $this->module();
        $rows = UserModuleProgress::where('module_id', $module->id)->count();

        $this->postJson(route('learn.diagnostic.submit', $module->slug), $this->payload($module, 'diagnostik', 'pre', 'high'))
            ->assertOk()
            ->assertJson(['status' => 'ok', 'score' => 100, 'preview_mode' => false])
            ->assertJsonPath('feedback.0.quadrant_label', 'Tepat dan yakin')
            ->assertCookie('nyakola_cek_awal');
        $this->assertSame($rows, UserModuleProgress::where('module_id', $module->id)->count());
    }
}
