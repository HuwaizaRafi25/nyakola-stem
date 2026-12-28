<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Chapter;
use App\Models\EmailLog;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\ModuleArchive;
use App\Services\ModuleHistory;
use App\Services\ModuleRevision;
use App\Services\PackageImporter;
use App\Services\PackageProgressService;
use App\Services\TopicFlow;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

/**
 * Modul mentor yang sudah terbit hanya berubah setelah admin menyetujui revisinya, progres siswa tidak hilang,
 * kepemilikan tetap tercatat setelah akun dihapus, dan slot E11-07 dicadangkan untuk modul resmi.
 */
class ModuleRevisionTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
        $this->storage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nyakola-revisi-'.uniqid();
        File::ensureDirectoryExists($this->storage.'/app');
        $this->app->useStoragePath($this->storage);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->storage));
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    private function newMentor(string $name = 'Mentor Uji'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'mentor', 'onboarded_at' => now()]);
    }

    private function html(): string
    {
        return File::get(resource_path('nyakola-sains-10/hukum-newton.html'));
    }

    private function file(string $name, string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function draft(User $mentor, string $code = 'S12-06'): Module
    {
        $this->actingAs($mentor)->post(route('mentor.studio.store'), ['code' => $code, 'title' => 'Gaya di sekitar kita'])->assertRedirect();
        $m = Module::where('code', $code)->firstOrFail();
        $this->post(route('mentor.studio.identity', $m), [
            'title' => 'Gaya di sekitar kita', 'subtitle' => 'Uji', 'summary' => 'Uji', 'mystery_hook' => 'Mengapa gerobak berat sulit didorong?',
            'goals' => ['Menjelaskan gaya', 'Menghitung percepatan'],
        ])->assertRedirect();
        $this->post(route('mentor.studio.package', $m), ['package' => $this->file('modul.html', $this->html())])->assertSessionHas('upload_report.ok', true);
        $this->post(route('mentor.studio.extra', $m), ['extra' => $this->file('e.json', File::get(resource_path('nyakola-sains-10/extra/hukum-newton.json')))])->assertSessionHas('extra_report.ok', true);
        $this->post(route('mentor.studio.questions.import', $m), ['bank' => $this->file('b.json', File::get(database_path('data/bank/S10-04.json')))])->assertSessionHas('import_report.ok', true);

        return $m->fresh();
    }

    private function submit(Module $m, User $mentor): void
    {
        $this->actingAs($mentor)->post(route('mentor.studio.submit', $m))->assertRedirect();
        $this->assertSame('pending_review', $m->fresh()->status);
    }

    private function approve(Module $m): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin())->post(route('admin.modules.approve', $m), ['tinjauan' => '1', 'pengajuan' => $m->fresh()->internal('pengajuan')['nomor'] ?? '']);
    }

    /** @return array{0:User, 1:Module} */
    private function published(string $code = 'S12-06'): array
    {
        $mentor = $this->newMentor();
        $m = $this->draft($mentor, $code);
        $this->submit($m, $mentor);
        $this->approve($m)->assertRedirect();
        $this->assertSame('published', $m->fresh()->status);

        return [$mentor, $m->fresh()];
    }

    private function revise(Module $m, User $mentor): Module
    {
        $this->actingAs($mentor)->post(route('mentor.studio.revision', $m))->assertRedirect();

        return $m->fresh()->revision();
    }

    /** Semua yang dilihat siswa: identitas, bab, soal, dan berkas. */
    private function seen(Module $m): array
    {
        $m = $m->fresh();
        $path = app(PackageImporter::class)->absolutePath($m->package_path);

        return [
            $m->only(['id', 'code', 'slug', 'status', 'title', 'subtitle', 'summary', 'package_path', 'topics_json']),
            Chapter::where('module_id', $m->id)->orderBy('id')->get()->toArray(),
            QuestionItem::where('module_id', $m->id)->orderBy('id')->get()->makeHidden('created_by')->toArray(),
            sha1_file($path), sha1_file(dirname($path).'/extra/index.json'),
        ];
    }

    private function changedHtml(): string
    {
        // Satu teks soal evaluasi diganti dan komentar ditambahkan supaya berkasnya berbeda.
        $stem = QuestionItem::where('origin_phase', 'evaluasi')->whereRelation('module', 'code', 'S12-06')->orderBy('id')->firstOrFail()->stem;
        $start = mb_substr($stem, 0, 25);
        $html = $this->html();
        $this->assertStringContainsString($start, $html);

        return str_replace($start, 'VERSI BARU '.$start, $html).'<!-- revisi -->';
    }

    private function finished(Module $m): UserModuleProgress
    {
        $student = User::factory()->create(['role' => 'student', 'onboarded_at' => now(), 'grade' => 12]);
        $items = QuestionItem::where('module_id', $m->id)->where('source', 'package')->get();
        $bucket = function (string $phase) use ($items): array {
            $q = $items->where('origin_phase', $phase);

            return ['answers' => $q->mapWithKeys(fn ($i) => [$i->external_id => $i->answer_json['key']])->all(), 'conf' => $q->mapWithKeys(fn ($i) => [$i->external_id => 'high'])->all(), 'done' => true];
        };
        $topics = [];
        for ($k = 0; $k < 3; $k++) {
            $q = $items->where('origin_phase', 'latihan')->where('topic_index', $k);
            $topics[] = ['learnDone' => true, 'trialA' => ['x' => 1], 'trialB' => ['x' => 1], 'cmpChecked' => true, 'missionPassed' => true, 'refChecked' => true,
                'quizAns' => $q->mapWithKeys(fn ($i) => [$i->external_id => $i->answer_json['key']])->all(),
                'quizConf' => $q->mapWithKeys(fn ($i) => [$i->external_id => 'high'])->all(),
                'quizChecked' => $q->mapWithKeys(fn ($i) => [$i->external_id => true])->all()];
        }

        return app(PackageProgressService::class)->sync($m, $student, app(TopicFlow::class)->normalise(['diag' => $bucket('diagnostik'), 'post' => $bucket('evaluasi'), 'topics' => $topics], 3))->fresh();
    }

    public function test_published_module_cannot_be_changed_directly(): void
    {
        [$mentor, $m] = $this->published();
        $before = $this->seen($m);
        $item = QuestionItem::where('module_id', $m->id)->where('source', '!=', 'package')->firstOrFail();
        $chapter = $m->chapters()->firstOrFail();

        foreach ([$mentor, $this->admin()] as $user) {
            $this->actingAs($user);
            $this->post(route('mentor.studio.identity', $m), ['title' => 'Diubah'])->assertForbidden();
            $this->post(route('mentor.studio.package', $m), ['package' => $this->file('m.html', $this->changedHtml())])->assertForbidden();
            $this->post(route('mentor.studio.extra', $m))->assertForbidden();
            $this->post(route('mentor.studio.questions.import', $m))->assertForbidden();
            $this->post(route('mentor.studio.questions.store', $m))->assertForbidden();
            $this->post(route('mentor.studio.questions.review', [$m, $item]), ['decision' => 'rejected'])->assertForbidden();
            $this->delete(route('mentor.studio.questions.delete', [$m, $item]))->assertForbidden();
            $this->patch(route('mentor.chapters.update', $chapter))->assertForbidden();
            $this->delete(route('mentor.chapters.delete', $chapter))->assertForbidden();
            $this->post(route('mentor.studio.submit', $m))->assertForbidden();
        }
        $this->assertSame($before, $this->seen($m));
        $this->get(route('mentor.studio.show', $m))->assertOk()->assertSee('Buat revisi')->assertDontSee('Unggah versi baru');

        // Modul bab resmi milik akun mentor juga tidak bisa diubah langsung oleh mentornya.
        $official = Module::where('code', 'E11-05')->firstOrFail();
        $this->actingAs(User::findOrFail($official->author_id))->delete(route('mentor.chapters.delete', $official->chapters()->firstOrFail()))->assertForbidden();
    }

    public function test_revision_reaches_students_only_after_approval_and_keeps_progress(): void
    {
        [$mentor, $m] = $this->published();
        $row = $this->finished($m);
        $this->assertTrue((bool) $row->module_passed);
        $this->assertSame([3, 100, 100], [$row->topics_done, $row->pre_score, $row->post_score]);
        $before = $this->seen($m);
        $chapterIds = $m->chapters()->pluck('id')->all();
        $changed = $this->changedHtml();

        $rev = $this->revise($m, $mentor);
        $this->assertSame($before, $this->seen($m));
        $this->assertSame($rev->id, $this->revise($m, $mentor)->id);
        $this->actingAs($mentor)->post(route('mentor.studio.submit', $rev))->assertSessionHas('status', fn ($s) => str_contains($s, 'masih sama'));

        // Mentor mengubah identitas, paket, dan bank soal di revisi.
        $drop = QuestionItem::where('module_id', $rev->id)->where('source', 'mentor')->orderBy('id')->firstOrFail();
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Gaya edisi dua', 'subtitle' => 'Uji', 'summary' => 'Uji', 'mystery_hook' => 'Mengapa?', 'goals' => ['Satu', 'Dua']])->assertRedirect();
        $this->post(route('mentor.studio.package', $rev), ['package' => $this->file('m.html', $changed)])->assertSessionHas('upload_report.ok', true);
        $this->delete(route('mentor.studio.questions.delete', [$rev, $drop]))->assertRedirect();
        $new = ['type' => 'mcq', 'stem' => 'Soal baru tentang gaya di pasar terapung?', 'options' => ['Satu', 'Dua'], 'whys' => ['', 'Keliru karena gaya bukan kecepatan.'], 'correct' => ['A'], 'explanation' => 'Pembahasan soal baru.', 'level' => 'C4', 'difficulty' => 2];
        for ($i = 0; $i < 2; $i++) {
            $this->post(route('mentor.studio.questions.store', $rev), ['stem' => $new['stem'].' '.$i] + $new)->assertSessionHasNoErrors();
        }
        $this->assertSame($before, $this->seen($m));

        // Siswa, tamu, dan mentor lain tidak bisa membuka revisi.
        auth()->logout();
        $this->assertNotSame(200, $this->get(route('learn.overview', $rev->slug))->status());
        $this->get(route('learn.player.package', $rev->slug))->assertNotFound();
        $this->get(route('modules.index', ['kelas' => 12]))->assertOk()->assertSee('Gaya di sekitar kita')->assertDontSee('Gaya edisi dua');
        $this->actingAs($this->newMentor('Mentor Lain'))->get(route('mentor.studio.show', $rev))->assertForbidden();
        $this->assertNotSame(200, $this->get(route('learn.overview', $rev->slug))->status());
        $this->get(route('learn.player.package', $rev->slug))->assertNotFound();

        $this->submit($rev, $mentor);
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Diam-diam diubah'])->assertForbidden();
        $this->assertSame($before, $this->seen($m));

        $this->actingAs($this->admin());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Revisi modul terbit')->assertDontSee('Belum bisa terbit.');
        $this->get(route('mentor.studio.show', $rev))->assertOk()->assertSee('Beda dengan versi terbit')->assertSee('Soal diubah')->assertSee('Soal baru')->assertSee('Soal ditarik');
        foreach ([1, 2, 3] as $topic) {
            $this->get(route('learn.simulation', ['slug' => $rev->slug, 'topik' => $topic]))->assertOk();
        }
        $this->get(route('learn.overview', $rev->slug))->assertOk();
        $this->post(route('admin.modules.approve', $rev), ['pengajuan' => $rev->fresh()->internal('pengajuan')['nomor']])->assertSessionHasErrors('tinjauan');
        $this->approve($rev)->assertRedirect(route('mentor.studio.show', $m));

        $live = $m->fresh();
        $this->assertSame(['S12-06', 'published', 'Gaya edisi dua', $m->slug], array_values($live->only(['code', 'status', 'title', 'slug'])));
        $this->assertSame($chapterIds, $live->chapters()->pluck('id')->all());
        $this->assertNull(Module::find($rev->id));
        $this->assertDirectoryDoesNotExist($this->storage.'/app/modules/'.$rev->slug);
        $this->assertStringContainsString('<!-- revisi -->', File::get(app(PackageImporter::class)->absolutePath($live->package_path)));

        // Soal lama tetap ada untuk membaca hasil ujian lama, tetapi tidak dipakai lagi.
        $retired = QuestionItem::where('module_id', $m->id)->where('external_id', 'like', ModuleRevision::RETIRED.'%')->get();
        $this->assertCount(2, $retired);
        $this->assertSame(['rejected'], $retired->pluck('review_status')->unique()->all());
        $post = app(TopicFlow::class)->assessmentItems($live, 'post');
        $this->assertCount(10, $post);
        $this->assertTrue($post->contains(fn ($q) => str_contains($q->stem, 'VERSI BARU')));

        // Progres siswa sama persis, dan tetap sama setelah dihitung ulang dengan soal versi baru.
        $cols = ['id', 'module_passed', 'pre_score', 'post_score', 'cbm_mastery_index', 'topics_done', 'missions_passed', 'mastery_level'];
        $this->assertSame($row->only($cols), $row->fresh()->only($cols));
        $student = User::findOrFail($row->user_id);
        $flow = app(TopicFlow::class);
        $flow->apply($live, $student, fn (array $s) => $s);
        $this->assertSame($row->only($cols), $row->fresh()->only($cols));
        $this->assertTrue(collect($flow->topicStatuses($live, $student))->every(fn ($t) => $t['done']));

        // Versi sebelumnya tersimpan lengkap, dan riwayatnya tercatat.
        $old = $this->storage.'/app/modules/_versi/'.$m->id.'/versi-1';
        $this->assertSame($before[3], sha1_file($old.'/index.html'));
        $this->assertCount(count($before[2]), json_decode(File::get($old.'/modul.json'), true)['soal']);
        $this->assertSame(['terbit', 'revisi_terbit'], array_column($live->internal('riwayat'), 'jenis'));

        // Seeder tidak menyentuhnya.
        $now = $this->seen($live);
        $this->seed(CurriculumSeeder::class);
        $this->assertSame($now, $this->seen($live));
        $this->assertSame(72, Module::whereNotNull('grade')->count());
    }

    public function test_changed_practice_question_keeps_the_topic_finished(): void
    {
        [, $m] = $this->published();
        $row = $this->finished($m);
        $items = QuestionItem::where('module_id', $m->id)->where('source', 'package')->get()->keyBy('external_id');
        $id = $items->where('origin_phase', 'latihan')->where('topic_index', 0)->keys()->first();

        $state = app(PackageProgressService::class)->freeze(json_decode($row->package_state_json, true), $items, [$id => true]);
        $this->assertTrue($state['topics'][0]['quizDone']);
        $this->assertArrayNotHasKey($id, $state['topics'][0]['quizChecked']);
        $this->assertSame(100, $state['post']['hasil']['pct']);

        // Topik yang latihannya belum tuntas tidak ikut dianggap tuntas.
        $partial = json_decode($row->package_state_json, true);
        array_pop($partial['topics'][1]['quizChecked']);
        $this->assertArrayNotHasKey('quizDone', app(PackageProgressService::class)->freeze($partial, $items, [])['topics'][1]);
    }

    public function test_rejected_revision_leaves_the_published_version_alone(): void
    {
        [$mentor, $m] = $this->published();
        $before = $this->seen($m);
        $rev = $this->revise($m, $mentor);
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Judul usulan'])->assertRedirect();
        $this->post(route('admin.modules.return', $rev), ['catatan' => 'Mentor tidak boleh.'])->assertForbidden();
        // Identitas yang tidak lengkap menahan pengajuan revisi, sama seperti modul baru.
        $this->post(route('mentor.studio.submit', $rev));
        $this->assertSame('draft', $rev->fresh()->status);
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Judul usulan', 'subtitle' => 'Uji', 'summary' => 'Uji', 'mystery_hook' => 'Mengapa?', 'goals' => ['Satu', 'Dua']]);
        $this->submit($rev, $mentor);

        $this->actingAs($this->admin());
        $this->post(route('admin.modules.return', $rev), ['catatan' => ''])->assertSessionHasErrors('catatan');
        $this->post(route('admin.modules.return', $rev), ['catatan' => 'Judulnya belum menggambarkan isi modul.'])->assertRedirect();
        $this->assertSame($before, $this->seen($m));
        $this->assertSame('draft', $rev->fresh()->status);
        $this->assertSame('revisi_ditolak', collect($m->fresh()->internal('riwayat'))->last()['jenis']);
        $this->assertTrue(EmailLog::where('user_id', $mentor->id)->where('subject', 'like', '%perlu revisi%')->exists());

        $this->actingAs($mentor)->get(route('mentor.studio.show', $rev))->assertOk()->assertSee('Judulnya belum menggambarkan isi modul.');
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Judul kedua', 'subtitle' => 'Uji', 'summary' => 'Uji', 'mystery_hook' => 'Mengapa?', 'goals' => ['Satu', 'Dua']])->assertRedirect();

        // Mentor membatalkan revisinya: isinya tersimpan di arsip versi, versi terbit utuh.
        $this->delete(route('mentor.studio.revision.cancel', $rev))->assertRedirect(route('mentor.studio.show', $m));
        $this->assertNull(Module::find($rev->id));
        $this->assertSame($before, $this->seen($m));
        $saved = File::glob($this->storage.'/app/modules/_versi/'.$m->id.'/batal-*/modul.json');
        $this->assertCount(1, $saved);
        $this->assertStringContainsString('Judul kedua', File::get($saved[0]));
    }

    public function test_admin_cannot_approve_a_page_that_is_out_of_date(): void
    {
        [$mentor, $m] = $this->published();
        $rev = $this->revise($m, $mentor);
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Pertama', 'subtitle' => 'Uji', 'summary' => 'Uji', 'mystery_hook' => 'Mengapa?', 'goals' => ['Satu', 'Dua']]);
        $this->submit($rev, $mentor);
        $seenByAdmin = $rev->fresh()->internal('pengajuan')['nomor'];

        $this->post(route('mentor.studio.withdraw', $rev))->assertRedirect();
        $this->post(route('mentor.studio.identity', $rev), ['title' => 'Kedua', 'subtitle' => 'Uji', 'summary' => 'Uji', 'mystery_hook' => 'Mengapa?', 'goals' => ['Satu', 'Dua']]);
        $this->submit($rev, $mentor);

        $this->actingAs($this->admin())->post(route('admin.modules.approve', $rev), ['tinjauan' => '1', 'pengajuan' => $seenByAdmin])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'berubah sejak'));
        $this->assertSame('Gaya di sekitar kita', $m->fresh()->title);
        $this->approve($rev);
        $this->assertSame('Kedua', $m->fresh()->title);
    }

    public function test_a_failed_publish_changes_nothing(): void
    {
        [$mentor, $m] = $this->published();
        $this->finished($m);
        $before = [$this->seen($m), UserModuleProgress::where('module_id', $m->id)->get()->toArray(), $m->fresh()->simulation_config_json];
        $changed = $this->changedHtml();
        $rev = $this->revise($m, $mentor);
        $this->post(route('mentor.studio.package', $rev), ['package' => $this->file('m.html', $changed)]);
        $this->submit($rev, $mentor);

        // Gagal tepat setelah berkas paket diganti.
        Module::deleting(fn (Module $x) => $x->isRevision() ? throw new RuntimeException('uji gagal') : null);
        try {
            app(ModuleRevision::class)->publish($rev->fresh(), $this->admin());
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('uji gagal', $e->getMessage());
        }
        $this->assertSame($before, [$this->seen($m), UserModuleProgress::where('module_id', $m->id)->get()->toArray(), $m->fresh()->simulation_config_json]);
        $this->assertSame('pending_review', $rev->fresh()->status);
        $this->assertDirectoryDoesNotExist($this->storage.'/app/modules/_versi/'.$m->id.'/versi-1');
    }

    public function test_module_with_an_open_revision_cannot_be_archived_and_slot_check_knows_it(): void
    {
        [$mentor, $m] = $this->published();
        $rev = $this->revise($m, $mentor);
        $this->actingAs($this->admin());
        $this->delete(route('admin.modules.archive', $rev))->assertStatus(422);
        $this->post(route('admin.modules.update', $m), ['action' => 'unpublish'])->assertRedirect();
        $this->delete(route('admin.modules.archive', $m))->assertStatus(422);
        $this->actingAs($mentor)->post(route('mentor.studio.identity', $m), ['title' => 'Lewat belakang'])->assertForbidden();

        $this->assertSame(0, Artisan::call('nyakola:slot-check', ['--json' => true]));
        $r = json_decode(Artisan::output(), true);
        $this->assertSame([72, 1], [count($r['slots']), $r['counts']['revisi']]);
        $this->assertSame(['revisi', 'aman'], array_values(array_intersect_key(collect($r['others'])->firstWhere('id', $rev->id), ['status' => 1, 'level' => 1])));
    }

    public function test_deleting_the_mentor_account_keeps_the_owner_and_the_module(): void
    {
        foreach (['profil', 'admin'] as $way) {
            [$mentor, $m] = $this->published($way === 'profil' ? 'S12-06' : 'S12-02');
            $mentor->update(['name' => 'Bu Sari '.$way]);
            $rev = $this->revise($m, $mentor);
            $before = $this->seen($m);
            $logs = ActivityLog::where('target_type', 'Module')->where('target_id', $m->id)->count();

            $way === 'profil'
                ? $this->actingAs($mentor)->delete(route('profile.destroy'), ['delete_password' => 'password'])->assertRedirect(route('home'))
                : $this->actingAs($this->admin())->delete(route('admin.users.delete', $mentor))->assertRedirect();
            $this->assertModelMissing($mentor);

            $m->refresh();
            $this->assertNull($m->author_id);
            $this->assertSame('Bu Sari '.$way, $m->authorName());
            $this->assertSame(['id' => $mentor->id, 'nama' => 'Bu Sari '.$way], array_diff_key($m->internal('penyusun_asal'), ['akun_dihapus_pada' => 1]));
            $this->assertStringNotContainsString($mentor->email, json_encode($m->simulation_config_json));
            $this->assertSame($before, $this->seen($m));
            $this->assertNotNull($rev->fresh());
            $this->assertSame($logs, ActivityLog::where('target_type', 'Module')->where('target_id', $m->id)->count());
            if ($way === 'profil') {
                $this->assertSame(0, ActivityLog::where('target_type', 'Module')->where('target_id', $m->id)->where('actor_name', '!=', $this->admin()->name)->whereNotNull('ip_address')->count());
                $this->assertDatabaseMissing('email_logs', ['recipient_email' => $mentor->email]);
            }
            $this->get(route('modules.index', ['kelas' => 12]))->assertOk()->assertSee($m->title)->assertDontSee('Disusun mentor');
            $this->actingAs($this->admin())->get(route('mentor.studio.show', $m))->assertOk()->assertSee('Bu Sari '.$way)->assertSee('akunnya sudah dihapus');
        }
        $this->seed(CurriculumSeeder::class);
        $this->assertSame('Bu Sari admin', $m->fresh()->authorName());
    }

    public function test_empty_slot_of_a_deleted_mentor_is_not_given_away(): void
    {
        $slot = Module::where('code', 'E11-06')->firstOrFail();
        User::findOrFail($slot->author_id)->delete();
        $this->assertFalse($slot->fresh()->neverOwned());

        $this->seed(CurriculumSeeder::class);
        $this->assertSame([$slot->id], Module::where('code', 'E11-06')->pluck('id')->all());
        $this->assertSame(72, Module::whereNotNull('grade')->count());
        $this->assertSame(0, Artisan::call('nyakola:slot-check'));
        $this->actingAs($this->newMentor())->post(route('mentor.studio.store'), ['code' => 'E11-06', 'title' => 'Ambil alih'])->assertSessionHasErrors('code');

        // Paket resmi juga tidak menimpa karya mentor yang akunnya sudah dihapus.
        $official = Module::where('code', 'M11-01')->firstOrFail();
        $owner = $this->newMentor();
        $official->update(['author_id' => $owner->id]);
        $owner->delete();
        $this->assertStringContainsString('akunnya sudah dihapus', (string) CurriculumSeeder::slotConflict('M11-01', collect([$official->fresh()])));
    }

    public function test_admin_transfers_ownership_with_a_record(): void
    {
        [$mentor, $m] = $this->published();
        $rev = $this->revise($m, $mentor);
        $to = $this->newMentor('Pak Budi');
        $data = ['mentor_id' => $to->id, 'catatan' => 'Bu Sari pindah tugas.'];

        $this->actingAs($mentor)->post(route('admin.modules.transfer', $m), $data)->assertForbidden();
        $this->actingAs($this->admin());
        $this->post(route('admin.modules.transfer', $m), ['mentor_id' => $to->id])->assertSessionHasErrors('catatan');
        $this->post(route('admin.modules.transfer', $m), ['mentor_id' => $this->admin()->id] + $data)->assertSessionHasErrors('mentor_id');
        $this->post(route('admin.modules.transfer', Module::where('code', 'S10-01')->firstOrFail()), $data)->assertSessionHasErrors('mentor_id');
        $this->post(route('admin.modules.transfer', $m), $data)->assertSessionHasNoErrors();

        $this->assertSame([$to->id, $to->id], [$m->fresh()->author_id, $rev->fresh()->author_id]);
        $last = collect($m->fresh()->internal('riwayat'))->last();
        $this->assertSame(['alih_pemilik', $mentor->id, $to->id, $data['catatan']], [$last['jenis'], $last['dari']['id'], $last['ke']['id'], $last['catatan']]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'module.transferred', 'target_id' => $m->id]);
        $this->actingAs($mentor)->get(route('mentor.studio.show', $m))->assertForbidden();
        $this->actingAs($to)->get(route('mentor.studio.show', $m))->assertOk()->assertSee('Mentor Uji → Pak Budi')->assertDontSee('Alihkan ke mentor lain');

        // Arsip juga bisa dialihkan setelah akun pemiliknya hilang, tanpa mengubah isinya.
        $archive = Module::where('code', 'EBT-03')->firstOrFail();
        User::findOrFail($archive->author_id)->delete();
        app(ModuleHistory::class)->transfer($archive->fresh(), $to, $this->admin(), 'Melanjutkan arsip.');
        $archive->refresh();
        $this->assertTrue($archive->isArchived());
        $this->assertSame([$to->id, 'EBT-03'], [$archive->author_id, $archive->code]);
        $this->assertNotEmpty($archive->internal('penyusun_asal')['nama']);
    }

    public function test_e11_07_is_reserved(): void
    {
        $mentor = $this->newMentor();
        foreach ([$mentor, $this->admin()] as $user) {
            $this->actingAs($user)->get(route('mentor.studio.create'))->assertOk()->assertDontSee('E11-07')->assertSee('E11-03');
            $this->post(route('mentor.studio.store'), ['code' => 'e11-07', 'title' => 'Energi air'])->assertSessionHasErrors('code');
        }
        $slot = Module::where('code', 'E11-07')->firstOrFail();
        $this->assertSame(['coming_soon', null], [$slot->status, $slot->author_id]);

        // Juga saat baris slotnya belum ada.
        $slot->delete();
        $this->post(route('mentor.studio.store'), ['code' => 'E11-07', 'title' => 'Energi air'])->assertSessionHasErrors('code');
        $this->assertFalse(Module::where('code', 'E11-07')->exists());
        $this->seed(CurriculumSeeder::class);

        // Arsip yang berasal dari slot itu tidak bisa mengisinya kembali.
        $m = $this->draft($mentor);
        $archive = app(ModuleArchive::class)->archive($m, $this->admin());
        $config = $archive->simulation_config_json;
        $config['arsip']['code'] = 'E11-07';
        $archive->update(['simulation_config_json' => $config]);
        $this->actingAs($this->admin())->post(route('admin.modules.restore', $archive))->assertSessionHas('status', fn ($s) => str_contains($s, 'dicadangkan'));
        $this->assertTrue($archive->fresh()->isArchived());

        $this->assertSame(0, Artisan::call('nyakola:slot-check'));
        $this->assertStringContainsString('Dicadangkan untuk modul resmi Energi Air', Artisan::output());
        Artisan::call('nyakola:slot-check', ['--json' => true]);
        $r = json_decode(Artisan::output(), true);
        $this->assertSame(count(CurriculumSeeder::RESERVED), $r['counts']['dicadangkan']);
        $this->assertContains('E11-07', array_column(array_filter($r['slots'], fn ($s) => $s['reserved']), 'code'));
        $this->get(route('admin.dashboard', ['tab' => 'modul']))->assertOk()->assertSee('Dicadangkan untuk modul resmi');
        $this->assertEmpty(array_intersect_key(CurriculumSeeder::RESERVED, CurriculumSeeder::PACKAGES));
    }

    public function test_module_files_are_on_a_persistent_volume(): void
    {
        $compose = File::get(base_path('compose.yaml'));
        $this->assertMatchesRegularExpression('/-\s+nyakola_module_files:\/app\/storage\/app\/modules\s/', $compose);
        $this->assertMatchesRegularExpression('/^volumes:.*^  nyakola_module_files:/ms', $compose);
        $this->assertStringContainsString('/storage/app/modules', File::get(base_path('.dockerignore')));
    }
}
