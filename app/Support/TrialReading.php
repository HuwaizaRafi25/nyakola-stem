<?php

namespace App\Support;

use App\Models\Module;

/**
 * Hasil Uji A dan Uji B dalam bentuk yang dibaca siswa.
 *
 * Adegan mengirim ringkasan {kunci: nilai}. Paket Rekayasa dan Matematika sudah memakai label ("Gaya kuasa (N)"),
 * tetapi sebagian paket Sains dan Teknologi mengirim nama variabel kodenya (xCart, vSack). Semua kunci mentah
 * diterjemahkan di sini, satu tempat untuk hasil baru maupun hasil yang sudah tersimpan. Kunci mentah yang tidak
 * dikenal tidak ditampilkan. Paket baru cukup mengirim `metrics: [[label, nilai, satuan], ...]`.
 */
class TrialReading
{
    /** Kode modul => indeks topik => kunci mentah => label siswa. Nama besaran sama dengan angka di bawah adegan. */
    public const LABELS = [
        'S10-04' => [
            [
                't' => 'Waktu (s)', 'xCart' => 'Posisi gerobak (m)', 'xSack' => 'Posisi karung (m)', 'diff' => 'Selisih posisi (m)',
                'vCart' => 'Kecepatan gerobak (m/s)', 'vSack' => 'Kecepatan karung (m/s)',
            ],
            [
                't' => 'Waktu (s)', 'm' => 'Massa (kg)', 'F' => 'Gaya (N)', 'a' => 'Percepatan (m/s²)',
                'v' => 'Kecepatan (m/s)', 'x' => 'Jarak tempuh (m)',
            ],
            [
                'm' => 'Massa karung (kg)', 'g' => 'Percepatan gravitasi (m/s²)',
                'Fup' => 'Gaya bak pada karung (N, ke atas)', 'Fdown' => 'Gaya karung pada bak (N, ke bawah)',
            ],
        ],
        'T10-01' => [
            ['n' => 'Petugas label (orang)', 'a' => 'Label selesai (buah)', 'b' => 'Isi selesai (buah)', 'c' => 'Paket lengkap (buah)'],
            ['end' => 'Paket terakhir (menit ke-)'],
            [],
        ],
    ];

    /**
     * @return array{read: string, summary: array<string, string>}
     */
    public static function of(Module $module, int $k, mixed $summary): array
    {
        $summary = is_array($summary) ? $summary : [];
        $labels = self::LABELS[$module->code][$k] ?? [];
        $rows = $lines = [];
        foreach ($summary as $key => $value) {
            $key = (string) $key;
            if (! is_scalar($value) || trim((string) $value) === '') {
                continue;
            }
            if (in_array($key, ['hasil', 'read', 'detail'], true)) {
                $lines[] = trim((string) $value); // kalimat hasil, bukan angka berlabel
            } elseif (isset($labels[$key])) {
                $rows[$labels[$key]] = (string) $value;
            } elseif (! self::isRawKey($key)) {
                $rows[$key] = (string) $value;
            }
        }

        return ['read' => implode(' ', $lines), 'summary' => $rows];
    }

    /** Nama variabel kode: satu huruf, diawali huruf kecil tanpa spasi, atau camelCase. */
    private static function isRawKey(string $key): bool
    {
        return preg_match('/^(?:[A-Za-z]|[a-z_]\w*|\w*[a-z][A-Z]\w*|\d+)$/', $key) === 1;
    }
}
