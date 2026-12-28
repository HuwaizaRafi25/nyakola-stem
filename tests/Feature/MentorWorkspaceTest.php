<?php

namespace Tests\Feature;

use App\Models\AssessmentAttempt;
use App\Models\DiagnosticQuestion;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Models\UserQuestionAttempt;
use App\Services\AssessmentService;
use App\Services\ClassInsights;
use App\Services\ModuleReadiness;
use App\Services\NyakolaSystemService;
use App\Support\Curriculum;
use App\Support\ModulePrompt;
use App\Support\StaffLabel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Ruang mentor dan Studio Modul: modul milik sendiri, satu sumber angka, prompt terisi, dan draf soal AI. */
class MentorWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private User $mentor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mentor = User::factory()->create(['role' => 'mentor']);
        $this->actingAs($this->mentor);
    }

    private function draftModule(array $override = []): Module
    {
        return Module::create($override + [
            'code' => 'S11-91', 'slug' => 'modul-uji-mentor', 'title' => 'Bunyi angklung', 'grade' => 11, 'strand' => 'science', 'category' => 'Sains',
            'subtitle' => 'Mengapa nada bisa berbeda', 'summary' => 'Getaran, frekuensi, dan nada.', 'mystery_hook' => 'Mengapa tabung pendek bernada $tinggi?',
            'learning_goals_json' => ['Menghitung frekuensi', 'Memprediksi nada'], 'status' => 'draft', 'delivery' => 'package',
            'engine_type' => 'interactive_diagram', 'author_id' => $this->mentor->id,
        ]);
    }

    // ---------- Modul yang kamu susun ----------

    public function test_module_card_lists_only_own_modules_in_every_status(): void
    {
        $this->get(route('mentor.dashboard'))->assertOk()->assertSee('Kamu belum menyusun modul')
            ->assertSee('Lihat modul lain sebagai referensi di Katalog →');

        $labels = ['draft' => 'Draf', 'pending_review' => 'Menunggu tinjauan', 'published' => 'Terbit'];
        foreach (array_keys($labels) as $i => $status) {
            $this->draftModule(['code' => 'S11-8'.$i, 'slug' => 'milikku-'.$i, 'title' => 'Milikku '.$i, 'status' => $status]);
        }
        $this->draftModule(['code' => 'S11-85', 'slug' => 'revisi', 'title' => 'Milikku revisi', 'revision_note' => 'Perbaiki misi topik II.']);
        $this->draftModule(['code' => 'S11-86', 'slug' => 'orang-lain', 'title' => 'Milik orang lain', 'author_id' => User::factory()->create(['role' => 'mentor'])->id]);

        $response = $this->get(route('mentor.dashboard'))->assertOk();
        $this->assertEqualsCanonicalizing(['Milikku 0', 'Milikku 1', 'Milikku 2', 'Milikku revisi'], $response->viewData('myModules')->pluck('title')->all());
        $response->assertSeeInOrder(array_merge(['Modul yang kamu susun'], []))->assertSee('Perlu revisi')->assertSee('Perbaiki misi topik II.')
            ->assertDontSee('Milik orang lain')->assertDontSee('format lama');
        foreach ($labels as $label) {
            $response->assertSee($label);
        }
    }

    // ---------- Satu sumber angka ----------

    public function test_cards_csv_and_misconceptions_count_the_same_answers(): void
    {
        UserQuestionAttempt::query()->delete();
        AssessmentAttempt::query()->delete();
        UserModuleProgress::query()->delete();
        $student = User::factory()->create(['role' => 'student', 'name' => 'Nama Rahasia', 'institution' => 'Sekolah Rahasia']);

        // 1. Modul bab: satu jawaban Evaluasi, yakin tapi keliru.
        $chapterModule = Module::where('code', 'E11-05')->firstOrFail();
        $chapter = [
            'module_id' => $chapterModule->id, 'diagnostic_question_id' => $chapterModule->diagnosticQuestions()->firstOrFail()->id, 'phase' => 'post',
            'selected_option' => 'A', 'is_correct' => false, 'confidence_level' => 'high', 'cbm_quadrant' => 'critical_misconception',
            'misconception_tag' => 'ARUS', 'misconception_title' => 'Arus habis terpakai',
        ];
        UserQuestionAttempt::create($chapter + ['user_id' => $student->id]);
        UserQuestionAttempt::create($chapter + ['user_id' => $this->mentor->id]); // pratinjau staf tidak dihitung

        // 2. Modul topik: Cek awal selesai dengan satu benar dan satu salah; Evaluasi belum dikirim.
        $topicModule = Module::where('code', 'S10-04')->firstOrFail();
        $diag = QuestionItem::where('module_id', $topicModule->id)->where('origin_phase', 'diagnostik')->where('source', 'package')->take(2)->get();
        $wrong = collect($diag[1]->options_json)->firstWhere(fn ($o) => $o['key'] !== $diag[1]->answer_json['key'])['key'];
        UserModuleProgress::create(['user_id' => $student->id, 'module_id' => $topicModule->id, 'package_state_json' => json_encode([
            'diag' => ['done' => true, 'answers' => [$diag[0]->external_id => $diag[0]->answer_json['key'], $diag[1]->external_id => $wrong], 'conf' => [$diag[0]->external_id => 'high', $diag[1]->external_id => 'low']],
            'post' => ['done' => false, 'answers' => ['E1' => 'A'], 'conf' => ['E1' => 'high']],
        ])]);

        // 3. Ujian Ketuntasan dihitung, uraian yang tidak dinilai dan Latihan Asah tidak.
        $exam = QuestionItem::where('module_id', $topicModule->id)->where('type', 'mcq')->firstOrFail();
        $row = ['id' => $exam->id, 'correct' => false, 'quadrant' => 'critical_misconception', 'confidence' => 'high', 'concept' => 'T1-inersia', 'why_chosen' => 'Mengira gaya habis'];
        foreach (['mastery', 'drill'] as $kind) {
            AssessmentAttempt::create(['user_id' => $student->id, 'module_id' => $topicModule->id, 'kind' => $kind, 'status' => 'submitted', 'submitted_at' => now(), 'started_at' => now(),
                'item_ids_json' => [], 'responses_json' => [], 'score' => 40, 'result_json' => ['passed' => false, 'items' => [$row, ['id' => $exam->id, 'correct' => null, 'quadrant' => null]]]]);
        }

        $summary = app(ClassInsights::class)->summary();
        $this->assertSame(['mastery' => 1, 'lucky_guess' => 0, 'knowledge_gap' => 1, 'critical_misconception' => 2], array_replace(['mastery' => 0, 'lucky_guess' => 0, 'knowledge_gap' => 0, 'critical_misconception' => 0], $summary['quadrants']));
        $this->assertSame(3, $summary['misconceptions']->sum('total'));
        $this->assertSame(1, $summary['tricky']->first()['n']);
        $this->assertSame([1, 40], [$summary['exams']->first()['attempts'], $summary['exams']->first()['avg']]);

        $csv = $this->get(route('mentor.export-cbm'))->assertOk()->streamedContent();
        $lines = array_filter(explode("\n", trim($csv)));
        $this->assertCount(1 + $summary['answers'], $lines);
        foreach (['Cek awal', 'Evaluasi', 'Ujian Ketuntasan', 'E11-05', 'S10-04'] as $text) {
            $this->assertStringContainsString($text, $csv);
        }

        // Mentor ini tidak menyusun modulnya: identitas siswa tidak ikut.
        $this->assertStringNotContainsString('Nama Rahasia', $csv);
        $this->assertStringNotContainsString('Sekolah Rahasia', $csv);
        $this->assertMatchesRegularExpression('/Siswa [0-9A-F]{8}/', $csv);
        $this->get(route('mentor.dashboard'))->assertOk()->assertSee(ClassInsights::SOURCE_NOTE)->assertDontSee('Nama Rahasia')->assertDontSee('modul bab yang kamu susun');

        // Penyusun modul melihat nama di modulnya; admin melihat semuanya.
        $topicModule->update(['author_id' => $this->mentor->id]);
        $this->assertSame(3, substr_count($this->get(route('mentor.export-cbm'))->streamedContent(), 'Nama Rahasia'));
        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail());
        $this->assertSame(4, substr_count($this->get(route('mentor.export-cbm'))->streamedContent(), 'Nama Rahasia'));
    }

    public function test_unpublished_modules_are_outside_the_numbers(): void
    {
        $module = Module::where('code', 'E11-05')->firstOrFail();
        $before = app(ClassInsights::class)->summary()['answers'];
        UserQuestionAttempt::create([
            'user_id' => User::factory()->create(['role' => 'student'])->id, 'module_id' => $module->id, 'diagnostic_question_id' => $module->diagnosticQuestions()->firstOrFail()->id,
            'phase' => 'pre', 'selected_option' => 'A', 'is_correct' => true, 'confidence_level' => 'high', 'cbm_quadrant' => 'mastery',
        ]);
        $this->assertSame($before + 1, app(ClassInsights::class)->summary()['answers']);
        $module->update(['status' => 'draft']);
        $this->assertLessThanOrEqual($before, app(ClassInsights::class)->summary()['answers']);
    }

    // ---------- Tautan kembali dan istilah ----------

    public function test_staff_pages_have_no_duplicate_back_links_or_technical_terms(): void
    {
        $module = $this->draftModule();
        $chapterModule = Module::where('code', 'E12-01')->firstOrFail();
        $chapterModule->update(['author_id' => $this->mentor->id]);
        $pages = [route('mentor.dashboard'), route('mentor.studio.create'), route('mentor.studio.show', $module), route('emails.index')];
        foreach ([$this->mentor, User::where('email', 'admin@nyakola.id')->firstOrFail()] as $user) {
            $this->actingAs($user);
            $all = $user->isAdmin() ? array_merge($pages, [route('mentor.modules.manage', $chapterModule->id)], array_map(fn ($t) => route('admin.dashboard', ['tab' => $t]), ['ringkasan', 'mentor', 'modul', 'pengguna', 'forum', 'aktivitas'])) : $pages;
            foreach ($all as $url) {
                $response = $this->get($url)->assertOk();
                foreach (['← Ruang mentor', '← Kembali', '← Panel admin', 'format lama', 'ModuleArt', '±390 px', 'HTML hasil produksi', 'dijalankan terkunci', 'Mesin:'] as $gone) {
                    $response->assertDontSee($gone);
                }
            }
        }
        $this->get(route('admin.dashboard', ['tab' => 'modul']))->assertSee('Modul bab');
    }

    public function test_internal_tags_and_keys_never_reach_staff_screens(): void
    {
        $module = Module::where('code', 'E12-01')->firstOrFail();
        $module->update(['author_id' => $this->mentor->id]);
        $student = User::factory()->create(['role' => 'student']);
        $attempt = ['module_id' => $module->id, 'user_id' => $student->id, 'diagnostic_question_id' => $module->diagnosticQuestions()->firstOrFail()->id, 'phase' => 'pre',
            'selected_option' => 'A', 'is_correct' => false, 'confidence_level' => 'high', 'cbm_quadrant' => 'critical_misconception'];
        UserQuestionAttempt::create($attempt + ['misconception_tag' => 'DOD_100_MYTH', 'misconception_title' => 'Mengira baterai boleh dikuras habis']);
        UserQuestionAttempt::create($attempt + ['misconception_tag' => 'TANPA_JUDUL_MYTH']);
        NyakolaSystemService::sendAndLogEmail($student, 'welcome', 'Halo', '<p>Halo</p>');

        $this->get(route('mentor.dashboard'))->assertSee('Mengira baterai boleh dikuras habis')->assertSee('E12-01')->assertSee('Satu konsep di modul ini sering keliru');
        $urls = [route('mentor.dashboard'), route('mentor.studio.create'), route('mentor.studio.show', $this->draftModule()), route('emails.index')];
        $this->assertScreensAreClean($urls);
        $this->assertStringNotContainsString('DOD_100_MYTH', $this->get(route('mentor.export-cbm'))->streamedContent());

        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail());
        $this->assertScreensAreClean(array_merge($urls, [route('mentor.modules.manage', $module->id), route('emails.index', ['cakupan' => 'sistem'])],
            array_map(fn ($t) => route('admin.dashboard', ['tab' => $t]), ['ringkasan', 'mentor', 'modul', 'pengguna', 'forum', 'aktivitas'])));
        $this->get(route('admin.dashboard', ['tab' => 'aktivitas']))->assertSee('Email dikirim');
    }

    /** Teks dan isi kolom pada layar tidak boleh memuat kunci mentah seperti TEMP_PARADOX, email.dispatched, atau logged_local. */
    private function assertScreensAreClean(array $urls): void
    {
        foreach ($urls as $url) {
            $html = (string) preg_replace('#<(script|style)\b.*?</\1>#s', '', $this->get($url)->assertOk()->getContent());
            preg_match_all('/<input(?![^>]*type="(?:hidden|radio|checkbox)")[^>]*\b(?:value|placeholder)="([^"]*)"/', $html, $fields);
            // Prompt modul dan contoh JSON memang memuat nama teknis untuk disalin.
            $text = strip_tags((string) preg_replace('#<(textarea|pre)\b.*?</\1>#s', '', $html)).' '.implode(' ', $fields[1]);
            preg_match_all('/\b[A-Z0-9]+(?:_[A-Z0-9]+)+\b|\b[a-z]+(?:_[a-z]+)+\b|\b(?:auth|user|module|email|forum|student|assessment|diagnostic)\.[a-z_]+\b/', $text, $raw);
            $this->assertSame([], array_values(array_unique($raw[0])), $url);
        }
    }

    public function test_every_logged_action_has_a_label(): void
    {
        $code = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS)) as $file) {
            $code .= file_get_contents($file->getPathname());
        }
        preg_match_all("/logActivity\(\s*[^,]+,\s*'([a-z_.]+)'/", $code, $m);
        $this->assertGreaterThan(20, count(array_unique($m[1])));
        $this->assertSame([], array_values(array_filter(array_unique($m[1]), fn ($a) => ! StaffLabel::hasAction($a))));
    }

    public function test_editing_a_chapter_question_keeps_its_internal_group(): void
    {
        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail());
        $module = Module::where('code', 'E12-01')->firstOrFail();
        $form = ['question_text' => 'Mengapa baterai menua?', 'option_a' => 'a', 'option_b' => 'b', 'option_c' => 'c', 'option_d' => 'd', 'correct_option' => 'A', 'scientific_explanation' => 'Karena siklusnya.'];
        $this->post(route('mentor.questions.store', $module->id), $form + ['misconception_title' => 'Mengira umur baterai abadi'])->assertSessionHasNoErrors();
        $question = DiagnosticQuestion::latest('id')->firstOrFail();
        $this->assertSame('MENGIRA_UMUR_BATERAI_ABADI', $question->options_json[1]['misconception_tag']);

        $this->patch(route('mentor.questions.update', $question->id), $form + ['option_titles' => ['B' => 'Mengira baterai tidak menua']])->assertSessionHasNoErrors();
        $this->assertSame(['MENGIRA_UMUR_BATERAI_ABADI', 'Mengira baterai tidak menua'], array_slice(array_values($question->fresh()->options_json[1]), 2));
        $this->assertNull($question->fresh()->options_json[0]['misconception_tag']);
    }

    // ---------- Memilih slot kurikulum ----------

    public function test_every_open_slot_can_be_picked_and_turned_into_a_draft(): void
    {
        // Siapkan dua slot kosong (kelas 11 & 12) karena ke-72 slot kurikulum inti kini sudah terbit semua.
        foreach ([['S11-97', 11, 'Slot uji kelas 11'], ['S12-97', 12, 'Slot uji kelas 12']] as [$code, $grade, $title]) {
            Module::create(['code' => $code, 'slug' => strtolower($code).'-uji', 'title' => $title, 'subtitle' => '', 'summary' => '',
                'grade' => $grade, 'strand' => 'science', 'category' => 'Sains', 'status' => 'coming_soon', 'engine_type' => 'coming_soon']);
        }
        $open = Module::where('status', 'coming_soon')->whereNull('author_id')
            ->whereNotIn('code', array_keys(\Database\Seeders\CurriculumSeeder::RESERVED))
            ->whereNotNull('grade')->orderBy('code')->get();
        $html = $this->get(route('mentor.studio.create'))->assertOk()->assertSee('Kode otomatis')->assertDontSee('Kode modul')->getContent();
        preg_match_all('/<input type="radio" name="code" value="([^"]+)"/', $html, $m);
        $this->assertEqualsCanonicalizing($open->pluck('code')->all(), $m[1]);
        // Kolom manual mati selama memilih dari peta, jadi tidak ikut terkirim.
        $this->assertSame(3, preg_match_all('/<(?:input|select) name="(?:grade|strand|title)"[^>]*\sdisabled\b/', $html));

        // Slot awal lewat tautan, lalu pindah ke slot kelas lain: yang dikirim hanya pilihan terakhir.
        [$first, $second] = [$open->firstWhere('grade', 11), $open->firstWhere('grade', 12)];
        $this->assertMatchesRegularExpression('/value="'.$first->code.'"[^>]*\schecked/', $this->get(route('mentor.studio.create', ['kode' => $first->code]))->getContent());
        $this->post(route('mentor.studio.store'), ['mode' => 'peta', 'code' => $second->code])->assertRedirect(route('mentor.studio.show', $second));
        $this->assertSame(['draft', $second->title, $this->mentor->id], [$second->fresh()->status, $second->fresh()->title, $second->fresh()->author_id]);
        $this->assertSame(['coming_soon', null], [$first->fresh()->status, $first->fresh()->author_id]);
    }

    public function test_rejected_slot_keeps_the_list_and_outside_module_needs_its_fields(): void
    {
        Module::create(['code' => 'S11-97', 'slug' => 's11-97-uji', 'title' => 'Slot uji', 'subtitle' => '', 'summary' => '',
            'grade' => 11, 'strand' => 'science', 'category' => 'Sains', 'status' => 'coming_soon', 'engine_type' => 'coming_soon']);
        $create = route('mentor.studio.create');
        $page = $this->from($create)->followingRedirects()->post(route('mentor.studio.store'), ['mode' => 'peta', 'code' => 'S10-04'])->assertSee('sudah dipakai modul');
        $this->assertStringContainsString('name="mode" value="peta"', $page->getContent());

        $this->from($create)->post(route('mentor.studio.store'), ['mode' => 'peta'])->assertSessionHasErrors('code');
        $this->from($create)->post(route('mentor.studio.store'), ['mode' => 'luar', 'code' => 'S11-77'])->assertSessionHasErrors(['grade', 'strand', 'title']);
        $this->from($create)->post(route('mentor.studio.store'), ['mode' => 'luar', 'grade' => 13, 'strand' => 'sihir', 'title' => 'Bunyi'])->assertSessionHasErrors(['grade', 'strand']);
    }

    public function test_outside_modules_get_consecutive_codes_from_the_server(): void
    {
        // Peta berisi S10-01 sampai S10-04.
        $this->assertSame('S10-05', Curriculum::nextCode('science', 10));
        $form = ['mode' => 'luar', 'grade' => '10', 'strand' => 'science'];
        foreach (['S10-05' => 'Bunyi angklung', 'S10-06' => 'Pantulan gamelan'] as $code => $title) {
            // Kode kiriman klien diabaikan.
            $this->post(route('mentor.studio.store'), $form + ['title' => $title, 'code' => 'S10-01'])->assertSessionHasNoErrors()
                ->assertRedirect(route('mentor.studio.show', Module::where('code', $code)->firstOrFail()));
            $this->assertDatabaseHas('modules', ['code' => $code, 'title' => $title, 'grade' => 10, 'strand' => 'science', 'status' => 'draft', 'author_id' => $this->mentor->id]);
        }
        $this->assertSame(1, Module::where('code', 'S10-05')->count());
        $this->assertSame('M10-07', Curriculum::nextCode('mathematics', 10));

        // Nomor dua digit habis: ditolak dengan penjelasan, bukan kode yang rusak.
        $this->draftModule(['code' => 'S10-99', 'slug' => 'nomor-akhir', 'grade' => 10]);
        $this->post(route('mentor.studio.store'), $form + ['title' => 'Satu lagi'])->assertSessionHasErrors('grade');
    }

    // ---------- Daftar periksa ----------

    public function test_new_draft_checklist_is_neutral_and_has_no_empty_text(): void
    {
        $module = $this->draftModule(['subtitle' => '', 'mystery_hook' => null, 'summary' => '', 'learning_goals_json' => []]);
        $page = $this->get(route('mentor.studio.show', $module))->assertOk()
            ->assertSee('Saran kualitas (opsional)')->assertSee('Belum ada soal di bank ini.')
            ->assertDontSee('data-state="failed"', false)->assertDontSee('0 bentuk')->assertDontSee('Bentuk: .');
        $this->assertStringContainsString('data-check="package" data-state="todo"', $page->getContent());

        // Setelah pengajuan ditolak, syarat wajib yang kurang menjadi merah.
        $this->from(route('mentor.studio.show', $module))->followingRedirects()->post(route('mentor.studio.submit', $module))
            ->assertSee('data-check="identity" data-state="failed"', false);
        $this->assertSame('draft', $module->fresh()->status);
        $this->assertFalse(collect(app(ModuleReadiness::class)->check($module)['checks'])->contains('failed', true));
    }

    public function test_admin_returns_a_module_with_a_note(): void
    {
        $module = $this->draftModule(['status' => 'pending_review']);
        $this->post(route('admin.modules.return', $module), ['revision_note' => 'Coba dulu'])->assertForbidden();

        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail());
        $this->post(route('admin.modules.return', $module), [])->assertSessionHasErrors('revision_note');
        $this->post(route('admin.modules.return', $module), ['revision_note' => 'Misi topik II belum punya nilai gagal.'])->assertRedirect();
        $this->assertSame('Perlu revisi', $module->fresh()->statusLabel());

        $this->actingAs($this->mentor)->get(route('mentor.studio.show', $module))->assertSee('Misi topik II belum punya nilai gagal.');
    }

    // ---------- Prompt dan kit ----------

    public function test_prompt_is_filled_from_the_module_identity(): void
    {
        $module = $this->draftModule();
        $prompt = ModulePrompt::for($module);
        foreach (['Kelas = 11', 'Rumpun = Sains', 'S11-91 Bunyi angklung', 'Mengapa tabung pendek bernada $tinggi?', '- Menghitung frekuensi', 'PERAN DAN BATAS PEKERJAAN'] as $text) {
            $this->assertStringContainsString($text, $prompt);
        }
        $this->assertStringNotContainsString('Isian di atas hanya contoh', $prompt);
        $this->get(route('mentor.studio.show', $module))->assertSee('Salin prompt modul ini')->assertSee('S11-91 Bunyi angklung');

        $module->update(['subtitle' => '']);
        $this->get(route('mentor.studio.show', $module))->assertSee('Lengkapi dan simpan Langkah 1 dulu')->assertDontSee('Lihat isi prompt');
    }

    public function test_downloaded_kit_has_no_developer_instructions(): void
    {
        foreach (glob(resource_path('module-kit/*.txt')) as $file) {
            $this->assertDoesNotMatchRegularExpression('#python |node tools|php artisan|resources/nyakola|database/data|\.mjs#', (string) file_get_contents($file), $file);
        }
        // Berkas yang tombolnya sudah dicabut tidak bisa diunduh lewat alamat lama.
        foreach (['master-prompt', 'contoh-brief', 'format-bank-soal', 'contoh-bank-soal'] as $file) {
            $this->get('/mentor/studio/kit/'.$file)->assertNotFound();
        }
        $this->get(route('mentor.studio.kit', 'referensi-hukum-newton'))->assertOk()->assertDownload();
    }

    // ---------- Draf soal AI ----------

    private function fakeGemini(array $items): void
    {
        config(['services.gemini.key' => 'kunci-tes', 'services.gemini.model' => 'gemini-3.6-flash']);
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['items' => $items])]]]]]])]);
    }

    /** Soal pilihan ganda dengan kunci selalu A, seperti kebiasaan model bahasa. */
    private function aiQuestion(int $n, array $override = []): array
    {
        return $override + [
            'type' => 'mcq', 'stem' => "Angklung nomor {$n} digoyang lebih cepat. Apa yang berubah?", 'level' => 'C4', 'concept' => 'frekuensi',
            'explanation' => 'Frekuensi ditentukan panjang tabung, sedangkan goyangan mengubah kerasnya bunyi.',
            'options' => [
                ['key' => 'A', 'text' => "Kerasnya bunyi {$n}", 'why' => ''],
                ['key' => 'B', 'text' => "Tinggi nadanya {$n}", 'why' => 'Mengira goyangan mengubah frekuensi.'],
                ['key' => 'C', 'text' => "Panjang tabungnya {$n}", 'why' => 'Mencampur sebab dan akibat.'],
                ['key' => 'D', 'text' => "Cepat rambat bunyi {$n}", 'why' => 'Mengira laju bunyi bergantung sumber.'],
            ],
            'answer' => ['key' => 'A'],
        ];
    }

    private function askDraft(Module $module, array $override = [])
    {
        return $this->from(route('mentor.studio.show', $module))->post(route('mentor.studio.questions.draft', $module), $override + ['count' => 5, 'draft_topic' => '', 'draft_level' => 'hots', 'draft_type' => 'mcq']);
    }

    public function test_ai_drafts_wait_for_review_with_spread_keys(): void
    {
        $module = $this->draftModule();
        $this->fakeGemini(array_map(fn ($n) => $this->aiQuestion($n), range(1, 5)));
        $this->askDraft($module)->assertRedirect()->assertSessionHas('ai_report', fn ($r) => $r['ok']);

        $items = QuestionItem::where('module_id', $module->id)->get();
        $this->assertCount(5, $items);
        $this->assertSame(['unreviewed'], $items->pluck('review_status')->unique()->all());
        $this->assertCount(4, $items->map(fn ($q) => $q->answer_json['key'])->unique());
        foreach ($items as $item) {
            $options = collect($item->options_json)->keyBy('key');
            $this->assertStringStartsWith('Kerasnya bunyi', $options[$item->answer_json['key']]['text']);
            $this->assertCount(3, $options->filter(fn ($o) => $o['why'] !== ''));
            $this->assertTrue($item->is_hots);
            $this->assertNotSame('', $item->explanation);
        }

        $this->get(route('mentor.studio.show', [$module, 'soal' => 'tinjau']))->assertOk()->assertSee('Perlu ditinjau')->assertSee('Alasan pengecoh');
    }

    public function test_weak_ai_questions_are_dropped(): void
    {
        $module = $this->draftModule();
        $noReason = $this->aiQuestion(1);
        $noReason['options'][1]['why'] = '';
        $longKey = $this->aiQuestion(2);
        $longKey['options'][0]['text'] = str_repeat('Penjelasan yang sangat rinci ', 5);
        $this->fakeGemini([$noReason, $longKey, $this->aiQuestion(3, ['explanation' => '']), $this->aiQuestion(4), $this->aiQuestion(4)]);

        $this->askDraft($module)->assertSessionHas('ai_report', fn ($r) => $r['ok'] && str_contains($r['message'], '4 soal lain tidak disimpan'));
        $this->assertSame(1, QuestionItem::where('module_id', $module->id)->count());
    }

    public function test_ai_failure_and_missing_key_give_a_friendly_message(): void
    {
        $module = $this->draftModule();
        config(['services.gemini.key' => null]);
        $this->askDraft($module)->assertRedirect()->assertSessionHas('ai_report', fn ($r) => ! $r['ok'] && str_contains($r['message'], 'belum aktif'));
        $this->get(route('mentor.studio.show', $module))->assertOk()->assertSee('Bantuan AI belum aktif');

        config(['services.gemini.key' => 'kunci-tes', 'services.gemini.model' => 'gemini-3.6-flash']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);
        $this->askDraft($module)->assertRedirect()->assertSessionHas('ai_report', fn ($r) => ! $r['ok'] && str_contains($r['message'], 'Coba lagi'));
        $this->assertSame(0, QuestionItem::where('module_id', $module->id)->count());

        $this->askDraft($module, ['count' => 50])->assertSessionHasErrorsIn('draft', ['count']);
        $this->actingAs(User::factory()->create(['role' => 'mentor']));
        $this->askDraft($module)->assertForbidden();
    }

    public function test_draft_is_hidden_from_students_until_approved_and_can_be_edited(): void
    {
        $module = $this->draftModule();
        $this->fakeGemini([$this->aiQuestion(1)]);
        $this->askDraft($module);
        $item = QuestionItem::where('module_id', $module->id)->firstOrFail();
        $drillBank = (new \ReflectionMethod(AssessmentService::class, 'drillBank'))->invoke(app(AssessmentService::class), $module);
        $this->assertSame(0, (clone $drillBank)->count());

        $this->get(route('mentor.studio.show', [$module, 'ubah' => $item->id]))->assertOk()->assertSee('Simpan dan setujui')->assertSee('Kerasnya bunyi 1');
        $form = [
            'type' => 'mcq', 'topic' => '', 'level' => 'C3', 'difficulty' => 2, 'stem' => 'Apa yang berubah bila angklung digoyang lebih kuat?',
            'options' => ['Kerasnya bunyi', 'Tinggi nadanya'], 'whys' => ['', 'Mengira goyangan mengubah frekuensi.'], 'correct' => ['A'],
            'explanation' => 'Goyangan menambah energi getaran, bukan frekuensinya.', 'concept' => 'amplitudo',
        ];
        $this->patch(route('mentor.studio.questions.update', [$module, $item]), $form + ['after' => 'keep'])->assertSessionHasNoErrors();
        $this->assertSame(['unreviewed', 'C3', false], [$item->fresh()->review_status, $item->fresh()->cognitive_level, $item->fresh()->is_hots]);
        $this->patch(route('mentor.studio.questions.update', [$module, $item]), ['correct' => []] + $form)->assertSessionHasErrors('stem');

        $this->patch(route('mentor.studio.questions.update', [$module, $item]), $form + ['after' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame('verified', $item->fresh()->review_status);
        $this->assertSame(1, (clone $drillBank)->count());
        // Soal terverifikasi tidak bisa diubah diam-diam.
        $this->patch(route('mentor.studio.questions.update', [$module, $item]), $form)->assertStatus(422);
    }

    // ---------- Cakupan "Modul saya" dan "Semua modul" ----------

    /** Satu jawaban Evaluasi yang yakin tapi keliru di modul bab. */
    private function wrongAnswer(string $code, string $title): Module
    {
        $module = Module::where('code', $code)->firstOrFail();
        UserQuestionAttempt::create([
            'user_id' => User::factory()->create(['role' => 'student'])->id, 'module_id' => $module->id,
            'diagnostic_question_id' => $module->diagnosticQuestions()->firstOrFail()->id, 'phase' => 'post', 'selected_option' => 'A',
            'is_correct' => false, 'confidence_level' => 'high', 'cbm_quadrant' => 'critical_misconception',
            'misconception_tag' => 'UJI_'.strtoupper(substr(md5($title), 0, 6)), 'misconception_title' => $title,
        ]);

        return $module;
    }

    public function test_scope_defaults_to_own_modules_only_after_one_is_published(): void
    {
        UserQuestionAttempt::query()->delete();
        AssessmentAttempt::query()->delete();
        UserModuleProgress::query()->delete();
        $mine = $this->wrongAnswer('E11-05', 'Keliru di modulku');
        $this->wrongAnswer('E12-01', 'Keliru di modul lain');
        $note = 'Belum ada modul terbit milikmu, jadi ringkasan ini menampilkan semua modul.';
        $page = fn (array $query = []) => $this->get(route('mentor.dashboard', $query))->assertOk();
        $lines = fn (array $query = []) => count(array_filter(explode("\n", trim($this->get(route('mentor.export-cbm', $query))->streamedContent())))) - 1;

        $response = $page()->assertSee($note)->assertSee('Keliru di modulku')->assertSee('Keliru di modul lain')->assertDontSee('Sumber angka:');
        $this->assertSame(['semua', 2], [$response->viewData('scope'), $response->viewData('insights')['answers']]);
        $this->assertSame(0, $page(['cakupan' => 'saya'])->assertDontSee($note)->viewData('insights')['answers']);

        $mine->update(['author_id' => $this->mentor->id]);
        $response = $page()->assertDontSee($note)->assertSee('Keliru di modulku')->assertDontSee('Keliru di modul lain')
            ->assertSee('href="'.route('mentor.export-cbm', ['cakupan' => 'saya']).'"', false)->assertSee('Nama siswa hanya tampil untuk modul yang kamu susun.');
        $this->assertSame(['saya', 1], [$response->viewData('scope'), $response->viewData('insights')['quadrants']['critical_misconception']]);
        $this->assertSame(2, $page(['cakupan' => 'semua'])->assertSee('Keliru di modul lain')->viewData('insights')['answers']);
        $this->assertSame('saya', $page(['cakupan' => 'ngawur'])->viewData('scope'));
        $this->assertSame([1, 1, 2], [$lines(), $lines(['cakupan' => 'saya']), $lines(['cakupan' => 'semua'])]);
    }

    public function test_misconceptions_show_the_question_and_a_next_action(): void
    {
        UserQuestionAttempt::query()->delete();
        AssessmentAttempt::query()->delete();
        UserModuleProgress::query()->delete();
        $chapterModule = $this->wrongAnswer('E12-01', 'Hubungannya terbalik.');
        $topicModule = Module::where('code', 'S10-04')->firstOrFail();
        $exam = QuestionItem::where('module_id', $topicModule->id)->where('type', 'mcq')->firstOrFail();
        AssessmentAttempt::create(['user_id' => User::factory()->create(['role' => 'student'])->id, 'module_id' => $topicModule->id, 'kind' => 'mastery', 'status' => 'submitted',
            'submitted_at' => now(), 'started_at' => now(), 'item_ids_json' => [], 'responses_json' => [], 'score' => 40, 'result_json' => ['passed' => false, 'items' => [
                ['id' => $exam->id, 'correct' => false, 'quadrant' => 'critical_misconception', 'confidence' => 'high', 'concept' => 'T1-inersia', 'why_chosen' => 'Mengira gaya habis'],
            ]]]);

        $response = $this->get(route('mentor.dashboard', ['cakupan' => 'semua']))->assertOk()
            ->assertSee('Lihat modul')->assertSee('Bahas di Balai Karsa')->assertDontSee('Buka di Studio')
            ->assertSee('href="'.route('forum.index', ['modul' => $topicModule->slug]).'"', false);
        $questions = $response->viewData('insights')['misconceptions']->pluck('question', 'title');
        $this->assertSame($chapterModule->diagnosticQuestions()->firstOrFail()->question_text, $questions['Hubungannya terbalik.']);
        $this->assertSame($exam->stem, $questions['Mengira gaya habis']);
        $response->assertSee($exam->stem);

        $topicModule->update(['author_id' => $this->mentor->id]);
        $this->get(route('mentor.dashboard'))->assertOk()->assertSee('Buka di Studio')->assertSee('Buka di Bank soal')
            ->assertSee('href="'.route('mentor.studio.show', $topicModule).'#langkah-3"', false);
    }

    public function test_greeting_shows_identity_and_real_status(): void
    {
        $this->mentor->update(['institution' => 'SMAN 3 Bandung']);
        $this->draftModule();
        $this->get(route('mentor.dashboard'))->assertSee('SMAN 3 Bandung · 1 draf modul · ')->assertDontSee('Susun modul, lihat bagian mana');

        \App\Models\ForumThread::query()->delete();
        $this->mentor->update(['institution' => null]);
        Module::where('code', 'S11-91')->delete();
        $html = $this->get(route('mentor.dashboard'))->assertSee('Tidak ada pertanyaan yang menunggu')->getContent();
        $this->assertStringNotContainsString('0 draf modul', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*·\s*Tidak ada pertanyaan/', $html);
    }

    // ---------- Halaman susun modul baru ----------

    public function test_create_page_focuses_on_the_slot_and_handles_a_full_map(): void
    {
        // Saat ke-72 slot kurikulum inti sudah terbit semua, halaman langsung mengarahkan ke Modul di luar peta.
        $html = $this->get(route('mentor.studio.create'))->assertOk()->assertDontSee('Kit produksi paket')->assertDontSee('Unduh prompt kosong')
            ->assertSee('Modul di luar peta')->assertDontSee('Kode di luar peta')->assertSee('tidak perlu bisa coding')
            ->assertSee('Semua slot kurikulum inti sudah terisi. Kamu tetap bisa menyusun modul pengayaan lewat Modul di luar peta.')->getContent();
        $this->assertStringContainsString('name="mode" value="luar"', $html);
        $this->assertDoesNotMatchRegularExpression('/<(?:input|select) name="(?:grade|strand|title)"[^>]*\sdisabled\b/', $html);
        $this->post(route('mentor.studio.store'), ['mode' => 'luar', 'grade' => 11, 'strand' => 'science', 'title' => 'Modul pengayaan'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('modules', ['code' => 'S11-10', 'author_id' => $this->mentor->id]);

        // Bila masih ada slot kosong, tab bawaan adalah Pilih dari peta.
        Module::create(['code' => 'S11-97', 'slug' => 's11-97-uji', 'title' => 'Slot uji', 'subtitle' => '', 'summary' => '',
            'grade' => 11, 'strand' => 'science', 'category' => 'Sains', 'status' => 'coming_soon', 'engine_type' => 'coming_soon']);
        $response = $this->get(route('mentor.studio.create'))->assertOk()->assertDontSee('Semua slot kurikulum inti sudah terisi');
        $this->assertStringContainsString('name="mode" value="peta"', $response->getContent());
    }

    // ---------- Studio Modul: tiga topik, prompt, dan bank soal ----------

    private function referencePackage(?int $titles = null): string
    {
        $html = (string) file_get_contents(resource_path('nyakola-sains-10/hukum-newton.html'));
        if ($titles === null) {
            return $html;
        }
        $list = json_encode(array_map(fn ($n) => 'Topik '.$n, range(1, $titles)));

        return (string) preg_replace_callback('/\bconst\s+TITLES\s*=\s*\[.*?\]/s', fn () => 'const TITLES='.$list, $html, 1);
    }

    public function test_package_must_have_exactly_three_topics(): void
    {
        $module = $this->draftModule();
        foreach ([2, 4] as $count) {
            $upload = \Illuminate\Http\UploadedFile::fake()->createWithContent('modul.html', $this->referencePackage($count));
            $this->post(route('mentor.studio.package', $module), ['package' => $upload])->assertRedirect()
                ->assertSessionHas('upload_report', fn ($r) => ! $r['ok'] && str_contains(implode(' ', $r['errors']), "tepat 3 topik (Topik I, II, dan III). Paket ini berisi {$count} topik."));
            $this->assertNull($module->fresh()->package_path);
        }
        $inspector = app(\App\Services\PackageInspector::class);
        $this->assertTrue($inspector->inspect($this->referencePackage())['ok']);

        // Tiga judul tetapi isi latihannya hanya dua topik tetap ditolak.
        $html = $this->referencePackage();
        $last = strrpos(substr($html, 0, strpos($html, 'const POST_Q')), 'quiz');
        $report = $inspector->inspect(substr_replace($html, 'kuis', $last, 4));
        $this->assertFalse($report['ok']);
        $this->assertStringContainsString('terbaca untuk 2 topik', implode(' ', $report['errors']));

        $module->update(['topics_json' => ['Satu', 'Dua']]);
        $topics = collect(app(ModuleReadiness::class)->check($module)['checks'])->firstWhere('key', 'topics');
        $this->assertSame([false, true, true], [$topics['ok'], $topics['required'], $topics['failed']]);
    }

    public function test_topic_choices_are_always_the_same_in_both_question_forms(): void
    {
        config(['services.gemini.key' => 'kunci-tes']);
        $module = $this->draftModule();
        foreach ([null, ['Satu', 'Dua', 'Tiga']] as $topics) {
            $module->update(['topics_json' => $topics]);
            $html = $this->get(route('mentor.studio.show', $module))->assertOk()->getContent();
            foreach (['topic', 'draft_topic'] as $name) {
                $this->assertSame(1, preg_match('#<select name="'.$name.'".*?</select>#s', $html, $select));
                preg_match_all('#<option value="([^"]*)"[^>]*>([^<]+)</option>#', $select[0], $options);
                $this->assertSame([['0', '1', '2', ''], ['Topik I', 'Topik II', 'Topik III', 'Lintas topik']], [$options[1], $options[2]]);
            }
        }
        $this->askDraft($module, ['draft_topic' => 3])->assertSessionHasErrorsIn('draft', ['draft_topic']);
    }

    public function test_review_check_is_neutral_while_the_bank_is_empty(): void
    {
        $module = $this->draftModule();
        $html = $this->get(route('mentor.studio.show', $module))->assertOk()->assertSee('data-check="review" data-state="todo"', false)
            ->assertSee('1/6 terpenuhi')->assertSee('✓ Draf tersimpan')->assertSee('Simpan &amp; kembali ke Ruang mentor', false)->getContent();
        $this->assertSame(1, substr_count($html, 'Belum ada soal di bank ini.'));
        $this->assertStringNotContainsString('Belum ada soal pada saringan ini', $html);
        $this->assertMatchesRegularExpression('/<details class="space-y-2" data-group="saran">/', $html);

        QuestionItem::create(['module_id' => $module->id, 'external_id' => 'M-1', 'type' => 'essay', 'stem' => 'Jelaskan nada angklung.', 'answer_json' => [], 'source' => 'mentor', 'review_status' => 'verified', 'origin_phase' => 'ujian']);
        $this->get(route('mentor.studio.show', $module))->assertSee('data-check="review" data-state="ok"', false);
    }

    public function test_quality_suggestions_are_clear_and_doable_in_the_studio(): void
    {
        $module = $this->draftModule();
        $html = $this->get(route('mentor.studio.show', $module))->assertOk()
            ->assertSee('0 dari 100. Semakin banyak, semakin sulit dihafal. Bisa dipercepat lewat tombol Buat draf soal dengan AI.')
            ->assertSee('Minimal 30% soal penalaran (HOTS)')
            ->assertSee('0 soal penalaran (0%). Soal menganalisis kasus atau data, bukan sekadar hafalan.')
            ->assertSee('HOTS (C4–C6) berarti soal penalaran')
            ->assertDontSee('soal HOTS (C4–C6)')
            ->assertDontSee('Materi pendalaman tiap topik')
            ->getContent();
        $this->assertStringNotContainsString('data-check="extra"', $html);
        $this->assertMatchesRegularExpression('/· 0\/5 terpenuhi/', $html);

        // Layanannya tetap memeriksa materi pendalaman.
        $this->assertNotNull(collect(app(ModuleReadiness::class)->check($module)['checks'])->firstWhere('key', 'extra'));
    }

    public function test_prompt_stays_locked_until_the_identity_is_saved(): void
    {
        $module = $this->draftModule(['subtitle' => '', 'summary' => '']);
        $this->get(route('mentor.studio.show', $module))->assertSee('nanti prompt modulmu otomatis terisi dan siap disalin di sini.')->assertSee('↑ Ke Langkah 1')
            ->assertDontSee('Unduh prompt kosong')->assertDontSee('Unduh contoh rancangan')->assertDontSee('Salin prompt modul ini');

        $identity = ['title' => 'Bunyi angklung', 'subtitle' => 'Mengapa nada berbeda', 'mystery_hook' => 'Mengapa tabung pendek bernada tinggi?', 'goals' => ['Menghitung', 'Memprediksi', '']];
        $this->post(route('mentor.studio.identity', $module), $identity)->assertSessionHas('status', fn ($s) => str_contains($s, 'ringkasan'));
        $this->post(route('mentor.studio.identity', $module), $identity + ['summary' => 'Getaran dan nada.'])
            ->assertRedirect(route('mentor.studio.show', $module).'#langkah-2')->assertSessionHas('status', 'Identitas tersimpan. Prompt di Langkah 2 sudah siap disalin.');
        $this->assertSame(90, $module->fresh()->estimated_minutes);
        $this->get(route('mentor.studio.show', $module))->assertSee('Salin prompt modul ini')->assertDontSee('↑ Ke Langkah 1');

        // Simpan & kembali: isi formulir ikut tersimpan, juga bila belum lengkap.
        $this->post(route('mentor.studio.identity', $module), ['title' => 'Judul baru', 'after' => 'dashboard'])->assertRedirect(route('mentor.dashboard'));
        $this->assertSame('Judul baru', $module->fresh()->title);
    }

    public function test_prompt_uses_platform_terms_and_no_internal_notes(): void
    {
        $prompt = ModulePrompt::for($this->draftModule());
        $this->assertDoesNotMatchRegularExpression('/\b(?:TAHU|PAHAM|BERDAMPAK)\b|Konsep Modul|Diagnostik\b|diagnostik\b|CBM|miskonsepsi kritis|Evaluasi Akhir/u', $prompt);
        $this->assertDoesNotMatchRegularExpression('#resources/|database/|T10-01|prototype|Empat judul|Bank soal: satu berkas|"items"#', $prompt);
        foreach (['Cek awal', 'Skor keyakinan', 'DIAGNOSTIC_Q', 'tepat tiga topik', 'Materi pendalaman: satu berkas'] as $text) {
            $this->assertStringContainsString($text, $prompt);
        }
    }

    public function test_json_import_is_gone_from_the_studio_screen(): void
    {
        $this->get(route('mentor.studio.show', $this->draftModule()))->assertOk()->assertDontSee('Impor massal')->assertDontSee('name="bank"', false)
            ->assertDontSee('Contoh: bank soal')->assertSee('+ Tambah soal')->assertSee('Buat draf soal dengan AI');
    }

    public function test_revision_note_is_a_banner_only_while_revision_is_needed(): void
    {
        $module = $this->draftModule(['revision_note' => 'Misi Topik II belum punya nilai gagal.']);
        $this->get(route('mentor.studio.show', $module))->assertSeeInOrder(['data-banner="revisi"', 'Catatan revisi dari admin', 'Misi Topik II belum punya nilai gagal.', 'id="langkah-1"'], false);
        $module->update(['status' => 'pending_review', 'revision_note' => null]);
        $this->get(route('mentor.studio.show', $module))->assertDontSee('data-banner="revisi"', false);
    }

    // ---------- Panel admin ----------

    public function test_admin_review_uses_the_same_checklist_as_the_studio(): void
    {
        $module = $this->draftModule(['status' => 'pending_review']);
        $required = collect(app(ModuleReadiness::class)->check($module)['checks'])->where('required', true);
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Pratinjau sebagai siswa')->assertSee('Catatan revisi')
            ->assertSee('Syarat wajib · 1/6 terpenuhi')->assertDontSee(route('admin.modules.approve', $module));
        foreach ($required as $c) {
            $response->assertSee('data-check="'.$c['key'].'" data-state="'.($c['ok'] ? 'ok' : 'failed').'"', false)->assertSee($c['detail']);
        }

        $this->post(route('admin.modules.approve', $module));
        $this->assertSame('pending_review', $module->fresh()->status);
        foreach ([[], ['revision_note' => '   '], ['revision_note' => 'ab']] as $payload) {
            $this->post(route('admin.modules.return', $module), $payload)->assertSessionHasErrors('revision_note');
            $this->assertSame('pending_review', $module->fresh()->status);
        }
    }

    public function test_admin_statistics_ignore_the_mentor_scope(): void
    {
        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail());
        $before = $this->get(route('admin.dashboard'))->viewData('health');
        $this->assertSame(UserQuestionAttempt::count(), $before['attempts_count']);
        $this->assertSame($before, $this->get(route('admin.dashboard', ['cakupan' => 'saya']))->viewData('health'));
    }

    public function test_forms_mark_required_and_optional_fields(): void
    {
        $this->assertStringContainsString('Tujuan 3 <span', $html = $this->get(route('mentor.studio.show', $this->draftModule()))->getContent());
        foreach (['Opsional · otomatis dari judul', 'Opsional · bawaan 90 menit'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->actingAs(User::where('email', 'admin@nyakola.id')->firstOrFail())->get(route('admin.dashboard', ['tab' => 'mentor']))->assertSee('(wajib)');
        auth()->logout();
        $this->get(route('mentor-apply.create'))->assertOk()->assertSee('(wajib)')->assertDontSee('Opsional');
    }
}
