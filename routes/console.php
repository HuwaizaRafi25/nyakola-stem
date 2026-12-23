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
