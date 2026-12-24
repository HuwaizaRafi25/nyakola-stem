<?php

return [
    // Masuk instan ke akun contoh. Hanya untuk pengembangan lokal; tidak ada tombolnya di antarmuka.
    'demo_login_enabled' => filter_var(env('NYAKOLA_DEMO_LOGIN', false), FILTER_VALIDATE_BOOLEAN),

    // Ruang video Ruang Bersama. meet.jit.si mewajibkan tuan rumah masuk (Google/GitHub) sekali per sesi,
    // jadi ruang dibuka di tab baru. Ganti dengan server Jitsi sekolah bila ada.
    'meet_domain' => env('NYAKOLA_MEET_DOMAIN', 'meet.jit.si'),

    // Alamat email untuk pertanyaan dan permintaan soal data pribadi. Tampil di halaman Kebijakan privasi.
    // Isi di produksi; bila kosong, halaman itu hanya menunjuk ke kontrol data di profil.
    'contact_email' => env('NYAKOLA_CONTACT_EMAIL', ''),

    // Akun admin pertama yang dibuat seeder. Wajib diisi di produksi; tanpa ini tidak ada admin yang dibuat.
    'admin' => [
        'name' => env('NYAKOLA_ADMIN_NAME', 'Admin NYAKOLA'),
        'email' => env('NYAKOLA_ADMIN_EMAIL', ''),
        'password' => env('NYAKOLA_ADMIN_PASSWORD', ''),
    ],

    // Contoh komunitas (akun siswa/mentor contoh bersandi "nyakola2026", diskusi, progres).
    // Bawaan: aktif di luar produksi, mati di produksi. Jangan aktifkan di server publik.
    'seed_samples' => filter_var(env('NYAKOLA_SEED_SAMPLES', env('APP_ENV', 'production') !== 'production'), FILTER_VALIDATE_BOOLEAN),
];
