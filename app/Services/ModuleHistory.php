<?php

namespace App\Services;

use App\Models\Module;
use App\Models\User;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Riwayat modul dan kepemilikannya. Disimpan bersama modulnya (simulation_config_json.riwayat dan .penyusun_asal),
 * jadi tetap ada walau akun penyusunnya dihapus dan log aktivitasnya dibersihkan.
 */
class ModuleHistory
{
    public const LABELS = [
        'terbit' => 'Terbit pertama kali',
        'terbit_lagi' => 'Diterbitkan kembali',
        'revisi_terbit' => 'Revisi disetujui dan terbit',
        'dikembalikan' => 'Dikembalikan ke penyusun',
        'revisi_ditolak' => 'Revisi dikembalikan ke penyusun',
        'revisi_dibatalkan' => 'Revisi dibatalkan',
        'akun_dihapus' => 'Akun penyusun dihapus',
        'alih_pemilik' => 'Kepemilikan dialihkan',
    ];

    /** Menambah satu catatan. $extra tidak boleh memuat email atau data pribadi selain nama. */
    public function add(Module $module, string $event, ?User $by, array $extra = []): void
    {
        DB::transaction(function () use ($module, $event, $by, $extra): void {
            $m = Module::whereKey($module->id)->lockForUpdate()->firstOrFail();
            $config = (array) $m->simulation_config_json;
            $config['riwayat'][] = ['jenis' => $event, 'pada' => now()->toIso8601String(), 'oleh' => self::person($by)] + $extra;
            $m->update(['simulation_config_json' => $config]);
            $module->setRawAttributes($m->getAttributes(), true);
        });
    }

    /** Dipanggil sebelum akun dihapus. Modulnya tetap ada; yang disimpan hanya ID lama dan nama penyusunnya. */
    public function keepOwner(User $user): void
    {
        foreach (Module::where('author_id', $user->id)->lockForUpdate()->get() as $m) {
            $config = (array) $m->simulation_config_json;
            $config['penyusun_asal'] = self::person($user) + ['akun_dihapus_pada' => now()->toIso8601String()];
            $config['riwayat'][] = ['jenis' => 'akun_dihapus', 'pada' => now()->toIso8601String(), 'oleh' => null, 'dari' => self::person($user)];
            $m->update(['simulation_config_json' => $config]);
        }
    }

    /** Admin mengalihkan modul mentor ke mentor lain. Pemilik sebelumnya tetap tercatat, dan revisi yang berjalan ikut pindah. */
    public function transfer(Module $module, User $to, User $by, string $reason): void
    {
        DB::transaction(function () use ($module, $to, $by, $reason): void {
            $m = Module::with('author')->whereKey($module->id)->lockForUpdate()->firstOrFail();
            if ($m->isFlagship() || isset(CurriculumSeeder::PACKAGES[$m->code])) {
                throw new RuntimeException('Modul resmi dikelola tim dan tidak punya pemilik mentor.');
            }
            if ($m->isRevision()) {
                throw new RuntimeException('Alihkan modul terbitnya. Revisinya ikut pindah.');
            }
            if ($m->authorName() === null || $m->status === 'coming_soon') {
                throw new RuntimeException('Slot ini belum disusun siapa pun, jadi belum ada kepemilikan yang bisa dialihkan.');
            }
            if (! $to->isMentor()) {
                throw new RuntimeException('Pemilik baru harus akun mentor.');
            }
            if ($m->author_id === $to->id) {
                throw new RuntimeException('Modul ini sudah milik mentor tersebut.');
            }

            $asal = ((array) $m->simulation_config_json)['penyusun_asal'] ?? null;
            $from = $m->author ? self::person($m->author) : ['id' => $asal['id'] ?? null, 'nama' => $asal['nama'] ?? null];
            $this->add($m, 'alih_pemilik', $by, ['dari' => $from, 'ke' => self::person($to), 'catatan' => $reason]);
            $m->update(['author_id' => $to->id]);
            $m->revision()?->update(['author_id' => $to->id]);
        });
        $module->refresh();
    }

    /** @return array{id:int, nama:string}|null */
    public static function person(?User $user): ?array
    {
        return $user ? ['id' => $user->id, 'nama' => $user->name] : null;
    }
}
