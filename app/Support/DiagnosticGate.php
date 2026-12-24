<?php

namespace App\Support;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\Cookie;

/**
 * Gerbang cek awal untuk semua modul: materi, studio, dan evaluasi terbuka setelah cek awal selesai.
 * Setelah terbuka, semua bab dan topik bebas dibuka tanpa urutan.
 */
class DiagnosticGate
{
    /** Tamu tidak punya akun, jadi cek awal yang selesai diingat di perangkatnya. */
    public const COOKIE = 'nyakola_cek_awal';

    public const MESSAGE = 'Kerjakan Cek awal dulu. Setelah itu semua materi, Studio, dan Evaluasi modul ini terbuka.';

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
            : $module->diagnosticQuestions()->exists();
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
