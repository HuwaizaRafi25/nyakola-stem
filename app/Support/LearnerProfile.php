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

    /** 'terlalu_cepat' mengaktifkan mode pelan (lihat slowPace()). Dasbor tidak menampilkan kartu tips statis untuk jawaban ini. */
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
}
