<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\DiagnosticQuestion;
use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserTopicMastery;
use App\Services\AdaptiveMasteryService;
use App\Services\AssessmentService;
use App\Services\LearningJourney;
use App\Services\PackageProgressService;
use App\Support\Confidence;
use App\Support\TopicMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Penguasaan per topik (BKT + keyakinan) dan Latihan Asah yang mengikutinya. */
class AdaptiveMasteryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function student(): User
    {
        return User::create(['name' => 'Siswa Tes', 'email' => 'tes@nyakola.id', 'password' => 'rahasia123', 'role' => 'student', 'onboarded_at' => now()]);
    }

    private function module(string $code): Module
    {
        return Module::where('code', $code)->firstOrFail();
    }

    private function mastery(User $user, Module $module, int $topic): ?UserTopicMastery
    {
        return UserTopicMastery::where('user_id', $user->id)->where('module_id', $module->id)->where('topic_index', $topic)->first();
    }

    private function setMastery(User $user, Module $module, array $scores, array $extra = []): void
    {
        foreach ($scores as $topic => $score) {
            UserTopicMastery::updateOrCreate(
                ['user_id' => $user->id, 'module_id' => $module->id, 'topic_index' => $topic],
                array_merge(['mastery_score' => $score, 'attempts' => 3, 'next_review_at' => now()->addDays(3)], $extra[$topic] ?? [])
            );
        }
    }

    /** State paket dengan Cek awal selesai; topik di $wrong dijawab salah. */
    private function diagState(Module $module, array $wrong, string $confidence): array
    {
        $answers = $conf = [];
        foreach (QuestionItem::where('module_id', $module->id)->where('origin_phase', 'diagnostik')->get() as $q) {
            $right = ord($q->answer_json['key']) - 65;
            $answers[$q->external_id] = in_array($q->topic_index, $wrong, true) ? ($right + 1) % count($q->options_json) : $right;
            $conf[$q->external_id] = $confidence;
        }

        return ['diag' => ['answers' => $answers, 'conf' => $conf, 'done' => true], 'post' => ['done' => false], 'topics' => [[], [], []]];
    }

    private function drill(User $user, Module $module, ?int $topic = null): Collection
    {
        AssessmentAttempt::where('user_id', $user->id)->where('status', 'in_progress')->delete();
        $attempt = app(AssessmentService::class)->openAttempt($user, $module, 'drill', $topic);

        return collect($attempt->item_ids_json)->map(fn ($e) => QuestionItem::findOrFail($e['id']));
    }

    /** @param array<int, array> $rows baris hasil: id, correct, confidence, answered */
    private function submitted(User $user, Module $module, array $rows): void
    {
        AssessmentAttempt::create([
            'user_id' => $user->id, 'module_id' => $module->id, 'kind' => 'drill', 'status' => 'submitted',
            'item_ids_json' => [], 'result_json' => ['items' => $rows], 'started_at' => now(), 'submitted_at' => now(),
        ]);
    }

    // ---------- Pemetaan topik ----------

    public function test_every_diagnostic_and_evaluation_question_of_official_modules_has_a_valid_topic(): void
    {
        // Semua paket resmi ikut diperiksa: paket tanpa nomor topik membuat Latihan Asah tidak bisa menyasar topik lemah.
        $codes = Module::where('delivery', 'package')->where('status', 'published')->pluck('code')->push('E11-05')->push('E12-01');
        $expected = array_keys((new \ReflectionClassConstant(\Database\Seeders\CurriculumSeeder::class, 'PACKAGES'))->getValue());
        $this->assertEqualsCanonicalizing([...$expected, 'E11-05', 'E12-01'], $codes->all());
        foreach ($codes as $code) {
            $module = $this->module($code)->load('chapters');
            $items = QuestionItem::where('module_id', $module->id)->whereIn('origin_phase', ['diagnostik', 'evaluasi'])->get();
            $this->assertNotEmpty($items);
            foreach ($items as $q) {
                $this->assertNotNull($q->topic_index, "$code $q->external_id");
                $this->assertLessThan(count($module->topicTitles()), $q->topic_index);
            }
        }
    }

    public function test_backfill_restores_missing_topics_and_leaves_filled_ones_alone(): void
    {
        $filter = fn () => QuestionItem::whereIn('origin_phase', ['diagnostik', 'evaluasi'])->orderBy('id')->pluck('topic_index', 'id')->all();
        $expected = $filter();
        // Hanya modul yang topiknya dipetakan TopicMap. Paket lain membawa nomor topik di tag konsepnya (T1-, H2-, ...).
        $mapped = Module::whereIn('code', ['S10-01', 'S10-02', 'S10-03', 'E11-05', 'E12-01'])->pluck('id');
        QuestionItem::whereIn('origin_phase', ['diagnostik', 'evaluasi'])->whereIn('module_id', $mapped)->update(['topic_index' => null]);
        QuestionItem::where('source', 'legacy')->update(['origin_phase' => null]);
        DiagnosticQuestion::query()->update(['topic_index' => null]);

        $this->assertSame(45 + 30 + 30, TopicMap::backfill());
        $this->assertSame($expected, $filter());
        $this->assertSame(0, TopicMap::backfill());
    }

    // ---------- BKT ----------

    public function test_confidence_orders_the_size_of_every_update(): void
    {
        $s = app(AdaptiveMasteryService::class);
        foreach ([0.05, 0.2, 0.5, 0.8, 0.95] as $p) {
            $order = [
                $s->nextScore($p, false, 'high'), $s->nextScore($p, false, 'medium'), $s->nextScore($p, false, 'low'), $p,
                $s->nextScore($p, true, 'low'), $s->nextScore($p, true, 'medium'), $s->nextScore($p, true, 'high'),
            ];
            for ($i = 1; $i < count($order); $i++) {
                $this->assertGreaterThan($order[$i - 1], $order[$i], "prior $p, urutan $i: ".implode(' < ', $order));
            }
        }
    }

    public function test_confident_wrong_diagnostic_drops_mastery_the_most_and_counts_a_misconception(): void
    {
        $user = $this->student();
        $module = $this->module('E12-01');
        [$first, $direct, $cccv, $fourth, $crate] = $module->phaseQuestions('pre')->get()->all();
        $wrong = fn ($q) => collect($q->options_json)->pluck('key')->first(fn ($key) => $key !== $q->correct_option);

        $payload = [
            'phase' => 'pre',
            'answers' => [$first->id => $first->correct_option, $direct->id => $wrong($direct), $cccv->id => $wrong($cccv), $crate->id => $crate->correct_option], // soal bab 4 kosong
            'confidences' => [$first->id => 'low', $direct->id => 'high', $cccv->id => 'low', $crate->id => 'medium', $fourth->id => 'high'],
        ];
        $this->actingAs($user)->postJson(route('learn.diagnostic.submit', $module->slug), $payload)
            ->assertStatus(422)->assertJsonPath('status', 'incomplete')->assertJsonPath('numbers', [4]);
        $this->assertFalse(UserTopicMastery::where('user_id', $user->id)->where('module_id', $module->id)->exists(), 'Kiriman yang belum lengkap tidak boleh dihitung.');

        $payload['answers'][$fourth->id] = $fourth->correct_option;
        $this->postJson(route('learn.diagnostic.submit', $module->slug), $payload)->assertOk();

        $high = $this->mastery($user, $module, 1);
        $low = $this->mastery($user, $module, 2);
        $this->assertLessThan($low->mastery_score, $high->mastery_score);
        $this->assertLessThan(0.5, $low->mastery_score);
        $this->assertSame([1, 0, 1], [$high->attempts, $high->correct, $high->misconception_count]);
        $this->assertSame([1, 0], [$low->attempts, $low->misconception_count], 'Jawaban bab lain tidak boleh ikut dihitung.');
        $this->assertGreaterThan(0.8, $this->mastery($user, $module, 4)->mastery_score);
        $this->assertTrue($high->next_review_at->isSameDay(now()->addDay()));
        $this->assertTrue($this->mastery($user, $module, 4)->next_review_at->isSameDay(now()->addDays(7)));
    }

    public function test_package_sync_is_idempotent_and_waits_for_final_answers(): void
    {
        $user = $this->student();
        $module = $this->module('S10-02');
        $sync = fn (array $state) => app(PackageProgressService::class)->sync($module, $user, $state);
        $snapshot = fn () => UserTopicMastery::where('user_id', $user->id)->orderBy('topic_index')
            ->get(['topic_index', 'mastery_score', 'attempts', 'correct', 'misconception_count'])->toArray();
        $state = $this->diagState($module, [1], 'high');

        $sync(array_replace_recursive($state, ['diag' => ['done' => false]]));
        $this->assertSame([], $snapshot(), 'Jawaban yang belum final belum boleh dihitung.');

        $sync($state);
        $first = $snapshot();
        $this->assertSame(5, array_sum(array_column($first, 'attempts')));
        $this->assertSame(2, $first[1]['misconception_count']);

        $sync($state);
        $sync($state);
        $this->assertSame($first, $snapshot());

        // Latihan yang diperiksa dihitung sekali; jawaban baru setelah mengulang dihitung sebagai bukti baru.
        $quiz = QuestionItem::where('module_id', $module->id)->where('external_id', 'B2T1-Q1')->firstOrFail();
        $right = ord($quiz->answer_json['key']) - 65;
        $wrong = ($right + 1) % count($quiz->options_json);
        $practice = fn (int $answer, bool $checked) => array_replace($state, ['topics' => [[], [
            'quizAns' => ['B2T1-Q1' => $answer], 'quizConf' => ['B2T1-Q1' => 'low'], 'quizChecked' => $checked ? ['B2T1-Q1' => true] : [],
        ], []]]);
        $sync($practice($wrong, false));
        $this->assertSame($first, $snapshot());
        $sync($practice($wrong, true));
        $sync($practice($wrong, true));
        $this->assertSame(3, $snapshot()[1]['attempts']);
        $sync($practice($right, true));
        $sync($practice($wrong, true));
        $this->assertSame(4, $snapshot()[1]['attempts']);
    }

    public function test_assessment_submit_updates_mastery_and_ignores_unanswered_items(): void
    {
        $user = $this->student();
        $module = $this->module('S10-01');
        $service = app(AssessmentService::class);
        $attempt = $service->openAttempt($user, $module, 'drill', 0);
        $item = QuestionItem::whereIn('id', collect($attempt->item_ids_json)->pluck('id'))->whereIn('type', ['mcq', 'truefalse'])->firstOrFail();
        $wrong = collect($item->options_json)->pluck('key')->first(fn ($k) => $k !== $item->answer_json['key']);
        $service->saveResponse($attempt, $item->id, ['answer' => $wrong, 'confidence' => 'high']);

        $attempt = $service->submit($attempt);
        $service->submit($attempt);

        $m = $this->mastery($user, $module, 0);
        $this->assertSame([1, 0, 1], [$m->attempts, $m->correct, $m->misconception_count]);

        // Hanya soal yang benar-benar dijawab salah yang muncul lagi sebagai "pernah salah".
        $this->assertSame($item->id, $this->drill($user, $module, 0)->first()->id);
    }

    public function test_staff_never_get_mastery_rows(): void
    {
        $mentor = User::where('role', 'mentor')->firstOrFail();
        app(AdaptiveMasteryService::class)->record($mentor, $this->module('S10-01'), [['topic' => 0, 'correct' => true, 'confidence' => 'high']]);
        $this->assertSame(0, UserTopicMastery::where('user_id', $mentor->id)->count());
    }

    // ---------- Latihan Asah adaptif ----------

    public function test_drill_after_diagnostic_is_dominated_by_the_misconceived_topic(): void
    {
        $user = $this->student();
        $module = $this->module('S10-02');
        app(PackageProgressService::class)->sync($module, $user, $this->diagState($module, [1], 'high'));

        foreach (range(1, 8) as $ignored) {
            $items = $this->drill($user, $module);
            $this->assertCount(10, $items->unique('id'));
            $weak = $items->where('topic_index', 1);
            $this->assertCount(6, $weak);
            $this->assertGreaterThan(0, $items->where('topic_index', 0)->count());
            $this->assertGreaterThan(0, $items->where('topic_index', 2)->count());
            $this->assertLessThanOrEqual(2, $weak->max('difficulty'));
            $this->assertSame(0, $items->where('origin_phase', 'diagnostik')->count());
        }

        $this->actingAs($user)->get(route('assess.start', [$module->slug, 'drill']));
        $attempt = AssessmentAttempt::where('user_id', $user->id)->firstOrFail();
        $this->get(route('assess.show', $attempt))->assertOk()
            ->assertSee('Fokus latihan ini diarahkan ke: '.$module->topicTitles()[1]);
    }

    public function test_drill_without_history_is_balanced_and_shows_no_focus(): void
    {
        $user = $this->student();
        $module = $this->module('S10-03');
        $counts = $this->drill($user, $module)->countBy('topic_index');
        $this->assertEqualsCanonicalizing([4, 3, 3], $counts->values()->all());

        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 60]);
        $attempt = AssessmentAttempt::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user)->get(route('assess.show', $attempt))->assertOk()->assertDontSee('Fokus latihan ini');
    }

    public function test_difficulty_follows_mastery_in_a_topic_drill(): void
    {
        $user = $this->student();
        $module = $this->module('S10-01');
        foreach ([[0.20, [1, 2]], [0.60, [2]], [0.90, [2, 3]]] as [$score, $allowed]) {
            $this->setMastery($user, $module, [1 => $score]);
            $items = $this->drill($user, $module, 1);
            $this->assertCount(10, $items);
            $this->assertSame([], $items->pluck('difficulty')->diff($allowed)->all(), "Penguasaan $score");
            $this->assertSame([1], $items->pluck('topic_index')->unique()->all());
        }
    }

    public function test_topic_due_for_review_takes_the_retention_slots(): void
    {
        $service = app(AdaptiveMasteryService::class);
        $user = $this->student();
        $module = $this->module('E11-05');
        $this->setMastery($user, $module, [0 => 0.1, 1 => 0.6, 2 => 0.7, 3 => 0.85, 4 => 0.95], [
            2 => ['misconception_count' => 1], 3 => ['next_review_at' => now()->subHour(), 'misconception_count' => 2],
        ]);

        $plan = $service->plan([0, 1, 2, 3, 4], $service->profile($user, $module));
        // Topik 2 masih menyimpan keyakinan keliru; topik 3 sudah pulih (≥ 0,80) dan jatuh tempo.
        $this->assertSame([[0, 2], [1, 4], [3]], [$plan['weak'], $plan['middle'], $plan['review']]);
    }

    public function test_small_pool_reuses_every_wrong_item_and_diagnostics_only_as_last_resort(): void
    {
        $user = $this->student();
        $module = $this->module('S10-02');
        $keep = QuestionItem::where('module_id', $module->id)->where('source', 'nyakola')->take(9)->pluck('id');
        QuestionItem::where('module_id', $module->id)->where('origin_phase', '!=', 'diagnostik')->whereNotIn('id', $keep)->delete();
        $this->submitted($user, $module, $keep->take(8)->map(fn ($id) => ['id' => $id, 'correct' => false, 'confidence' => 'low', 'answered' => true])->all());

        $items = $this->drill($user, $module);
        $this->assertCount(10, $items->unique('id'));
        $this->assertSame([], $keep->diff($items->pluck('id'))->all());
        $this->assertSame('diagnostik', $items->last()->origin_phase);
    }

    public function test_wrong_items_are_capped_at_four_while_other_items_remain(): void
    {
        $user = $this->student();
        $module = $this->module('S10-02');
        $wrong = QuestionItem::where('module_id', $module->id)->where('source', 'nyakola')->where('topic_index', 0)->take(8)->pluck('id');
        $this->submitted($user, $module, $wrong->map(fn ($id) => ['id' => $id, 'correct' => false, 'confidence' => 'low', 'answered' => true])->all());

        $this->assertCount(4, $this->drill($user, $module, 0)->whereIn('id', $wrong));
    }

    public function test_chapter_module_topic_filter_really_filters(): void
    {
        $user = $this->student();
        foreach (['E11-05', 'E12-01'] as $code) {
            $module = $this->module($code);
            UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 60]);
            foreach ([2, 5] as $topik) {
                AssessmentAttempt::where('user_id', $user->id)->delete();
                $this->actingAs($user)->get(route('assess.start', [$module->slug, 'drill']).'?topik='.$topik)->assertRedirect();
                $attempt = AssessmentAttempt::where('user_id', $user->id)->firstOrFail();
                $this->assertSame($topik - 1, $attempt->topic_index);
                $items = QuestionItem::whereIn('id', collect($attempt->item_ids_json)->pluck('id'))->get();
                $this->assertSame([$topik - 1], $items->pluck('topic_index')->unique()->all());
                $this->get(route('assess.show', $attempt))->assertOk()->assertSee($module->chapters[$topik - 1]->title);
            }
        }
    }

    // ---------- Keyakinan ----------

    public function test_correct_with_medium_confidence_is_the_same_quadrant_everywhere(): void
    {
        $this->assertSame('lucky_guess', Confidence::quadrant(true, 'medium'));

        $module = $this->module('E12-01');
        $questions = $module->phaseQuestions('pre')->get();
        $this->actingAs($this->student())->postJson(route('learn.diagnostic.submit', $module->slug), [
            'phase' => 'pre', 'answers' => $questions->pluck('correct_option', 'id')->all(), 'confidences' => $questions->mapWithKeys(fn ($q) => [$q->id => 'medium'])->all(),
        ])->assertOk()->assertJsonPath('feedback.0.quadrant', 'lucky_guess');
    }

    public function test_calibration_skips_unanswered_items_and_treats_medium_fairly(): void
    {
        $user = $this->student();
        $module = $this->module('S10-01');
        $row = fn (bool $correct, string $confidence, bool $answered = true) => ['id' => 0, 'correct' => $correct, 'confidence' => $confidence, 'answered' => $answered];
        $journey = app(LearningJourney::class);

        $this->submitted($user, $module, [...array_fill(0, 7, $row(true, 'medium')), ...array_fill(0, 10, $row(false, 'high', false))]);
        $this->assertNull($journey->calibration($user), 'Tujuh jawaban belum cukup, soal kosong tidak menambah.');

        $this->submitted($user, $module, [$row(false, 'medium')]);
        $this->assertSame(['total' => 8, 'matched_pct' => 50, 'overconfident' => 0], $journey->calibration($user));

        $this->submitted($user, $module, [...array_fill(0, 4, $row(true, 'high')), ...array_fill(0, 3, $row(false, 'low')), $row(false, 'high')]);
        $this->assertSame(['total' => 16, 'matched_pct' => 69, 'overconfident' => 1], $journey->calibration($user));
    }

    // ---------- Penguasaan per topik di luar Latihan Asah ----------

    public function test_dashboard_offers_the_most_urgent_due_topic_with_a_drill_for_it(): void
    {
        $user = $this->student();
        $vektor = $this->module('S10-02');
        $this->setMastery($user, $vektor, [0 => 0.9, 1 => 0.6, 2 => 0.3], [
            0 => ['next_review_at' => now()->subDays(2)],
            1 => ['next_review_at' => now()->subHour()],
            2 => ['next_review_at' => now()->subHour(), 'misconception_count' => 1],
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('Diuji ulang supaya melekat')
            ->assertSee($vektor->topicTitles()[2])
            ->assertSee(route('assess.start', [$vektor->slug, 'drill']).'?topik=3', false);
    }

    public function test_dashboard_has_no_review_card_before_a_topic_is_due(): void
    {
        $user = $this->student();
        $this->setMastery($user, $this->module('S10-02'), [0 => 0.3]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('Diuji ulang supaya melekat');
    }

    public function test_bara_receives_the_chapter_mastery_of_the_student(): void
    {
        $user = $this->student();
        $solar = $this->module('E11-05')->load('chapters');
        $this->setMastery($user, $solar, [0 => 0.85, 2 => 0.6], [2 => ['misconception_count' => 1]]);
        $titles = $solar->topicTitles();

        $summary = app(AdaptiveMasteryService::class)->summary($user, $solar, $titles, 'Bab');
        $this->assertStringContainsString("Bab 1 ({$titles[0]}): kuat", $summary);
        $this->assertStringContainsString("Bab 3 ({$titles[2]}): perlu diperkuat, 60%, 1 kali yakin tapi keliru", $summary);
        $this->assertNull(app(AdaptiveMasteryService::class)->summary(User::factory()->create(), $solar, $titles));

        config(['services.gemini.key' => 'kunci-tes']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Coba perhatikan suhunya.']]]]]])]);
        $this->actingAs($user)->postJson(route('learn.ai-chat', $solar->slug), ['message' => 'Kenapa daya panel turun?'])->assertOk();
        Http::assertSent(fn ($request) => str_contains(json_encode($request->data()), 'perlu diperkuat, 60%'));
    }

    public function test_dashboard_puts_mentor_checked_threads_of_weak_modules_first(): void
    {
        $user = $this->student();
        $vektor = $this->module('S10-02');
        $this->setMastery($user, $vektor, [1 => 0.3]);
        $category = ForumCategory::firstOrFail();
        $ask = fn (string $title, ?int $module) => ForumThread::create([
            'forum_category_id' => $category->id, 'user_id' => $user->id, 'module_id' => $module,
            'slug' => str($title)->slug(), 'title' => $title, 'body' => 'Aku masih bingung di bagian ini.',
        ]);

        $checked = $ask('Mengapa resultan dua vektor bisa nol?', $vektor->id);
        ForumReply::create(['forum_thread_id' => $checked->id, 'user_id' => User::where('role', 'mentor')->firstOrFail()->id, 'body' => 'Karena arahnya berlawanan.']);
        $checked->forceFill(['created_at' => now()->subMonth()])->save();
        foreach (range(1, 3) as $i) {
            $ask("Pertanyaan baru ke-$i tentang energi", null);
        }

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder(['id="forum-title"', '✓ Diperiksa mentor', 'Mengapa resultan dua vektor bisa nol?', 'Dari modul yang topiknya sedang kamu perkuat.'], false);
    }
}
