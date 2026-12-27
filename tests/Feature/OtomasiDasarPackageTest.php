<?php

namespace Tests\Feature;

use Tests\Support\DraftPackageChecks;
use Tests\TestCase;

/** Isi paket E11-04 Sistem Otomasi Dasar terhadap brief (docs/brief/E11-04.md). */
class OtomasiDasarPackageTest extends TestCase
{
    use DraftPackageChecks;

    protected function code(): string
    {
        return 'E11-04';
    }

    protected function packageFile(): string
    {
        return 'resources/nyakola-engineering-11/sistem-otomasi-dasar.html';
    }

    protected function artKey(): string
    {
        return 'otomasi';
    }

    protected function expectedPasses(): array
    {
        return [[[3, 0, 6, 1, 2]], [[1, 0, 2, 1, 2, 0]], [[3, 4, 2]]];
    }

    private static function simulasiStempel(array $seq): bool
    {
        $pendorong = 0;
        $klem = 0;
        $stempel = 0;
        $kotak = 0;
        $tercap = 0;
        $waktu = 0;
        $dur = [1, 2, 1, 2, 2, 2, 2];
        foreach ($seq as $act) {
            $waktu += $dur[$act] ?? 0;
            if ($act === 0) {
                if ($klem !== 0 || $kotak !== 1) {
                    return false;
                }
                $klem = 1;
            } elseif ($act === 1) {
                if ($stempel !== 1 || $klem !== 1) {
                    return false;
                }
                $stempel = 0;
            } elseif ($act === 2) {
                if ($klem !== 1 || $stempel !== 0) {
                    return false;
                }
                $klem = 0;
            } elseif ($act === 3) {
                if ($pendorong !== 0 || $klem !== 0 || $stempel !== 0 || $kotak !== 0) {
                    return false;
                }
                $pendorong = 1;
                $kotak = 1;
            } elseif ($act === 4) {
                return false;
            } elseif ($act === 5) {
                if ($stempel !== 0 || $klem !== 1 || $kotak !== 1) {
                    return false;
                }
                $stempel = 1;
                $tercap = 1;
            } elseif ($act === 6) {
                if ($stempel !== 0 || $klem !== 1 || $kotak !== 1 || $pendorong !== 1) {
                    return false;
                }
                $stempel = 1;
                $tercap = 1;
                $pendorong = 0;
            } else {
                return false;
            }
        }

        return $tercap === 1 && $pendorong === 0 && $klem === 0 && $stempel === 0 && $waktu <= 8;
    }

    private static function simulasiRekaman(array $events): int
    {
        $motor = 0;
        $pintu = 1;
        $beban = 1;
        $berhenti = 1;
        $mulai = 0;
        $upd = function () use (&$motor, &$mulai, &$pintu, &$beban, &$berhenti): void {
            $motor = (($mulai || $motor) && $pintu && $beban && $berhenti) ? 1 : 0;
        };
        foreach ($events as $ev) {
            if ($ev === 'mulai_tekan') {
                $mulai = 1;
                $upd();
            } elseif ($ev === 'mulai_lepas') {
                $mulai = 0;
                $upd();
            } elseif ($ev === 'mulai_tl') {
                $mulai = 1;
                $upd();
                $mulai = 0;
                $upd();
            } elseif ($ev === 'pintu_buka') {
                $pintu = 0;
                $upd();
            } elseif ($ev === 'pintu_tutup') {
                $pintu = 1;
                $upd();
            } elseif ($ev === 'beban_lebih') {
                $beban = 0;
                $upd();
            } elseif ($ev === 'beban_pulih') {
                $beban = 1;
                $upd();
            } elseif ($ev === 'kabel_putus' || $ev === 'berhenti_tekan') {
                $berhenti = 0;
                $upd();
            } elseif ($ev === 'berhenti_lepas') {
                $berhenti = 1;
                $upd();
            }
        }

        return $motor ? 0 : (($pintu && $beban && $berhenti) ? 1 : 2);
    }

    protected function solves(int $k, array $v, array $mission): bool
    {
        if ($k === 0) {
            return self::simulasiStempel($v);
        }
        if ($k === 1) {
            foreach ($mission['rows'] as $j => $row) {
                if ($v[$j] !== self::simulasiRekaman($row['events'])) {
                    return false;
                }
            }

            return true;
        }
        $vOn = $mission['onOpts'][$v[0]];
        $vOff = $mission['offOpts'][$v[1]];
        $q = $mission['qOpts'][$v[2]];
        if ($vOff <= $vOn || $q <= $mission['uPuncak']) {
            return false;
        }
        $vMin = $vOn - $mission['uPuncak'] * $mission['jeda'];
        $vMax = $vOff + $q * $mission['jeda'];
        $dV = $vOff - $vOn;
        $siklus = $dV / $mission['uBiasa'] + $dV / ($q - $mission['uBiasa']);
        $e = 1e-9;

        return $vMin >= $mission['vBatasMin'] - $e && $vMax <= $mission['vBatasMax'] + $e && $siklus >= $mission['siklusMin'] - $e;
    }

    protected function misconceptions(): array
    {
        return [
            0 => [
                'klem menjepit sebelum kotaknya datang' => [0, 3, 6, 1, 2],
                'klem dibuka bersamaan dengan stempel naik' => [3, 0, 6, 4, 2],
                'pendorong dibiarkan di depan' => [3, 0, 5, 1, 2],
                'klem dibuka sebelum stempel naik' => [3, 0, 6, 2, 1],
            ],
            1 => [
                'motor dikira jalan lagi sendiri setelah pintu ditutup' => [0, 0, 2, 1, 2, 0],
                'tekanan mulai saat pintu terbuka dikira tersimpan' => [1, 0, 2, 0, 2, 0],
                'kabel putus dikira tidak menghentikan motor' => [1, 0, 0, 1, 2, 0],
                'motor dikira hanya jalan selama mulai ditekan' => [1, 1, 2, 1, 2, 1],
            ],
            2 => [
                'jeda tiga menit dilupakan' => [1, 5, 2],
                'pemakaian puncak dilupakan' => [2, 4, 2],
                'kedua ambang dibuat berdekatan' => [3, 2, 2],
                'pompa terbesar dikira terbaik' => [3, 4, 4],
            ],
        ];
    }

    protected function forbiddenInPackage(): array
    {
        return ['Kunci indeks', '"key"', 'onMissionSlide(', '.evaluateMission('];
    }

    public function test_hidden_quantities_only_appear_after_passing(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        foreach ([
            "if(buka){\n        metrics.push(['Total waktu'",
            "if(buka){\n        const lbl=['Motor jalan','Siap dijalankan','Belum bisa dijalankan'][q.kode];\n        metrics.push(['Keadaan akhir',lbl,'']);\n      }",
            "if(buka){\n        metrics.push(['Isi terendah'",
            'const hasil=text=>buka&&text',
        ] as $guard) {
            $this->assertStringContainsString($guard, $html);
        }
    }

    public function test_safety_boundary_is_stated(): void
    {
        $html = (string) file_get_contents(base_path($this->packageFile()));
        $this->assertStringContainsString('bukan panduan membuat pengaman mesin industri nyata', $html);
        $this->assertStringContainsString('model latihan', $html);
    }
}
