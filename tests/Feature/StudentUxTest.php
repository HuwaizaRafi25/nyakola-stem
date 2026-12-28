<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\EssayGrader;
use App\Services\TopicFlow;
use App\Support\TrialReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** Soal wajib lengkap, penilaian uraian, hasil Latihan Asah, label hasil uji, Bara, dan navigasi siswa. */
class StudentUxTest extends TestCase
{
    use RefreshDatabase;

    private function student(): User
    {
        $user = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        UserModuleProgress::where('user_id', $user->id)->delete();
        AssessmentAttempt::where('user_id', $user->id)->delete();
        $this->actingAs($user);

        return $user;
    }

    private function module(string $code): Module
    {
        return Module::with('chapters')->where('code', $code)->firstOrFail();
    }

    /** Sesi latihan berisi $essays uraian dan soal pilihan ganda, total $size soal. */
    private function drill(User $user, Module $module, int $size = 10, int $essays = 2): AssessmentAttempt
    {
        UserModuleProgress::updateOrCreate(['user_id' => $user->id, 'module_id' => $module->id], ['pre_score' => 60]);
        $bank = fn (string $type, int $n) => QuestionItem::where('module_id', $module->id)->where('review_status', 'verified')->where('type', $type)->take($n)->get();
        $items = $bank('mcq', $size - $essays)->concat($bank('essay', $essays));
        $this->assertCount($size, $items);

        return AssessmentAttempt::create([
            'user_id' => $user->id, 'module_id' => $module->id, 'kind' => 'drill', 'status' => 'in_progress', 'started_at' => now(), 'responses_json' => [],
            'item_ids_json' => $items->map(fn ($q) => ['id' => $q->id, 'perm' => array_keys($q->options_json ?? [])])->all(),
        ]);
    }

    private function respond(AssessmentAttempt $attempt, int $id, mixed $answer, ?string $confidence = 'medium')
    {
        return $this->postJson(route('assess.respond', $attempt), ['item_id' => $id, 'answer' => $answer, 'confidence' => $confidence])->assertOk();
    }

    private function answerAll(AssessmentAttempt $attempt): void
    {
        foreach ($attempt->item_ids_json as $entry) {
            $item = QuestionItem::find($entry['id']);
            $this->respond($attempt, $item->id, $item->answer_json['key'] ?? $item->answer_json['model_answer']);
        }
    }

