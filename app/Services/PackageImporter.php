<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Support\TopicMap;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Menghubungkan paket HTML ke modul di basis data: menyimpan topik dan kunci penyimpanan,
 * lalu menyalin soal paket ke bank soal (sumber "package", terverifikasi karena sudah melalui
 * standar produksi). Soal paket yang sudah ada diperbarui, bukan digandakan.
 */
class PackageImporter
{
    public function __construct(private PackageInspector $inspector) {}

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

        $report = $this->inspector->inspect((string) file_get_contents($absolute));
        if (! $report['ok']) {
            return $report;
        }

        DB::transaction(function () use ($module, $packagePath, $report): void {
            $module->update([
                'delivery' => 'package',
                'package_path' => $packagePath,
                'package_store_key' => $report['store_key'],
                'topics_json' => $report['topics'],
            ]);

            $keep = [];
            foreach ($report['questions'] as $q) {
                $item = QuestionItem::updateOrCreate(
                    ['module_id' => $module->id, 'external_id' => $q['external_id']],
                    [
                        'topic_index' => $q['topic_index'] ?? TopicMap::forPackage($module->code, $q['external_id'], $q['concept']),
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
            }

            QuestionItem::where('module_id', $module->id)
                ->where('source', 'package')
                ->whereNotIn('id', $keep)
                ->delete();
        });

        return $report;
    }
}
