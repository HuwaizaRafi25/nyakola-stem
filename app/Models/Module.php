<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $fillable = [
        'author_id',
        'slug',
        'code',
        'title',
        'subtitle',
        'category',
        'grade',
        'strand',
        'illustration',
        'delivery',
        'is_flagship',
        'package_path',
        'package_store_key',
        'topics_json',
        'learning_goals_json',
        'estimated_minutes',
        'order_index',
        'status',
        'revision_note',
        'engine_type',
        'mystery_hook',
        'summary',
        'roadmap_votes',
        'video_url',
        'video_mentor_name',
        'video_choreography_json',
        'simulation_config_json',
        'ai_discussion_summary_json',
        'last_summarized_count',
    ];

    protected $casts = [
        'video_choreography_json' => 'array',
        'simulation_config_json' => 'array',
        'ai_discussion_summary_json' => 'array',
        'topics_json' => 'array',
        'learning_goals_json' => 'array',
        'grade' => 'integer',
        'is_flagship' => 'boolean',
        'estimated_minutes' => 'integer',
    ];

    public function isPackage(): bool
    {
        return $this->delivery === 'package';
    }

    /** Modul terbit terbuka untuk semua orang. Draf hanya terbuka untuk admin dan mentor penyusunnya. */
    public function isOpenTo(?User $user): bool
    {
        return $this->status === 'published'
            || ($user !== null && ($user->isAdmin() || ($user->isMentor() && $this->author_id === $user->id)));
    }

    /** Dikembalikan admin dengan catatan dan belum diajukan lagi. */
    public function needsRevision(): bool
    {
        return $this->status === 'draft' && filled($this->revision_note);
    }

    /** Status modul untuk layar mentor. */
    public function statusLabel(): string
    {
        return $this->needsRevision() ? 'Perlu revisi' : ([
            'draft' => 'Draf', 'pending_review' => 'Menunggu tinjauan', 'published' => 'Terbit', 'coming_soon' => 'Rencana',
        ][$this->status] ?? $this->status);
    }

    /** Penanda teknis internal untuk modul resmi tim NYAKOLA (dipakai seeder dan PackageImporter). Tidak ditampilkan ke siswa. */
    public function isFlagship(): bool
    {
        return (bool) $this->is_flagship;
    }

    /** Tempat staf mengubah modul ini: Studio Modul untuk paket, halaman bab & soal untuk modul native. */
    public function manageUrl(): string
    {
        return $this->isPackage()
            ? route('mentor.studio.show', $this)
            : route('mentor.modules.manage', $this->id);
    }

    /** Label rumpun dalam bahasa Indonesia, mis. "Sains". */
    public function strandLabel(): string
    {
        return \App\Support\Curriculum::strandLabel($this->strand);
    }

    /** "Kelas 10 · Sains" atau kategori lama bila modul belum dipetakan. */
    public function placementLabel(): string
    {
        if ($this->grade && $this->strand) {
            return 'Kelas '.$this->grade.' · '.$this->strandLabel();
        }

        return (string) $this->category;
    }

    /** Judul topik modul: dari paket (topics_json) atau dari judul bab untuk modul lama. */
    public function topicTitles(): array
    {
        if (! empty($this->topics_json)) {
            return array_values(array_map(fn ($t) => is_array($t) ? ($t['title'] ?? '') : (string) $t, $this->topics_json));
        }

        return $this->relationLoaded('chapters') ? $this->chapters->pluck('title')->all() : [];
    }

    public function questionItems()
    {
        return $this->hasMany(QuestionItem::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function chapters()
    {
        return $this->hasMany(Chapter::class)->orderBy('order_index');
    }

    public function diagnosticQuestions()
    {
        return $this->hasMany(DiagnosticQuestion::class)->orderBy('order_index');
    }

    /** Soal modul bab untuk satu fase: 'pre' (Cek awal) atau 'post' (Evaluasi). Soal tanpa fase dipakai di keduanya. */
    public function phaseQuestions(string $phase)
    {
        return $this->diagnosticQuestions()->where(fn ($q) => $q->whereNull('phase')->orWhere('phase', $phase))
            ->reorder()->orderByRaw('topic_index IS NULL')->orderBy('topic_index')->orderBy('order_index');
    }

    public function discussions()
    {
        return $this->hasMany(Discussion::class)->whereNull('parent_id')->latest();
    }

    public function allDiscussions()
    {
        return $this->hasMany(Discussion::class);
    }

    /** Pertanyaan Balai Karsa yang dikaitkan ke modul ini. */
    public function forumThreads()
    {
        return $this->hasMany(ForumThread::class);
    }

    public function userProgress()
    {
        return $this->hasMany(UserModuleProgress::class);
    }
}
