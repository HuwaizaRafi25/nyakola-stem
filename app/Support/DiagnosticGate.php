<?php

namespace App\Support;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\Cookie;

/**
 * Gerbang cek awal untuk semua modul: materi, studio, dan Latihan Asah terbuka setelah cek awal selesai.
 * Semua bab modul bab lalu bebas dibuka, begitu juga Evaluasinya. Topik modul topik terbuka berurutan dan
 * Evaluasinya menunggu semua topik selesai (TopicFlow::gates). Ujian Ketuntasan menunggu status Paham.
 */
class DiagnosticGate
{
    /** Tamu tidak punya akun, jadi cek awal yang selesai diingat di perangkatnya. */
    public const COOKIE = 'nyakola_cek_awal';

    public const EXAM_LOCKED = 'Ujian Ketuntasan terbuka setelah statusmu Paham: skor Evaluasi minimal 70%, tidak ada jawaban yang yakin tapi keliru, dan misi studio berhasil.';

    /** Janji di pesan ini sama dengan yang benar-benar terbuka di modulnya. */
    public static function message(Module $module): string
    {
        return $module->isPackage()
            ? 'Kerjakan Cek awal dulu. Setelah itu Topik I terbuka, dan topik berikutnya menyusul setiap kali misi dan latihan topik sebelumnya selesai.'
            : 'Kerjakan Cek awal dulu. Setelah itu semua materi, Studio, dan Evaluasi modul ini terbuka.';
    }

    /** Ujian Ketuntasan (dan uji ingatan) hanya untuk siswa yang sudah Paham. Staf boleh meninjau. */
    public static function examOpen(?User $user, ?UserModuleProgress $progress): bool
    {
        return $user !== null && ($user->isStaff() || ($progress !== null && $progress->stage() !== 'mulai'));
    }

    public static function isOpen(Module $module, ?User $user, ?UserModuleProgress $progress): bool
    {
        if ($user?->isStaff()) {
            return true;
        }

        $done = $user ? $progress?->pre_score !== null : in_array($module->id, self::remembered(), true);

        // Modul tanpa soal cek awal tidak boleh menjadi jalan buntu.
        return $done || ! self::hasQuestions($module);
    }

    /** Modul topik (asal paket) menyimpan soal cek awalnya sebagai soal paket fase diagnostik. */
    public static function hasQuestions(Module $module): bool
    {
        return $module->isPackage()
            ? QuestionItem::where('module_id', $module->id)->where('source', 'package')->where('origin_phase', 'diagnostik')->exists()
            : $module->phaseQuestions('pre')->exists();
    }

    public static function rememberForGuest(Module $module): void
    {
        $ids = array_unique([...self::remembered(), $module->id]);
        Cookie::queue(self::COOKIE, implode(',', $ids), 60 * 24 * 180);
    }

    /** @return array<int, int> */
    private static function remembered(): array
    {
        return array_map('intval', array_filter(explode(',', (string) request()->cookie(self::COOKIE))));
    }
}
