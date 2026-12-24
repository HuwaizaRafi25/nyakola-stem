<?php

namespace App\Services;

use App\Models\Module;

/**
 * Memeriksa jawaban misi mandiri di server.
 *
 * Misi berpengatur angka (range) diperiksa terhadap himpunan nilai lulus yang dihitung sekali dari rumus paketnya
 * (resources/<folder>/studio/<berkas>.json, dibuat tools/studio_pass_sets.mjs). Misi pilihan milik adegan (paket Teknologi:
 * menyusun langkah, memilih operator, menyalakan sakelar) diperiksa terhadap himpunan pilihan lulus dari berkas yang sama,
 * ditambah putusan adegan. Modul disusun mentor yang belum punya berkas itu memakai putusan adegan.
 */
class MissionCheck
{
    /** @var array<int, ?array> */
    private array $cache = [];

    public function __construct(private PackageImporter $importer) {}

    public function passes(Module $module, int $k, array $control, mixed $value, bool $deviceOk): bool
    {
        if (($control['type'] ?? '') !== 'range') {
            return $this->choicePasses($module, $k, $value, $deviceOk);
        }
        $set = $this->passSet($module, $k);
        if ($set === null) {
            return $deviceOk;
        }
        foreach ($set as $pass) {
            if (abs((float) $pass - (float) $value) < 1e-9) {
                return true;
            }
        }

        return false;
    }

    /** Nilai lulus misi topik k, atau null bila modul belum punya berkas himpunan lulus. */
    public function passSet(Module $module, int $k): ?array
    {
        $entry = $this->entry($module, $k);

        return is_array($entry['passes'] ?? null) ? $entry['passes'] : null;
    }

    /**
     * Misi pilihan (paket Teknologi): nilai siswa harus ada di himpunan pilihan lulus, dan adegan juga harus
     * menyatakan lulus (misalnya semua kombinasi sensor sudah diuji). Tanpa himpunan (modul disusun mentor),
     * putusan adegan yang dipakai.
     */
    private function choicePasses(Module $module, int $k, mixed $value, bool $deviceOk): bool
    {
        $entry = $this->entry($module, $k);
        if (($entry['control']['type'] ?? '') !== 'custom' || ! is_array($entry['passes'] ?? null)) {
            return $deviceOk;
        }
        $mine = self::choiceKey($entry['control'], $value);
        if (! $deviceOk || $mine === null) {
            return false;
        }
        foreach ($entry['passes'] as $pass) {
            if (self::choiceKey($entry['control'], $pass) === $mine) {
                return true;
            }
        }

        return false;
    }

    /** Bentuk baku nilai misi pilihan untuk dibandingkan, atau null bila bentuknya tidak mungkin dibuat siswa. */
    private static function choiceKey(array $control, mixed $value): ?string
    {
        $kind = $control['kind'] ?? 'tuple';
        if ($kind === 'number') {
            return is_numeric($value) ? (string) (float) $value : null;
        }
        if (! is_array($value) || ! array_is_list($value) || count($value) > 16) {
            return null;
        }
        foreach ($value as $v) {
            if (! is_int($v) || $v < 0 || $v > 99) {
                return null;
            }
        }
        if ($kind === 'set') {
            $value = array_values(array_unique($value));
            sort($value);
        } elseif (! empty($control['distinct']) && count(array_unique($value)) !== count($value)) {
            return null;
        }

        return implode(',', $value);
    }

    private function entry(Module $module, int $k): ?array
    {
        if (! array_key_exists($module->id, $this->cache)) {
            $file = $this->path($module);
            $data = $file && is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
            $this->cache[$module->id] = is_array($data['topics'] ?? null) ? $data['topics'] : null;
        }
        $topics = $this->cache[$module->id];

        return is_array($topics[$k] ?? null) ? $topics[$k] : null;
    }

    public function path(Module $module): ?string
    {
        if (! $module->package_path) {
            return null;
        }
        $html = $this->importer->absolutePath($module->package_path);

        return dirname($html).'/studio/'.basename($html, '.html').'.json';
    }

    /** Nilai berada di rentang pengatur dan pada kelipatan langkahnya. */
    public static function inRange(array $control, mixed $value): bool
    {
        if (! is_numeric($value)) {
            return false;
        }
        $v = (float) $value;
        $min = (float) ($control['min'] ?? 0);
        $max = (float) ($control['max'] ?? 0);
        $step = (float) ($control['step'] ?? 0);
        if ($v < $min - 1e-9 || $v > $max + 1e-9) {
            return false;
        }
        if ($step <= 0) {
            return true;
        }
        $n = ($v - $min) / $step;

        return abs($n - round($n)) < 1e-6;
    }
}
