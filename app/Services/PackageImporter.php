<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Support\PackageContent;
use App\Support\TopicMap;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menghubungkan paket HTML ke modul di basis data: menyimpan topik dan kunci penyimpanan,
 * menyalin soal paket ke bank soal (sumber "package", terverifikasi karena sudah melalui
 * standar produksi), dan menulis satu bab per topik dari isi paket. Bab dan soal yang sudah ada
 * diperbarui, bukan digandakan.
 */
class PackageImporter
{
    public function __construct(private PackageInspector $inspector, private SavedAnswerRemapper $answers) {}

    public function absolutePath(string $packagePath): string
    {
        return str_starts_with($packagePath, 'storage:')
            ? storage_path('app/'.substr($packagePath, 8))
            : base_path($packagePath);
    }

    public function import(Module $module, string $packagePath): array
    {
        $absolute = $this->absolutePath($packagePath);
        if (! is_file($absolute)) {
            throw new RuntimeException("Berkas paket tidak ditemukan: {$packagePath}");
        }

        $html = (string) file_get_contents($absolute);
        $report = $this->inspector->inspect($html);
        if (! $report['ok']) {
            return $report;
        }
        $content = PackageContent::parse($html);

        DB::transaction(function () use ($module, $packagePath, $report, $content): void {
            $module->update([
                'delivery' => 'package',
                'package_path' => $packagePath,
                'package_store_key' => $report['store_key'],
                'topics_json' => $report['topics'],
            ]);

            // Hanya modul resmi: urutan pilihannya bisa berubah lewat repo saat siswa sudah punya jawaban.
            $before = $module->is_flagship ? QuestionItem::where('module_id', $module->id)->where('source', 'package')->get()->keyBy('external_id') : collect();
            $itemMaps = [];
            $questionMaps = [];

            $keep = [];
            foreach ($report['questions'] as $q) {
                $item = QuestionItem::updateOrCreate(
                    ['module_id' => $module->id, 'external_id' => $q['external_id']],
                    [
                        'topic_index' => $q['topic_index'] ?? TopicMap::forPackage($module->curriculumCode(), $q['external_id'], $q['concept']),
                        'origin_phase' => $q['phase'],
                        'type' => 'mcq',
                        'stem' => $q['stem'],
                        'options_json' => $q['options'],
                        'answer_json' => ['key' => $q['answer']],
                        'explanation' => $q['explanation'],
                        'concept_tag' => $q['concept'],
                        'cognitive_level' => $q['level'] ?? null,
                        'is_hots' => in_array($q['level'] ?? null, ['C4', 'C5', 'C6'], true),
                        'difficulty' => $q['phase'] === 'evaluasi' ? 3 : ($q['phase'] === 'diagnostik' ? 1 : 2),
                        'source' => 'package',
                        'review_status' => 'verified',
                    ]
                );
                $keep[] = $item->id;
                if ($old = $before[$q['external_id']] ?? null) {
                    $itemMaps[$item->id] = $questionMaps[$q['external_id']] = SavedAnswerRemapper::mapOptions(
                        $old->options_json, $old->answer_json['key'] ?? null, $q['options'], $q['answer']
                    );
                }
            }

            QuestionItem::where('module_id', $module->id)
                ->where('source', 'package')
                ->whereNotIn('id', $keep)
                ->delete();

            $studioMaps = $module->is_flagship ? $this->studioMaps($module, $content) : [];
            $this->writeChapters($module, $content);
            $this->answers->module($module, $itemMaps, $questionMaps, $studioMaps);
        });

        return $report;
    }

    /** Perpindahan pilihan tebakan, bandingkan, dan refleksi studio dibanding isi yang tersimpan. */
    private function studioMaps(Module $module, array $content): array
    {
        $maps = [];
        foreach ($module->chapters()->get() as $chapter) {
            $k = $chapter->order_index - 1;
            foreach (['pred', 'cmp', 'ref'] as $part) {
                $old = $chapter->content_json['studio'][$part] ?? [];
                $new = $content['topics'][$k]['studio'][$part] ?? [];
                $rows = fn (array $p) => array_map(fn ($text, $why) => ['text' => (string) $text, 'note' => $why], $p['opts'] ?? [], array_slice(array_pad($p['why'] ?? [], count($p['opts'] ?? []), ''), 0, count($p['opts'] ?? [])));
                $maps[$k][$part] = SavedAnswerRemapper::map($rows($old), $old['ans'] ?? null, $rows($new), $new['ans'] ?? null);
            }
        }

        return $maps;
    }

    /** Satu bab per topik. Kunci stabilnya (modul, urutan), jadi id bab dan progres baca tetap. */
    private function writeChapters(Module $module, array $content): void
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI'];
        foreach ($content['topics'] as $k => $topic) {
            $badge = 'Topik '.($roman[$k] ?? (string) ($k + 1));
            $words = str_word_count(PackageContent::plain($topic['hook'].' '.$topic['big_idea'].' '.implode(' ', $topic['worked']).' '.$topic['story'].' '.$topic['misconception']));
            Chapter::updateOrCreate(
                ['module_id' => $module->id, 'order_index' => $k + 1],
                [
                    'badge_label' => $badge,
                    'title' => $content['titles'][$k] ?? PackageContent::plain($topic['hook_title']),
                    'reading_minutes' => max(3, min(15, (int) ceil($words / 110))),
                    'body_narrative' => trim(PackageContent::plain($topic['hook'])."\n\n".PackageContent::plain($topic['big_idea'])),
                    // Cerita paket adalah situasi studio (tampil di kartu studio). Analogi Raka diambil dari materi pendalaman.
                    'local_analogy' => null,
                    'process_steps_json' => $topic['flow'] ?: null,
                    // Rumus kunci dan intisari sudah punya tempat sendiri; judul contoh ada di content_json.worked_title.
                    'worked_example_json' => $topic['worked'] ? [
                        'steps' => array_map(fn ($step) => PackageContent::plain($step), $topic['worked']),
                    ] : null,
                    'key_takeaway' => PackageContent::plain($topic['takeaway']),
                    'content_json' => $topic,
                ]
            );
        }

        $module->chapters()->where('order_index', '>', count($content['topics']))->delete();
    }
}
