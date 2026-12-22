<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Chapter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SainsKelas10Seeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // MODUL FISIKA DASAR
            $module = Module::firstOrCreate(
                ['slug' => 'sains-kelas-10'],
                [
                    'code' => 'S10',
                    'title' => 'Sains Kelas 10',
                    'subtitle' => 'Memahami fenomena kehidupan sehari-hari melalui eksperimen fisika interaktif.',
                    'category' => 'Sains',
                    'order_index' => 8,
                    'status' => 'published',
                    'engine_type' => 'interactive_diagram',
                    'mystery_hook' => 'Mengapa gerobak yang penuh hasil panen lebih sulit didorong?',
                    'summary' => 'Pelajari besaran dan pengukuran, vektor, kinematika gerak, dan Hukum Newton melalui simulasi 3D, misi eksperimen, serta latihan interaktif bersama Aru.',
                    'video_mentor_name' => 'Aru',
                ]
            );

            // DAFTAR BAB
            $chapters = [
                [
                    'order_index' => 1,
                    'badge_label' => 'Bab 01',
                    'title' => 'Besaran dan Pengukuran',
                    'reading_minutes' => 15,
                    'body_narrative' => 'Mengenal besaran pokok, besaran turunan, satuan internasional, serta penggunaan alat ukur.',
                    'local_analogy' => 'Mengukur panjang lahan dan massa hasil panen.',
                ],
                [
                    'order_index' => 2,
                    'badge_label' => 'Bab 02',
                    'title' => 'Vektor',
                    'reading_minutes' => 15,
                    'body_narrative' => 'Memahami besaran skalar dan vektor, arah, serta resultan vektor.',
                    'local_analogy' => 'Menentukan arah dan perpindahan dalam perjalanan menuju sekolah.',
                ],
                [
                    'order_index' => 3,
                    'badge_label' => 'Bab 03',
                    'title' => 'Kinematika Gerak',
                    'reading_minutes' => 20,
                    'body_narrative' => 'Mempelajari jarak, perpindahan, kecepatan, percepatan, GLB, dan GLBB.',
                    'local_analogy' => 'Mengamati perubahan kecepatan kendaraan di jalan desa.',
                ],
                [
                    'order_index' => 4,
                    'badge_label' => 'Bab 04',
                    'title' => 'Hukum Newton',
                    'reading_minutes' => 20,
                    'body_narrative' => 'Memahami Hukum I, II, dan III Newton melalui hubungan antara gaya, massa, dan gerak.',
                    'local_analogy' => 'Mendorong gerobak yang mengangkut hasil panen.',
                ],
            ];

            foreach ($chapters as $chapter) {
                Chapter::firstOrCreate(
                    [
                        'module_id' => $module->id,
                        'order_index' => $chapter['order_index'],
                    ],
                    $chapter
                );
            }
        });

        $this->command->info(
            'Modul Sains Kelas 10 dan 4 bab berhasil disiapkan!'
        );
    }
}