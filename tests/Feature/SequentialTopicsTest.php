<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\TetesEvent;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\MissionCheck;
use App\Services\TopicFlow;
use App\Support\Confidence;
use App\Support\DiagnosticGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Topik modul topik terbuka berurutan, dengan aturan yang sama untuk siswa yang masuk dan tamu. */
class SequentialTopicsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => null]);
    }

    private function module(string $code = 'E10-02'): Module
    {
        return Module::with('chapters')->where('code', $code)->firstOrFail();
    }

    /** Masuk sebagai siswa tanpa progres, atau tetap tamu, lalu selesaikan Cek awal lewat rutenya. */
    private function begin(string $who, Module $module): ?User
    {
        $user = null;
        if ($who === 'siswa') {
            $user = User::where('email', 'siswa.baru@nyakola.id')->firstOrFail();
            UserModuleProgress::where('user_id', $user->id)->delete();
            $this->actingAs($user);
        }
        $items = app(TopicFlow::class)->assessmentItems($module, 'pre');
        $this->postJson(route('learn.diagnostic.submit', $module->slug), [
            'phase' => 'pre',
            'answers' => $items->map(fn ($q) => $q->answer_json['key'])->all(),
            'confidences' => $items->map(fn () => 'low')->all(),
        ])->assertOk();
        if (! $user) {
            $this->withCredentials()->withCookie(DiagnosticGate::COOKIE, (string) $module->id);
        }

        return $user;
    }

    private function chapterUrl(Module $module, int $n): string
    {
        return route('learn.chapter', [$module->slug, $n]);
    }

    private function studioUrl(Module $module, int $n): string
    {
        return route('learn.simulation', ['slug' => $module->slug, 'topik' => $n]);
    }

    /** Baca materi lalu jalankan studio sampai misi berhasil, tanpa refleksi. */
    private function finishMission(Module $module, int $n): void
    {
        $step = fn (string $name, array $extra = []) => route("learn.topic.$name", ['slug' => $module->slug, 'topik' => $n] + $extra);
        $this->post($step('read'))->assertRedirect($this->studioUrl($module, $n));
        $this->postJson($step('trial', ['which' => 'A']), ['summary' => ['x' => '1']])->assertOk();
        $this->postJson($step('trial', ['which' => 'B']), ['summary' => ['x' => '2']])->assertOk();
        $this->postJson($step('compare'), ['choice' => 0])->assertOk();
        $pass = app(MissionCheck::class)->passSet($module, $n - 1);
        $this->postJson($step('mission'), ['value' => $pass[0], 'device_ok' => true])->assertOk()->assertJson(['passed' => true]);
    }

    private function check(Module $module, int $n, QuestionItem $item, bool $correct = true, string $confidence = 'low')
    {
        $key = $item->answer_json['key'];

        return $this->postJson(route('learn.topic.quiz', [$module->slug, $n, $item->id]), [
            'answer' => $correct ? $key : ($key === 'A' ? 'B' : 'A'),
            'confidence' => $confidence,
        ]);
    }

    private function finishTopic(Module $module, int $n): void
    {
        $this->finishMission($module, $n);
        app(TopicFlow::class)->quizItems($module, $n - 1)->each(fn ($item) => $this->check($module, $n, $item)->assertOk());
    }

    /** @return array<string, array{string}> */
    public static function learners(): array
    {
        return ['siswa' => ['siswa'], 'tamu' => ['tamu']];
    }

    #[DataProvider('learners')]
    public function test_next_topic_opens_only_after_mission_and_all_five_questions(string $who): void
    {
        $module = $this->module();
        $user = $this->begin($who, $module);
        $rows = UserModuleProgress::count();
        $tetes = TetesEvent::count();
        $first = $this->chapterUrl($module, 1);
        $gate = fn () => $this->get($first)->assertOk()->viewData('nextGate');

        $assertLocked = function () use ($module, $first): void {
            foreach ([2, 3] as $n) {
                $this->get($this->chapterUrl($module, $n))->assertRedirect($first)->assertSessionHas('status');
                $this->get($this->studioUrl($module, $n))->assertRedirect($first)->assertSessionHas('status');
                $this->post(route('learn.topic.read', [$module->slug, $n]))->assertRedirect($first);
                $this->postJson(route('learn.topic.trial', [$module->slug, $n, 'A']), ['summary' => []])->assertStatus(409);
            }
        };

        $assertLocked();
        $this->get($first)->assertSee('data-next-locked', false)
            ->assertSee('Selesaikan misi Studio Topik I dan periksa semua 5 soal di atas untuk membuka Topik II.');
        $items = app(TopicFlow::class)->quizItems($module, 0);
        $this->assertCount(5, $items);
        $this->check($module, 1, $items[0])->assertStatus(409);

        $this->finishMission($module, 1);
        $assertLocked();
        $this->get($first)->assertSee('Periksa 5 soal latihan lagi di atas untuk membuka Topik II.');

        // Keliru sekalipun tetap boleh lanjut: yang disyaratkan hanya soal sudah diperiksa.
        foreach ($items->take(4) as $i => $item) {
            $this->check($module, 1, $item, false, Confidence::LEVELS[$i % 3])->assertOk()->assertJson(['correct' => false]);
        }
        $assertLocked();
        $state = $gate();
        $this->assertSame([false, true, 1, true], [$state['open'], $state['mission'], $state['left'], $state['waitsOnlyHere']]);
        $this->assertSame('Periksa 1 soal latihan lagi di atas untuk membuka Topik II.', $state['hints'][1]);

        $this->check($module, 1, $items[4], true, 'high')->assertOk()->assertJson(['correct' => true, 'explanation' => $items[4]->explanation]);
        $this->assertTrue($gate()['open']);
        $this->get($this->chapterUrl($module, 2))->assertOk();
        $this->get($this->studioUrl($module, 2))->assertOk();
        $this->get($this->chapterUrl($module, 3))->assertRedirect($this->chapterUrl($module, 2));
        $this->assertCount(5, $this->get($first)->assertOk()->viewData('topicState')['quizChecked']);

        if (! $user) {
            $this->assertSame([$rows, $tetes], [UserModuleProgress::count(), TetesEvent::count()], 'Progres tamu tidak boleh masuk basis data.');
        }
    }

    #[DataProvider('learners')]
    public function test_every_door_shows_the_same_lock(string $who): void
    {
        $module = $this->module('S10-04');
        $this->begin($who, $module);
        $second = 'href="'.$this->chapterUrl($module, 2).'"';

        $this->get(route('learn.overview', $module->slug))->assertOk()
            ->assertSee('Terkunci. Selesaikan Topik I dulu: misi Studio berhasil dan 5 soal latihannya diperiksa.')
            ->assertSee('href="'.$this->chapterUrl($module, 1).'"', false)
            ->assertDontSee($second, false);
        $this->get($this->chapterUrl($module, 1))->assertSee('Topik II · ', false)->assertSee('· Terkunci', false);
        $studio = $this->get($this->studioUrl($module, 1))->assertOk()->assertSee('Topik II masih terkunci');
        foreach ($module->topicTitles() as $title) {
            $studio->assertSee($title);
        }
        $studio->assertDontSee($second, false);
        $this->assertSame([false, true, true], array_map(fn ($s) => $s['locked'] !== null, $studio->viewData('statuses')));

        $this->finishTopic($module, 1);
        $this->get(route('learn.overview', $module->slug))->assertSee($second, false);
        $this->get($this->studioUrl($module, 1))->assertSee($second, false)->assertSee('Lanjut ke Topik II →');
    }

    public function test_guest_finishes_every_topic_but_evaluation_and_practice_need_an_account(): void
    {
        $module = $this->module();
        $this->begin('tamu', $module);
        $evaluation = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
        $post = app(TopicFlow::class)->assessmentItems($module, 'post');
        $this->get($this->chapterUrl($module, 1))
            ->assertSeeInOrder(['id="latihan"', 'Kamu belajar sebagai tamu', 'href="'.route('login').'"', 'href="'.route('register').'"'], false);

        foreach ([1, 2, 3] as $n) {
            $this->get($evaluation)->assertOk()->assertSee(TopicFlow::EVALUATION_LOCKED)->assertDontSee($post->first()->stem);
            $this->finishTopic($module, $n);
        }

        $this->get($this->chapterUrl($module, 3))->assertSee('Masuk untuk ikut Evaluasi');
        $this->get($evaluation)->assertOk()->assertSee('Semua topik selesai.')->assertSee(route('register'))->assertDontSee($post->first()->stem);
        $this->postJson(route('learn.diagnostic.submit', $module->slug), [
            'phase' => 'post',
            'answers' => $post->map(fn ($q) => $q->answer_json['key'])->all(),
            'confidences' => $post->map(fn () => 'high')->all(),
        ])->assertForbidden();
        foreach (['drill', 'mastery'] as $kind) {
            $this->get(route('assess.start', [$module->slug, $kind]))->assertRedirect(route('login'));
        }
    }

    public function test_student_evaluation_waits_for_the_last_quiz(): void
    {
        $module = $this->module();
        $this->begin('siswa', $module);
        $evaluation = route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']);
        $this->finishTopic($module, 1);
        $this->finishTopic($module, 2);
        $this->finishMission($module, 3);

        $this->get($this->chapterUrl($module, 3))->assertSee('Periksa 5 soal latihan lagi di atas untuk membuka Evaluasi.');
        $this->assertSame(3, $this->get($evaluation)->assertOk()->viewData('evaluationLockedAt'));
        app(TopicFlow::class)->quizItems($module, 2)->each(fn ($item) => $this->check($module, 3, $item, false));
        $this->assertNull($this->get($evaluation)->assertOk()->viewData('evaluationLockedAt'));
    }

    public function test_topics_opened_before_the_lock_existed_stay_open(): void
    {
        $module = $this->module();
        $user = $this->begin('siswa', $module);
        app(TopicFlow::class)->apply($module, $user, function (array $s) {
            $s['topics'][1]['learnDone'] = true;

            return $s;
        });

        $this->get($this->chapterUrl($module, 2))->assertOk()->assertSee('Selesaikan misi Studio dan soal latihan Topik I dulu untuk membuka Topik III.');
        $this->get($this->studioUrl($module, 2))->assertOk();
        $this->get($this->chapterUrl($module, 3))->assertRedirect($this->chapterUrl($module, 1));
    }

    public function test_staff_review_every_topic_without_locks(): void
    {
        $module = $this->module();
        foreach (['admin@nyakola.id', 'mentor.ebt@nyakola.id'] as $email) {
            $this->actingAs(User::where('email', $email)->firstOrFail());
            foreach ([1, 2, 3] as $n) {
                $this->get($this->chapterUrl($module, $n))->assertOk()->assertDontSee('data-next-locked', false)->assertDontSee('· Terkunci', false);
                $this->get($this->studioUrl($module, $n))->assertOk()->assertDontSee('masih terkunci');
            }
            $this->get(route('learn.diagnostic', ['slug' => $module->slug, 'fase' => 'akhir']))->assertOk()->assertDontSee(TopicFlow::EVALUATION_LOCKED);
            $this->check($module, 3, app(TopicFlow::class)->quizItems($module, 2)->first())->assertOk();
        }
    }

    public function test_next_hint_names_exactly_what_is_missing(): void
    {
        $hint = fn (bool $mission, int $left) => TopicFlow::nextHint('Topik I', 'Topik II', $mission, $left, 5);

        $this->assertSame('Selesaikan misi Studio Topik I dan periksa semua 5 soal di atas untuk membuka Topik II.', $hint(false, 5));
        $this->assertSame('Selesaikan misi Studio Topik I untuk membuka Topik II.', $hint(false, 0));
        $this->assertSame('Periksa 2 soal latihan lagi di atas untuk membuka Topik II.', $hint(true, 2));
    }

    public function test_quiz_feedback_never_repeats_itself(): void
    {
        $seen = [];
        foreach ([true, false] as $correct) {
            foreach (Confidence::LEVELS as $level) {
                $text = Confidence::feedback($correct, $level);
                $seen[] = $text;
                $this->assertSame(1, preg_match_all('/belum tepat|tepat|keliru/iu', $text), $text);
            }
        }
        $this->assertCount(6, array_unique($seen));

        $module = $this->module();
        $this->begin('tamu', $module);
        $this->finishMission($module, 1);
        $item = app(TopicFlow::class)->quizItems($module, 0)->first();
        $this->check($module, 1, $item, false, 'low')->assertOk()->assertJson(['feedback' => Confidence::feedback(false, 'low')]);
        // Kotak umpan balik hanya menampilkan satu kalimat dari server, tanpa awalan tambahan.
        $this->get($this->chapterUrl($module, 1))->assertSee('x-text="result.feedback"', false)
            ->assertDontSee('Belum tepat. Belum tepat')->assertDontSee("'Belum tepat.'", false);
    }
}
