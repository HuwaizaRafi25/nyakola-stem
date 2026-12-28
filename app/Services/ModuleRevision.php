<?php

namespace App\Services;

use App\Models\Chapter;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Perubahan modul mentor yang sudah terbit. Mentor bekerja di salinan (baris modul dan folder paket sendiri), jadi siswa
 * tetap memakai versi terbit sampai admin menyetujui. Saat disetujui, isi salinan ditulis ke baris modul yang sama:
 * ID modul, bab, dan soal tetap, sehingga progres, ujian, dan penguasaan siswa tidak terputus.
 *
 * Penandanya simulation_config_json.revisi pada salinan, jadi tidak butuh kolom atau status baru.
 */
class ModuleRevision
{
    /** Kolom modul yang dibawa revisi. Kode, slug, slot, pemilik, dan catatan pengelolaan tidak pernah ikut berubah. */
    private const IDENTITY = [
        'title' => 'judul', 'subtitle' => 'subjudul', 'mystery_hook' => 'pertanyaan pembuka', 'summary' => 'ringkasan',
        'learning_goals_json' => 'tujuan belajar', 'estimated_minutes' => 'perkiraan durasi', 'illustration' => 'ilustrasi',
    ];

    private const CHAPTER = ['badge_label', 'title', 'reading_minutes', 'body_narrative', 'local_analogy', 'process_steps_json', 'worked_example_json', 'key_takeaway', 'content_json'];

    /** Bagian soal yang menentukan jawaban siswa. Bila berubah, soal lama disimpan dan soal baru dibuat. */
    private const QUESTION_CORE = ['type', 'stem', 'options_json', 'answer_json', 'origin_phase', 'topic_index', 'source'];

    private const QUESTION_REST = ['explanation', 'concept_tag', 'cognitive_level', 'is_hots', 'difficulty', 'review_status', 'created_by'];

    /** Awalan external_id soal yang sudah diganti. Hanya untuk membaca hasil ujian lama. */
    public const RETIRED = 'LAMA-';

    public function __construct(private PackageImporter $importer, private PackageProgressService $progress, private ModuleHistory $history) {}

    /** Membuka salinan kerja, atau mengembalikan yang sudah ada. */
    public function start(Module $module, User $by): Module
    {
        $folder = null;
        try {
            return DB::transaction(function () use ($module, $by, &$folder): Module {
                $live = Module::whereKey($module->id)->lockForUpdate()->firstOrFail();
                if ($open = $live->revision()) {
                    return $open;
                }
                if ($live->isFlagship() || $live->status !== 'published' || ! str_starts_with((string) $live->package_path, 'storage:modules/')) {
                    throw new RuntimeException('Revisi hanya untuk modul mentor yang sudah terbit dan memakai paket dari Studio Modul.');
                }
                $source = dirname($this->importer->absolutePath($live->package_path));
                if (! is_file($this->importer->absolutePath($live->package_path))) {
                    throw new RuntimeException('Berkas paket versi terbit tidak ditemukan di server. Hubungi admin sebelum membuat revisi.');
                }

                $slug = substr($live->slug, 0, 200).'-revisi-'.$live->id;
                $target = storage_path('app/modules/'.$slug);
                if (file_exists($target)) {
                    throw new RuntimeException('Folder revisi lama masih ada di server. Hubungi admin.');
                }
                $folder = $target;
                if (! File::copyDirectory($source, $target)) {
                    throw new RuntimeException('Salinan paket tidak bisa dibuat. Versi terbit tidak berubah.');
                }

                $questions = $this->questions($live);
                $config = array_diff_key((array) $live->simulation_config_json, array_flip(Module::INTERNAL_CONFIG));
                $copy = $live->replicate(['roadmap_votes', 'ai_discussion_summary_json', 'last_summarized_count'])->forceFill([
                    'code' => substr($live->code, 0, 18).'-REV',
                    'slug' => $slug,
                    'grade' => null,
                    'strand' => null,
                    'status' => 'draft',
                    'package_path' => 'storage:modules/'.$slug.'/'.basename($live->package_path),
                    'simulation_config_json' => ['revisi' => [
                        'untuk' => $live->id, 'kode' => $live->code, 'sejak' => now()->toIso8601String(), 'oleh' => ModuleHistory::person($by),
                        // Soal yang ada saat salinan dibuat. Soal yang muncul di versi terbit sesudahnya tidak dianggap dihapus mentor.
                        'soal_awal' => $questions->pluck('external_id')->all(),
                    ]] + $config,
                ]);
                $copy->save();
                foreach ($live->chapters()->get() as $chapter) {
                    $chapter->replicate()->forceFill(['module_id' => $copy->id])->save();
                }
                foreach ($questions as $q) {
                    $q->replicate(['times_served', 'times_correct'])->forceFill(['module_id' => $copy->id])->save();
                }

                return $copy;
            });
        } catch (\Throwable $e) {
            if ($folder) {
                File::deleteDirectory($folder);
            }
            throw $e;
        }
    }

