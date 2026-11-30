<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discussion extends Model
{
    protected $fillable = [
        'module_id',
        'user_id',
        'parent_id',
        'body',
        'is_mentor_verified',
        'upvotes',
    ];

    protected $casts = [
        'is_mentor_verified' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function replies()
    {
        return $this->hasMany(Discussion::class, 'parent_id')->oldest();
    }
}
