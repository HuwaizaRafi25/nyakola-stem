<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$routes = [
    '/', '/modul', '/tentang', '/balai-karsa', '/login', '/daftar', '/kotak-surat',
    '/modul/solar-cell-photovoltaic', '/modul/solar-cell-photovoltaic/cek',
    '/modul/solar-cell-photovoltaic/bab/1', '/modul/solar-cell-photovoltaic/simulasi',
    '/modul/solar-cell-photovoltaic/diskusi',
    '/modul/battery-energy-storage/simulasi',
];

foreach ($routes as $uri) {
    $req = Illuminate\Http\Request::create($uri, 'GET');
    $res = $kernel->handle($req);
    $body = $res->getContent();
    $hasVite = str_contains($body, '@vite') ? 'VITE!' : '';
    echo $uri . ' => ' . $res->getStatusCode() . ' (' . strlen($body) . 'B) ' . $hasVite . PHP_EOL;
}

// Check authenticated role routes using seeded users
$student = App\Models\User::where('role', 'student')->first();
if ($student) {
    auth()->login($student);
    foreach (['/dashboard', '/mentor', '/admin'] as $u) {
        $r = $kernel->handle(Illuminate\Http\Request::create($u, 'GET'));
        echo '[student] ' . $u . ' => ' . $r->getStatusCode() . PHP_EOL;
    }
}
$mentor = App\Models\User::where('role', 'mentor')->first();
if ($mentor) {
    auth()->login($mentor);
    foreach (['/mentor', '/mentor/modul/1/kelola', '/modul/mikrohidro-pltmh-desa/simulasi', '/admin'] as $u) {
        $r = $kernel->handle(Illuminate\Http\Request::create($u, 'GET'));
        echo '[mentor] ' . $u . ' => ' . $r->getStatusCode() . PHP_EOL;
    }
}
$admin = App\Models\User::where('role', 'admin')->first();
if ($admin) {
    auth()->login($admin);
    foreach (['/admin', '/admin?tab=modul', '/admin?tab=pengguna', '/admin?tab=forum', '/admin?tab=aktivitas'] as $u) {
        $r = $kernel->handle(Illuminate\Http\Request::create($u, 'GET'));
        echo '[admin] ' . $u . ' => ' . $r->getStatusCode() . PHP_EOL;
    }
}
