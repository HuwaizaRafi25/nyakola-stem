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

    /** Catatan pengelolaan di simulation_config_json. Tidak dikirim ke halaman siswa. */
    public const INTERNAL_CONFIG = ['arsip', 'revisi', 'riwayat', 'penyusun_asal', 'pengajuan'];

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

    /** Draf yang disingkirkan dari slotnya tetapi tetap disimpan (App\Services\ModuleArchive). Isinya hanya bisa dibaca. */
    public function isArchived(): bool
    {
        return ! empty(((array) $this->simulation_config_json)['arsip']);
    }

    /** Arsip yang masih mencatat slot dan slug asalnya. Arsip rujukan seperti EBT-03 tidak dikembalikan ke slot. */
    public function isRestorable(): bool
    {
        $from = ((array) $this->simulation_config_json)['arsip'] ?? [];

        return ! empty($from['code']) && ! empty($from['slug']);
    }

    /** Salinan kerja dari modul terbit (App\Services\ModuleRevision). Tidak menempati slot kurikulum. */
    public function isRevision(): bool
    {
        return ! empty($this->internal('revisi')['untuk']);
    }

    /** Modul terbit yang direvisi oleh salinan ini. */
    public function revisionTarget(): ?self
    {
        return $this->isRevision() ? self::find($this->internal('revisi')['untuk']) : null;
    }

    /** Revisi yang sedang berjalan untuk modul ini, bila ada. */
    public function revision(): ?self
    {
        return self::where('simulation_config_json->revisi->untuk', $this->id)->first();
    }

    /** Kode di peta kurikulum. Revisi memakai kode modul yang direvisi. */
    public function curriculumCode(): string
    {
        return (string) ($this->internal('revisi')['kode'] ?? $this->code);
    }

    /** Satu bagian catatan pengelolaan (lihat INTERNAL_CONFIG). */
    public function internal(string $key): array
    {
        return (array) (((array) $this->simulation_config_json)[$key] ?? []);
    }

    /** Nama penyusun. Tetap terbaca setelah akunnya dihapus. Null berarti tidak pernah dimiliki mentor. */
    public function authorName(): ?string
    {
        return $this->author?->name ?? $this->internal('penyusun_asal')['nama'] ?? null;
    }

    /** Slot tanpa pemilik, sekarang maupun dulu. */
    public function neverOwned(): bool
    {
        return $this->author_id === null && $this->internal('penyusun_asal') === [];
    }

    /**
     * Alasan isi modul ini tidak boleh diubah langsung oleh $user, atau null bila boleh.
     * Dipakai semua jalur tulis mentor supaya siswa hanya menerima perubahan yang sudah ditinjau.
     */
    public function editBlock(User $user): ?string
    {
        return match (true) {
            $this->isArchived() => 'Modul ini arsip, jadi isinya hanya bisa dibaca. Minta admin mengembalikannya ke slot bila ingin melanjutkan.',
            $this->isFlagship() => $user->isAdmin() ? null : 'Modul resmi dikelola tim NYAKOLA. Sampaikan usulan perubahan ke admin.',
            $this->status === 'published' => 'Modul ini sedang dipakai siswa, jadi tidak diubah langsung. Buat revisi di Studio Modul, lalu ajukan ke admin.',
            ! $this->isRevision() && $this->revision() !== null => 'Modul ini punya revisi yang sedang berjalan. Lanjutkan perubahannya di revisi itu.',
            $this->status === 'pending_review' && ! $user->isAdmin() => 'Kiriman ini sedang ditinjau admin. Tarik kirimannya dulu di Studio Modul bila ingin mengubahnya.',
            default => null,
        };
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
        if ($this->isRevision() && ($place = \App\Support\Curriculum::parseCode($this->curriculumCode()))) {
            return 'Kelas '.$place[1].' · '.\App\Support\Curriculum::strandLabel($place[0]);
        }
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
