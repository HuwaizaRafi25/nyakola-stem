<?php

namespace App\Services;

use App\Models\Module;
use App\Models\QuestionItem;
use App\Support\Curriculum;
use App\Support\PackageContent;

/**
 * Daftar periksa yang sama untuk mentor (sebelum mengajukan) dan admin (sebelum menerbitkan).
 * "Wajib" menentukan modul boleh diajukan dan diterbitkan. Untuk modul mentor, ukuran bank soal dan materi pendalaman
 * termasuk wajib, sama seperti BERKAS PENDAMPING WAJIB di kit modul. Modul resmi diperiksa saat seeder berjalan.
 */
class ModuleReadiness
{
    /** Target bank soal per modul agar ujian ulang benar-benar mendapat soal berbeda. */
    public const BANK_TARGET = 100;

    public const HOTS_TARGET_PCT = 30;

    public const ESSAY_TARGET = 5;

    public function __construct(private PackageImporter $importer, private PackageInspector $inspector, private ExtraMaterial $extra) {}

    /**
     * @return array{checks: list<array{key:string,label:string,ok:bool,required:bool,detail:string}>, ready:bool, bank:array, report:?array}
     */
    public function check(Module $module): array
    {
        $checks = [];
        $add = function (string $key, string $label, bool $ok, bool $required, string $detail) use (&$checks): void {
            $checks[] = compact('key', 'label', 'ok', 'required', 'detail');
        };

        $mentor = ! $module->isFlagship();
        $goals = array_filter((array) ($module->learning_goals_json ?? []));
        $identityMissing = array_keys(array_filter([
            'kode kurikulum' => ! Curriculum::parseCode($module->curriculumCode()),
            'subjudul' => blank($module->subtitle),
            'pertanyaan pembuka' => blank($module->mystery_hook),
            'ringkasan' => blank($module->summary),
            'minimal 2 tujuan belajar' => count($goals) < 2,
        ]));
        $add('identity', 'Identitas modul lengkap', $identityMissing === [], true,
            $identityMissing === [] ? $module->code.' · '.$module->placementLabel().' · '.count($goals).' tujuan belajar' : 'Belum ada: '.implode(', ', $identityMissing).'.');

        $report = null;
        $path = $module->package_path ? $this->importer->absolutePath($module->package_path) : null;
        if ($path && is_file($path)) {
            $report = $this->inspector->inspect((string) file_get_contents($path));
        }
        $add('package', 'Paket interaktif lolos pemeriksaan', (bool) ($report['ok'] ?? false), true,
            $report === null ? 'Belum ada paket HTML yang diunggah.' : (($report['ok'] ?? false)
                ? 'Struktur v9.3 dikenali. '.count($report['warnings'] ?? []).' catatan.'
                : count($report['errors'] ?? []).' masalah harus diperbaiki.'));

        $topics = count((array) ($module->topics_json ?? []));
        $add('topics', 'Tiga topik', $topics === 3, true, $topics ? $topics.' topik terbaca dari paket.' : 'Topik terbaca setelah paket diunggah.');

        $add('studio', 'Studio tiap topik lengkap', ...$this->studioCheck($module));

        $bank = $this->bank($module);
        $add('bank_min', 'Bank soal cukup untuk Ujian Ketuntasan', $bank['verified'] >= AssessmentService::MIN_MASTERY_BANK, true,
            $bank['verified'].' soal terverifikasi, minimal '.AssessmentService::MIN_MASTERY_BANK.'.');
        $add('topic_cover', 'Setiap topik punya minimal 5 soal', $topics > 0 && $bank['weakest_topic'] >= 5, true,
            $topics ? 'Topik tersedikit: '.$bank['weakest_topic'].' soal.' : 'Menunggu paket.');

        $add('bank_target', 'Bank soal mencapai '.self::BANK_TARGET.' soal', $bank['verified'] >= self::BANK_TARGET, $mentor,
            $bank['verified'].' dari '.self::BANK_TARGET.'. Semakin banyak, semakin sulit soal ujian dihafal.');
        $hotsPct = $bank['verified'] ? (int) round($bank['hots'] / $bank['verified'] * 100) : 0;
        $add('hots', 'Minimal '.self::HOTS_TARGET_PCT.'% soal HOTS (C4–C6)', $hotsPct >= self::HOTS_TARGET_PCT, $mentor, $bank['hots'].' soal HOTS ('.$hotsPct.'%).');
        $add('essay', 'Minimal '.self::ESSAY_TARGET.' soal uraian', $bank['types']['essay'] >= self::ESSAY_TARGET, $mentor, $bank['types']['essay'].' soal uraian dengan rubrik.');
        $variety = count(array_filter($bank['types']));
        $add('variety', 'Minimal 3 bentuk soal', $variety >= 3, $mentor, $variety.' bentuk: '.implode(', ', array_map(fn ($t) => mb_strtolower(QuestionItem::TYPE_LABELS[$t] ?? $t), array_keys(array_filter($bank['types'])))).'.');
        $add('review', 'Tidak ada soal yang menunggu ditinjau', $bank['unreviewed'] === 0, false,
            $bank['unreviewed'] ? $bank['unreviewed'].' soal (biasanya buatan AI) belum ditinjau dan tidak dipakai di ujian.' : 'Semua soal sudah ditinjau.');

        $extra = $this->extra->status($module);
        $add('extra', 'Materi pendalaman tiap topik', $extra['complete'], $mentor,
            ! $extra['exists'] ? 'Belum ada. Per topik: minimal '.ExtraMaterial::MIN_SECTIONS.' bagian bacaan, '.ExtraMaterial::MIN_EXAMPLES.' contoh soal berlangkah, dan 1 kaitan sehari-hari.'
                : implode(' · ', array_map(fn ($t, $k) => 'Topik '.($k + 1).': '.$t['sections'].' bagian, '.$t['examples'].' contoh'.($t['life'] ? '' : ', tanpa kaitan sehari-hari'), $extra['topics'], array_keys($extra['topics']))).'.');

        $ready = collect($checks)->where('required', true)->every(fn ($c) => $c['ok']);

        return ['checks' => $checks, 'ready' => $ready, 'bank' => $bank, 'report' => $report];
    }

