<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chapter extends Model
{
    protected $fillable = [
        'module_id',
        'order_index',
        'badge_label',
        'title',
        'reading_minutes',
        'body_narrative',
        'local_analogy',
        'process_steps_json',
        'worked_example_json',
        'key_takeaway',
        'content_json',
    ];

    protected $casts = [
        'process_steps_json' => 'array',
        'worked_example_json' => 'array',
        'content_json' => 'array',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    /** Isi topik dari paket (rumus, istilah, langkah studio). Kosong untuk bab modul bab. */
    public function content(): array
    {
        return is_array($this->content_json) ? $this->content_json : [];
    }

    /** Isi topik yang aman dikirim ke peramban: tanpa kunci, pembahasan, dan hasil uji sebelum dinilai. */
    public function clientContent(): array
    {
        $content = $this->content();
        if (! isset($content['studio']) || ! is_array($content['studio'])) {
            return $content;
        }

        unset($content['studio']['pred']['ans'], $content['studio']['tests']['A']['result'], $content['studio']['tests']['B']['result']);
        foreach (['cmp', 'ref'] as $part) {
            unset($content['studio'][$part]['ans'], $content['studio'][$part]['exp'], $content['studio'][$part]['why']);
        }

        return $content;
    }
}