    /**
     * Beda salinan dengan versi terbit, untuk mentor dan admin.
     *
     * @return array{identity: list<string>, chapters: list<string>, studio: bool, extra: bool, added: Collection, changed: Collection, removed: Collection, any: bool}
     */
    public function diff(Module $copy): array
    {
        $live = $copy->revisionTarget();
        if (! $live) {
            throw new RuntimeException('Modul terbit untuk revisi ini tidak ditemukan.');
        }

        $identity = array_values(array_filter(self::IDENTITY, fn ($label, $key) => ! self::same($live->$key, $copy->$key), ARRAY_FILTER_USE_BOTH));
        $old = $live->chapters()->get()->keyBy('order_index');
        $chapters = $copy->chapters()->get()
            ->filter(fn (Chapter $c) => ! isset($old[$c->order_index]) || ! self::same($c->only(self::CHAPTER), $old[$c->order_index]->only(self::CHAPTER)))
            ->pluck('title')->values()->all();

        [$a, $b] = [$this->files($live), $this->files($copy)];
        $questions = $this->compare($live, $copy);
        $out = ['identity' => $identity, 'chapters' => $chapters, 'studio' => $a[0] !== $b[0], 'extra' => $a[1] !== $b[1]] + $questions;
        $out['any'] = $identity || $chapters || $out['studio'] || $out['extra'] || collect($questions)->contains->isNotEmpty();

        return $out;
    }

    /** Menulis isi salinan ke modul terbit. Gagal di tengah berarti tidak ada yang berubah, termasuk berkas paketnya. */
    public function publish(Module $revision, User $by): Module
    {
        $restore = null;
        $snapshot = null;
        try {
            $folder = null;
            $live = DB::transaction(function () use ($revision, $by, &$restore, &$snapshot, &$folder): Module {
                $targetId = $revision->internal('revisi')['untuk'] ?? 0;
                $live = Module::whereKey($targetId)->lockForUpdate()->firstOrFail();
                $copy = Module::whereKey($revision->id)->lockForUpdate()->firstOrFail();
                if ($copy->status !== 'pending_review') {
                    throw new RuntimeException('Revisi ini belum diajukan.');
                }

                $version = 1 + count(array_filter($live->internal('riwayat'), fn ($r) => ($r['jenis'] ?? '') === 'revisi_terbit'));
                $snapshot = $this->snapshot($live, 'versi-'.$version);

                $this->keepProgress($live, $copy);
                $this->applyQuestions($live, $copy);
                foreach ($copy->chapters()->get() as $c) {
                    Chapter::updateOrCreate(['module_id' => $live->id, 'order_index' => $c->order_index], $c->only(self::CHAPTER));
                }
                $live->update($copy->only([...array_keys(self::IDENTITY), 'package_store_key', 'topics_json']) + ['status' => 'published']);
                $this->history->add($live, 'revisi_terbit', $by, ['penyusun' => $live->authorName(), 'versi' => $version + 1, 'arsip_versi' => basename($snapshot)]);

                // Berkas diganti paling akhir. Bila sesudahnya ada yang gagal, isinya dikembalikan dari arsip versi.
                $restore = $live;
                $this->copyFiles($copy, $this->importer->absolutePath($live->package_path));

                $folder = $copy->slug;
                $copy->delete();

                return $live;
            });
        } catch (\Throwable $e) {
            if ($restore && $snapshot) {
                $this->copyFrom($snapshot, $this->importer->absolutePath($restore->package_path));
            }
            if ($snapshot) {
                File::deleteDirectory($snapshot);
            }
            throw $e;
        }
        File::deleteDirectory(storage_path('app/modules/'.$folder));

        return $live;
    }

