<?php

namespace Tests\Feature;

use App\Models\ForumCategory;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    /**
     * Stops before any migration runs if the suite is ever pointed at a real database file.
     */
    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertStringStartsWith(sys_get_temp_dir().DIRECTORY_SEPARATOR.'nyakola-tes-', config('database.connections.sqlite.database'));
    }

    public function test_guest_sees_learning_calls_to_action_and_public_navigation(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee(route('register'))
            ->assertSee('data-hero-world', false)
            ->assertSee('Seberapa yakin?')
            ->assertDontSee('Lab 3D')
            ->assertSee('Karena ilmu seharusnya dipahami dan dipakai, bukan cuma dihafal.')
            ->assertSee(route('sessions.index'))
            ->assertDontSee('Buka studio 3D-nya')
            ->assertDontSee('Coba satu soal')
            ->assertDontSee('Mulai belajar, gratis')
            ->assertSee(route('learn.overview', 'solar-cell-photovoltaic'))
            ->assertSee(route('learn.overview', 'battery-energy-storage'))
            ->assertSeeInOrder(['Beranda', 'Modul', 'Balai Karsa', 'Tentang', 'Masuk', 'Daftar gratis'])
            ->assertDontSee('Lanjut ke dasbor');

        // Setiap rumpun terwakili oleh modul pembukanya, bukan hanya rumpun yang kodenya paling awal.
        foreach (['S10-01', 'T10-01', 'E10-01', 'M10-01'] as $code) {
            $response->assertSee(route('learn.overview', Module::where('code', $code)->value('slug')));
        }
    }

    public function test_hero_shows_a_preview_of_its_first_scene_while_3d_loads(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, preg_match('~data-hw="scenes">(.*?)</script>~s', $html, $found));
        $scenes = json_decode($found[1], true);

        $this->assertMatchesRegularExpression('~<image href="[^"]*images/nyakola/hero/'.$scenes[0]['key'].'\.webp\?v=\d+"~', $html);
        $this->assertStringContainsString($scenes[0]['readout'], $html);
        foreach ($scenes as $scene) {
            $this->assertFileExists(public_path("images/nyakola/hero/{$scene['key']}.webp"), 'Adegan mana pun bisa menjadi yang pertama.');
        }
    }

    #[DataProvider('workspaces')]
    public function test_authenticated_visitor_is_sent_to_a_workspace_their_role_can_open(string $email, string $path): void
    {
        $this->actingAs(User::where('email', $email)->firstOrFail());

        $this->get('/')
            ->assertOk()
            ->assertSee('Lanjut ke dasbor')
            ->assertSee('href="'.url($path).'" class="inline-flex', false)
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('href="'.route('register').'"', false);
        $this->get($path)->assertOk();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function workspaces(): array
    {
        return [
            'student' => ['siswa.aktif@nyakola.id', '/dashboard'],
            'mentor' => ['mentor.ebt@nyakola.id', '/mentor'],
            'admin' => ['admin@nyakola.id', '/admin'],
        ];
    }

    public function test_landing_page_omits_judge_mode_educator_content_and_initial_scroll(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Mode Penguji')
            ->assertDontSee('Katalog STEM')
            ->assertDontSee('CBM')
            ->assertDontSee('SDG 4')
            ->assertDontSee('Guru')
            ->assertDontSee('nyakola-landing-vista-entry');
    }

    public function test_login_page_has_no_test_shortcuts(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Lupa kata sandi?')
            ->assertDontSee('auth/demo')
            ->assertDontSee('Mode Penguji');
    }

    public function test_unpublished_module_is_not_offered_as_ready_to_open(): void
    {
        Module::where('slug', 'battery-energy-storage')->update(['status' => 'draft']);

        $this->get('/')
            ->assertOk()
            ->assertSee(route('learn.overview', 'solar-cell-photovoltaic'))
            ->assertDontSee(route('learn.overview', 'battery-energy-storage'));
    }

    public function test_shows_the_three_latest_unlocked_forum_topics_with_escaped_titles(): void
    {
        ForumThread::query()->delete();
        $this->createThread('Topik paling lama', 5);
        $this->createThread('Topik ketiga', 4);
        $this->createThread('Topik kedua', 3);
        $this->createThread('Topik <b>terbaru</b>', 2);
        $this->createThread('Topik terkunci', 1, isLocked: true);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Topik <b>terbaru</b>', 'Topik kedua', 'Topik ketiga'])
            ->assertDontSee('Topik paling lama')
            ->assertDontSee('Topik terkunci');
    }

    public function test_invites_the_first_question_when_forum_has_no_topics(): void
    {
        ForumThread::query()->delete();

        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada topik yang dibuka.')
            ->assertDontSee('Topik terbaru');
    }

    private function createThread(string $title, int $daysAgo, bool $isLocked = false): void
    {
        $thread = new ForumThread([
            'forum_category_id' => ForumCategory::firstOrFail()->id,
            'user_id' => User::firstOrFail()->id,
            'slug' => 'topik-'.$daysAgo,
            'title' => $title,
            'body' => 'Isi topik untuk pengujian.',
            'is_locked' => $isLocked,
        ]);
        $thread->created_at = now()->subDays($daysAgo);
        $thread->save();
    }
}
