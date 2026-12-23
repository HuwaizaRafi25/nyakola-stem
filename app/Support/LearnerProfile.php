<?php

namespace App\Support;

use App\Models\User;

/**
 * Personalisasi dari jawaban perkenalan. Aturan: tidak ada pertanyaan yang jawabannya tidak dipakai.
 * Pemakaian setiap jawaban dicatat di komentar konstanta masing-masing.
 */
class LearnerProfile
{
    /** Dipakai untuk sapaan dan saran jenjang (SMK/MA tetap memakai peta kelas yang sama). */
    public const SCHOOLS = ['sma' => 'SMA', 'smk' => 'SMK', 'ma' => 'MA', 'lain' => 'Lainnya'];

    /** Dipakai LearningJourney untuk memilih modul pertama dan urutan berikutnya. */
    public const GOALS = [
        'kejar' => ['Mengejar pelajaran sekolah', 'Ada materi di kelas yang tertinggal dan ingin kususul.'],
        'siapkan' => ['Paham sebelum diajarkan', 'Ingin sudah mengerti saat guru mulai menjelaskan.'],
        'ulang' => ['Membangun ulang dasar', 'Dulu belum benar-benar paham, ingin mulai dari fondasi.'],
        'dalami' => ['Mendalami karena penasaran', 'Ingin tahu lebih jauh dan mencoba soal yang menantang.'],
    ];

    /** Setiap penghambat memunculkan satu bantuan nyata di dasbor (lihat help()). */
    public const OBSTACLES = [
        'bingung_mulai' => 'Bingung harus mulai dari mana',
        'terlalu_cepat' => 'Penjelasannya terlalu cepat',
        'bosan' => 'Cepat bosan kalau hanya membaca',
        'sendirian' => 'Tidak ada teman untuk bertanya',
        'lupa' => 'Sudah paham, tapi cepat lupa',
        'takut_salah' => 'Takut salah atau dinilai',
    ];

    /** Lama belajar per hari → target tetes harian (Gamification::DAILY_GOALS). */
    public const DAILY = [
        20 => ['Sekitar 5–10 menit', 'Santai'],
        40 => ['Sekitar 15–20 menit', 'Biasa'],
        80 => ['30 menit atau lebih', 'Tekun'],
    ];

    public static function goal(User $user): ?string
    {
        return $user->profile('goal');
    }

    public static function has(User $user, string $obstacle): bool
    {
        return in_array($obstacle, (array) $user->profile('obstacles', []), true);
    }

    /**
     * Mode pelan: suara Aru lebih pelan, petunjuk misi muncul lebih awal, bacaan tambahan langsung terbuka.
     * Aktif bila siswa merasa penjelasan terlalu cepat atau masih bingung di rumpun fokusnya.
     */
    public static function slowPace(User $user): bool
    {
        $confidence = (array) $user->profile('confidence', []);

        return self::has($user, 'terlalu_cepat')
            || ($confidence[$user->focus_strand] ?? null) === 'bingung'
            || self::goal($user) === 'ulang';
    }

    /**
     * Bantuan di dasbor sesuai penghambat yang dipilih siswa.
     *
     * @return array<int, array{key:string, title:string, body:string, cta:?string, url:?string}>
     */
    public static function help(User $user): array
    {
        $cards = [];
        foreach ((array) $user->profile('obstacles', []) as $key) {
            $cards[] = match ($key) {
                'bingung_mulai' => ['key' => $key, 'title' => 'Tidak perlu memilih', 'body' => 'Kartu hijau di atas selalu menunjukkan satu langkah berikutnya. Ikuti saja itu.', 'cta' => null, 'url' => null],
                'terlalu_cepat' => ['key' => $key, 'title' => 'Mode pelan aktif', 'body' => 'Di dalam modul, suara Aru sedikit lebih pelan dan petunjuk misi sudah muncul setelah satu kali percobaan. Bagian "Baca lebih dalam" juga langsung terbuka.', 'cta' => null, 'url' => null],
                'bosan' => ['key' => $key, 'title' => 'Mulai dari mencoba', 'body' => 'Di setiap topik, tebak dulu hasilnya, lalu buktikan di studio. Membaca jadi terasa perlu, bukan kewajiban.', 'cta' => null, 'url' => null],
                'sendirian' => ['key' => $key, 'title' => 'Belajar bareng', 'body' => 'Ikut sesi di Ruang Bersama atau tanyakan apa saja di Balai Karsa. Ada teman dan mentor yang menjawab.', 'cta' => 'Lihat Ruang Bersama', 'url' => route('sessions.index')],
                'lupa' => ['key' => $key, 'title' => 'Diuji ulang supaya melekat', 'body' => 'Setelah tuntas, NYAKOLA mengajakmu uji ingatan beberapa hari kemudian dengan soal lain. Itu yang membuat pemahaman kokoh.', 'cta' => null, 'url' => null],
                'takut_salah' => ['key' => $key, 'title' => 'Salah itu bagian dari belajar', 'body' => 'Jawaban "masih ragu" tidak pernah mengurangi apa pun. Kamu juga tidak tampil di Papan Pekan kecuali kamu mengaktifkannya di profil.', 'cta' => 'Atur profil', 'url' => route('profile.show')],
                default => null,
            };
        }

        return array_values(array_filter($cards));
    }
}