    private function fakeGemini(string $text): void
    {
        config(['services.gemini.key' => 'kunci-tes', 'services.gemini.model' => 'gemini-3.6-flash']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => $text]]]]]])]);
    }

    // ---------- Jawaban dan keyakinan wajib ----------

    public function test_check_and_submit_wait_for_answer_and_confidence(): void
    {
        $attempt = $this->drill($this->student(), $this->module('S10-04'));
        [$first, $second] = array_column($attempt->item_ids_json, 'id');

        $this->respond($attempt, $first, 'A', null);
        $this->postJson(route('assess.check', [$attempt, $first]))->assertStatus(422)->assertJsonPath('status', 'incomplete');
        $this->assertArrayNotHasKey('checked', $attempt->fresh()->responses_json[$first]);

        $this->answerAll($attempt);
        $this->respond($attempt, $first, 'A', null);
        $this->respond($attempt, $second, '', 'high');
        $this->postJson(route('assess.submit', $attempt))->assertStatus(422)
            ->assertJsonPath('numbers', [1, 2])->assertJsonPath('item_ids', [$first, $second])
            ->assertJsonPath('message', 'Lengkapi dulu soal nomor 1, 2. Setiap soal butuh jawaban dan tingkat keyakinan.');
        $this->post(route('assess.submit', $attempt))->assertRedirect(route('assess.show', $attempt))->assertSessionHas('status');
        $this->assertFalse($attempt->fresh()->isSubmitted());

        $this->respond($attempt, $first, 'A', 'low');
        $this->respond($attempt, $second, 'A', 'low');
        $this->postJson(route('assess.submit', $attempt))->assertOk();
        $this->assertSame('low', $attempt->fresh()->result_json['items'][0]['confidence']);
    }

    public function test_checked_answers_are_locked(): void
    {
        $attempt = $this->drill($this->student(), $this->module('S10-04'));
        $item = QuestionItem::find($attempt->item_ids_json[0]['id']);
        $wrong = collect($item->options_json)->pluck('key')->first(fn ($k) => $k !== $item->answer_json['key']);

        $this->respond($attempt, $item->id, $wrong, 'low');
        $this->postJson(route('assess.check', [$attempt, $item]))->assertOk()->assertJsonPath('feedback.correct', false);
        $this->respond($attempt, $item->id, $item->answer_json['key'], 'high');
        $this->postJson(route('assess.check', [$attempt, $item]))->assertOk()->assertJsonPath('feedback.correct', false);
        $this->assertSame([$wrong, 'low'], [$attempt->fresh()->responses_json[$item->id]['answer'], $attempt->fresh()->responses_json[$item->id]['confidence']]);
    }

    public function test_no_assessment_page_offers_the_doubt_flag_or_fills_confidence(): void
    {
        $user = $this->student();
        $module = $this->module('E12-01');
        $attempt = $this->drill($user, $module);
        $pages = [
            route('assess.show', $attempt),
            route('learn.diagnostic', $module->slug),
            route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']),
        ];
        foreach ($pages as $url) {
            $this->get($url)->assertOk()->assertDontSee('ragu-ragu')->assertDontSee('toggleFlag', false)
                ->assertDontSee("this.confidences[qId] = 'medium'", false)->assertDontSee('dicatat sebagai "', false);
        }
        $this->get($pages[0])->assertSee('Jawaban yang sudah diperiksa terkunci dan tidak bisa diubah lagi.');

        $attempt->delete();
        UserModuleProgress::where('user_id', $user->id)->update(['module_passed' => true, 'mastery_level' => 'nyakola_tuntas', 'post_score' => 90]);
        $this->followingRedirects()->get(route('assess.start', [$module->slug, 'mastery']))->assertOk()
            ->assertSee('Kirim Ujian Ketuntasan?')->assertDontSee('ragu-ragu');
    }

    // ---------- Uraian ----------

    public function test_gemini_grades_essays_into_the_total_score(): void
    {
        // Sebagian model membungkus JSON dengan pagar kode.
        $this->fakeGemini("```json\n{\"met\":[true],\"score\":\"85\",\"feedback\":\"Alasanmu sudah runtut.\"}\n```");
        $attempt = $this->drill($this->student(), $this->module('S10-04'));
        $this->answerAll($attempt);

        $essay = collect($attempt->item_ids_json)->last()['id'];
        $this->postJson(route('assess.check', [$attempt, $essay]))->assertOk()
            ->assertJsonPath('feedback.correct', true)->assertJsonPath('feedback.score', 85)
            ->assertJsonPath('feedback.ai_feedback', 'Alasanmu sudah runtut.');

        $this->postJson(route('assess.submit', $attempt))->assertOk();
        $this->assertSame([10, 10, 0], array_values(array_intersect_key($attempt->fresh()->result_json, array_flip(['correct', 'graded', 'pending_essays']))));
        $this->get(route('assess.result', $attempt))->assertOk()->assertSee('10 dari 10 soal tepat')->assertSee('Alasanmu sudah runtut.')->assertDontSee('Perbandingan mandiri');
        Http::assertSentCount(2);
    }

    public function test_essays_fall_back_to_self_comparison_without_a_key(): void
    {
        Http::fake();
        $attempt = $this->drill($this->student(), $this->module('S10-04'));
        $this->answerAll($attempt);
        $essay = QuestionItem::find(collect($attempt->item_ids_json)->last()['id']);
        $feedback = $this->postJson(route('assess.check', [$attempt, $essay]))->assertOk()->json('feedback');
        $this->assertNull($feedback['correct']);
        $this->assertStringContainsString(EssayGrader::SELF_COMPARE, $feedback['note']);
        $this->assertSame($essay->answer_json['model_answer'], $feedback['model_answer']);

        $this->postJson(route('assess.submit', $attempt))->assertOk();
        $this->get(route('assess.result', $attempt))->assertSee('8 dari 8 soal tepat')->assertSee(EssayGrader::SELF_COMPARE)->assertDontSee('dinilai otomatis');
        Http::assertNothingSent();
    }

    public function test_essay_grader_outage_is_tried_once_and_recovers_on_submit(): void
    {
        $user = $this->student();
        $module = $this->module('S10-04');
        config(['services.gemini.key' => 'kunci-tes', 'services.gemini.model' => 'gemini-3.6-flash']);
        $up = false;
        Http::fake(function () use (&$up) {
            return $up
                ? Http::response(['candidates' => [['content' => ['parts' => [['text' => '{"score":40,"feedback":"Tambahkan alasan."}']]]]]])
                : Http::response(['error' => ['status' => 'PERMISSION_DENIED', 'message' => 'Ditolak: kunci-tes']], 403);
        });

        $down = $this->drill($user, $module);
        $this->answerAll($down);
        $this->postJson(route('assess.submit', $down))->assertOk();
        $this->assertSame(2, $down->fresh()->result_json['pending_essays']);
        Http::assertSentCount(1); // uraian kedua tidak menunggu penilai yang sedang mati

        $attempt = $this->drill($user, $module);
        $this->answerAll($attempt);
        $essay = collect($attempt->item_ids_json)->last()['id'];
        $this->postJson(route('assess.check', [$attempt, $essay]))->assertOk()->assertJsonPath('feedback.correct', null);
        $up = true;
        $this->postJson(route('assess.submit', $attempt))->assertOk();
        $result = $attempt->fresh()->result_json;
        $this->assertSame([8, 10, 0], [$result['correct'], $result['graded'], $result['pending_essays']]);
    }

    // ---------- Hasil Latihan Asah ----------

    public function test_drill_result_shows_next_actions_instead_of_the_ladder(): void
    {
        $user = $this->student();
        foreach (['S10-04', 'E12-01'] as $code) {
            $attempt = $this->drill($user, $this->module($code));
            $this->answerAll($attempt);
            $this->postJson(route('assess.submit', $attempt))->assertOk();
            $this->get(route('assess.result', $attempt))->assertOk()
                ->assertSeeInOrder(['Latihan tidak memengaruhi status modul', 'nyakola-btn-primary text-sm">Latihan lagi', 'nyakola-btn-secondary text-sm">Kembali ke ringkasan modul'], false)
                ->assertDontSee('Posisimu di modul ini')->assertDontSee('Lanjut ke Evaluasi')->assertDontSee('Status Paham diraih');
        }
    }

    public function test_incomplete_warning_is_a_thin_banner_with_inline_markers(): void
    {
        $attempt = $this->drill($this->student(), $this->module('S10-04'));
        $this->get(route('assess.show', $attempt))->assertOk()
            ->assertSee('Cek nomor bertanda di panel kiri.')->assertSee('Tutup peringatan')
            ->assertSee("needs('answer')", false)->assertSee("needs('confidence')", false)
            ->assertDontSee('focusGap(i)"', false)->assertDontSee('Latihan belum bisa diselesaikan.');
    }

    // ---------- Langkah aktif di Ringkasan Modul dan hasil Evaluasi ----------

    public function test_active_stage_has_the_primary_button_and_matches_the_step_card(): void
    {
        $user = $this->student();
        $module = $this->module('E12-01');
        $exam = route('assess.start', [$module->slug, 'mastery']);
        $evaluation = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
        $base = ['pre_score' => 60, 'last_chapter_order' => 99, 'mission_completed' => true, 'post_score' => null, 'mastered_at' => null, 'durable_at' => null, 'module_passed' => false];
        $paham = ['module_passed' => true, 'post_score' => 90];

        foreach ([
            [[], 'Mulai evaluasi', $evaluation],
            [['post_score' => 50], 'Ulangi evaluasi', $evaluation],
            [$paham, 'Mulai ujian', $exam],
            [['last_chapter_order' => 1] + $paham, 'Mulai ujian', $exam],
            [['mastered_at' => now()->subDays(4)] + $paham, 'Mulai uji ingatan', $exam],
        ] as [$state, $cta, $url]) {
            UserModuleProgress::updateOrCreate(['user_id' => $user->id, 'module_id' => $module->id], $state + $base);
            $page = $this->get(route('learn.overview', $module->slug))->assertOk();
            $this->assertSame($url, $page->viewData('step')['url'], $cta);
            $this->assertMatchesRegularExpression('/Kamu di sini.*?<a href="'.preg_quote(e($url), '/').'"[^>]*nyakola-btn-primary[^>]*>'.$cta.' →/s', $page->getContent(), $cta);
            $this->assertSame(2, substr_count(\Illuminate\Support\Str::betweenFirst($page->getContent(), 'id="main-content"', '</main>'), 'nyakola-btn-primary'), $cta);
        }

        UserModuleProgress::where('user_id', $user->id)->update(['mastered_at' => now()]);
        $this->get(route('learn.overview', $module->slug))->assertOk()->assertSee('Uji ingatan terbuka')->assertSee('Buka Latihan Asah')
            ->assertDontSee('Mulai Ujian Ketuntasan')->assertDontSee('Mulai uji ingatan');
    }

    public function test_overview_sidebar_puts_history_right_after_practice(): void
    {
        $attempt = $this->drill($this->student(), $this->module('S10-04'));
        $this->answerAll($attempt);
        $this->postJson(route('assess.submit', $attempt))->assertOk();
        $this->get(route('learn.overview', $attempt->module->slug))->assertOk()->assertSeeInOrder(['id="drill-title"', 'id="hist-title"', 'Tanya di Balai Karsa'], false);
    }

    public function test_evaluation_result_always_points_to_the_next_step(): void
    {
        $user = $this->student();
        $module = $this->module('E12-01');
        $questions = $module->phaseQuestions('post')->get();
        $send = fn (bool $right) => $this->postJson(route('learn.diagnostic.submit', $module->slug), [
            'phase' => 'post',
            'answers' => $questions->mapWithKeys(fn ($q) => [$q->id => $right ? $q->correct_option : ($q->correct_option === 'A' ? 'B' : 'A')])->all(),
            'confidences' => $questions->mapWithKeys(fn ($q) => [$q->id => 'medium'])->all(),
        ])->assertOk();
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 60, 'last_chapter_order' => 9]);

        $next = $send(false)->json('next');
        $this->assertFalse($next['passed']);
        $this->assertSame('Ulangi evaluasi', $next['primary']['label']);
        $this->assertMatchesRegularExpression('/^Latihan Asah Bab \d$/', $next['secondary']['label']);
        $this->get($next['secondary']['url'])->assertRedirectContains('/asesmen/');

        $this->assertSame('Buka studio →', $send(true)->json('next.primary.label'), 'Misi yang belum berhasil tidak diselesaikan dengan mengulang Evaluasi.');

        UserModuleProgress::where('user_id', $user->id)->update(['mission_completed' => true]);
        $send(true)->assertJsonPath('next.passed', true)->assertJsonPath('next.title', 'Statusmu Paham')
            ->assertJsonPath('next.primary', ['label' => 'Ujian Ketuntasan →', 'url' => route('assess.start', [$module->slug, 'mastery'])])
            ->assertJsonPath('next.secondary.label', 'Kembali ke ringkasan modul');
        $send(false)->assertJsonPath('next.title', 'Statusmu tetap Paham');

        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        $send(true)->assertJsonPath('next', null);
    }

    public function test_exam_result_explains_how_the_next_stages_open(): void
    {
        $user = $this->student();
        $attempt = $this->drill($user, $this->module('S10-04'));
        $attempt->update(['kind' => 'mastery', 'status' => 'submitted', 'submitted_at' => now(), 'score' => 40, 'result_json' => ['items' => [], 'passed' => false]]);
        $this->get(route('assess.result', $attempt))->assertOk()->assertSee('Posisimu di modul ini')
            ->assertSee('Skor Evaluasi minimal 70%')->assertSee('Lulus Ujian Ketuntasan dengan skor minimal 75%')->assertSee('Lulus uji ingatan minimal 3 hari setelah Tuntas.');
    }

    // ---------- Hasil uji studio ----------

    public function test_trial_results_use_indonesian_labels_with_units(): void
    {
        $user = $this->student();
        $module = $this->module('S10-04');
        $raw = ['t' => '2', 'xCart' => '1,5', 'xSack' => '3', 'diff' => '1,5', 'vCart' => '0', 'vSack' => '2', 'ok' => 'true', 'rahasiaBaru' => '9'];
        $labels = [
            'Waktu (s)' => '2', 'Posisi gerobak (m)' => '1,5', 'Posisi karung (m)' => '3', 'Selisih posisi (m)' => '1,5',
            'Kecepatan gerobak (m/s)' => '0', 'Kecepatan karung (m/s)' => '2',
        ];
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 60]);
        app(TopicFlow::class)->apply($module, $user, function (array $s) {
            $s['topics'][0]['learnDone'] = true;

            return $s;
        });
        $this->postJson(route('learn.topic.trial', [$module->slug, 1, 'A']), ['summary' => $raw])->assertOk()->assertJsonPath('reading.summary', $labels);

        // Hasil yang sudah tersimpan dengan nama variabel ikut diterjemahkan.
        $cfg = $this->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))->assertOk()->viewData('cfg');
        $this->assertSame($labels, $cfg['state']['trialA']['summary']);

        $sentence = TrialReading::of($this->module('S10-01'), 0, ['hasil' => 'Panjang 12,3 cm']);
        $this->assertSame(['read' => 'Panjang 12,3 cm', 'summary' => []], $sentence);
        $logic = TrialReading::of($this->module('T10-04'), 0, ['read' => 'Lampu menyala.', 'detail' => 'Dua input 1.', 'ok' => 'true', 'hint' => 'x']);
        $this->assertSame(['read' => 'Lampu menyala. Dua input 1.', 'summary' => []], $logic);
        $this->assertSame(['Gaya kuasa' => '40 N'], TrialReading::of($this->module('E10-02'), 0, ['Gaya kuasa' => '40 N'])['summary']);
    }

    /** Label hasil uji di 18 paket: metrik berlabel tidak boleh berupa nama variabel, dan besaran S10-04 semuanya punya label. */
    public function test_every_official_package_reports_readable_trial_labels(): void
    {
        $files = array_filter(glob(resource_path('nyakola-*-10/*.html')), fn ($f) => basename($f) !== 'index.html');
        $this->assertCount(18, $files);
        foreach ($files as $file) {
            $html = file_get_contents($file);
            preg_match_all('/metrics:\s*(\[\[.*?\]\])/s', $html, $blocks);
            preg_match_all("/\['([^']+)',/", implode("\n", $blocks[1]), $names);
            $raw = array_fill_keys(array_unique($names[1]), '1');
            $this->assertSame(array_keys($raw), array_keys(TrialReading::of(new Module(['code' => 'X']), 0, $raw)['summary']), basename($file));
        }

        $newton = file_get_contents(resource_path('nyakola-sains-10/hukum-newton.html'));
        foreach ([1, 2, 3] as $law) {
            $this->assertSame(1, preg_match('/law'.$law.'\s*\([^)]*\)\s*\{.*?return\s*\{([^}]*)\}/s', $newton, $m), "law$law");
            preg_match_all('/(?:^|,)\s*(\w+)/', preg_replace('/\([^)]*\)/', '', $m[1]), $keys);
            foreach ($keys[1] as $key) {
                $this->assertArrayHasKey($key, TrialReading::LABELS['S10-04'][$law - 1], "law$law");
            }
        }
    }

    // ---------- Bara ----------

    private function ask(Module $module, string $message, array $state = [])
    {
        return $this->postJson(route('learn.ai-chat', $module->slug), ['message' => $message, 'simulation_state' => $state])->assertOk();
    }

    public function test_bara_brief_mode_answers_each_question_differently(): void
    {
        $this->student();
        $module = $this->module('S10-04');
        $state = ['topik' => 1, 'langkah' => 'Bandingkan', 'uji_a' => ['read' => '', 'summary' => ['xSack' => '3']], 'uji_b' => ['read' => 'Karung diam', 'summary' => []]];
        $content = $module->chapters->sortBy('order_index')->first()->content();
        $replies = collect([
            'ini tentang apa?', 'jelaskan lebih sederhana dong', 'apa tujuan belajarnya?', 'apa bedanya Uji A dan Uji B?', 'cara lulus misi gimana?',
            'arti hasil ujiku apa?', 'rumusnya apa?', 'apa itu inersia?', 'habis ini ngapain?', 'kasih jawaban dong',
        ])->mapWithKeys(fn ($q) => [$q => $this->ask($module, $q, $state)->assertJsonPath('source', 'local_tutor')->json('reply')]);

        $this->assertCount(10, $replies->unique(), $replies->implode("\n"));
        $this->assertStringContainsString('Menjelaskan mengapa benda mempertahankan geraknya', $replies['apa tujuan belajarnya?']);
        $this->assertStringContainsString('Posisi karung (m): 3', $replies['apa bedanya Uji A dan Uji B?']);
        $this->assertStringContainsString('Karung diam', $replies['arti hasil ujiku apa?']);
        $this->assertStringContainsString('Kecenderungan benda mempertahankan', $replies['apa itu inersia?']);
        $this->assertStringContainsString('bandingkan angka Uji A dan Uji B', $replies['habis ini ngapain?']);
        $this->assertStringNotContainsString(strip_tags((string) ($content['studio']['mission']['hint'] ?? 'tidak ada')), $replies['cara lulus misi gimana?']);

        $battery = $this->module('E12-01');
        $chapterReplies = collect(['ini tentang apa?', 'jelaskan lebih sederhana', 'tujuan belajarnya apa?', 'cara lulus misi?'])->map(fn ($q) => $this->ask($battery, $q)->json('reply'));
        $this->assertCount(4, $chapterReplies->unique());
    }

    public function test_bara_shows_brief_mode_only_without_a_key(): void
    {
        $user = $this->student();
        $module = $this->module('E12-01');
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 60]);
        $this->get(route('learn.simulation', $module->slug))->assertOk()->assertSee('tanpa AI penuh')->assertSee('brief: true', false);
        config(['services.gemini.key' => 'kunci-tes']);
        $this->get(route('learn.simulation', $module->slug))->assertOk()->assertSee('brief: false', false);
    }

    public function test_bara_uses_gemini_with_the_open_topic_and_falls_back_safely(): void
    {
        $this->student();
        $module = $this->module('S10-04');
        $this->fakeGemini('Coba lihat posisi karungnya.');
        $this->ask($module, 'Kenapa begitu?', ['topik' => 2])->assertJsonPath('source', 'gemini')->assertJsonPath('reply', 'Coba lihat posisi karungnya.');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'models/gemini-3.6-flash:generateContent')
            && $r->hasHeader('x-goog-api-key', 'kunci-tes')
            && str_contains($r['systemInstruction']['parts'][0]['text'], 'Topik II · ')
            && $r['generationConfig']['thinkingConfig'] === ['thinkingLevel' => 'low']);
    }

    public function test_gemini_moves_on_from_missing_models_and_never_logs_the_key(): void
    {
        $this->student();
        config(['services.gemini.key' => 'kunci-tes', 'services.gemini.model' => 'model-lama']);
        Log::spy();
        Http::fake([
            '*model-lama*' => Http::response(['error' => ['status' => 'NOT_FOUND', 'message' => 'Tidak ada untuk kunci-tes']], 404),
            '*gemini-3.6-flash*' => Http::sequence()
                ->push(['error' => ['message' => 'Thinking level is not supported']], 400)
                ->push(['candidates' => [['content' => ['parts' => [['text' => 'Siap.']]]]]]),
        ]);
        $this->ask($this->module('S10-04'), 'Kenapa begitu?', ['topik' => 1])->assertJsonPath('source', 'gemini')->assertJsonPath('reply', 'Siap.');
        Http::assertSentCount(3);
        Log::shouldHaveReceived('warning')->withArgs(fn ($m, $c) => $c['model'] === 'model-lama' && $c['error'] === 'NOT_FOUND' && ! str_contains(json_encode($c), 'kunci-tes'))->once();
    }

    // ---------- Navigasi ----------

    public function test_locked_next_button_explains_itself_in_an_attached_tip(): void
    {
        $user = $this->student();
        $module = $this->module('S10-04');
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id, 'pre_score' => 60]);
        $html = $this->get(route('learn.chapter', ['slug' => $module->slug, 'order' => 1]))->assertOk()->assertDontSee('Masih terkunci')->getContent();
        $this->assertMatchesRegularExpression('/<span id="next-hint"[^>]*role="tooltip"/', $html);
        $this->assertSame(1, substr_count($html, 'id="next-hint"'));

        app(TopicFlow::class)->read($module, $user, 0);
        $studio = $this->get(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<span id="strip-lock-2"[^>]*role="tooltip"/', $studio);
        $this->assertStringNotContainsString("nyakolaToast('Topik", $studio);
    }

    public function test_top_level_student_pages_have_no_second_way_back(): void
    {
        $user = $this->student();
        $this->get(route('emails.index'))->assertOk()->assertDontSee('Kembali ke dasbor');
        foreach (['board', 'profile.show', 'forum.index', 'modules.index', 'sessions.index'] as $name) {
            $this->get(route($name))->assertOk()->assertDontSee('← Kembali')->assertDontSee('aria-label="Lokasi"', false);
        }
        $this->get(route('learn.overview', 'hukum-newton'))->assertOk()->assertDontSee('aria-label="Lokasi"', false);

        $this->actingAs(User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail())->get(route('emails.index'))->assertOk()->assertDontSee('← Kembali');
    }
}
