<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Services\BankImporter;
use App\Services\PackageImporter;
use App\Support\Curriculum;
use App\Support\TopicMap;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Menyusun katalog NYAKOLA mengikuti peta kurikulum Kelas → Rumpun → Modul:
 * - empat modul Sains Kelas 10 (paket interaktif) terbit dan soalnya masuk bank soal;
 * - modul energi lama dipetakan ke kode kurikulum resmi;
 * - judul lain dari peta kurikulum menjadi slot kosong (coming_soon) yang bisa diklaim mentor di Studio Modul.
 * Aman dijalankan berulang.
 */
class CurriculumSeeder extends Seeder
{
    /** Modul paket yang sudah lulus produksi. */
    private const PACKAGES = [
        'S10-01' => [
            'slug' => 'besaran-dan-pengukuran',
            'file' => 'resources/nyakola-sains-10/besaran-pengukuran.html',
            'subtitle' => 'Satuan, alat ukur, dan seberapa yakin kita pada sebuah hasil ukur.',
            'hook' => 'Beras yang sama ditimbang di dua warung dan hasilnya berbeda. Mana yang benar, atau keduanya benar?',
            'summary' => 'Kamu belajar membedakan besaran pokok dan turunan, memilih alat ukur yang tepat, lalu menuliskan hasil ukur beserta ketidakpastian dan angka pentingnya.',
            'goals' => [
                'Menyatakan sebuah besaran dalam satuan SI dan mengubah satuannya dengan benar.',
                'Memilih alat ukur sesuai ketelitian yang dibutuhkan dan membaca skalanya.',
                'Menuliskan hasil ukur lengkap dengan ketidakpastian dan angka penting.',
            ],
        ],
        'S10-02' => [
            'slug' => 'vektor',
            'file' => 'resources/nyakola-sains-10/vektor.html',
            'subtitle' => 'Besaran yang punya arah, dan cara menggabungkannya.',
            'hook' => 'Kamu berlari 400 meter mengelilingi lapangan lalu berhenti di garis start. Berapa jauh sebenarnya kamu berpindah?',
            'summary' => 'Kamu belajar membedakan skalar dan vektor, menjumlahkan vektor searah, berlawanan, dan tegak lurus, lalu menguraikan vektor menjadi komponennya.',
            'goals' => [
                'Membedakan jarak dan perpindahan serta besaran skalar dan vektor.',
                'Menghitung resultan dua vektor, termasuk yang saling tegak lurus.',
                'Menguraikan sebuah vektor menjadi komponen mendatar dan tegak.',
            ],
        ],
        'S10-03' => [
            'slug' => 'kinematika-gerak',
            'file' => 'resources/nyakola-sains-10/kinematika.html',
            'subtitle' => 'Menjelaskan gerak lewat posisi, kecepatan, dan percepatan.',
            'hook' => 'Angkot dan motor sama-sama tiba dalam 10 menit. Apakah keduanya pasti sama cepat?',
            'summary' => 'Kamu belajar membedakan kelajuan dan kecepatan, membaca gerak lurus beraturan dari grafik, dan memprediksi gerak yang dipercepat.',
            'goals' => [
                'Membedakan kelajuan rata-rata dan kecepatan rata-rata dari data perjalanan.',
                'Membaca dan membuat grafik posisi–waktu untuk gerak lurus beraturan.',
                'Memprediksi kecepatan dan jarak benda yang dipercepat secara tetap.',
            ],
        ],
        'S10-04' => [
            'slug' => 'hukum-newton',
            'file' => 'resources/nyakola-sains-10/hukum-newton.html',
            'subtitle' => 'Kapan benda tetap diam, kapan berubah gerak, dan mengapa gaya selalu berpasangan.',
            'hook' => 'Gerobak penuh hasil panen lebih sulit didorong, dan juga lebih sulit dihentikan. Mengapa?',
            'summary' => 'Kamu belajar tiga Hukum Newton di gerobak Pak Asep: kelembaman, hubungan gaya–massa–percepatan, dan pasangan gaya aksi–reaksi.',
            'goals' => [
                'Menjelaskan mengapa benda mempertahankan geraknya ketika resultan gaya nol.',
                'Menghitung percepatan dari resultan gaya dan massa.',
                'Menunjukkan pasangan aksi–reaksi dan mengapa keduanya tidak saling meniadakan.',
            ],
        ],
    ];

    /** Modul lama yang sudah ada dipetakan ke kode kurikulum. */
    private const LEGACY_MAP = [
        'solar-cell-photovoltaic' => 'E11-05',
        'battery-energy-storage' => 'E12-01',
        'mikrohidro-pltmh-desa' => 'E11-07',
        'coastal-wind-turbine' => 'E11-06',
        'smart-microgrid-scada' => 'E12-02',
    ];

    /** Stub peta jalan lama yang tidak ada di peta kurikulum resmi. */
    private const RETIRED_STUBS = ['electric-mobility-drivetrain', 'applied-math-financial-rates', 'sains-kelas-10'];

