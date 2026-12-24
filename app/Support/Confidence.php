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

    /** Label kuadran untuk siswa. "Yakin tapi keliru" adalah istilah baku (DESIGN.md bagian 2). */
    public const LABELS = [
        'mastery' => 'Tepat dan yakin',
        'lucky_guess' => 'Tepat, tapi masih ragu',
        'knowledge_gap' => 'Belum tepat, dan kamu jujur ragu',
        'critical_misconception' => 'Yakin tapi keliru',
    ];

    public static function quadrant(bool $correct, string $confidence): string
    {
        return $correct
            ? ($confidence === 'high' ? 'mastery' : 'lucky_guess')
            : ($confidence === 'high' ? 'critical_misconception' : 'knowledge_gap');
    }
}
