<?php

namespace App\Support;

use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use Illuminate\Support\Facades\Cookie;

/**
 * Gerbang cek awal untuk modul bab: materi, studio, dan evaluasi terbuka setelah cek awal selesai.
 * Setelah terbuka, semua bab bebas dibuka tanpa urutan. Paket modul memakai aturan yang sama di
 * resources/js/package-flow.js.
 */
class DiagnosticGate
{
    /** Tamu tidak punya akun, jadi cek awal yang selesai diingat di perangkatnya. */
    public const COOKIE = 'nyakola_cek_awal';

    public const MESSAGE = 'Selesaikan cek awal dulu. Setelah itu semua bab, studio, dan evaluasi terbuka.';

    public static function isOpen(Module $module, ?User $user, ?UserModuleProgress $progress): bool
    {
        if ($user?->isStaff()) {
            return true;
        }

        $done = $user ? $progress?->pre_score !== null : in_array($module->id, self::remembered(), true);

        // Modul tanpa soal cek awal tidak boleh menjadi jalan buntu.
        return $done || ! $module->diagnosticQuestions()->exists();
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