    /** Membatalkan revisi. Salinannya disimpan dulu di arsip versi, lalu barisnya dihapus. Versi terbit tidak disentuh. */
    public function cancel(Module $revision, User $by): Module
    {
        $slug = $revision->slug;
        $live = DB::transaction(function () use ($revision, $by): Module {
            $copy = Module::whereKey($revision->id)->lockForUpdate()->firstOrFail();
            $live = $copy->revisionTarget() ?? throw new RuntimeException('Modul terbit untuk revisi ini tidak ditemukan.');
            $folder = $this->snapshot($copy, 'batal-'.now()->format('Ymd-His').'-'.$copy->id, $live->id);
            $this->history->add($live, 'revisi_dibatalkan', $by, ['arsip_versi' => basename($folder)]);
            $copy->delete();

            return $live;
        });
        File::deleteDirectory(storage_path('app/modules/'.$slug));

        return $live;
    }

    /** Soal yang masih menjadi bagian modul (bukan soal lama yang sudah diganti). */
    private function questions(Module $module): Collection
    {
        return QuestionItem::where('module_id', $module->id)->orderBy('id')->get()
            ->reject(fn (QuestionItem $q) => str_starts_with((string) $q->external_id, self::RETIRED))
            ->each(fn (QuestionItem $q) => $q->external_id ??= 'ID-'.$q->id)->values();
    }

    /** @return array{added: Collection, changed: Collection, removed: Collection} */
    private function compare(Module $live, Module $copy): array
    {
        $old = $this->questions($live)->keyBy('external_id');
        $new = $this->questions($copy)->keyBy('external_id');
        $known = array_flip($copy->internal('revisi')['soal_awal'] ?? []);
        $fields = [...self::QUESTION_CORE, ...self::QUESTION_REST];

        return [
            'added' => $new->diffKeys($old)->values(),
            'changed' => $new->filter(fn ($q, $id) => isset($old[$id]) && ! self::same($q->only($fields), $old[$id]->only($fields)))->values(),
            'removed' => $old->diffKeys($new)->filter(fn ($q, $id) => isset($known[$id]))->values(),
        ];
    }

    private function coreChanged(QuestionItem $old, QuestionItem $new): bool
    {
        return ! self::same($old->only(self::QUESTION_CORE), $new->only(self::QUESTION_CORE));
    }

    /** Sama persis. Urutan kunci diabaikan karena MySQL menyusun ulang kunci JSON; "2" dan "2.0" tetap dianggap berbeda. */
    private static function same(mixed $a, mixed $b): bool
    {
        $sort = function (mixed $v) use (&$sort): mixed {
            if (is_array($v)) {
                array_is_list($v) || ksort($v);
                $v = array_map($sort, $v);
            }

            return $v;
        };

        return $sort($a) === $sort($b);
    }

    private function applyQuestions(Module $live, Module $copy): void
    {
        $change = $this->compare($live, $copy);
        $old = $this->questions($live)->keyBy('external_id');

        foreach ($change['removed'] as $q) {
            $this->retire($q);
        }
        foreach ($change['changed'] as $q) {
            $current = $old[$q->external_id];
            if ($this->coreChanged($current, $q)) {
                $this->retire($current);
                $change['added']->push($q);
            } else {
                $current->update($q->only(self::QUESTION_REST));
            }
        }
        foreach ($change['added']->sortBy('id') as $q) {
            $q->replicate(['times_served', 'times_correct'])->forceFill(['module_id' => $live->id])->save();
        }
    }

