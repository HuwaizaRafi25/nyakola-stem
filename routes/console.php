<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('nyakola:bank-check {code? : Kode modul, misalnya S10-01. Kosongkan untuk semua.} {--import : Masukkan ke database setelah lolos}', function (App\Services\BankImporter $bank) {
    $files = $this->argument('code')
        ? [$bank->directory().'/'.strtoupper($this->argument('code')).'.json']
        : (glob($bank->directory().'/*.json') ?: []);
    $failed = false;
    $rows = [];
    foreach ($files as $file) {
        if (! is_file($file)) {
            $this->error('Tidak ada file '.$file);
            $failed = true;

            continue;
        }
        $r = $bank->validateFile($file);
        $s = $r['stats'];
        $rows[] = [basename($file, '.json'), $s['total'], $s['hots'].' ('.$s['hots_pct'].'%)', $s['essay'], json_encode($s['types']), json_encode($s['topics']), count($r['errors'])];
        foreach ($r['errors'] as $e) {
            $this->line('  <fg=red>'.basename($file).'</> '.$e);
        }
        $failed = $failed || $r['errors'];
    }
    $this->table(['Modul', 'Soal', 'HOTS', 'Uraian', 'Bentuk', 'Per topik', 'Masalah'], $rows);
    $this->line('Target per modul (paket + bank): ≥100 soal, ≥30% HOTS, ≥5 uraian. Lihat database/data/bank/README.md.');
    if ($this->option('import') && ! $failed) {
        foreach ($bank->importAll() as $code => $r) {
            $this->info($code.': '.$r['imported'].' soal masuk.');
        }
    }

    return $failed ? 1 : 0;
})->purpose('Periksa (dan bila diminta, impor) bank soal di database/data/bank');

Artisan::command('nyakola:quality-check {codes?* : Kode modul, misalnya M11-01 T11-05. Kosongkan untuk semua modul terbit} {--strict : Utang lama ikut menahan. Pakai untuk modul baru} {--rinci : Tampilkan juga isyarat dan utang lama} {--laporan= : Tulis laporan lengkap ke berkas .md atau .json} {--akar= : Periksa salinan repo di folder lain} {--perbarui-garis-dasar : Catat keadaan sekarang sebagai garis dasar, setelah perubahan disetujui}', function (App\Services\Quality\QualityGate $gate, App\Services\Quality\QualityReport $report) {
    if ($this->option('akar')) {
        $gate->useRoot($this->option('akar'));
    }
    try {
        if ($this->option('perbarui-garis-dasar')) {
            $base = $gate->writeBaseline($this->argument('codes'));
            $this->info('Garis dasar diperbarui: '.App\Services\Quality\QualityGate::BASELINE.' ('.array_sum(array_map('count', $base['debt'])).' utang tercatat)');
        }
        $result = $gate->run($this->argument('codes'), $this->option('strict'));
    } catch (InvalidArgumentException|RuntimeException $e) {
        $this->error($e->getMessage());

        return 2;
    }

    foreach ($result['findings'] as $f) {
        if ($this->option('rinci') || ($f->level === App\Services\Quality\Finding::ERROR && ($this->option('strict') || ! $f->known))) {
            $this->line($report->line($f));
        }
    }
    $this->table(['Modul', 'Soal', 'Galat baru', 'Utang lama', 'Isyarat', 'Hasil'], array_map(
        fn ($code, $m) => [$code, $m['questions'], $m['errors_new'], $m['errors_known'], $m['signals'], $m['pass'] ? 'lolos' : 'TERTAHAN'],
        array_keys($result['modules']), $result['modules']
    ));
    if ($file = $this->option('laporan')) {
        file_put_contents($file, str_ends_with($file, '.json') ? $report->json($result, $gate) : $report->markdown($result, $gate));
        $this->info('Laporan ditulis ke '.$file);
    }
    $this->line('Lolos berarti tidak ada galat yang bisa dipastikan mesin. Kebenaran ilmiah tetap ditinjau manusia; daftarnya ada di laporan.');

    return $result['new_errors'] ? 1 : 0;
})->purpose('Gerbang mutu isi modul terbit: soal, rubrik, misi, dan kecocokan materi. Hanya membaca berkas');

Artisan::command('nyakola:slot-check {--rinci : Tampilkan ke-72 slot, bukan hanya yang perlu diketahui} {--json : Keluaran JSON}', function (App\Services\SlotAudit $audit) {
    try {
        $r = $audit->run();
    } catch (Illuminate\Database\QueryException) {
        $this->error('Database tidak bisa dibaca. Periksa koneksi dan jalankan migrasi dulu.');

        return 2;
    }
    if ($this->option('json')) {
        $this->line(json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $r['blocked'] ? 1 : 0;
    }

    $shown = array_filter([...$r['slots'], ...$r['others']], fn ($s) => $this->option('rinci') || $s['level'] !== App\Services\SlotAudit::OK || ($s['reserved'] ?? false));
    $this->table(['Kode', 'ID', 'Status', 'Pemilik', 'Hasil', 'Yang akan terjadi saat deploy'],
        array_map(fn ($s) => [$s['code'], $s['id'] ?? '-', $s['status'], $s['owner'], $s['level'], $s['plan']], $shown));
    $c = $r['counts'];
    $this->line("Peta {$c['peta']} slot · ada di database {$c['terisi_sekarang']} · terbit {$c['terbit']} · arsip setelah deploy {$c['arsip']} · revisi {$c['revisi']} · dicadangkan {$c['dicadangkan']} · catatan {$c['catatan']} · tahan {$c['tahan']}");
    $r['blocked']
        ? $this->error('Jangan deploy dulu. Selesaikan baris bertanda TAHAN.')
        : $this->info('Aman untuk deploy. Perintah ini hanya membaca; tidak ada yang diubah.');

    return $r['blocked'] ? 1 : 0;
})->purpose('Periksa 72 slot kurikulum sebelum deploy. Hanya membaca database');
