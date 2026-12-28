<?php

namespace App\Models;

use App\Support\Curriculum;
use Illuminate\Database\Eloquent\Model;

/** Lamaran menjadi mentor. Baris bersumber "admin" adalah mentor yang ditambahkan langsung tanpa lamaran. */
class MentorApplication extends Model
{
    protected $fillable = [
        'user_id', 'name', 'email', 'institution', 'strands_json', 'experience', 'portfolio_url', 'reason',
        'source', 'status', 'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'strands_json' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** "Sains, Matematika" */
    public function strandLabels(): string
    {
        return implode(', ', array_map(fn ($s) => Curriculum::strandLabel($s), (array) $this->strands_json));
    }
}
