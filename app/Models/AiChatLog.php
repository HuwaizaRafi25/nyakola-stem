<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiChatLog extends Model
{
    protected $fillable = [
        'user_id',
        'module_id',
        'role',
        'message',
        'simulation_snapshot_json',
    ];

    protected $casts = [
        'simulation_snapshot_json' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
