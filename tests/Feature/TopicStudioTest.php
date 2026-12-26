<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\TopicFlow;
use App\Support\PackageContent;
use App\Support\PackageScene;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Studio modul topik memakai kerangka Studio NYAKOLA yang sama dengan modul bab, dengan adegan paket di panggungnya. */
class TopicStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function module(string $code = 'E10-02'): Module
    {
        return Module::with('chapters')->where('code', $code)->firstOrFail();
    }

    private function student(): User
    {
        $user = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
        UserModuleProgress::where('user_id', $user->id)->delete();

        return $user;
    }

    /** Cek awal selesai lewat state; topik pertama diisi sesuai keperluan tes. */
    private function afterCekAwal(User $user, Module $module, array $topic0 = [], bool $allOpen = false): void
    {
        $diag = QuestionItem::where('module_id', $module->id)->where('source', 'package')->where('origin_phase', 'diagnostik')->get();
        app(TopicFlow::class)->apply($module, $user, function (array $s) use ($diag, $topic0, $allOpen) {
            $s['diag'] = [
                'answers' => $diag->mapWithKeys(fn ($q) => [$q->external_id => $q->answer_json['key']])->all(),
                'conf' => $diag->mapWithKeys(fn ($q) => [$q->external_id => 'medium'])->all(),
                'done' => true,
            ];
            $s['topics'][0] = $topic0 + $s['topics'][0];
            if ($allOpen) {
                // Topik yang pernah dibaca tetap terbuka, jadi studionya bisa diperiksa satu per satu.
                foreach (array_keys($s['topics']) as $k) {
                    $s['topics'][$k]['learnDone'] = true;
                }
            }

            return $s;
        });
    }

    public function test_topic_studio_renders_shell_with_scene_iframe(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->afterCekAwal($user, $module, ['learnDone' => true]);
        $studio = app(TopicFlow::class)->studio($module, 0);

        $page = $this->actingAs($user)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]));
        $page->assertOk()
            ->assertSee('id="nyakola-studio-root"', false)
            ->assertSee(PackageScene::url($module, $user, 1))
            ->assertSee('Aksesibilitas studio')
            ->assertSee('Topik I')
            ->assertSee($module->topicTitles()[0])
            ->assertSee('Langkah')
            ->assertSee('Tips &amp; alat', false)
            ->assertSee(str_replace('/', '\\/', route('learn.ai-chat', $module->slug)), false)
            ->assertSee(strip_tags($studio['tests']['A']['desc']))
            ->assertSee('Perbesar studio')
            ->assertSee('<title>Studio · Topik I · '.$module->code.' — NYAKOLA</title>', false);
        $cfg = $page->viewData('cfg');
        $this->assertSame(route('learn.topic.trial', [$module->slug, 1, 'A']), $cfg['urls']['trialA']);
        $this->assertSame(PackageScene::url($module, $user, 1), $cfg['sceneUrl']);
        $this->assertFalse($cfg['mustRead']);

        $this->actingAs($user)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 9]))->assertNotFound();
    }

    public function test_topic_studio_waits_for_cek_awal_and_points_unread_topics_to_their_material(): void
    {
        $module = $this->module();
        $user = $this->student();

        $this->actingAs($user)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))
            ->assertRedirect(route('learn.diagnostic', $module->slug));

        $this->afterCekAwal($user, $module);
        $this->actingAs($user)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))
            ->assertOk()
            ->assertSee('Baca materi Topik I dulu')
            ->assertSee(route('learn.chapter', [$module->slug, 1]));
    }

    public function test_topic_pages_never_ship_answer_keys(): void
    {
        foreach (['E10-02', 'T10-02', 'S10-04'] as $code) {
            $module = $this->module($code);
            $user = $this->student();
            $this->afterCekAwal($user, $module, ['learnDone' => true], true);
            $flow = app(TopicFlow::class);

            foreach ([1, 2, 3] as $n) {
                $studio = $flow->studio($module, $n - 1);
                $page = $this->actingAs($user)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => $n]))->assertOk();
                foreach ([$studio['cmp']['exp'] ?? '', $studio['ref']['exp'] ?? '', $studio['tests']['A']['result'] ?? '', $studio['tests']['B']['result'] ?? ''] as $secret) {
                    if (trim(strip_tags($secret)) !== '') {
                        $page->assertDontSee(strip_tags($secret));
                    }
                }
                foreach (array_filter($studio['cmp']['why'] ?? []) as $why) {
                    $page->assertDontSee(strip_tags($why));
                }
                $page->assertDontSee('"ans":', false)->assertDontSee('"exp":', false)->assertDontSee('"why":', false);
            }
        }
    }

    public function test_answered_steps_show_their_feedback_after_reload(): void
    {
        $module = $this->module();
        $user = $this->student();
        $studio = app(TopicFlow::class)->studio($module, 0);
        $wrong = ($studio['cmp']['ans'] + 1) % count($studio['cmp']['opts']);
        $this->afterCekAwal($user, $module, [
            'learnDone' => true, 'trialA' => ['hasil' => 'A'], 'trialB' => ['hasil' => 'B'], 'cmpChecked' => true, 'cmpAns' => $wrong,
        ]);

        $page = $this->actingAs($user)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))->assertOk();
        $page->assertSee(strip_tags($studio['cmp']['exp']));
        if (trim($studio['cmp']['why'][$wrong] ?? '') !== '') {
            $page->assertSee(strip_tags($studio['cmp']['why'][$wrong]));
        }
        if (trim(strip_tags($studio['ref']['exp'])) !== '') {
            $page->assertDontSee(strip_tags($studio['ref']['exp']));
        }
    }

    public function test_staff_preview_opens_any_topic_studio_without_progress(): void
    {
        $module = $this->module();
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 3]))
            ->assertOk()
            ->assertSee('Pratinjau admin')
            ->assertSee(PackageScene::url($module, $admin, 3))
            ->assertDontSee('Baca materi Topik III dulu');

        $this->assertSame(0, UserModuleProgress::where('user_id', $admin->id)->count());
    }

    public function test_bara_answers_from_the_open_topic_without_gemini(): void
    {
        $module = $this->module();
        $user = $this->student();
        $this->afterCekAwal($user, $module, ['learnDone' => true]);
        $chapter = $module->chapters()->orderBy('order_index')->first();
        $content = $chapter->content();
        $ask = fn (string $message, array $state) => $this->actingAs($user)
            ->postJson(route('learn.ai-chat', $module->slug), ['message' => $message, 'simulation_state' => $state])
            ->assertOk()->assertJsonPath('source', 'local_tutor')->json('reply');

        $hello = $ask('halo', ['topik' => 1]);
        $this->assertStringNotContainsString('panel', $hello);
        $this->assertStringContainsString($chapter->title, $hello);

        $this->assertStringContainsString(PackageContent::plain($content['formula']), $ask('Rumusnya apa ya?', ['topik' => 1]));
        $this->assertStringContainsString(PackageContent::plain($content['studio']['mission']['task']), $ask('Gimana cara lulus misinya?', ['topik' => 1]));

        $reading = $ask('Kenapa hasilnya begitu?', ['topik' => 1, 'uji_a' => 'Gaya kuasa 120 N']);
        $this->assertStringContainsString('Gaya kuasa 120 N', $reading);
        $this->assertStringContainsString(PackageContent::plain($content['takeaway']), $reading);
    }
}