    /** Soal lama tidak dihapus, supaya hasil ujian yang memuatnya masih bisa dibuka dan ujian yang sedang berjalan tetap dinilai dengan kuncinya sendiri. */
    private function retire(QuestionItem $q): void
    {
        $q->update(['external_id' => self::RETIRED.$q->id, 'source' => 'legacy', 'review_status' => 'rejected']);
    }

    /**
     * Skor dan ketuntasan topik dihitung ulang dari kunci paket setiap kali siswa melangkah. Sebelum kuncinya berubah,
     * hasil yang sudah dicapai dikunci dan jawaban untuk soal lama dilepas supaya tidak dinilai dengan soal baru.
     */
    private function keepProgress(Module $live, Module $copy): void
    {
        $package = fn (Module $m) => $this->questions($m)->where('source', 'package')->keyBy('external_id');
        [$old, $new] = [$package($live), $package($copy)];
        $stale = $old->filter(fn ($q, $id) => ! isset($new[$id]) || $this->coreChanged($q, $new[$id]))->keys()->flip()->all();
        if ($stale === [] && $new->diffKeys($old)->isEmpty()) {
            return;
        }

        UserModuleProgress::where('module_id', $live->id)->whereNotNull('package_state_json')->lockForUpdate()
            ->chunkById(200, function ($rows) use ($old, $stale): void {
                foreach ($rows as $row) {
                    $state = json_decode((string) $row->package_state_json, true);
                    if (is_array($state)) {
                        $row->timestamps = false;
                        $row->forceFill(['package_state_json' => json_encode($this->progress->freeze($state, $old, $stale), JSON_UNESCAPED_UNICODE)])->save();
                    }
                }
            });
    }

    /** Menyimpan isi lengkap sebuah versi di folder terpisah yang tidak pernah dibaca halaman siswa. */
    private function snapshot(Module $module, string $name, ?int $ownerId = null): string
    {
        $folder = storage_path('app/modules/_versi/'.($ownerId ?? $module->id).'/'.$name);
        for ($n = 2, $base = $folder; file_exists($folder); $n++) {
            $folder = $base.'-'.$n;
        }
        File::ensureDirectoryExists($folder);
        $source = dirname($this->importer->absolutePath($module->package_path));
        $data = ['modul' => $module->attributesToArray(), 'bab' => $module->chapters()->get()->toArray(), 'soal' => $this->questions($module)->toArray()];
        $ok = (! is_dir($source) || File::copyDirectory($source, $folder))
            && File::put($folder.'/modul.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)) !== false;
        if (! $ok) {
            File::deleteDirectory($folder);
            throw new RuntimeException('Arsip versi tidak bisa ditulis, jadi tidak ada yang diubah. Periksa ruang dan izin folder penyimpanan.');
        }

        return $folder;
    }

    /** @return array{0:?string, 1:?string} sidik isi paket dan materi pendalaman */
    private function files(Module $module): array
    {
        $html = $this->importer->absolutePath((string) $module->package_path);

        return array_map(fn ($f) => is_file($f) ? sha1_file($f) : null, [$html, ExtraMaterial::pathFor($html)]);
    }

    private function copyFiles(Module $from, string $html): void
    {
        $this->copyFrom(dirname($this->importer->absolutePath($from->package_path)), $html);
    }

    /** Tiap berkas ditulis ke nama sementara lalu diganti sekaligus, supaya siswa tidak pernah menerima berkas setengah jadi. */
    private function copyFrom(string $folder, string $html): void
    {
        foreach ([[$folder.'/'.basename($html), $html], [$folder.'/extra/'.basename(ExtraMaterial::pathFor($html)), ExtraMaterial::pathFor($html)]] as [$from, $to]) {
            if (! is_file($from)) {
                File::delete($to);

                continue;
            }
            File::ensureDirectoryExists(dirname($to));
            if (! copy($from, $to.'.baru') || ! rename($to.'.baru', $to)) {
                throw new RuntimeException('Berkas paket tidak bisa diganti. Versi terbit dipertahankan.');
            }
        }
    }
}
