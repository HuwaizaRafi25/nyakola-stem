<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningDay extends Model
{
    /** Kolom day sengaja tanpa cast: disimpan dan dicari sebagai string Y-m-d agar konsisten di MySQL maupun SQLite. */
    protected $fillable = ['user_id', 'day', 'actions', 'tetes'];
}
