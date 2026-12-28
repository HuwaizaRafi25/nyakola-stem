<?php

namespace App\Support;

use App\Models\Module;

/** Prompt siap pakai untuk chat AI: prompt baku NYAKOLA dengan bagian PENUGASAN terisi dari identitas modul. */
class ModulePrompt
{
    public const FILE = 'module-kit/MASTER_PROMPT_NYAKOLA.txt';

    public static function for(Module $module): string
    {
        $goals = array_values(array_filter((array) $module->learning_goals_json));
        $topics = array_values(array_filter($module->topicTitles()));
        $lines = [
            'Kelas = '.$module->grade,
            'Rumpun = '.Curriculum::strandLabel($module->strand),
            'Kode dan judul = '.$module->code.' '.$module->title,
            filled($module->subtitle) ? 'Inti modul = '.$module->subtitle : null,
            filled($module->mystery_hook) ? 'Pertanyaan pemantik = '.$module->mystery_hook : null,
            filled($module->summary) ? 'Ringkasan = '.$module->summary : null,
            $goals ? "Tujuan belajar =\n".implode("\n", array_map(fn ($g) => '- '.$g, $goals)) : null,
            'Topik = '.($topics ? implode(' / ', $topics) : 'pilih tepat tiga topik paling mendasar yang bersama-sama mencapai tujuan belajar di atas'),
            'Kasus = '.(filled($module->mystery_hook) ? 'kembangkan dari pertanyaan pemantik di atas' : 'pilih satu kasus yang dekat dengan siswa Indonesia'),
            'Kerjakan hanya modul ini. Jelaskan pilihan topikmu dalam laporan singkat.',
        ];
        $assignment = "PENUGASAN\n".implode("\n", array_filter($lines))."\n\n";

        $prompt = str_replace("\r\n", "\n", (string) file_get_contents(resource_path(self::FILE)));
        $start = strpos($prompt, "PENUGASAN\n");
        $end = strpos($prompt, "PERAN DAN BATAS PEKERJAAN\n");

        // Posisi, bukan preg_replace: judul dari mentor boleh memuat $ atau \.
        return $start === false || $end === false
            ? $assignment.$prompt
            : substr($prompt, 0, $start).$assignment.substr($prompt, $end);
    }
}