    public function run(): void
    {
        Module::whereIn('slug', self::RETIRED_STUBS)
            ->whereDoesntHave('userProgress')
            ->delete();

        $rows = $this->curriculumRows();
        $order = 1;
        $legacyByCode = array_flip(self::LEGACY_MAP);

        foreach ($rows as $row) {
            [$strand, $grade] = Curriculum::parseCode($row['kode']) ?? [null, null];
            $order++;

            if (isset(self::PACKAGES[$row['kode']])) {
                $this->seedPackage($row, $strand, $grade, $order);

                continue;
            }

            if (isset($legacyByCode[$row['kode']])) {
                Module::where('slug', $legacyByCode[$row['kode']])->update([
                    'code' => $row['kode'],
                    'grade' => $grade,
                    'strand' => $strand,
                    'category' => Curriculum::strandLabel($strand),
                    'order_index' => min(255, $order),
                ]);

                continue;
            }

            // Slot kurikulum yang belum ditulis. Slot yang sudah diklaim mentor (atau modul lain dengan kode sama)
            // tidak disentuh, karena seeder ini dijalankan di setiap deploy.
            if (Module::where('code', $row['kode'])->where(fn ($q) => $q->whereNotNull('author_id')->orWhere('status', '!=', 'coming_soon'))->exists()) {
                continue;
            }
            $slot = Module::firstOrNew(['slug' => Str::slug($row['kode'].' '.$row['judul'])]);
            $slot->fill([
                'code' => $row['kode'],
                'title' => $row['judul'],
                'category' => Curriculum::strandLabel($strand),
                'grade' => $grade,
                'strand' => $strand,
                'order_index' => min(255, $order),
                'status' => 'coming_soon',
                'engine_type' => 'coming_soon',
            ]);
            if (! $slot->exists) {
                $slot->subtitle = '';
                $slot->summary = '';
            }
            $slot->save();
        }

        TopicMap::backfill();
        $this->importLegacyDiagnostics();

        foreach (app(BankImporter::class)->importAll() as $code => $r) {
            if ($r['errors'] && $this->command) {
                $this->command->warn("Bank soal {$code}: ".implode('; ', array_slice($r['errors'], 0, 5)));
            }
        }

        Cache::forget('nyakola_landing_stats');
    }

    private function seedPackage(array $row, ?string $strand, ?int $grade, int $order): void
    {
        $meta = self::PACKAGES[$row['kode']];

        $module = Module::updateOrCreate(
            ['slug' => $meta['slug']],
            [
                'code' => $row['kode'],
                'title' => $row['judul'],
                'subtitle' => $meta['subtitle'],
                'category' => Curriculum::strandLabel($strand),
                'grade' => $grade,
                'strand' => $strand,
                'delivery' => 'package',
                'order_index' => min(255, $order),
                'status' => 'published',
                'engine_type' => 'interactive_diagram',
                'mystery_hook' => $meta['hook'],
                'summary' => $meta['summary'],
                'learning_goals_json' => $meta['goals'],
                'estimated_minutes' => 90,
                'video_mentor_name' => 'Aru',
            ]
        );

        $report = app(PackageImporter::class)->import($module, $meta['file']);
        if (! $report['ok'] && $this->command) {
            $this->command->warn("Paket {$row['kode']} belum valid: ".implode('; ', $report['errors']));
        }
    }

    /** Soal diagnostik modul lama ikut masuk bank soal supaya modul lama juga bisa diujikan. */
    private function importLegacyDiagnostics(): void
    {
        $modules = Module::with('diagnosticQuestions')->where('delivery', 'native')->get();

        foreach ($modules as $module) {
            foreach ($module->diagnosticQuestions as $q) {
                QuestionItem::updateOrCreate(
                    ['module_id' => $module->id, 'external_id' => 'DQ'.$q->id],
                    [
                        'topic_index' => $q->topic_index,
                        'origin_phase' => 'diagnostik',
                        'type' => 'mcq',
                        'stem' => $q->question_text,
                        'options_json' => collect($q->options_json ?? [])->map(fn ($o) => [
                            'key' => $o['key'] ?? '',
                            'text' => $o['text'] ?? '',
                            'why' => isset($o['misconception_title']) ? 'Sering terjadi: '.$o['misconception_title'].'.' : '',
                        ])->values()->all(),
                        'answer_json' => ['key' => $q->correct_option],
                        'explanation' => $q->scientific_explanation,
                        'source' => 'legacy',
                        'review_status' => 'verified',
                    ]
                );
            }
        }
    }

    private function curriculumRows(): array
    {
        $handle = fopen(database_path('data/peta-kurikulum.csv'), 'r');
        $header = fgetcsv($handle);
        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count($line) === count($header)) {
                $rows[] = array_combine($header, $line);
            }
        }
        fclose($handle);

        return $rows;
    }
}
