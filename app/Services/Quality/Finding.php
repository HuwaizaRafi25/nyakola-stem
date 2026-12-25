<?php

namespace App\Services\Quality;

/** Satu temuan gerbang mutu: aturan apa, di mana, mengapa, dan apa yang perlu dilakukan. */
class Finding
{
    public const ERROR = 'galat';      // pasti melanggar aturan; menahan modul

    public const SIGNAL = 'isyarat';   // ukuran mesin yang patut dilihat; tidak menahan

    public bool $known = false;

    public function __construct(
        public string $rule,
        public string $level,
        public string $module,
        public string $file,
        public string $where,
        public string $reason,
        public string $excerpt = '',
        public ?int $line = null,
    ) {}

    /** Sidik temuan. Bila teks yang bermasalah berubah tetapi tetap melanggar, sidiknya baru dan temuannya dihitung baru. */
    public function fingerprint(): string
    {
        return substr(sha1(implode('|', [$this->rule, $this->module, basename($this->file), $this->where, $this->excerpt])), 0, 12);
    }

    public function toArray(): array
    {
        return [
            'aturan' => $this->rule, 'tingkat' => $this->level, 'modul' => $this->module, 'berkas' => $this->file, 'baris' => $this->line,
            'letak' => $this->where, 'alasan' => $this->reason, 'kutipan' => $this->excerpt, 'utang_lama' => $this->known, 'sidik' => $this->fingerprint(),
        ];
    }
}
