<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserModuleProgress extends Model
{
    protected $table = 'user_module_progress';

    protected $fillable = [
        'user_id',
        'module_id',
        'last_chapter_order',
        'pre_score',
        'post_score',
        'cbm_mastery_index',
        'mastery_level',
        'mission_completed',
        'last_simulation_state_json',
        'detected_misconceptions_json',
        'time_spent_seconds',
        'package_state_json',
        'topics_total',
        'topics_done',
        'missions_passed',
        'module_passed',
        'mastery_exam_best',
        'mastered_at',
        'durable_at',
        'last_activity_at',
    ];

    protected $casts = [
        'mission_completed' => 'boolean',
        'last_simulation_state_json' => 'array',
        'detected_misconceptions_json' => 'array',
        'cbm_mastery_index' => 'float',
        'module_passed' => 'boolean',
        'mastered_at' => 'datetime',
        'durable_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    /**
     * Tangga penguasaan NYAKOLA: mulai -> paham -> tuntas -> kokoh.
     * paham  = alur belajar modul selesai dan evaluasinya lulus;
     * tuntas = Ujian Ketuntasan lulus;
     * kokoh  = Ujian Ketuntasan lulus lagi dengan soal lain minimal 3 hari kemudian.
     */
    public function stage(): string
    {
        if ($this->durable_at) {
            return 'kokoh';
        }
        if ($this->mastered_at) {
            return 'tuntas';
        }
        if ($this->module_passed || $this->mastery_level === 'nyakola_tuntas') {
            return 'paham';
        }

        return 'mulai';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
