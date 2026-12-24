<?php

namespace Tests\Feature;

use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Balai Karsa: pemisahan peran mentor, penanya, dan siswa, serta status pertanyaan. */
class ForumMentorTest extends TestCase
{
    use RefreshDatabase;

    private User $asker;

    private User $helper;

    private User $mentor;

    private ForumCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->asker = $this->user('student', 'Galih Pratama');
        $this->helper = $this->user('student', 'Nadia Suryani');
        $this->mentor = $this->user('mentor', 'Ir. Hendra Wijaya, M.T.');
        $this->category = ForumCategory::firstOrCreate(['slug' => 'konsep'], ['name' => 'Tanya konsep']);
    }

    private function user(string $role, string $name): User
    {
        return User::factory()->create(['role' => $role, 'name' => $name, 'onboarded_at' => now()]);
    }

    private function thread(string $title = 'Kenapa benda jatuh dipercepat?'): ForumThread
    {
        return ForumThread::create([
            'forum_category_id' => $this->category->id,
            'user_id' => $this->asker->id,
            'slug' => str($title)->slug(),
            'title' => $title,
            'body' => 'Aku masih bingung di bagian ini.',
            'upvotes' => 16,
        ]);
    }

    private function reply(ForumThread $thread, User $user, array $extra = []): ForumReply
    {
        return ForumReply::create(['forum_thread_id' => $thread->id, 'user_id' => $user->id, 'body' => 'Karena ada gravitasi.'] + $extra);
    }

    private function answerStatus(ForumThread $thread): string
    {
        return ForumThread::withAnswerStatus()->findOrFail($thread->id)->answerStatus();
    }

    public function test_mentor_verifies_and_unverifies_a_student_answer(): void
    {
        $thread = $this->thread();
        $reply = $this->reply($thread, $this->helper);
        $this->assertSame(ForumThread::STATUS_ANSWERED, $this->answerStatus($thread));

        $this->actingAs($this->mentor)->get(route('forum.show', $thread->slug))->assertSee('Verifikasi jawaban');
        $this->post(route('forum.verify-reply', $reply), ['verified' => 1])->assertRedirect();
        $this->assertTrue($reply->fresh()->is_mentor_verified);
        $this->assertSame(ForumThread::STATUS_CHECKED, $this->answerStatus($thread));
        $this->get(route('forum.show', $thread->slug))->assertSee('✓ Diperiksa mentor')->assertSee('Batalkan verifikasi');

        $this->post(route('forum.verify-reply', $reply), ['verified' => 0])->assertRedirect();
        $this->assertFalse($reply->fresh()->is_mentor_verified);
        $this->assertSame(ForumThread::STATUS_ANSWERED, $this->answerStatus($thread));
    }

    #[DataProvider('nonMentorRoles')]
    public function test_only_mentors_can_verify_or_pin(string $role): void
    {
        $thread = $this->thread();
        $reply = $this->reply($thread, $this->helper);

        $this->actingAs($this->user($role, 'Bukan Mentor'));
        $this->post(route('forum.verify-reply', $reply), ['verified' => 1])->assertForbidden();
        $this->post(route('forum.pin', $thread), ['pinned' => 1])->assertForbidden();
        $this->get(route('forum.show', $thread->slug))->assertDontSee('Verifikasi jawaban')->assertDontSee('Sematkan');

        $this->assertFalse($reply->fresh()->is_mentor_verified);
        $this->assertFalse($thread->fresh()->is_pinned);
    }

    public static function nonMentorRoles(): array
    {
        return ['siswa' => ['student'], 'admin' => ['admin']];
    }

    public function test_guests_cannot_verify_or_pin(): void
    {
        $thread = $this->thread();
        $reply = $this->reply($thread, $this->helper);

        $this->post(route('forum.verify-reply', $reply), ['verified' => 1])->assertRedirect(route('login'));
        $this->post(route('forum.pin', $thread), ['pinned' => 1])->assertRedirect(route('login'));
    }

    public function test_mentor_answer_is_checked_automatically(): void
    {
        $thread = $this->thread();
        $this->assertSame(ForumThread::STATUS_WAITING, $this->answerStatus($thread));

        $this->actingAs($this->mentor)->post(route('forum.reply', $thread->slug), ['body' => 'Gaya gravitasi bekerja terus.'])->assertRedirect();
        $reply = $thread->replies()->firstOrFail();
        $this->assertSame(ForumThread::STATUS_CHECKED, $this->answerStatus($thread));
        $this->get(route('forum.show', $thread->slug))
            ->assertSee('Dijawab mentor')
            ->assertSee('Jawabanmu akan langsung ditandai sebagai penjelasan mentor.')
            ->assertDontSee('Batalkan verifikasi');

        $this->post(route('forum.verify-reply', $reply), ['verified' => 0]);
        $this->assertTrue($reply->fresh()->is_mentor_verified);
    }

    public function test_mentor_pins_and_unpins_a_question(): void
    {
        $thread = $this->thread();

        $this->actingAs($this->mentor)->post(route('forum.pin', $thread), ['pinned' => 1])->assertRedirect();
        $this->assertTrue($thread->fresh()->is_pinned);
        $this->get(route('forum.show', $thread->slug))->assertSee('Lepas sematan');

        $this->post(route('forum.pin', $thread), ['pinned' => 0])->assertRedirect();
        $this->assertFalse($thread->fresh()->is_pinned);
    }

    public function test_mentor_sees_interest_as_a_signal_and_cannot_vote(): void
    {
        $thread = $this->thread();

        $this->actingAs($this->mentor)->get(route('forum.show', $thread->slug))
            ->assertSee('16 pelajar ingin tahu')
            ->assertDontSee('Aku juga ingin tahu');
        $this->post(route('forum.upvote', $thread))->assertForbidden();
        $this->assertSame(16, $thread->fresh()->upvotes);

        $this->actingAs($this->helper)->get(route('forum.show', $thread->slug))->assertSee('Aku juga ingin tahu');
        $this->post(route('forum.upvote', $thread))->assertRedirect();
        $this->assertSame(17, $thread->fresh()->upvotes);
    }

    public function test_only_the_asker_chooses_and_choice_does_not_verify(): void
    {
        $thread = $this->thread();
        $reply = $this->reply($thread, $this->helper);

        $this->actingAs($this->mentor)->post(route('forum.best-reply', $reply))->assertForbidden();
        $this->actingAs($this->asker)->post(route('forum.best-reply', $reply))->assertRedirect();

        $this->assertTrue($reply->fresh()->is_best_answer);
        $this->assertFalse($reply->fresh()->is_mentor_verified);
        $this->assertSame(ForumThread::STATUS_ANSWERED, $this->answerStatus($thread));
        $this->get(route('forum.show', $thread->slug))->assertSee('Pilihan penanya')->assertDontSee('Jawaban terbaik');
    }

    public function test_needs_check_filter_is_for_mentors_only(): void
    {
        $this->thread('Pertanyaan tanpa balasan');
        $this->reply($this->thread('Pertanyaan dijawab siswa'), $this->helper);
        $this->reply($this->thread('Pertanyaan sudah diverifikasi'), $this->helper, ['is_mentor_verified' => true]);
        $this->reply($this->thread('Pertanyaan dijawab pakar'), $this->mentor);

        $this->get(route('forum.index', ['status' => 'perlu-diperiksa']))
            ->assertDontSee('Perlu diperiksa mentor')
            ->assertSee('Pertanyaan sudah diverifikasi');

        $this->actingAs($this->mentor)->get(route('forum.index', ['status' => 'perlu-diperiksa']))
            ->assertSee('Perlu diperiksa mentor')
            ->assertSee('Pertanyaan tanpa balasan')
            ->assertSee('Pertanyaan dijawab siswa')
            ->assertDontSee('Pertanyaan sudah diverifikasi')
            ->assertDontSee('Pertanyaan dijawab pakar');
    }

    public function test_status_filter_combines_with_search_module_and_theme_and_counts_match(): void
    {
        // Basis data tes sudah berisi pertanyaan contoh; hitungan tanpa saringan dibandingkan dengan keadaan awal.
        $before = $this->actingAs($this->mentor)->get(route('forum.index'))->viewData('statusCounts');
        $other = ForumCategory::firstOrCreate(['slug' => 'proyek'], ['name' => 'Proyek dan percobaan']);
        $module = Module::create(['code' => 'T-01', 'slug' => 'modul-uji', 'title' => 'Modul uji', 'subtitle' => 'Uji', 'summary' => 'Uji', 'status' => 'published', 'author_id' => $this->mentor->id]);

        $this->thread('Gravitasi tanpa balasan')->update(['module_id' => $module->id]);
        $this->thread('Gravitasi di tema lain')->update(['module_id' => $module->id, 'forum_category_id' => $other->id]);
        $this->thread('Magnet tanpa balasan')->update(['module_id' => $module->id]);
        $this->thread('Gravitasi tanpa modul');
        $answered = $this->thread('Gravitasi dijawab siswa');
        $answered->update(['module_id' => $module->id]);
        $this->reply($answered, $this->helper);
        $checked = $this->thread('Gravitasi diperiksa');
        $checked->update(['module_id' => $module->id]);
        $this->reply($checked, $this->helper, ['is_mentor_verified' => true]);

        $filters = ['cari' => 'Gravitasi', 'modul' => 'modul-uji', 'tema' => 'konsep'];
        $expected = ['menunggu' => 1, 'diperiksa' => 1, 'perlu-diperiksa' => 2];

        $this->actingAs($this->mentor);
        foreach ($expected as $status => $count) {
            $page = $this->get(route('forum.index', $filters + ['status' => $status]))->assertOk();
            $this->assertSame($expected, $page->viewData('statusCounts'));
            $this->assertSame($count, $page->viewData('threads')->total());
            $this->assertSame($count, $page->viewData('categories')->firstWhere('slug', 'konsep')->threads_count);
            $page->assertSee('name="status" value="'.$status.'"', false)
                ->assertSee('name="tema" value="konsep"', false)
                ->assertSee(route('forum.index', ['tema' => 'proyek', 'cari' => 'Gravitasi', 'modul' => 'modul-uji', 'status' => $status]));
        }

        $all = $this->get(route('forum.index'))->assertOk();
        $this->assertSame([
            'menunggu' => $before['menunggu'] + 4,
            'diperiksa' => $before['diperiksa'] + 1,
            'perlu-diperiksa' => $before['perlu-diperiksa'] + 5,
        ], $all->viewData('statusCounts'));
    }

    public function test_unknown_status_is_ignored_and_students_get_two_status_filters(): void
    {
        $this->thread('Pertanyaan tanpa balasan');

        foreach (['ngawur', ['menunggu']] as $status) {
            $this->actingAs($this->asker)->get(route('forum.index', ['status' => $status]))
                ->assertOk()
                ->assertSee('Pertanyaan tanpa balasan')
                ->assertSeeInOrder(['Semua status', 'Menunggu jawaban', 'Diperiksa mentor', 'Semua tema'])
                ->assertDontSee('Perlu diperiksa mentor')
                ->assertDontSee('Belum ada yang menjawab');
        }
    }

    public function test_list_shows_three_statuses_and_indonesian_relative_time(): void
    {
        $waiting = $this->thread('Pertanyaan tanpa balasan');
        $waiting->forceFill(['created_at' => now()->subHours(5)])->save();
        $this->reply($this->thread('Pertanyaan dijawab siswa'), $this->helper);
        $this->reply($this->thread('Pertanyaan dijawab pakar'), $this->mentor);

        $this->get(route('forum.index'))
            ->assertSee('Menunggu jawaban')
            ->assertSee('Ada jawaban')
            ->assertSee('✓ Diperiksa mentor')
            ->assertSee('5 jam lalu')
            ->assertDontSee('hours ago');
    }

    #[DataProvider('names')]
    public function test_first_name_skips_leading_titles(string $name, string $expected): void
    {
        $this->assertSame($expected, (new User(['name' => $name]))->firstName());
    }

    public static function names(): array
    {
        return [
            ['Ir. Hendra Wijaya, M.T.', 'Hendra'],
            ['Prof. Dr. Siti Aminah', 'Siti'],
            ['Dr.Budi Santoso', 'Budi'],
            ['dr Ratna Dewi', 'Ratna'],
            ['Hendra, M.T.', 'Hendra'],
            ['Irma Lestari', 'Irma'],
            ['Nadia Suryani', 'Nadia'],
            ['Ir.', 'Ir.'],
        ];
    }
}
