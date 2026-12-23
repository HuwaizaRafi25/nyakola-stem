<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu langkah belajar yang menghasilkan tetes. Kolom `key` unik per pengguna agar tidak dihitung dua kali. */
class TetesEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'key', 'amount', 'reason', 'label', 'day', 'created_at'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
