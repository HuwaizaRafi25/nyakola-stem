<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionItem extends Model
{
    public const TYPES = ['mcq', 'multi', 'truefalse', 'short', 'essay'];

    public const TYPE_LABELS = [
        'mcq' => 'Pilihan ganda',
        'multi' => 'Pilihan ganda kompleks',
        'truefalse' => 'Benar atau salah',
        'short' => 'Isian singkat',
        'essay' => 'Uraian',
    ];

    /** origin_phase untuk draf AI milik mentor: tidak tampil ke siswa sampai disetujui. */
    public const PHASE_DRAFT = 'draf';

    protected $fillable = [
        'module_id', 'topic_index', 'external_id', 'origin_phase', 'type', 'stem', 'options_json', 'answer_json',
        'explanation', 'concept_tag', 'cognitive_level', 'is_hots', 'difficulty', 'source',
        'review_status', 'created_by', 'times_served', 'times_correct',
    ];

    protected $casts = [
        'options_json' => 'array',
        'answer_json' => 'array',
        'is_hots' => 'boolean',
        'topic_index' => 'integer',
        'difficulty' => 'integer',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    /** Bentuk soal yang aman dikirim ke peramban: tanpa kunci, tanpa alasan per opsi. */
    public function toClientArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => $this->typeLabel(),
            'stem' => $this->stem,
            'topic_index' => $this->topic_index,
            'is_hots' => $this->is_hots,
            'options' => collect($this->options_json ?? [])->map(fn ($o) => [
                'key' => (string) ($o['key'] ?? ''),
                'text' => (string) ($o['text'] ?? ''),
            ])->values()->all(),
        ];
    }
}
