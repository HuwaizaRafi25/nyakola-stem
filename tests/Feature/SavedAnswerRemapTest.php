<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\DiagnosticQuestion;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Models\UserTopicMastery;
use App\Services\SavedAnswerRemapper;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Urutan pilihan soal resmi yang berubah lewat seeder tidak boleh mengubah arti jawaban siswa yang tersimpan. */
class SavedAnswerRemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_options_are_matched_by_text_then_reason_then_key_then_order(): void
    {
        $old = [['text' => 'a', 'note' => 'x'], ['text' => 'kunci lama'], ['text' => 'c', 'note' => 'y'], ['text' => 'd']];
        $new = [['text' => 'c baru', 'note' => 'y'], ['text' => 'd baru'], ['text' => 'a', 'note' => 'x'], ['text' => 'kunci baru']];
        $map = SavedAnswerRemapper::map($old, 1, $new, 3);
        ksort($map);

        $this->assertSame([0 => 2, 1 => 3, 2 => 0, 3 => 1], $map);
        $this->assertSame([], SavedAnswerRemapper::map($old, 1, $old, 1));
    }

    /** Membalik urutan pilihan di basis data, seolah-olah baris itu berasal dari versi sebelumnya. */
    private function reverse(QuestionItem $item): array
    {
        $options = array_reverse($item->options_json);
        $flip = [];
        foreach ($options as $i => $o) {
            $flip[$o['key']] = chr(65 + $i);
            $options[$i]['key'] = chr(65 + $i);
        }
        $item->update(['options_json' => $options, 'answer_json' => ['key' => $flip[$item->answer_json['key']]]]);

        return $flip;
    }

    public function test_reseeding_moves_saved_answers_with_their_options(): void
    {
        $module = Module::where('code', 'S10-04')->firstOrFail();
        $user = User::factory()->create(['role' => 'student']);

        $quiz = QuestionItem::where('module_id', $module->id)->where('external_id', 'T0-Q1')->firstOrFail();
        $bank = QuestionItem::where('module_id', $module->id)->where('external_id', 'BANK-001')->firstOrFail();
        $quizKey = $quiz->answer_json['key'];
        $bankKey = $bank->answer_json['key'];
        $quizOld = $this->reverse($quiz)[$quizKey];
        $bankOld = $this->reverse($bank)[$bankKey];

        $chapter = $module->chapters()->where('order_index', 1)->firstOrFail();
        $content = $chapter->content_json;
        $cmpKey = $content['studio']['cmp']['ans'];
        $last = count($content['studio']['cmp']['opts']) - 1;
        $content['studio']['cmp']['opts'] = array_reverse($content['studio']['cmp']['opts']);
        $content['studio']['cmp']['why'] = array_reverse($content['studio']['cmp']['why']);
        $content['studio']['cmp']['ans'] = $last - $cmpKey;
        $chapter->update(['content_json' => $content]);

        $progress = UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'last_chapter_order' => 1, 'package_state_json' => json_encode([
            'topics' => [['quizAns' => ['T0-Q1' => $quizOld], 'cmpAns' => $last - $cmpKey]],
        ])]);
        $mastery = UserTopicMastery::create(['user_id' => $user->id, 'module_id' => $module->id, 'topic_index' => 0, 'mastery_score' => 0.5, 'applied_sources_json' => ["latihan:T0-Q1:$quizOld:high", 'cek:D1']]);
        $perm = range(0, 3);
        $shown = array_column($bank->fresh()->options_json, 'text');
        $attempt = AssessmentAttempt::create([
            'user_id' => $user->id, 'module_id' => $module->id, 'kind' => 'drill', 'status' => 'in_progress', 'started_at' => now(),
            'item_ids_json' => [['id' => $bank->id, 'perm' => $perm]], 'responses_json' => [$bank->id => ['answer' => $bankOld, 'confidence' => 'high']],
        ]);

        foreach ([1, 2] as $run) { // seeder berjalan di setiap deploy; ulangan kedua tidak boleh memindahkan lagi
            $this->seed(CurriculumSeeder::class);

            $state = json_decode($progress->fresh()->package_state_json, true);
            $this->assertSame($quizKey, $state['topics'][0]['quizAns']['T0-Q1']);
            $this->assertSame($cmpKey, $state['topics'][0]['cmpAns']);
            $this->assertSame(["latihan:T0-Q1:$quizKey:high", 'cek:D1'], $mastery->fresh()->applied_sources_json);

            $saved = $attempt->fresh();
            $this->assertSame($bankKey, $saved->responses_json[$bank->id]['answer']);
            $texts = array_column($bank->fresh()->options_json, 'text');
            $this->assertSame($shown, array_map(fn ($i) => $texts[$i], $saved->item_ids_json[0]['perm']));
        }
    }

    public function test_chapter_questions_follow_the_official_version_unless_edited(): void
    {
        $module = Module::where('code', 'E11-05')->firstOrFail();
        $user = User::factory()->create(['role' => 'student']);
        $question = DiagnosticQuestion::where('module_id', $module->id)->where('seed_key', 'cek-3')->firstOrFail();
        $official = $question->only(['options_json', 'correct_option']);

        // Versi lama buatan: urutan dibalik, lalu sidik jarinya dicocokkan lewat berkas data tiruan.
        $old = array_reverse($official['options_json']);
        foreach ($old as $i => $o) {
            $old[$i]['key'] = chr(65 + $i);
        }
        $oldKey = chr(65 + 3 - (ord($official['correct_option']) - 65));
        $question->update(['options_json' => $old, 'correct_option' => $oldKey]);
        $attempt = UserQuestionAttempt::create(['user_id' => $user->id, 'module_id' => $module->id, 'diagnostic_question_id' => $question->id, 'phase' => 'pre', 'selected_option' => $oldKey, 'is_correct' => true, 'confidence_level' => 'high', 'cbm_quadrant' => 'mastery']);

        // Tidak dikenal sebagai versi resmi, jadi dianggap suntingan mentor dan dibiarkan.
        $this->seed(CurriculumSeeder::class);
        $this->assertSame($oldKey, $question->fresh()->correct_option);

        $item = [...$official, 'options' => $official['options_json'], 'replaces' => [sha1(implode("\n", [$question->question_text, ...array_column($old, 'text'), $oldKey]))]];
        (new \ReflectionMethod(CurriculumSeeder::class, 'refreshOptions'))->invoke(app(CurriculumSeeder::class), $module, $question->fresh(), $item);

        $this->assertSame($official['correct_option'], $question->fresh()->correct_option);
        $this->assertSame($official['correct_option'], $attempt->fresh()->selected_option);
    }

    public function test_seeded_chapter_questions_match_the_official_set(): void
    {
        foreach (['E11-05', 'E12-01'] as $code) {
            $module = Module::where('code', $code)->firstOrFail();
            $set = json_decode(file_get_contents(database_path("data/diagnostik/$code.json")), true);
            foreach ($set['existing'] as $entry) {
                $row = DiagnosticQuestion::where('module_id', $module->id)->where('question_text', 'like', $entry['starts_with'].'%')->firstOrFail();
                $this->assertSame($entry['correct_option'], $row->correct_option);
                $this->assertSame(array_column($entry['options'], 'text'), array_column($row->options_json, 'text'));
            }
        }
    }
}
