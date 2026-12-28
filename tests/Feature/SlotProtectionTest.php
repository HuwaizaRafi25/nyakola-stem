<?php

namespace Tests\Feature;

use App\Models\AiChatLog;
use App\Models\Chapter;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Services\ModuleArchive;
use App\Services\PackageImporter;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Slot kurikulum selalu 72, dan karya mentor tidak hilang atau tertimpa oleh seeder, pengarsipan, atau paket resmi.
 */
class SlotProtectionTest extends TestCase
{
    use RefreshDatabase;

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
        $this->storage = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nyakola-slot-'.uniqid();
        File::ensureDirectoryExists($this->storage.'/app');
        $this->app->useStoragePath($this->storage);
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->storage));
    }

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    private function mentor(): User
    {
        return User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();
    }

    private function draft(): Module
    {
        return Module::where('slug', 'mikrohidro-pltmh-desa')->firstOrFail();
    }

    /** Keadaan database lama: draf Mikrohidro menempati slot E11-07 dan menunggu kurasi. */
    private function oldState(): Module
    {
        Module::where('code', 'E11-07')->delete();
        $draft = $this->draft();
        $config = (array) $draft->simulation_config_json;
        unset($config['arsip']);
        $draft->update(['code' => 'E11-07', 'grade' => 11, 'strand' => 'engineering', 'status' => 'pending_review', 'simulation_config_json' => $config]);

        return $draft->fresh();
    }

    private function assertFullMap(): void
    {
        $codes = Module::whereNotNull('grade')->pluck('code');
        $this->assertCount(72, $codes);
        $this->assertCount(72, $codes->unique());
    }

    private function content(Module $m): array
    {
        $m = $m->fresh();

        return [
            $m->only(['id', 'author_id', 'slug', 'title', 'subtitle', 'summary', 'mystery_hook', 'roadmap_votes', 'delivery', 'package_path']),
            collect((array) $m->simulation_config_json)->except('arsip')->all(),
            Chapter::where('module_id', $m->id)->orderBy('id')->get()->toArray(),
            QuestionItem::where('module_id', $m->id)->orderBy('id')->get()->toArray(),
        ];
    }

    public function test_e11_07_exists_without_the_sample_draft(): void
    {
        Module::where('code', 'E11-07')->delete();
        $this->draft()->delete();

        $this->seed(CurriculumSeeder::class);

        $slot = Module::where('code', 'E11-07')->firstOrFail();
        $this->assertSame(['e11-07-energi-air', 'published', null], [$slot->slug, $slot->status, $slot->author_id]);
        $this->assertFullMap();
    }

    public function test_other_legacy_slots_are_also_created_when_their_old_row_is_missing(): void
    {
        Module::whereIn('code', ['E11-06', 'E12-02'])->delete();
        $this->seed(CurriculumSeeder::class);
        $this->assertFullMap();
    }

    public function test_legacy_coming_soon_stubs_from_old_seeder_upgrade_cleanly(): void
    {
        $mentor = $this->mentor();
        $e1106 = Module::where('code', 'E11-06')->firstOrFail();
        $e1106->chapters()->delete();
        $e1106->questionItems()->delete();
        $e1106->update([
            'slug' => 'coastal-wind-turbine',
            'title' => 'Aerodinamika Turbin Angin Pesisir Nusantara',
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
            'delivery' => 'native',
            'package_path' => null,
            'is_flagship' => false,
            'author_id' => $mentor->id,
        ]);

        $e1202 = Module::where('code', 'E12-02')->firstOrFail();
        $e1202->chapters()->delete();
        $e1202->questionItems()->delete();
        $e1202->update([
            'slug' => 'smart-microgrid-scada',
            'title' => 'Smart Microgrid & Pemantauan SCADA Industri',
            'status' => 'coming_soon',
            'engine_type' => 'coming_soon',
            'delivery' => 'native',
            'package_path' => null,
            'is_flagship' => false,
            'author_id' => null,
            'simulation_config_json' => ['penyusun_asal' => ['nama' => 'Ir. Hendra Wijaya, M.T.']],
        ]);

        $this->assertSame(0, Artisan::call('nyakola:slot-check'));
        $this->seed(CurriculumSeeder::class);

        $this->assertSame(['e11-06-energi-angin', 'published', null], [
            $e1106->fresh()->slug, $e1106->fresh()->status, $e1106->fresh()->author_id,
        ]);
        $this->assertSame(['e12-02-sistem-manajemen-energi', 'published', null], [
            $e1202->fresh()->slug, $e1202->fresh()->status, $e1202->fresh()->author_id,
        ]);
        $this->assertTrue($e1202->fresh()->neverOwned());
        $this->assertFullMap();
    }

    public function test_the_mikrohidro_draft_becomes_an_archive_and_keeps_everything(): void
    {
        $draft = $this->oldState();
        $before = $this->content($draft);
        $this->assertNotEmpty($before[2]);

        $this->seed(CurriculumSeeder::class);

        $archive = $draft->fresh();
        $this->assertSame(['EBT-03', 'draft', null], [$archive->code, $archive->status, $archive->grade]);
        $this->assertTrue($archive->isArchived());
        $this->assertSame($this->mentor()->id, $archive->author_id);
        $this->assertSame($before, $this->content($archive));
        $this->assertNotSame($archive->id, Module::where('code', 'E11-07')->firstOrFail()->id);
        $this->assertFullMap();

        $all = fn () => Module::orderBy('id')->get()->makeHidden('updated_at')->toArray();
        $once = $all();
        $this->seed(CurriculumSeeder::class);
        $this->assertSame($once, $all());
    }

    public function test_an_official_package_in_e11_07_does_not_touch_the_archive(): void
    {
        $before = $this->content($this->draft());
        $slot = Module::where('code', 'E11-07')->firstOrFail();

        // Paket acuan mewakili paket Energi Air yang belum diproduksi.
        app(PackageImporter::class)->import($slot, 'resources/nyakola-sains-10/hukum-newton.html');

        $this->assertSame(3, $slot->chapters()->count());
        $this->assertSame($before, $this->content($this->draft()));
    }

    public function test_a_real_mentors_draft_in_the_slot_is_left_alone(): void
    {
        $draft = $this->oldState();
        $draft->update(['author_id' => User::create(['name' => 'Mentor Asli', 'email' => 'asli@contoh.id', 'password' => 'rahasia123', 'role' => 'mentor'])->id]);
        $before = $draft->fresh()->toArray();

        try {
            $this->seed(CurriculumSeeder::class);
            $this->fail('Seeder seharusnya menahan karena E11-07 dimiliki mentor asli.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('E11-07', $e->getMessage());
        }

        $this->assertSame($before, $draft->fresh()->toArray());
        $this->assertFullMap();
    }

    public function test_native_mentor_module_cannot_be_published(): void
    {
        $draft = $this->oldState();
        $emptySlot = Module::create([
            'code' => 'S12-90', 'slug' => 's12-90-slot-kosong', 'title' => 'Slot kosong', 'subtitle' => '', 'summary' => '',
            'grade' => 12, 'strand' => 'science', 'category' => 'Sains', 'status' => 'coming_soon', 'engine_type' => 'coming_soon',
        ]);
        $this->actingAs($this->admin());

        $this->post(route('admin.modules.approve', $draft), ['tinjauan' => '1'])->assertRedirect();
        $this->assertSame('pending_review', $draft->fresh()->status);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Belum bisa terbit.');

        // Slot kosong dan draf yang belum diajukan juga tidak bisa dilewati.
        foreach ([$draft->code => 'pending_review', $emptySlot->code => 'coming_soon'] as $code => $status) {
            $m = Module::where('code', $code)->firstOrFail();
            $this->post(route('admin.modules.approve', $m), ['tinjauan' => '1']);
            $this->assertSame($status, $m->fresh()->status);
        }
    }

    public function test_academic_requirements_block_a_mentor_package(): void
    {
        $m = Module::where('code', 'S10-04')->firstOrFail();
        $m->update(['is_flagship' => false, 'status' => 'pending_review', 'author_id' => $this->mentor()->id]);
        QuestionItem::where('module_id', $m->id)->where('topic_index', 0)->delete();
        $this->actingAs($this->admin());

        $this->post(route('admin.modules.approve', $m), ['tinjauan' => '1'])->assertSessionHas('status', fn ($s) => str_contains($s, 'minimal 5 soal'));
        $this->assertSame('pending_review', $m->fresh()->status);
    }

    public function test_a_withdrawn_official_module_can_be_republished_but_not_archived(): void
    {
        $this->actingAs($this->admin());
        foreach (['E11-05', 'S10-01'] as $code) {
            $m = Module::where('code', $code)->firstOrFail();
            $this->post(route('admin.modules.update', $m), ['action' => 'unpublish'])->assertRedirect();
            $this->delete(route('admin.modules.archive', $m))->assertStatus(422);
            $this->get(route('admin.dashboard', ['tab' => 'modul']))->assertOk()->assertSee('Terbitkan kembali');
            $this->post(route('admin.modules.approve', $m), ['tinjauan' => '1'])->assertRedirect();
            $this->assertSame('published', $m->fresh()->status);
        }
    }

    private function claim(string $code): Module
    {
        $this->actingAs($this->mentor())->post(route('mentor.studio.store'), ['code' => $code, 'title' => 'Karya mentor'])->assertRedirect();
        $m = Module::where('code', $code)->firstOrFail();
        $this->post(route('mentor.studio.package', $m), ['package' => UploadedFile::fake()
            ->createWithContent('modul.html', File::get(resource_path('nyakola-sains-10/hukum-newton.html')))])->assertSessionHas('upload_report.ok', true);

        return $m->fresh();
    }

    public function test_archiving_keeps_the_draft_and_its_files_and_restoring_brings_them_back(): void
    {
        $m = $this->claim('S12-09');
        $before = $this->content($m);
        $slug = $m->slug;
        $this->actingAs($this->admin())->delete(route('admin.modules.archive', $m))->assertRedirect();

        $archive = $m->fresh();
        $this->assertTrue($archive->isArchived());
        $this->assertSame(array_slice($before, 1), array_slice($this->content($archive), 1));
        $file = app(PackageImporter::class)->absolutePath($archive->package_path);
        $this->assertFileExists($file);
        $this->assertFileDoesNotExist($this->storage.'/app/modules/'.$slug.'/index.html');
        $this->assertFullMap();
        $this->get(route('admin.dashboard', ['tab' => 'modul']))->assertOk()->assertSee('Kembalikan ke S12-09');

        // Kode bisa dipakai orang lain tanpa menimpa berkas arsip, dan arsip menolak kembali saat kode terisi.
        File::append($file, '<!-- penanda arsip -->');
        $other = $this->claim('S12-09');
        $this->assertNotSame($archive->id, $other->id);
        $this->assertStringContainsString('penanda arsip', File::get($file));
        $this->actingAs($this->admin())->post(route('admin.modules.restore', $archive))->assertSessionHas('status', fn ($s) => str_contains($s, 'sudah dipakai'));
        $this->assertTrue($archive->fresh()->isArchived());
        $this->assertFileExists($file);

        // Setelah kodenya kosong lagi, draf kembali utuh.
        $this->delete(route('admin.modules.archive', $other))->assertRedirect();
        $this->post(route('admin.modules.restore', $archive))->assertRedirect();
        $this->assertSame($before, $this->content($m));
        $this->assertSame(['S12-09', 12, 'draft'], array_values($m->fresh()->only(['code', 'grade', 'status'])));
        $this->assertFileExists($this->storage.'/app/modules/'.$slug.'/index.html');
    }

    public function test_a_failed_archive_changes_nothing(): void
    {
        $m = $this->claim('S12-09');
        $before = $m->toArray();
        $this->partialMock(CurriculumSeeder::class)->shouldReceive('restoreSlot')->andThrow(new RuntimeException('uji gagal'));

        try {
            app(ModuleArchive::class)->archive($m, $this->admin());
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('uji gagal', $e->getMessage());
        }
        $this->assertSame($before, $m->fresh()->toArray());
        $this->assertFileExists($this->storage.'/app/modules/'.$m->slug.'/index.html');
    }

    public function test_archives_are_read_only_and_the_reference_archive_has_no_restore(): void
    {
        $draft = $this->draft();
        $chapter = $draft->chapters()->firstOrFail();
        $before = $this->content($draft);
        $this->actingAs($this->mentor());

        $this->get(route('mentor.studio.show', $draft))->assertOk()->assertSee('Modul ini arsip');
        $this->get(route('learn.overview', $draft->slug))->assertOk();
        $this->post(route('mentor.studio.identity', $draft), ['title' => 'Diubah'])->assertForbidden();
        $this->post(route('mentor.studio.package', $draft))->assertForbidden();
        $this->delete(route('mentor.chapters.delete', $chapter))->assertForbidden();

        $this->actingAs($this->admin());
        $this->delete(route('admin.modules.archive', $draft))->assertStatus(422);
        $this->post(route('admin.modules.restore', $draft))->assertRedirect();
        $this->assertSame($before, $this->content($draft));
        $this->assertSame('EBT-03', $draft->fresh()->code);
    }

    public function test_slot_check_only_reads_and_names_no_one(): void
    {
        $this->oldState();
        $writes = [];
        DB::listen(function ($q) use (&$writes): void {
            if (! preg_match('/^\s*(select|pragma)/i', $q->sql)) {
                $writes[] = $q->sql;
            }
        });

        $this->assertSame(0, Artisan::call('nyakola:slot-check'));
        $text = Artisan::output();
        $this->assertStringContainsString('arsip EBT-03', $text);
        $this->assertStringContainsString('Aman untuk deploy', $text);
        $this->assertStringNotContainsString('@', $text);
        $this->assertStringNotContainsString($this->mentor()->name, $text);
        $this->assertSame([], $writes);

        $this->assertSame(0, Artisan::call('nyakola:slot-check', ['--json' => true]));
        $this->assertCount(72, json_decode(Artisan::output(), true)['slots']);
    }

    /** Perkiraan slot-check harus sama dengan yang benar-benar terjadi saat seeder berjalan. */
    public function test_slot_check_blocks_what_would_stop_the_seeder(): void
    {
        $check = fn () => Artisan::call('nyakola:slot-check');
        $mentor = $this->mentor()->id;
        $official = Module::where('code', 'M11-01')->firstOrFail();

        foreach ([['author_id' => $mentor], ['slug' => 'slug-lain'], ['package_path' => 'storage:modules/x/index.html']] as $change) {
            $old = $official->only(array_keys($change));
            $official->update($change);
            $this->assertSame(1, $check(), json_encode($change));
            try {
                $this->seed(CurriculumSeeder::class);
                $this->fail('Seeder seharusnya berhenti: '.json_encode($change));
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('M11-01', $e->getMessage());
            }
            $official->refresh()->update($old);
            $this->assertSame(0, $check());
        }
    }

    public function test_slot_check_finds_duplicates_and_missing_slots(): void
    {
        $copy = Module::where('code', 'S12-06')->firstOrFail()->replicate();
        $copy->slug = 'kembar';
        $copy->save();
        $this->assertSame(1, Artisan::call('nyakola:slot-check'));
        $copy->delete();

        Module::where('code', 'E11-07')->delete();
        $this->assertSame(0, Artisan::call('nyakola:slot-check'));
        $this->assertStringContainsString('Modul resmi baru akan dibuat dan diterbitkan', Artisan::output());
    }

    public static function messages(): array
    {
        return [
            'kurang dari angka' => ['kenapa x<3 dan bukan x>3?', 'kenapa x<3 dan bukan x>3?'],
            'kurang dari sama dengan' => ['stok <= 2 atau stok >= 7?', 'stok <= 2 atau stok >= 7?'],
            'tanpa spasi' => ['kalau 2<=n<=5 nilainya apa', 'kalau 2<=n<=5 nilainya apa'],
            // Spasi memutus "<" dari huruf supaya tidak pernah terbaca sebagai tag. Maknanya tetap.
            'variabel' => ['apakah a<b selalu benar', 'apakah a< b selalu benar'],
            'skrip' => ['halo <script>alert(1)</script>bara', 'halo bara'],
            'gambar' => ['halo <img src=x onerror=alert(1)> bara', 'halo  bara'],
            'tag putus' => ['halo <svg/onload=alert(1) bara', 'halo < svg/onload=alert(1) bara'],
            'entitas tetap entitas' => ['halo &lt;img src=x onerror=alert(1)&gt;', 'halo &lt;img src=x onerror=alert(1)&gt;'],
        ];
    }

    #[DataProvider('messages')]
    public function test_bara_receives_math_signs_whole_and_no_tags(string $typed, string $received): void
    {
        $student = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        $module = Module::where('code', 'M11-01')->firstOrFail();

        $reply = $this->actingAs($student)->postJson(route('learn.ai-chat', $module->slug), [
            'message' => $typed, 'simulation_state' => ['topik' => 1, 'uji_a' => 'x<3 lulus', 'uji_b' => '<script>alert(2)</script>y <= 4'],
        ])->assertOk()->json('reply');

        $this->assertSame($received, AiChatLog::where('user_id', $student->id)->where('role', 'user')->latest('id')->value('message'));
        $this->assertDoesNotMatchRegularExpression('#<[a-z/!?]#i', $reply);
        if (! str_contains($typed, 'halo')) {
            $trialReply = $this->actingAs($student)->postJson(route('learn.ai-chat', $module->slug), [
                'message' => 'apa arti hasil uji A dan B?', 'simulation_state' => ['topik' => 1, 'uji_a' => 'x<3 lulus', 'uji_b' => '<script>alert(2)</script>y <= 4'],
            ])->assertOk()->json('reply');
            $this->assertDoesNotMatchRegularExpression('#<[a-z/!?]#i', $trialReply);
            $this->assertStringContainsString('x<3 lulus', $trialReply);
            $this->assertStringContainsString('y <= 4', $trialReply);
        }
    }

    public function test_bara_explains_when_a_message_is_only_markup(): void
    {
        $module = Module::where('code', 'M11-01')->firstOrFail();
        $this->actingAs(User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail())
            ->postJson(route('learn.ai-chat', $module->slug), ['message' => '<b></b>'])
            ->assertStatus(422)->assertJsonPath('status', 'empty');
    }
}
