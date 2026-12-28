<?php

namespace App\Support;

/** Menerjemahkan kunci internal (aksi log, peran, status layanan, tag soal) menjadi teks untuk layar mentor dan admin. */
class StaffLabel
{
    private const ROLES = ['student' => 'Siswa', 'mentor' => 'Mentor', 'admin' => 'Admin'];

    private const ACTIONS = [
        'assessment.drill_submitted' => 'Latihan Asah selesai',
        'assessment.mastery_submitted' => 'Ujian Ketuntasan selesai',
        'auth.demo_switch' => 'Masuk akun contoh',
        'auth.login' => 'Masuk',
        'auth.logout' => 'Keluar',
        'auth.register' => 'Akun baru',
        'chapter.created' => 'Bab ditambahkan',
        'chapter.deleted' => 'Bab dihapus',
        'chapter.updated' => 'Bab diubah',
        'diagnostic.completed' => 'Cek awal atau Evaluasi selesai',
        'discussion.verified' => 'Jawaban diperiksa',
        'email.dispatched' => 'Email dikirim',
        'forum.best_answer_marked' => 'Pilihan penanya',
        'forum.category_created' => 'Tema ditambahkan',
        'forum.category_deleted' => 'Tema dihapus',
        'forum.category_updated' => 'Tema diubah',
        'forum.reply_posted' => 'Jawaban baru',
        'forum.reply_unverified' => 'Pemeriksaan dibatalkan',
        'forum.reply_verified' => 'Jawaban diperiksa',
        'forum.thread_created' => 'Pertanyaan baru',
        'forum.thread_deleted' => 'Pertanyaan dihapus',
        'forum.thread_locked' => 'Kunci pertanyaan diubah',
        'forum.thread_pinned' => 'Sematan diubah',
        'mentor.application_deleted' => 'Data lamaran dihapus',
        'mentor.applied' => 'Lamaran mentor masuk',
        'mission.completed' => 'Misi berhasil',
        'module.archived' => 'Draf modul diarsipkan',
        'module.bank_imported' => 'Bank soal diimpor',
        'module.deleted' => 'Draf modul dihapus',
        'module.extra_uploaded' => 'Materi pendalaman diunggah',
        'module.package_passed' => 'Evaluasi lulus',
        'module.package_uploaded' => 'Berkas modul diunggah',
        'module.published' => 'Modul terbit',
        'module.questions_drafted' => 'Draf soal AI dibuat',
        'module.restored' => 'Arsip modul dikembalikan',
        'module.returned' => 'Modul perlu revisi',
        'module.revision_cancelled' => 'Revisi modul dibatalkan',
        'module.revision_started' => 'Revisi modul dibuka',
        'module.studio_started' => 'Modul mulai disusun',
        'module.submitted' => 'Modul diajukan',
        'module.transferred' => 'Kepemilikan modul dialihkan',
        'module.unpublished' => 'Modul ditarik',
        'module.withdrawn' => 'Kiriman modul ditarik',
        'question.created' => 'Soal ditambahkan',
        'question.deleted' => 'Soal dihapus',
        'question.updated' => 'Soal diubah',
        'session.cancelled' => 'Ruang Bersama dibatalkan',
        'session.created' => 'Ruang Bersama dibuat',
        'session.reported' => 'Ruang Bersama dilaporkan',
        'student.onboarded' => 'Perkenalan selesai',
        'user.created' => 'Akun ditambahkan',
        'user.deleted' => 'Akun dihapus',
        'user.mentor_approved' => 'Mentor disetujui',
        'user.mentor_rejected' => 'Mentor ditolak',
        'user.role_updated' => 'Peran diubah',
        'user.self_deleted' => 'Akun dihapus pemiliknya',
        'user.updated' => 'Data akun diubah',
    ];

    public static function role(?string $role): string
    {
        return self::ROLES[$role] ?? 'Sistem';
    }

    public static function hasAction(string $action): bool
    {
        return isset(self::ACTIONS[$action]);
    }

    public static function action(string $action): string
    {
        return self::ACTIONS[$action] ?? 'Aktivitas lain';
    }

    /** Catatan log lama menyimpan status kirim dan kategori email sebagai kunci mentah. */
    public static function logText(?string $text): string
    {
        $text = (string) preg_replace('/\bkategori [a-z_]+ /', '', (string) $text);

        return strtr($text, [
            '(logged_local)' => '(hanya tercatat, email belum aktif)',
            '(sent)' => '(terkirim)',
            '(failed)' => '(gagal dikirim)',
            '(pre)' => '(Cek awal)',
            '(post)' => '(Evaluasi)',
        ]);
    }

    /** Status terakhir layanan Gemini, lihat NyakolaSystemService::callGemini. */
    public static function aiStatus(?string $status): string
    {
        return match (true) {
            $status === 'configured' => 'siap dipakai',
            str_starts_with((string) $status, 'ok:') => 'berjalan baik',
            $status === 'unconfigured' => 'belum diaktifkan',
            $status === 'http_429' => 'kuota habis',
            default => 'sedang bermasalah',
        };
    }

    /** "T2-gaya-gesek" menjadi "gaya gesek". Tag kode seperti TEMP_PARADOX bukan bacaan manusia, jadi hasilnya null. */
    public static function concept(?string $tag): ?string
    {
        if (preg_match('/^[A-Z0-9]+(_[A-Z0-9]+)+$/', (string) $tag)) {
            return null;
        }

        return trim(str_replace(['-', '_'], ' ', (string) preg_replace('/^T\d+-/', '', (string) $tag))) ?: null;
    }
}
