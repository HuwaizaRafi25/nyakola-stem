<?php

namespace Tests\Feature;

use App\Models\Module;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Teks studio modul bab yang sudah terpasang di server diperbarui oleh seeder deploy, tanpa menimpa suntingan mentor. */
class NativeModuleCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_video_stage_titles_are_sentence_case_indonesian(): void
    {
        foreach (['solar-cell-photovoltaic', 'battery-energy-storage'] as $slug) {
            $titles = collect(Module::where('slug', $slug)->firstOrFail()->video_choreography_json)->pluck('title');

            $this->assertNotEmpty($titles);
            foreach ($titles as $title) {
                $this->assertDoesNotMatchRegularExpression('/Opening|Thermal Derating|Blackout|Duel/', $title, $slug);
                // Sentence case: setelah kata pertama, hanya singkatan dan nama diri yang berhuruf kapital.
                $words = preg_split('/\s+/', trim((string) preg_replace('/^(Pembuka|Babak\s*\d+)\s*:\s*/u', '', $title)));
                foreach (array_slice($words, 1) as $word) {
                    if (preg_match('/^[A-Z][a-z]/', $word) && ! in_array($word, ['Posyandu', 'Isc'], true)) {
                        $this->fail("Judul video {$slug} belum sentence case: {$title}");
                    }
                }
            }
        }
    }

    public function test_deploy_seeder_rewrites_old_video_titles_on_existing_servers(): void
    {
        $module = Module::where('slug', 'solar-cell-photovoltaic')->firstOrFail();
        $stages = $module->video_choreography_json;
        $stages[3]['title'] = 'Babak 3: Thermal Derating (Suhu 60°C)';
        $stages[4]['title'] = 'Babak 4: Judul suntingan mentor';
        $module->update(['video_choreography_json' => $stages]);

        $this->seed(CurriculumSeeder::class);

        $titles = collect($module->fresh()->video_choreography_json)->pluck('title');
        $this->assertSame('Babak 3: Panas menurunkan tegangan (60°C)', $titles[3]);
        $this->assertSame('Babak 4: Judul suntingan mentor', $titles[4]);
    }
}