    /**
     * Semua yang menghalangi modul diterbitkan. Kosong berarti boleh terbit setelah admin meninjau isinya.
     *
     * @return list<string>
     */
    public function gaps(Module $module): array
    {
        if ($module->isArchived()) {
            return ['Modul ini arsip. Kembalikan dulu ke slotnya'];
        }
        if ($module->isPackage()) {
            return collect($this->check($module)['checks'])->where('required', true)->where('ok', false)->pluck('label')->values()->all();
        }
        // Modul bab tidak punya paket yang bisa diperiksa. Hanya dua modul bab resmi yang boleh terbit.
        if (! $module->isFlagship()) {
            return ['Paket interaktif dari Studio Modul (modul bab buatan mentor tidak bisa diterbitkan)'];
        }

        return array_keys(array_filter([
            'Bab materi' => ! $module->chapters()->exists(),
            'Bank soal cukup untuk Ujian Ketuntasan' => $this->bank($module)['verified'] < AssessmentService::MIN_MASTERY_BANK,
        ]));
    }

    /**
     * Setiap topik butuh langkah studio yang bisa diselesaikan siswa: Uji A, Uji B, bandingkan, misi, dan refleksi.
     *
     * @return array{0: bool, 1: bool, 2: string} [ok, wajib, keterangan]
     */
    private function studioCheck(Module $module): array
    {
        $roman = ['I', 'II', 'III', 'IV', 'V', 'VI'];
        $blank = fn ($v) => trim(PackageContent::plain(is_string($v) ? $v : '')) === '';
        $chapters = $module->chapters()->orderBy('order_index')->get();
        $missing = [];
        foreach ($chapters as $i => $chapter) {
            $s = $chapter->content()['studio'] ?? [];
            $gaps = array_keys(array_filter([
                'Uji A' => $blank($s['tests']['A']['desc'] ?? null),
                'Uji B' => $blank($s['tests']['B']['desc'] ?? null),
                'pertanyaan bandingkan' => $blank($s['cmp']['q'] ?? null) || count($s['cmp']['opts'] ?? []) < 2,
                'tugas misi' => $blank($s['mission']['task'] ?? null),
                'refleksi' => $blank($s['ref']['q'] ?? null) || count($s['ref']['opts'] ?? []) < 2,
            ]));
            if ($gaps) {
                $missing[] = 'Topik '.($roman[$i] ?? $i + 1).': '.implode(', ', $gaps);
            }
        }

        if ($chapters->isEmpty()) {
            return [false, true, 'Langkah studio terbaca setelah paket diunggah.'];
        }

        return $missing === []
            ? [true, true, 'Setiap topik punya Uji A, Uji B, bandingkan, misi, dan refleksi.']
            : [false, true, 'Belum lengkap: '.implode('; ', $missing).'.'];
    }

    public function bank(Module $module): array
    {
        $rows = QuestionItem::where('module_id', $module->id)
            ->get(['id', 'type', 'topic_index', 'is_hots', 'review_status']);
        $verified = $rows->where('review_status', 'verified');

        $types = array_fill_keys(array_keys(\App\Models\QuestionItem::TYPE_LABELS), 0);
        foreach ($verified->groupBy('type') as $type => $group) {
            $types[$type] = $group->count();
        }

        $topicCount = max(1, count((array) ($module->topics_json ?? [])));
        $perTopic = [];
        for ($k = 0; $k < $topicCount; $k++) {
            $perTopic[$k] = $verified->where('topic_index', $k)->count();
        }

        return [
            'verified' => $verified->count(),
            'unreviewed' => $rows->where('review_status', 'unreviewed')->count(),
            'hots' => $verified->where('is_hots', true)->count(),
            'types' => $types,
            'per_topic' => $perTopic,
            'cross_topic' => $verified->whereNull('topic_index')->count(),
            'weakest_topic' => $perTopic ? min($perTopic) : 0,
        ];
    }
}
