<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Services\MissionCheck;
use App\Services\PackageImporter;
use App\Services\TopicFlow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Misi bernilai (penggeser) dinilai server dari himpunan nilai lulus yang dihasilkan
 * tools/studio_pass_sets.mjs. Putusan perangkat hanya dipakai bila himpunan itu tidak ada.
 */
class TopicMissionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('role', 'admin')->firstOrFail();
    }

    private function missionUrl(Module $module, int $topic): string
    {
        return route('learn.topic.mission', ['slug' => $module->slug, 'topik' => $topic]);
    }

    public function test_mission_value_off_grid_is_rejected(): void
    {
        $module = Module::where('code', 'E10-02')->firstOrFail();

        // Misi I: lengan kuasa 1–4 m dengan langkah 0,5 m.
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => 1.25, 'device_ok' => true])->assertStatus(422);
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => 4.5, 'device_ok' => true])->assertStatus(422);
    }

    public function test_flagship_mission_checked_against_pass_set(): void
    {
        $module = Module::where('code', 'E10-02')->firstOrFail();

        // 120 N / l_k ≤ 40 N dan ruang lengan ≤ 3,5 m: hanya 3 m dan 3,5 m.
        $this->assertEquals([3, 3.5], app(MissionCheck::class)->passSet($module, 0));
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => 3, 'device_ok' => false])
            ->assertOk()->assertJson(['passed' => true]);
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => 2, 'device_ok' => true])
            ->assertOk()->assertJson(['passed' => false]);
    }

    public function test_mentor_mission_uses_device_verdict(): void
    {
        $module = Module::where('code', 'E10-02')->firstOrFail()->replicate();
        $module->id = 999_999;
        $module->package_path = 'mentor/tanpa-himpunan-lulus.html';
        $control = ['type' => 'range', 'min' => 1, 'max' => 4, 'step' => 0.5];
        $check = new MissionCheck(app(PackageImporter::class));

        $this->assertNull($check->passSet($module, 0));
        $this->assertTrue($check->passes($module, 0, $control, 2, true));
        $this->assertFalse($check->passes($module, 0, $control, 3, false));
    }

    public function test_choice_mission_checked_on_server(): void
    {
        $module = Module::where('code', 'T10-04')->firstOrFail();

        // Sakelar 8-4-2-1: hanya 8 + 2 + 1 = 11 yang lulus. Putusan perangkat saja tidak cukup.
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => [1, 0, 1, 1], 'device_ok' => true])
            ->assertOk()->assertJson(['passed' => true]);
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => [1, 1, 1, 1], 'device_ok' => true])
            ->assertOk()->assertJson(['passed' => false]);
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 1), ['value' => null, 'device_ok' => true])
            ->assertOk()->assertJson(['passed' => false]);
        // Aturan lampu: nilai benar, tetapi siswa belum menguji keempat kombinasi di adegan.
        $this->actingAs($this->admin())->postJson($this->missionUrl($module, 3), ['value' => [1, 0], 'device_ok' => false])
            ->assertOk()->assertJson(['passed' => false]);
    }

    public function test_choice_mission_value_shapes(): void
    {
        $check = app(MissionCheck::class);
        $custom = ['type' => 'custom'];

        // Kotak centang: urutan klik tidak penting.
        $kolom = Module::where('code', 'T10-01')->firstOrFail();
        $this->assertTrue($check->passes($kolom, 2, $custom, [2, 0], true));
        $this->assertFalse($check->passes($kolom, 2, $custom, [0, 2, 4], true));
        // Penggeser di dalam adegan: angka.
        $this->assertTrue($check->passes($kolom, 1, $custom, 15, true));
        $this->assertFalse($check->passes($kolom, 1, $custom, 14, true));
        // Susunan langkah: langkah berulang tidak bisa dibuat siswa, jadi tidak lulus.
        $susun = Module::where('code', 'T10-02')->firstOrFail();
        $this->assertTrue($check->passes($susun, 0, $custom, [0, 1, 2, 3], true));
        $this->assertFalse($check->passes($susun, 0, $custom, [0, 0, 0, 0], true));
        $this->assertFalse($check->passes($susun, 0, $custom, ['x', 1, 2, 3], true));
    }

    /** T11-05 Topik I: enam struk [A5, B3, D7, A5, C3, D2] diputuskan 0 hitung, 1 salinan, 2 tahan. */
    public function test_audit_mission_passes_only_for_decisions_backed_by_the_data(): void
    {
        $module = Module::where('code', 'T11-05')->firstOrFail();
        $right = [0, 0, 2, 1, 0, 2];
        $check = app(MissionCheck::class);
        $control = app(TopicFlow::class)->studio($module, 0)['mission']['control'];
        $this->assertSame('custom', $control['type']);

        // Dari 3^6 = 729 kombinasi keputusan hanya satu yang lulus, jadi menebak tidak cukup.
        $passed = [];
        for ($n = 0; $n < 729; $n++) {
            $value = array_map(fn ($j) => intdiv($n, 3 ** $j) % 3, range(0, 5));
            if ($check->passes($module, 0, $control, $value, true)) {
                $passed[] = $value;
            }
        }
        $this->assertSame([$right], $passed);

        // Himpunan lulus sama dengan aturan materi yang dihitung ulang dari data di paket.
        $rows = [['A', 5], ['B', 3], ['D', 7], ['A', 5], ['C', 3], ['D', 2]];
        $html = (string) file_get_contents(app(PackageImporter::class)->absolutePath($module->package_path));
        $this->assertMatchesRegularExpression('/"rows": '.str_replace(' ', '\s*', preg_quote('[ ["A", 5], ["B", 3], ["D", 7], ["A", 5], ["C", 3], ["D", 2] ]', '/')).'/', $html);
        $rule = array_map(function (int $j) use ($rows) {
            $twins = array_filter($rows, fn ($r) => $r[0] === $rows[$j][0]);
            if (count(array_unique(array_column($twins, 1))) > 1) {
                return 2;
            }

            return array_key_first($twins) < $j ? 1 : 0;
        }, array_keys($rows));
        $this->assertSame($right, $rule);

        $url = $this->missionUrl($module, 1);
        $send = fn (mixed $value, bool $ok = true) => $this->actingAs($this->admin())->postJson($url, ['value' => $value, 'device_ok' => $ok])->assertOk()->json('passed');

        $this->assertTrue($send($right));
        foreach ([
            'semua dihitung' => [0, 0, 0, 0, 0, 0],
            'hanya salinan A ditandai' => [0, 0, 0, 1, 0, 0],
            'D kedua dianggap salinan' => [0, 0, 0, 1, 0, 1],
            'C disangka salinan B' => [0, 0, 2, 1, 1, 2],
            // Batas: totalnya tetap 11 buku, tetapi asli dan salinannya tertukar.
            'total benar, keputusan tertukar' => [1, 0, 2, 0, 0, 2],
            'kurang satu keputusan' => [0, 0, 2, 1, 0],
            'pilihan di luar daftar' => [0, 0, 2, 1, 0, 3],
            'nilai misi lama' => 1,
            'tanpa nilai' => null,
        ] as $case => $value) {
            $this->assertFalse($send($value), $case);
        }
        $this->assertFalse($send($right, false), 'adegan belum menyatakan lulus');
    }

    public function test_every_official_choice_mission_has_a_pass_set(): void
    {
        $check = app(MissionCheck::class);
        foreach (['T10-01', 'T10-02', 'T10-03', 'T10-04'] as $code) {
            $module = Module::where('code', $code)->firstOrFail();
            foreach (range(0, 2) as $k) {
                $this->assertNotEmpty($check->passSet($module, $k), "{$code} topik ".($k + 1).' belum punya pilihan lulus misi.');
            }
        }
    }

    public function test_every_official_range_mission_has_a_pass_set(): void
    {
        $flow = app(TopicFlow::class);
        $check = app(MissionCheck::class);
        $ranges = 0;

        foreach (Module::where('delivery', 'package')->orderBy('code')->get() as $module) {
            foreach (range(0, count($module->topicTitles()) - 1) as $k) {
                $control = $flow->studio($module, $k)['mission']['control'] ?? [];
                if (($control['type'] ?? '') !== 'range') {
                    continue;
                }
                $ranges++;
                $passes = $check->passSet($module, $k);
                $this->assertNotEmpty($passes, "{$module->code} topik ".($k + 1).' belum punya nilai lulus misi.');
                foreach ($passes as $value) {
                    $this->assertTrue(MissionCheck::inRange($control, $value), "{$module->code} topik ".($k + 1).": {$value} di luar rentang misi.");
                }
            }
        }

        $this->assertGreaterThanOrEqual(42, $ranges);
    }
}
