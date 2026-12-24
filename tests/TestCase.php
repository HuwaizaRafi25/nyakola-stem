<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tes yang memakai RefreshDatabase mendapat basis data yang sudah diisi DatabaseSeeder (kurikulum, paket resmi,
     * bank soal, akun contoh). Pengisian berjalan sekali per proses tes, lalu setiap tes berjalan di dalam transaksi
     * yang dibatalkan di akhir, jadi tes tetap terpisah satu sama lain. Jangan memanggil seed(DatabaseSeeder) lagi di
     * setUp: itu mengulang pengisian beberapa detik di setiap tes.
     */
    protected bool $seed = true;

    public function createApplication()
    {
        $app = parent::createApplication();

        // SQLite berkas (bukan memori) supaya hasil pengisian bertahan antartes. Satu berkas per proses, jadi dua
        // perintah tes yang berjalan bersamaan tidak saling mengganggu.
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nyakola-tes-'.getmypid().'.sqlite';
        if (! is_file($path)) {
            touch($path);
            register_shutdown_function(static function () use ($path): void {
                foreach ([$path, $path.'-journal', $path.'-wal', $path.'-shm'] as $file) {
                    @unlink($file);
                }
            });
        }
        // Tes tidak boleh menyentuh basis data sungguhan, apa pun isi .env.
        if ($app['config']->get('database.default') !== 'sqlite') {
            throw new \RuntimeException('Tes harus memakai SQLite sementara (DB_CONNECTION=sqlite di phpunit.xml).');
        }
        $app['config']->set('database.connections.sqlite.database', $path);
        $app['config']->set('database.connections.sqlite.synchronous', 'off');
        $app['config']->set('database.connections.sqlite.journal_mode', 'memory');

        return $app;
    }
}
