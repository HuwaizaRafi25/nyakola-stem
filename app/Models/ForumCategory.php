<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForumCategory extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'accent_hex',
        'order_index',
    ];

    public function threads()
    {
        return $this->hasMany(ForumThread::class);
    }
}
