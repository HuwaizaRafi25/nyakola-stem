<?php

namespace App\Services;

use App\Models\Module;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Menyingkirkan draf dari slot kurikulum tanpa menghapusnya. Baris modul tetap ada: ID, penyusun, bab, soal, progres,
 * dan berkas paketnya utuh, dan admin bisa mengembalikannya selama slotnya masih kosong.
 *
 * Penandanya simulation_config_json.arsip, jadi tidak butuh kolom atau status baru.
 */
class ModuleArchive
{
    public function __construct(private CurriculumSeeder $curriculum) {}

    public function archive(Module $module, ?User $by): Module
    {
        return $this->withFolder(function (callable $move) use ($module, $by): Module {
            $m = Module::whereKey($module->id)->lockForUpdate()->firstOrFail();
            if ($m->isArchived() || $m->isFlagship() || $m->isRevision() || $m->revision() !== null || ! in_array($m->status, ['draft', 'pending_review'], true)) {
                throw new RuntimeException('Hanya draf dan kiriman mentor yang bisa diarsipkan.');
            }

            $old = $m->only(['code', 'slug', 'grade', 'strand', 'status']);
            // Slug lama dilepas karena slot kosong, dan folder unggahan mentor berikutnya, memakai slug itu lagi.
            $slug = substr($m->slug, 0, 200).'-arsip-'.$m->id;
            $m->forceFill([
                'code' => 'ARSIP-'.$m->id,
                'slug' => $slug,
                'grade' => null,
                'strand' => null,
                'status' => 'draft',
                'package_path' => $move($m->package_path, $m->slug, $slug),
                'simulation_config_json' => ['arsip' => $old + ['oleh' => $by?->id, 'pada' => now()->toIso8601String()]] + (array) $m->simulation_config_json,
            ])->save();
            $this->curriculum->restoreSlot($old['code']);

            return $m;
        });
    }

    /** Mengembalikan draf ke slot asalnya. Gagal dengan penjelasan bila slot itu sudah dipakai. */
    public function restore(Module $module): Module
    {
        return $this->withFolder(function (callable $move) use ($module): Module {
            $m = Module::whereKey($module->id)->lockForUpdate()->firstOrFail();
            if (! $m->isRestorable()) {
                throw new RuntimeException('Arsip ini tidak punya slot asal, jadi tetap disimpan sebagai bahan rujukan.');
            }
            $config = (array) $m->simulation_config_json;
            $old = $config['arsip'];
            if (isset(CurriculumSeeder::RESERVED[$old['code']])) {
                throw new RuntimeException("Slot {$old['code']} dicadangkan untuk modul resmi. Arsip tetap tersimpan.");
            }
            unset($config['arsip']);

            $holders = Module::where('id', '!=', $m->id)
                ->where(fn ($q) => $q->where('code', $old['code'])->orWhere('slug', $old['slug']))->lockForUpdate()->get();
            foreach ($holders as $slot) {
                $empty = $slot->code === $old['code'] && $slot->status === 'coming_soon' && $slot->author_id === null && ! $slot->package_path
                    && ! $slot->chapters()->exists() && ! $slot->questionItems()->exists() && ! $slot->forumThreads()->exists() && ! $slot->userProgress()->exists();
                if (! $empty) {
                    throw new RuntimeException("Slot {$old['code']} sudah dipakai modul lain. Arsip tetap tersimpan.");
                }
            }
            // Hanya baris slot kosong tanpa isi yang dilepas; tempatnya diisi kembali oleh draf ini.
            $holders->each->delete();

            $m->forceFill([
                'code' => $old['code'],
                'slug' => $old['slug'],
                'grade' => $old['grade'],
                'strand' => $old['strand'],
                'status' => 'draft',
                'package_path' => $move($m->package_path, $m->slug, $old['slug']),
                'simulation_config_json' => $config ?: null,
            ])->save();

            return $m;
        });
    }

    /** Menjalankan perubahan dalam satu transaksi. Folder paket yang sudah dipindah dikembalikan bila transaksinya batal. */
    private function withFolder(callable $work): Module
    {
        $moved = null;
        $move = function (?string $path, string $from, string $to) use (&$moved): ?string {
            $prefix = 'storage:modules/'.$from.'/';
            if (! $path || ! str_starts_with($path, $prefix)) {
                return $path;
            }
            [$a, $b] = [storage_path('app/modules/'.$from), storage_path('app/modules/'.$to)];
            if (is_dir($a)) {
                if (file_exists($b) || ! File::moveDirectory($a, $b)) {
                    throw new RuntimeException('Folder paket tidak bisa dipindah. Tidak ada yang diubah.');
                }
                $moved = [$b, $a];
            }

            return 'storage:modules/'.$to.'/'.substr($path, strlen($prefix));
        };

        try {
            return DB::transaction(fn () => $work($move));
        } catch (\Throwable $e) {
            if ($moved) {
                File::moveDirectory(...$moved);
            }
            throw $e;
        }
    }
}
