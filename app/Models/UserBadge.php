<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBadge extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'badge', 'awarded_at', 'seen'];

    protected function casts(): array
    {
        return ['awarded_at' => 'datetime', 'seen' => 'boolean'];
    }
}
