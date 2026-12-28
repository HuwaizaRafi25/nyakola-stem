<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\LearningDay;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\AssessmentService;
use App\Services\LearningJourney;
use App\Services\PackageInspector;
use App\Services\PackageProgressService;
use App\Services\TopicFlow;
use App\Support\Curriculum;
use App\Support\JsLiteral;
use App\Support\DiagnosticGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Fondasi alur belajar: kurikulum, paket interaktif, onboarding, ujian, dan Studio Modul.
 */
class LearningCoreTest extends TestCase
{
    use RefreshDatabase;

    private const REFERENCE_PACKAGE = 'resources/nyakola-sains-10/hukum-newton.html';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]); // tanpa panggilan AI sungguhan saat tes
    }

    private function student(): User
    {
        return User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
    }

    private function newton(): Module
    {
        return Module::where('slug', 'hukum-newton')->firstOrFail();
    }

    // ---------- Kurikulum & paket ----------

    public function test_curriculum_seeder_publishes_every_grade_10_package_with_its_question_bank(): void
    {
        $packages = Module::where('delivery', 'package')->where('status', 'published')->orderBy('code')->get();

        $expected = array_keys(\Database\Seeders\CurriculumSeeder::PACKAGES);
        sort($expected);
        $this->assertCount(70, $expected);
        $this->assertSame($expected, $packages->pluck('code')->all());
        foreach ($packages as $m) {
            $this->assertSame((int) substr($m->code, 1, 2), $m->grade);
            $this->assertSame(Curriculum::strandFromLetter($m->code[0]), $m->strand, $m->code);
            $this->assertCount(3, $m->topicTitles());
            $bank = QuestionItem::where('module_id', $m->id)->where('review_status', 'verified');
            $total = (clone $bank)->count();
            $this->assertGreaterThanOrEqual(100, $total, $m->code.' butuh minimal 100 soal');
            $this->assertGreaterThanOrEqual(30, (int) round((clone $bank)->where('is_hots', true)->count() / $total * 100), $m->code.' butuh minimal 30% HOTS');
            $this->assertGreaterThanOrEqual(5, (clone $bank)->where('type', 'essay')->count(), $m->code.' butuh minimal 5 uraian');
        }

        // Seeder dijalankan di setiap deploy: impor ulang tidak boleh menggandakan soal.
        $before = QuestionItem::count();
        $this->seed(\Database\Seeders\CurriculumSeeder::class);
        $this->assertSame($before, QuestionItem::count());

        // E11-05 tetap modul bab dengan studio surya lengkapnya.
        $solar = Module::withCount('chapters')->where('slug', 'solar-cell-photovoltaic')->firstOrFail();
        $this->assertSame(['E11-05', 'native', 'solar_pv_3d', 5], [$solar->code, $solar->delivery, $solar->engine_type, $solar->chapters_count]);
        $bankTopics = QuestionItem::where('module_id', $solar->id)->where('source', 'nyakola')->pluck('topic_index')->countBy();
        $this->assertSame([0, 1, 2, 3, 4], $bankTopics->keys()->sort()->values()->all());
        $this->assertTrue($bankTopics->every(fn ($n) => $n >= 8), 'Setiap bab E11-05 butuh minimal 8 soal bank.');
        // Setiap slot peta kurikulum terisi tepat sekali (terbit, diklaim mentor, atau belum diklaim).
        $slots = Module::whereNotNull('grade')->pluck('code');
        $this->assertCount(72, $slots);
        $this->assertCount(72, $slots->unique());
        // 70 paket resmi + 2 modul bab resmi (E11-05, E12-01) terbit penuh mengisi 72 slot peta kurikulum; draf Mikrohidro di luar peta.
        $published = Module::whereNotNull('grade')->where('status', 'published')->count();
        $nonComingSoon = Module::whereNotNull('grade')->where('status', '!=', 'coming_soon')->count();
        $this->assertSame(72, $published);
        $this->assertSame(72 - $nonComingSoon, Module::where('status', 'coming_soon')->whereNotNull('grade')->count());
    }

    public function test_js_literal_parser_reads_data_without_executing_code(): void
    {
        $value = JsLiteral::parse("{ a: 1, 'b': [true, null, \"x\"], c: `y`, /* komentar */ d: -2.5, }");
        $this->assertSame(['a' => 1, 'b' => [true, null, 'x'], 'c' => 'y', 'd' => -2.5], $value);

        $this->expectException(\Throwable::class);
        JsLiteral::parse('{ a: alert(1) }');
    }

    public function test_package_inspector_accepts_the_reference_module_and_rejects_random_html(): void
    {
        $inspector = app(PackageInspector::class);

        $report = $inspector->inspect(File::get(base_path(self::REFERENCE_PACKAGE)));
        $this->assertTrue($report['ok']);
        $this->assertCount(3, $report['topics']);
        $this->assertSame(['diagnostik' => 5, 'latihan' => 15, 'evaluasi' => 10], $report['counts']);

        $bad = $inspector->inspect('<html><body><script>const LESSONS = [];</script></body></html>');
        $this->assertFalse($bad['ok']);
        $this->assertNotEmpty($bad['errors']);
    }

    public function test_guest_can_open_a_package_module_without_signing_up(): void
    {
        $this->get(route('learn.overview', 'hukum-newton'))->assertOk()->assertSee('Coba sekarang, tanpa daftar');
        $this->get(route('learn.diagnostic', 'hukum-newton'))->assertOk();
        // Alamat lama pemutar dan berkas paket mengarah ke ringkasan modul.
        $this->get(route('learn.player', 'hukum-newton'))->assertRedirect(route('learn.overview', 'hukum-newton'));
        $this->get('/sains/10/hukum-newton.html')->assertRedirect(route('learn.overview', 'hukum-newton'));
    }

    // ---------- Progres paket ----------

    private function packageState(Module $module, bool $allCorrect, string $conf = 'high', bool $missions = true): array
    {
        $items = QuestionItem::where('module_id', $module->id)->get();
        $bucket = function (string $phase) use ($items, $allCorrect, $conf) {
            $answers = [];
            $confs = [];
            foreach ($items->where('origin_phase', $phase) as $q) {
                $idx = ord($q->answer_json['key']) - 65;
                $answers[$q->external_id] = $allCorrect ? $idx : ($idx + 1) % count($q->options_json);
                $confs[$q->external_id] = $conf;
            }

            return ['answers' => $answers, 'conf' => $confs, 'done' => true, 'idx' => 0];
        };

        $topics = [];
        foreach (range(0, 2) as $k) {
            $quiz = $items->where('origin_phase', 'latihan')->where('topic_index', $k);
            $topics[] = [
                'learnDone' => true, 'mentorWatched' => true, 'trialA' => 1, 'trialB' => 2, 'cmpChecked' => true,
                'missionPassed' => $missions, 'missionTries' => 1, 'refChecked' => true,
                'quizAns' => $quiz->mapWithKeys(fn ($q) => [$q->external_id => ord($q->answer_json['key']) - 65])->all(),
                'quizChecked' => $quiz->mapWithKeys(fn ($q) => [$q->external_id => true])->all(),
            ];
        }

        return ['mainStage' => 4, 'diag' => $bucket('diagnostik'), 'post' => $bucket('evaluasi'), 'topics' => $topics,
            // Nilai palsu dari klien harus diabaikan server.
            'score' => 100, 'passed' => true];
    }

    public function test_server_recomputes_package_scores_and_ignores_stored_claims(): void
    {
        $module = $this->newton();
        $student = $this->student();
        $flow = app(TopicFlow::class);
        $summary = fn ($progress) => app(PackageProgressService::class)->summary($progress);

        // State memuat klaim palsu (score 100, passed true); skor tetap dihitung dari jawaban.
        $progress = $flow->apply($module, $student, fn () => $this->packageState($module, false, 'low'));
        $this->assertSame(0, (int) $progress->post_score);
        $this->assertFalse((bool) $progress->module_passed);
        $this->assertFalse($summary($progress)['passed']);

        $progress = $flow->apply($module, $student, fn () => $this->packageState($module, true));
        $this->assertTrue($summary($progress)['passed']);
        $this->assertSame('paham', $summary($progress)['stage']);
        $this->assertSame(3, (int) $progress->fresh()->topics_done);
    }

    public function test_module_does_not_pass_without_all_missions(): void
    {
        $module = $this->newton();
        $progress = app(TopicFlow::class)->apply($module, $this->student(), fn () => $this->packageState($module, true, 'high', false));

        $this->assertFalse((bool) $progress->module_passed);
    }

    public function test_staff_preview_and_guests_never_write_progress(): void
    {
        $module = $this->newton();
        $trial = route('learn.topic.trial', [$module->slug, 1, 'A']);
        // Akun contoh sudah punya progres di modul ini; yang diuji: tamu dan staf tidak menambah atau mengubahnya.
        $snapshot = fn () => UserModuleProgress::where('module_id', $module->id)->orderBy('id')->get()->toArray();
        $before = $snapshot();

        // Tamu mengikuti urutan yang sama dengan siswa, tetapi langkahnya hanya diingat di sesi.
        $this->postJson($trial, ['summary' => []])->assertStatus(409);
        $this->withCredentials()->withCookie(DiagnosticGate::COOKIE, (string) $module->id);
        $this->post(route('learn.topic.read', [$module->slug, 1]))->assertRedirect(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]));
        $this->postJson($trial, ['summary' => []])->assertOk();

        $this->actingAs(User::where('role', 'mentor')->firstOrFail());
        $this->post(route('learn.topic.read', [$module->slug, 1]))
            ->assertRedirect(route('learn.simulation', ['slug' => $module->slug, 'topik' => 1]));
        $this->postJson($trial, ['summary' => []])->assertOk();

        $this->assertSame($before, $snapshot());
    }

    public function test_learning_day_counts_real_steps_not_just_opening_the_module(): void
    {
        $student = $this->student();
        $module = Module::where('slug', 'vektor')->firstOrFail();
        LearningDay::where('user_id', $student->id)->delete();

        $this->actingAs($student)->get(route('learn.overview', $module->slug))->assertOk();
        $this->get(route('learn.diagnostic', $module->slug))->assertOk();
        $this->assertSame(0, LearningDay::where('user_id', $student->id)->count());

        $items = QuestionItem::where('module_id', $module->id)->where('source', 'package')->where('origin_phase', 'diagnostik')->orderBy('id')->get();
        $this->postJson(route('learn.diagnostic.submit', $module->slug), [
            'phase' => 'pre', 'answers' => $items->mapWithKeys(fn ($q) => [$q->id => $q->answer_json['key']])->all(), 'confidences' => $items->mapWithKeys(fn ($q) => [$q->id => 'medium'])->all(),
        ])->assertOk();
        $this->assertSame(1, LearningDay::where('user_id', $student->id)->count());
    }

    // ---------- Onboarding & langkah berikutnya ----------

    public function test_new_student_is_onboarded_before_the_dashboard(): void
    {
        $galih = User::where('role', 'student')->whereNull('onboarded_at')->firstOrFail();

        $this->actingAs($galih)->get('/dashboard')->assertRedirect(route('onboarding.show'));
        $this->actingAs($galih)->get(route('onboarding.show'))->assertOk()
            ->assertSee('Kamu sekarang di jenjang mana?')
            ->assertSee('Apa yang paling sering membuatmu berhenti belajar?');

        $this->actingAs($galih)->post(route('onboarding.store'), [
            'grade' => 10, 'school' => 'smk', 'goal' => 'kejar', 'focus_strand' => 'science',
            'confidence' => ['science' => 'bingung', 'technology' => 'lumayan', 'engineering' => 'lumayan', 'mathematics' => 'yakin'],
            'obstacles' => ['sendirian', 'takut_salah'], 'daily_goal' => 20,
        ])->assertRedirect(route('dashboard'));

        $galih->refresh();
        $this->assertSame(10, $galih->grade);
        $this->assertSame(20, (int) $galih->daily_goal);
        $this->assertSame('kejar', $galih->profile('goal'));
        $this->assertFalse((bool) $galih->leaderboard_visible, 'Yang takut dinilai tidak langsung tampil di Papan Pekan.');
        $this->assertTrue(\App\Support\LearnerProfile::slowPace($galih), 'Bingung di rumpun fokus menyalakan mode pelan.');
        $this->assertNotNull($galih->onboarded_at);

        $this->actingAs($galih)->get('/dashboard')->assertOk()
            ->assertSee('Langkah pertamamu')
            ->assertSee('S10-01')
            ->assertDontSee('Belajar bareng')
            ->assertDontSee('Sedang disusun');
    }

    public function test_next_step_asks_for_a_recall_exam_after_the_spacing_gap(): void
    {
        $student = $this->student();
        $module = $this->newton();
        UserModuleProgress::updateOrCreate(['user_id' => $student->id, 'module_id' => $module->id], [
            'module_passed' => true, 'mastery_level' => 'nyakola_tuntas', 'mastered_at' => now()->subDays(4), 'last_chapter_order' => 4,
        ]);

        $step = app(LearningJourney::class)->nextStep($student);

        $this->assertSame('recall', $step['kind']);
        $this->assertSame(route('assess.start', [$module->slug, 'mastery']), $step['url']);
    }

    public function test_dashboard_map_follows_the_chosen_grade_and_offers_foundations(): void
    {
        $student = $this->student();
        $student->update(['grade' => 12]);
        $page = $this->actingAs($student)->get('/dashboard')->assertOk()
            ->assertSeeInOrder(['Peta belajarmu', 'Kelas 12', 'Ingin belajar kelas lain?', 'Lihat semua modul'])
            ->assertSee(route('modules.index', ['kelas' => 0]))
            ->assertDontSee('aria-label="Pilih kelas"', false);

        // Peta memuat modul kelas siswa ditambah modul kelas lain yang sudah dimulainya.
        $progressIds = UserModuleProgress::where('user_id', $student->id)->pluck('module_id')->all();
        $map = $page->viewData('mapModules');
        $this->assertNotEmpty($map->where('grade', 12));
        $this->assertTrue($map->every(fn ($m) => (int) $m->grade === 12 || in_array($m->id, $progressIds)));

        // Kelas 12 sudah punya 27 modul terbit sehingga bagian fondasi tidak tampil.
        $this->assertEmpty($page->viewData('foundationModules'));

        // Bila modul di kelas siswa masih sedikit (<4), peta menawarkan fondasi dari kelas sebelumnya yang belum dimulai.
        Module::where('grade', 12)->where('code', '!=', 'E12-01')->update(['status' => 'draft']);
        $sparse = $this->actingAs($student)->get('/dashboard')->assertOk();
        $foundation = $sparse->viewData('foundationModules');
        $this->assertNotEmpty($foundation);
        $this->assertTrue($foundation->every(fn ($m) => (int) $m->grade < 12 && ! in_array($m->id, $progressIds)));
        $sparse->assertSee('Fondasi dari kelas sebelumnya');
    }

    public function test_dashboard_hides_cards_until_they_have_data(): void
    {
        $student = $this->student();
        $student->update(['learner_profile_json' => ['obstacles' => ['lupa']]]);
        UserModuleProgress::where('user_id', $student->id)->update(['mastered_at' => null, 'durable_at' => null]);
        AssessmentAttempt::where('user_id', $student->id)->delete();

        $this->actingAs($student)->get('/dashboard')->assertOk()
            ->assertDontSee('Diuji ulang supaya melekat')
            ->assertDontSee('Ketepatan keyakinan');

        $module = $this->newton();
        $progress = UserModuleProgress::updateOrCreate(['user_id' => $student->id, 'module_id' => $module->id], [
            'module_passed' => true, 'mastery_level' => 'nyakola_tuntas', 'mastered_at' => now()->subDay(), 'last_chapter_order' => 4,
        ]);
        $this->get('/dashboard')->assertDontSee('Diuji ulang supaya melekat');

        $progress->update(['mastered_at' => now()->subDays(4)]);
        AssessmentAttempt::create([
            'user_id' => $student->id, 'module_id' => $module->id, 'kind' => 'drill', 'status' => 'submitted', 'submitted_at' => now(),
            'item_ids_json' => [], 'result_json' => ['items' => array_fill(0, 8, ['id' => 0, 'correct' => true, 'confidence' => 'high'])],
        ]);
        $this->get('/dashboard')->assertOk()
            ->assertSee('Diuji ulang supaya melekat')
            ->assertSee(route('assess.start', [$module->slug, 'mastery']))
            ->assertSeeInOrder(['Ketepatan keyakinan', '100%']);
    }

    public function test_mastery_exam_is_not_offered_when_the_bank_is_too_small(): void
    {
        $solar = Module::where('slug', 'solar-cell-photovoltaic')->firstOrFail();
        QuestionItem::where('module_id', $solar->id)->orderBy('id')->skip(5)->take(1000)->get()->each->delete();

        $this->actingAs($this->student())
            ->get(route('assess.start', ['solar-cell-photovoltaic', 'mastery']))
            ->assertRedirect(route('learn.overview', 'solar-cell-photovoltaic'));
    }

    // ---------- Ujian ----------

    private function startMastery(User $student): AssessmentAttempt
    {
        // Ujian Ketuntasan hanya terbuka untuk siswa yang sudah Paham.
        UserModuleProgress::updateOrCreate(
            ['user_id' => $student->id, 'module_id' => $this->newton()->id],
            ['pre_score' => 60, 'post_score' => 90, 'module_passed' => true, 'mastery_level' => 'nyakola_tuntas']
        );
        $this->actingAs($student)->get(route('assess.start', ['hukum-newton', 'mastery']))->assertRedirect();

        return AssessmentAttempt::where('user_id', $student->id)->latest('id')->firstOrFail();
    }

    /** Jawaban benar untuk tipe soal apa pun (uraian: jawaban model, yang dinilai "menunggu" tanpa Gemini). */
    private function correctAnswer(QuestionItem $item): mixed
    {
        $key = $item->answer_json;

        return match ($item->type) {
            'multi' => $key['keys'],
            'short' => $key['accepted'][0] ?? (string) $key['numeric'],
            'essay' => $key['model_answer'],
            default => $key['key'],
        };
    }

    private function wrongAnswer(QuestionItem $item): mixed
    {
        $keys = array_column($item->options_json ?? [], 'key');

        return match ($item->type) {
            'multi' => [collect($keys)->first(fn ($k) => ! in_array($k, $item->answer_json['keys'], true))],
            'short' => '987654',
            'essay' => 'tidak tahu',
            default => collect($keys)->first(fn ($k) => $k !== $item->answer_json['key']),
        };
    }

    private function answerAll(AssessmentAttempt $attempt, callable $choose, string $confidence): void
    {
        foreach ($attempt->item_ids_json as $entry) {
            $item = QuestionItem::find($entry['id']);
            $this->postJson(route('assess.respond', $attempt), [
                'item_id' => $item->id, 'answer' => $choose($item), 'confidence' => $confidence,
            ])->assertOk();
        }
    }

    public function test_exam_page_never_leaks_answer_keys_and_shuffles_options_per_attempt(): void
    {
        $student = $this->student();
        $attempt = $this->startMastery($student);

        $this->assertCount(AssessmentService::MASTERY_SIZE, $attempt->item_ids_json);
        $html = $this->actingAs($student)->get(route('assess.show', $attempt))->assertOk()->getContent();
        $this->assertStringNotContainsString('answer_json', $html);
        $this->assertStringNotContainsString('"explanation"', $html);

        // Urutan ujian acak, dan soal isian/uraian tidak punya opsi. Periksa soal pertama yang punya.
        $index = collect($attempt->item_ids_json)->search(fn ($e) => ! empty(QuestionItem::find($e['id'])->options_json));
        $entry = $attempt->item_ids_json[$index];
        $client = app(AssessmentService::class)->clientItems($attempt)[$index];
        $original = array_column(QuestionItem::find($entry['id'])->options_json, 'key');
        $this->assertSame(array_map(fn ($i) => $original[$i], $entry['perm']), array_column($client['options'], 'key'));
    }

    public function test_correct_confident_answers_make_the_module_tuntas(): void
    {
        $student = $this->student();
        $attempt = $this->startMastery($student);
        $this->answerAll($attempt, fn ($item) => $this->correctAnswer($item), 'high');

        $this->postJson(route('assess.submit', $attempt))->assertOk()->assertJsonPath('redirect', route('assess.result', $attempt));

        $attempt->refresh();
        $this->assertSame(100, (int) $attempt->score);
        $this->assertTrue($attempt->result_json['passed']);
        $this->assertNotNull(UserModuleProgress::where('user_id', $student->id)->where('module_id', $this->newton()->id)->value('mastered_at'));
        $this->get(route('assess.result', $attempt))->assertOk()->assertSee('Tuntas');
    }

    public function test_one_confident_wrong_answer_blocks_tuntas_even_with_a_high_score(): void
    {
        $student = $this->student();
        $attempt = $this->startMastery($student);
        $first = $attempt->item_ids_json[0]['id'];
        $this->answerAll($attempt, function ($item) use ($first) {
            return $item->id === $first ? $this->wrongAnswer($item) : $this->correctAnswer($item);
        }, 'high');

        $this->postJson(route('assess.submit', $attempt))->assertOk();

        $attempt->refresh();
        $this->assertGreaterThanOrEqual(90, (int) $attempt->score);
        $this->assertFalse($attempt->result_json['passed']);
        $this->assertNotEmpty($attempt->result_json['critical']);
    }

    public function test_drill_gives_feedback_per_item_but_mastery_does_not(): void
    {
        $student = $this->student();
        UserModuleProgress::updateOrCreate(['user_id' => $student->id, 'module_id' => $this->newton()->id], ['pre_score' => 60]);
        $this->actingAs($student)->get(route('assess.start', ['hukum-newton', 'drill']).'?topik=2')->assertRedirect();
        $drill = AssessmentAttempt::where('user_id', $student->id)->where('kind', 'drill')->firstOrFail();
        $this->assertSame(1, $drill->topic_index);

        $item = QuestionItem::whereIn('id', collect($drill->item_ids_json)->pluck('id'))->where('type', '!=', 'essay')->firstOrFail();
        $this->postJson(route('assess.respond', $drill), ['item_id' => $item->id, 'answer' => $this->correctAnswer($item), 'confidence' => 'medium'])->assertOk();
        $this->postJson(route('assess.check', [$drill, $item]))->assertOk()->assertJsonPath('feedback.correct', true);

        $mastery = $this->startMastery($student);
        $mItem = QuestionItem::find($mastery->item_ids_json[0]['id']);
        $this->postJson(route('assess.check', [$mastery, $mItem]))->assertForbidden();
    }

    public function test_students_cannot_open_or_answer_someone_elses_attempt(): void
    {
        $attempt = $this->startMastery($this->student());
        $other = User::where('role', 'student')->where('id', '!=', $this->student()->id)->firstOrFail();
        $itemId = $attempt->item_ids_json[0]['id'];

        $this->actingAs($other)->get(route('assess.show', $attempt))->assertForbidden();
        $this->actingAs($other)->postJson(route('assess.respond', $attempt), ['item_id' => $itemId, 'answer' => 'A'])->assertForbidden();
    }

    public function test_fast_autosaves_do_not_exhaust_the_submit_rate_limit(): void
    {
        $student = $this->student();
        $attempt = $this->startMastery($student);
        $itemId = $attempt->item_ids_json[0]['id'];

        $this->answerAll($attempt, fn ($item) => $this->correctAnswer($item), 'medium');
        foreach (range(1, 30) as $i) {
            $this->postJson(route('assess.respond', $attempt), ['item_id' => $itemId, 'answer' => 'A', 'time_ms' => $i])->assertOk();
        }

        $this->postJson(route('assess.submit', $attempt))->assertOk();
    }

    // ---------- Studio Modul ----------

    /** Paket unggahan tes ditulis ke folder sementara, bukan ke storage pengembang. */
    private function isolateStorage(): string
    {
        $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nyakola-test-'.uniqid();
        File::ensureDirectoryExists($dir.'/app');
        $this->app->useStoragePath($dir);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($dir));

        return $dir;
    }

    public function test_mentor_takes_a_slot_from_identity_to_published_module(): void
    {
        $storage = $this->isolateStorage();
        $mentor = User::where('role', 'mentor')->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($mentor);

        $this->get(route('mentor.studio.create'))->assertOk()->assertSee('Modul di luar peta');
        $this->post(route('mentor.studio.store'), ['mode' => 'luar', 'grade' => 12, 'strand' => 'technology', 'title' => 'AI Terapan'])->assertRedirect();
        $module = Module::where('code', 'T12-07')->firstOrFail();
        $this->assertSame('draft', $module->status);
        $this->assertSame($mentor->id, $module->author_id);

        // Belum siap: tidak bisa diajukan.
        $this->post(route('mentor.studio.submit', $module))->assertRedirect();
        $this->assertSame('draft', $module->fresh()->status);

        $this->post(route('mentor.studio.identity', $module), [
            'title' => 'Artificial Intelligence (AI)',
            'subtitle' => 'Memecah masalah, mengenali pola, dan merumuskan langkah.',
            'mystery_hook' => 'Bagaimana koperasi sekolah menyiapkan 300 paket alat tulis dalam satu jam?',
            'summary' => 'Kamu belajar dekomposisi, pengenalan pola, dan abstraksi.',
            'goals' => ['Memecah masalah menjadi langkah kecil.', 'Mengenali pola dari data.'],
        ])->assertRedirect();

        $upload = UploadedFile::fake()->createWithContent('modul.html', File::get(base_path(self::REFERENCE_PACKAGE)));
        $this->post(route('mentor.studio.package', $module), ['package' => $upload])->assertRedirect();
        $module->refresh();
        $this->assertSame('package', $module->delivery);
        $this->assertFileExists($storage.'/app/modules/'.$module->slug.'/index.html');
        $this->assertSame(30, QuestionItem::where('module_id', $module->id)->count());

        $this->post(route('mentor.studio.questions.store', $module), [
            'type' => 'essay', 'topic' => 0, 'level' => 'C4', 'difficulty' => 2,
            'stem' => 'Jelaskan mengapa penumpang terdorong ke depan saat angkot mengerem mendadak.',
            'model_answer' => 'Tubuh mempertahankan keadaan geraknya (inersia).',
            'rubric' => "Menyebut inersia\nMenjelaskan perbedaan gerak tubuh dan angkot",
            'explanation' => 'Hukum I Newton tentang kelembaman.',
        ])->assertRedirect();
        $this->assertTrue(QuestionItem::where('module_id', $module->id)->where('type', 'essay')->where('is_hots', true)->exists());

        // Bank tambahan dan materi pendalaman adalah saran kualitas yang tetap bisa diunggah sebelum diajukan.
        $bank = UploadedFile::fake()->createWithContent('bank.json', File::get(database_path('data/bank/S10-04.json')));
        $this->post(route('mentor.studio.questions.import', $module), ['bank' => $bank])->assertRedirect()->assertSessionHas('import_report.ok', true);
        $extra = UploadedFile::fake()->createWithContent('materi.json', File::get(resource_path('nyakola-sains-10/extra/hukum-newton.json')));
        $this->post(route('mentor.studio.extra', $module), ['extra' => $extra])->assertRedirect()->assertSessionHas('extra_report.ok', true);

        $this->post(route('mentor.studio.submit', $module))->assertRedirect();
        $this->assertSame('pending_review', $module->fresh()->status);

        // Admin wajib menyatakan sudah meninjau isinya.
        $this->actingAs($admin)->post(route('admin.modules.approve', $module))->assertSessionHasErrors('tinjauan');
        $this->assertSame('pending_review', $module->fresh()->status);
        $this->post(route('admin.modules.approve', $module), ['tinjauan' => '1', 'pengajuan' => $module->fresh()->internal('pengajuan')['nomor']])->assertRedirect();
        $this->assertSame('published', $module->fresh()->status);
    }

    public function test_studio_rejects_invalid_packages_and_other_mentors(): void
    {
        $this->isolateStorage();
        $mentor = User::where('role', 'mentor')->firstOrFail();
        $this->actingAs($mentor)->post(route('mentor.studio.store'), ['mode' => 'luar', 'grade' => 12, 'strand' => 'mathematics', 'title' => 'Pemodelan Lanjutan'])->assertRedirect();
        $module = Module::where('code', 'M12-07')->firstOrFail();

        $bad = UploadedFile::fake()->createWithContent('modul.html', '<html><body>bukan paket</body></html>');
        $this->post(route('mentor.studio.package', $module), ['package' => $bad])->assertRedirect()->assertSessionHas('upload_report.ok', false);
        $this->assertNull($module->fresh()->package_path);

        $intruder = User::create(['name' => 'Mentor Lain', 'email' => 'lain@nyakola.id', 'password' => 'rahasia123', 'role' => 'mentor']);
        $this->actingAs($intruder)->get(route('mentor.studio.show', $module))->assertForbidden();

        $this->actingAs(User::where('role', 'admin')->first())->post(route('admin.modules.approve', $module->fresh()), ['tinjauan' => '1'])->assertStatus(422);
        $this->assertNotSame('published', $module->fresh()->status);
    }

    public function test_a_taken_code_cannot_be_claimed_twice(): void
    {
        $this->actingAs(User::where('role', 'mentor')->firstOrFail())
            ->post(route('mentor.studio.store'), ['code' => 'S10-04', 'title' => 'Hukum Newton lagi'])
            ->assertSessionHasErrors('code');
    }
}
