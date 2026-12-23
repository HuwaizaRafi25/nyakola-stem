<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Ruang Bersama: sesi belajar lewat video, dipandu mentor atau dibuat siswa (belajar bareng).
 * Ruang video dibuka di tab baru (meet.jit.si atau tautan sendiri dari tuan rumah).
 */
class StudySession extends Model
{
    public const KINDS = ['mentor' => 'Sesi mentor', 'bareng' => 'Belajar bareng'];

    protected $fillable = [
        'host_id', 'module_id', 'topic_index', 'kind', 'title', 'agenda', 'starts_at',
        'duration_minutes', 'capacity', 'room_code', 'external_url', 'summary', 'status',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'duration_minutes' => 'integer', 'capacity' => 'integer', 'topic_index' => 'integer'];
    }

    public function host()
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function participants()
    {
        return $this->belongsToMany(User::class, 'study_session_participants')->withPivot('joined_at')->withTimestamps();
    }

    public function endsAt(): Carbon
    {
        return $this->starts_at->copy()->addMinutes($this->duration_minutes);
    }

    /** Tombol masuk ruang aktif 10 menit sebelum mulai sampai sesi berakhir. */
    public function isOpen(): bool
    {
        return $this->status === 'scheduled' && now()->between($this->starts_at->copy()->subMinutes(10), $this->endsAt());
    }

    public function isOver(): bool
    {
        return now()->greaterThan($this->endsAt());
    }

    public function roomUrl(): string
    {
        return $this->external_url ?: 'https://'.config('nyakola.meet_domain', 'meet.jit.si').'/'.$this->room_code;
    }
}
