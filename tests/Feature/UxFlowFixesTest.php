<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\DiagnosticQuestion;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\LearningJourney;
use App\Services\PackageProgressService;
use App\Services\TopicFlow;
use App\Support\DiagnosticGate;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Syarat Paham, gerbang server, soal modul bab, dan jalan pulang dari Studio. */
class UxFlowFixesTest extends TestCase
{
    use RefreshDatabase;

    private const BESS = 'battery-energy-storage';

    private const MISSION = ['simulation_state' => ['chargerType' => 'mppt', 'soc' => 80, 'blackout' => false]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function student(): User
    {
        $user = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        UserModuleProgress::where('user_id', $user->id)->delete();
        AssessmentAttempt::where('user_id', $user->id)->delete();

        return $user;
    }

    private function module(string $code): Module
    {
        return Module::with('chapters')->where('code', $code)->firstOrFail();
    }

    /** Menjawab satu fase modul bab. $wrong soal pertama dijawab keliru dengan keyakinan $wrongConfidence. */
    private function answerChapterModule(Module $module, string $phase, string $confidence, int $wrong = 0, string $wrongConfidence = 'low')
    {
        $answers = $confidences = [];
        foreach ($module->phaseQuestions($phase)->get() as $i => $q) {
            $isWrong = $i < $wrong;
            $answers[$q->id] = $isWrong ? ($q->correct_option === 'A' ? 'B' : 'A') : $q->correct_option;
            $confidences[$q->id] = $isWrong ? $wrongConfidence : $confidence;
        }

        return $this->postJson(route('learn.diagnostic.submit', $module->slug), compact('phase', 'answers', 'confidences'))->assertOk();
    }

    private function stage(User $user, Module $module): string
    {
        return UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->firstOrFail()->stage();
    }

    // ---------- Syarat Paham ----------

    /** @return array<string, array{int, string, string, bool}> */
    public static function evaluations(): array
    {
        return [
            'benar semua, cukup yakin' => [0, 'low', 'medium', true],
            'tujuh dari sepuluh, keliru saat ragu' => [3, 'low', 'medium', true],
            'enam dari sepuluh' => [4, 'low', 'high', false],
            'satu yakin tapi keliru' => [1, 'high', 'high', false],
        ];
    }

    #[DataProvider('evaluations')]
    public function test_chapter_module_paham_follows_the_written_rule(int $wrong, string $wrongConfidence, string $confidence, bool $passes): void
    {
        $user = $this->student();
        $module = $this->module('E12-01');
        $this->actingAs($user);
        $this->answerChapterModule($module, 'pre', 'medium');
        $this->answerChapterModule($module, 'post', $confidence, $wrong, $wrongConfidence);
        $this->assertSame('mulai', $this->stage($user, $module), 'Misi belum berhasil, jadi belum Paham.');

        $this->postJson(route('learn.mission', $module->slug), self::MISSION)->assertOk();
        $this->assertSame($passes ? 'paham' : 'mulai', $this->stage($user, $module));
        $this->assertSame($passes, TetesEvent::where('user_id', $user->id)->where('key', "lama:{$module->id}:paham")->exists());
    }

    #[DataProvider('evaluations')]
    public function test_topic_module_paham_follows_the_written_rule(int $wrong, string $wrongConfidence, string $confidence, bool $passes): void
    {
        $user = $this->student();
        $module = $this->module('S10-02');
        $items = QuestionItem::where('module_id', $module->id)->where('source', 'package')->get();
        $fill = function (string $phase, int $wrong) use ($items, $confidence, $wrongConfidence): array {
            $bucket = ['done' => true, 'answers' => [], 'conf' => []];
            foreach ($items->where('origin_phase', $phase)->values() as $i => $q) {
                $key = $q->answer_json['key'];
                $bucket['answers'][$q->external_id] = $i < $wrong ? ($key === 'A' ? 'B' : 'A') : $key;
                $bucket['conf'][$q->external_id] = $i < $wrong ? $wrongConfidence : $confidence;
            }

            return $bucket;
        };
        $state = ['diag' => $fill('diagnostik', 0), 'post' => $fill('evaluasi', $wrong), 'topics' => array_fill(0, 3, ['learnDone' => true, 'missionPassed' => true])];

        $withoutMission = $state;
        $withoutMission['topics'][2]['missionPassed'] = false;
        $this->assertSame('mulai', app(PackageProgressService::class)->sync($module, $user, $withoutMission)->stage());
        $this->assertSame($passes ? 'paham' : 'mulai', app(PackageProgressService::class)->sync($module, $user, $state)->stage());
    }

    public function test_repeating_a_check_never_lowers_a_reached_status(): void
    {
        $user = $this->student();
        $module = $this->module('E11-05');
        $this->actingAs($user);
        foreach (['paham' => [], 'tuntas' => ['mastered_at' => now()], 'kokoh' => ['mastered_at' => now(), 'durable_at' => now()]] as $stage => $dates) {
            UserModuleProgress::updateOrCreate(['user_id' => $user->id, 'module_id' => $module->id], $dates + [
                'pre_score' => 80, 'post_score' => 90, 'mission_completed' => true, 'mastery_level' => 'nyakola_tuntas',
            ]);
            $this->answerChapterModule($module, 'pre', 'high', 5, 'high');
            $this->assertSame($stage, $this->stage($user, $module));
            $this->answerChapterModule($module, 'post', 'high', 10, 'high');
            $this->assertSame($stage, $this->stage($user, $module));
            $this->assertSame('nyakola_tuntas', UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->value('mastery_level'));
        }
    }

    // ---------- Gerbang server ----------

    public function test_exam_and_practice_urls_follow_the_learning_flow(): void
    {
        $user = $this->student();
        $this->actingAs($user);
        foreach (['S10-04', 'E12-01'] as $code) {
            $module = $this->module($code);
            $start = fn (string $kind) => $this->get(route('assess.start', [$module->slug, $kind]));

            foreach (['drill', 'mastery'] as $kind) {
                $start($kind)->assertRedirect(route('learn.diagnostic', $module->slug));
            }
            $this->get(route('learn.overview', $module->slug))
                ->assertSee('Terbuka setelah Cek awal selesai.')
                ->assertDontSee(route('assess.start', [$module->slug, 'drill']));
            $this->assertSame(0, AssessmentAttempt::where('module_id', $module->id)->where('user_id', $user->id)->count());

            $progress = UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 40]);
            $start('mastery')->assertRedirect(route('learn.overview', $module->slug))->assertSessionHas('status', DiagnosticGate::EXAM_LOCKED);
            $start('drill')->assertRedirectContains('/asesmen/');
            $this->assertSame(['drill'], AssessmentAttempt::where('module_id', $module->id)->where('user_id', $user->id)->pluck('kind')->all());

            $progress->update(['mastery_level' => 'nyakola_tuntas']);
            $start('mastery');
            $this->assertTrue(AssessmentAttempt::where('module_id', $module->id)->where('user_id', $user->id)->where('kind', 'mastery')->exists());
        }
    }

    public function test_an_exam_session_opened_before_the_gate_cannot_be_finished_early(): void
    {
        $user = $this->student();
        $module = $this->module('S10-04');
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 40]);
        $attempt = AssessmentAttempt::create([
            'user_id' => $user->id, 'module_id' => $module->id, 'kind' => 'mastery', 'status' => 'in_progress',
            'item_ids_json' => [], 'responses_json' => [], 'started_at' => now(),
        ]);

        $this->actingAs($user)->get(route('assess.show', $attempt))->assertRedirect(route('learn.overview', $module->slug));
        $this->postJson(route('assess.submit', $attempt))->assertForbidden();
        $this->assertFalse($attempt->fresh()->isSubmitted());
        $this->assertNotSame('exam_resume', app(LearningJourney::class)->nextStep($user->fresh())['kind']);
    }

    public function test_gate_message_promises_only_what_opens(): void
    {
        foreach (Module::where('status', 'published')->get() as $module) {
            $message = DiagnosticGate::message($module);
            $module->isPackage()
                ? $this->assertStringContainsString('Topik I terbuka, dan topik berikutnya menyusul', $message)
                : $this->assertStringContainsString('Studio, dan Evaluasi modul ini terbuka', $message);
        }
    }

    // ---------- Studio dan halaman topik ----------

    public function test_bara_reads_trial_results_sent_as_objects_or_text(): void
    {
        $user = $this->student();
        $module = $this->module('S10-04');
        $ask = fn (mixed $a, mixed $b) => $this->actingAs($user)->postJson(route('learn.ai-chat', $module->slug), [
            'message' => 'Kenapa hasil Uji A dan Uji B-ku berbeda?',
            'simulation_state' => ['topik' => 1, 'uji_a' => $a, 'uji_b' => $b],
        ])->assertOk()->json('reply');

        $reply = $ask(['read' => 'Karung bergeser 1,2 m', 'summary' => ['Selisih' => '1,2 m']], ['read' => '', 'summary' => ['Selisih' => '0 m', 'Waktu' => '2 s']]);
        $this->assertStringContainsString('Karung bergeser 1,2 m', $reply);
        $this->assertStringContainsString('Selisih: 0 m, Waktu: 2 s', $reply);
        $this->assertStringContainsString('Karung diam', $ask('Karung diam', ['Selisih' => '3 m']));
        $this->assertNotSame('', $ask(null, [['bertingkat' => ['x']]]));
    }

    public function test_studio_back_button_leads_staff_to_their_workspace_and_students_to_the_overview(): void
    {
        $topic = $this->module('S10-04');
        $studio = route('learn.simulation', ['slug' => $topic->slug, 'topik' => 1]);

        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
        $topic->update(['author_id' => $mentor->id]);
        foreach ([$mentor, User::where('email', 'admin@nyakola.id')->firstOrFail()] as $staff) {
            $this->actingAs($staff)->get($studio)->assertOk()
                ->assertSee('href="'.route('mentor.studio.show', $topic).'"', false)
                ->assertSee('Kembali ke Studio Modul')
                ->assertDontSee(route('mentor.modules.manage', $topic).'"', false);
            $this->get(route('mentor.studio.show', $topic))->assertOk();
        }
        $this->actingAs($this->student());
        UserModuleProgress::create(['user_id' => auth()->id(), 'module_id' => $topic->id, 'pre_score' => 40]);
        $this->get($studio)->assertOk()->assertSee('Kembali ke ringkasan modul')->assertDontSee('Kembali ke Studio Modul');
    }

    public function test_studio_footer_sends_unlocked_unread_topics_to_their_material(): void
    {
        $user = $this->student();
        $module = $this->module('S10-04');
        // Misi dan latihan Topik I selesai, jadi Topik II terbuka tetapi materinya belum dibaca.
        $checked = app(TopicFlow::class)->quizItems($module, 0)->mapWithKeys(fn ($q) => [$q->external_id => true])->all();
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 40,
            'package_state_json' => json_encode(['diag' => ['done' => true], 'topics' => [['missionPassed' => true, 'refChecked' => true, 'quizChecked' => $checked], [], []]])]);
        $chapter = fn (int $n) => 'href="'.route('learn.chapter', [$module->slug, $n]).'"';
        $studio = fn (int $n) => 'href="'.e(route('learn.simulation', ['slug' => $module->slug, 'topik' => $n])).'"';

        $this->actingAs($user)->post(route('learn.topic.read', [$module->slug, 1]))->assertRedirect();
        $this->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))->assertOk()
            ->assertSee('Baca materi dulu')
            ->assertSee('← Kembali ke materi Topik I')
            ->assertSee($chapter(1), false)->assertSee($chapter(2), false)->assertDontSee($chapter(3), false)
            ->assertDontSee($studio(2), false);

        $this->post(route('learn.topic.read', [$module->slug, 2]));
        $this->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))
            ->assertSee('Buka studionya')->assertSee($studio(2), false)->assertDontSee($studio(3), false);
    }

    public function test_studio_guides_open_only_on_request(): void
    {
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        foreach (['hukum-newton', self::BESS] as $slug) {
            $user = $this->student();
            UserModuleProgress::create(['user_id' => $user->id, 'module_id' => Module::where('slug', $slug)->value('id'), 'pre_score' => 40]);
            $guide = fn (User $as) => str($this->actingAs($as)->get(route('learn.simulation', $slug))->assertOk()->getContent())->contains('startNyakolaStudioTour');
            $this->assertTrue($guide($user));
            $this->assertTrue($guide($admin));
        }
        foreach (['topic-studio', 'simulation'] as $view) {
            $this->assertStringContainsString(':auto="false"', file_get_contents(resource_path("views/learn/$view.blade.php")));
        }
    }

    public function test_overview_lists_the_same_strand_first_with_neighbours(): void
    {
        foreach (['S10-02' => ['S10-01', 'S10-03'], 'M10-02' => ['M10-01', 'M10-03'], 'E12-01' => ['E11-07', 'E12-02']] as $code => [$prev, $next]) {
            $module = $this->module($code);
            $page = $this->get(route('learn.overview', $module->slug))->assertOk();
            $this->assertSame($prev, $page->viewData('prevInStrand')?->code);
            $this->assertSame($next, $page->viewData('nextInStrand')?->code);
            $strands = $page->viewData('relatedModules')->pluck('strand');
            $same = $strands->filter(fn ($s) => $s === $module->strand)->count();
            $this->assertSame($same, $strands->takeWhile(fn ($s) => $s === $module->strand)->count());
            if ($module->grade === 10) {
                $this->assertGreaterThan(0, $same);
            }
        }
    }

    public function test_register_button_is_yellow_on_every_public_page(): void
    {
        foreach (['/', route('modules.index'), route('forum.index'), route('learn.overview', self::BESS)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<a href="'.preg_quote(route('register'), '~').'" class="[^"]*nyakola-btn-primary[^"]*">Daftar gratis</a>~', $html, $url);
        }
    }

    // ---------- Soal modul bab ----------

    public function test_chapter_modules_use_separate_question_sets_that_cover_every_chapter(): void
    {
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        foreach (['E11-05', 'E12-01'] as $code) {
            $module = $this->module($code);
            $pre = $module->phaseQuestions('pre')->get();
            $post = $module->phaseQuestions('post')->get();
            $this->assertCount(5, $pre);
            $this->assertCount(10, $post);
            $this->assertEmpty($pre->pluck('id')->intersect($post->pluck('id')));
            $this->assertEmpty($pre->pluck('question_text')->intersect($post->pluck('question_text')));
            $this->assertSame([0, 1, 2, 3, 4], $pre->pluck('topic_index')->all());
            $this->assertSame([0, 0, 1, 1, 2, 2, 3, 3, 4, 4], $post->pluck('topic_index')->all());

            foreach ($pre->concat($post) as $q) {
                $this->assertSame(['A', 'B', 'C', 'D'], array_column($q->options_json, 'key'));
                $right = collect($q->options_json)->whereNull('misconception_tag');
                $this->assertSame([$q->correct_option], $right->pluck('key')->all(), $q->question_text);
                $this->assertNotEmpty($q->scientific_explanation);
                $copy = QuestionItem::where('module_id', $module->id)->where('external_id', 'DQ'.$q->id)->firstOrFail();
                $this->assertSame([$q->topic_index, $q->phase === 'post' ? 'evaluasi' : 'diagnostik'], [$copy->topic_index, $copy->origin_phase]);
            }

            foreach (['pre' => $pre, 'post' => $post] as $phase => $set) {
                $url = route('learn.diagnostic', ['slug' => $module->slug] + ($phase === 'post' ? ['fase' => 'akhir'] : []));
                $this->assertSame($set->pluck('id')->all(), $this->actingAs($admin)->get($url)->assertOk()->viewData('safeQuestions')->pluck('id')->all());
            }
        }
    }

    public function test_reseeding_keeps_edited_questions_and_student_progress(): void
    {
        $user = $this->student();
        $module = $this->module('E11-05');
        $this->actingAs($user);
        $this->answerChapterModule($module, 'pre', 'medium');
        $edited = $module->phaseQuestions('post')->whereNotNull('seed_key')->first();
        $edited->update(['question_text' => 'Teks yang disunting mentor']);
        $count = DiagnosticQuestion::count();
        $before = UserModuleProgress::where('user_id', $user->id)->get()->toArray();

        $this->seed(CurriculumSeeder::class);

        $this->assertSame($count, DiagnosticQuestion::count());
        $this->assertSame('Teks yang disunting mentor', $edited->fresh()->question_text);
        $this->assertSame($before, UserModuleProgress::where('user_id', $user->id)->get()->toArray());
    }
}
