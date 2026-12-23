<?php

namespace App\Support;

/**
 * Satu aturan "seberapa yakin" untuk semua penilaian: Cek awal, Evaluasi, Latihan Asah, dan Ujian Ketuntasan.
 * Sama dengan aturan di dalam paket modul (cbmQuad): hanya "Sangat yakin" yang dihitung sebagai yakin.
 */
class Confidence
{
    public const LEVELS = ['low', 'medium', 'high'];

    public const POINTS = ['mastery' => 100, 'lucky_guess' => 65, 'knowledge_gap' => 25, 'critical_misconception' => 0];

    public static function quadrant(bool $correct, string $confidence): string
    {
        return $correct
            ? ($confidence === 'high' ? 'mastery' : 'lucky_guess')
            : ($confidence === 'high' ? 'critical_misconception' : 'knowledge_gap');
    }
}
