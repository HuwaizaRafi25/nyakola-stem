<?php

namespace App\Services\Quality;

use App\Services\BankImporter;
use App\Services\ExtraMaterial;
use App\Services\PackageImporter;
use App\Services\PackageInspector;
use App\Support\JsLiteral;
use App\Support\ModuleArt;
use App\Support\PackageContent;
use Database\Seeders\CurriculumSeeder;
use InvalidArgumentException;
use ReflectionClassConstant;
use RuntimeException;
use Throwable;

/**
 * Gerbang mutu isi modul resmi. Hanya membaca berkas repo; database tidak pernah dibuka.
 *
 * Tiga hasil yang dibedakan:
 *  - galat    : pasti melanggar aturan dan menahan modul, kecuali sudah tercatat sebagai utang lama;
 *  - isyarat  : ukuran mesin yang patut dilihat, tidak menahan;
 *  - tinjauan : daftar yang hanya bisa dinilai manusia (humanReview), tidak pernah dinyatakan lolos oleh mesin.
 *
 * Garis dasar (database/data/quality/baseline.json) menyimpan utang lama dan sidik soal modul terbit.
 */
class QualityGate
{
    public const BASELINE = 'database/data/quality/baseline.json';

    private string $root;

    /** @var array<string, list<array>> soal tiap modul yang sudah dibaca */
    private array $questions = [];

    public function __construct(
        private BankImporter $bank,
        private PackageInspector $inspector,
        private ExtraMaterial $extra,
        private QuestionRules $questionRules,
        private PackageRules $packageRules,
    ) {
        $this->root = base_path();
    }

    /** Memeriksa salinan repo di folder lain, misalnya isi commit lama. */
    public function useRoot(string $root): self
    {
        $this->root = rtrim(str_replace('\\', '/', $root), '/');

        return $this;
    }

    /** @return array<string, ?string> kode modul terbit => berkas paket, null untuk modul bab */
    public function modules(): array
    {
        $const = fn (string $n) => (new ReflectionClassConstant(CurriculumSeeder::class, $n))->getValue();
        $out = array_map(fn ($p) => $p['file'], $const('PACKAGES')) + array_fill_keys($const('FLAGSHIP_LEGACY'), null);
        ksort($out);

        return $out;
    }

    /**
     * @param  list<string>  $codes  kosong = semua modul terbit
     * @return array{modules: array<string, array>, findings: list<Finding>, new_errors: int}
     */
    public function run(array $codes = [], bool $strict = false): array
    {
        $registry = $this->modules();
        $codes = array_map('strtoupper', $codes) ?: array_keys($registry);
        if ($unknown = array_diff($codes, array_keys($registry))) {
            throw new InvalidArgumentException('Modul tidak terdaftar: '.implode(', ', $unknown).'. Daftarkan dulu di CurriculumSeeder::PACKAGES.');
        }

        $findings = [];
        foreach ($codes as $code) {
            array_push($findings, ...$this->module($code, $registry[$code]));
        }
        array_push($findings, ...$this->acrossModules($codes, $registry));

        $baseline = $this->baseline();
        array_push($findings, ...$this->regressions($codes, $baseline));
        foreach ($findings as $f) {
            $f->known = $f->level === Finding::ERROR && in_array($f->fingerprint(), $baseline['debt'][$f->module] ?? [], true);
        }

        $modules = [];
        foreach ($codes as $code) {
            $mine = array_filter($findings, fn ($f) => $f->module === $code);
            $errors = array_filter($mine, fn ($f) => $f->level === Finding::ERROR);
            $new = count(array_filter($errors, fn ($f) => ! $f->known));
            $modules[$code] = [
                'questions' => count($this->questions[$code]),
                'errors_new' => $new,
                'errors_known' => count($errors) - $new,
                'signals' => count($mine) - count($errors),
                'pass' => ($strict ? count($errors) : $new) === 0,
            ];
        }
        $failing = count(array_filter($findings, fn ($f) => $f->level === Finding::ERROR && ($strict || ! $f->known)));

        return ['modules' => $modules, 'findings' => $findings, 'new_errors' => $failing];
    }

    /** @return list<Finding> */
    private function module(string $code, ?string $file): array
    {
        $out = [];
        $bankFile = 'database/data/bank/'.$code.'.json';
        $bankJson = $this->read($bankFile);
        $push = function (string $rule, string $level, string $f, string $where, string $reason, string $excerpt = '', ?int $line = null) use (&$out, $code) {
            $out[] = new Finding($rule, $level, $code, $f, $where, $reason, $excerpt, $line);
        };

        $topics = [];
        $package = [];
        if ($file !== null) {
            $html = $this->read($file);
            if ($html === null) {
                $push('STR-01', Finding::ERROR, $file, 'berkas', 'Paket tidak ada.');
                $this->questions[$code] = [];

                return $out;
            }
            $report = $this->inspector->inspect($html);
            foreach ($report['errors'] as $e) {
                $push('STR-01', Finding::ERROR, $file, 'paket', $e);
            }
            $topics = PackageContent::parse($html)['topics'];
            $package = $report['questions'];
            foreach (['DIAGNOSTIC_Q' => 'Cek awal', 'LESSONS' => 'latihan', 'POST_Q' => 'Evaluasi', 'cases' => 'studio topik'] as $const => $at) {
                try {
                    $raw = JsLiteral::extractConst($html, $const);
                } catch (Throwable) {
                    continue; // `cases` hanya ada di templat Teknologi; yang lain sudah dilaporkan sebagai STR-01.
                }
                foreach ((array) $raw as $i => $node) {
                    $quiz = $const === 'LESSONS' ? (array) ($node['quiz'] ?? []) : [$node];
                    foreach ($quiz as $q) {
                        $this->packageRules->lostText($file, $at.' '.($q['id'] ?? $i + 1), $q, $push);
                    }
                    if ($const === 'LESSONS') {
                        $this->packageRules->lostText($file, 'materi topik '.($i + 1), array_diff_key((array) $node, ['quiz' => 1, 'svg' => 1]), $push);
                    }
                }
            }
            $this->packageRules->studio($file, $topics, $html, $push);
            $this->packageRules->missions($file, $this->root.'/'.$file, $topics, $this->importer(), $push);
        }

        $bank = json_decode((string) $bankJson, true) ?: [];
        $topicCount = $file !== null ? count($topics) : count((array) ($bank['topics'] ?? []));
        $check = $this->bank->validateJson((string) $bankJson, max(1, $topicCount));
        foreach ($check['errors'] as $e) {
            $push('STR-01', Finding::ERROR, $bankFile, 'bank', $e);
        }
        if (($bank['module'] ?? null) !== $code) {
            $push('STR-05', Finding::ERROR, $bankFile, 'module', 'Kode modul di dalam berkas berbeda dari nama berkasnya.', (string) ($bank['module'] ?? ''));
        }

        $questions = [];
        foreach ($package as $q) {
            $questions[] = $this->fromPackage($q, (string) $file, (string) $html);
        }
        foreach ($check['items'] as $n => $q) {
            if (! isset($check['bad'][$n])) {
                $questions[] = $this->fromBank($q, $n, $bankFile, (string) $bankJson);
            }
        }
        $this->questions[$code] = $questions;
        $this->questionRules->check($questions, max(1, $topicCount), function (string $rule, string $level, array $q, string $where, string $reason, string $excerpt) use ($push) {
            $push($rule, $level, $q['file'], $q['id'].' · '.$where, $reason, $excerpt, $q['line']);
        });

        $extraFile = $file !== null ? dirname($file).'/extra/'.basename($file, '.html').'.json' : 'resources/nyakola-native/extra/'.$code.'.json';
        $extra = $this->packageRules->extra($extraFile, $this->read($extraFile), max(1, $topicCount), $this->extra, $push);
        if ($topics) {
            $this->packageRules->consistency($topics, $extra, $questions, ['html' => $file, 'extra' => $extraFile, 'bank' => $bankFile], $push);
        }

        return $out;
    }

    /** @return list<Finding> soal kembar antarmodul, peta kurikulum, dan ilustrasi kartu */
    private function acrossModules(array $codes, array $registry): array
    {
        $out = [];
        $seen = [];
        foreach (array_keys($registry) as $code) {
            if (! isset($this->questions[$code])) {
                $this->module($code, $registry[$code]);
            }
            foreach ($this->questions[$code] as $q) {
                $key = QuestionRules::identity($q);
                if (isset($seen[$key]) && $seen[$key][0] !== $code) {
                    // Dilaporkan pada modul yang sedang diperiksa, bukan selalu pada yang terbaca belakangan.
                    $here = in_array($code, $codes, true) ? [$code, $q, $seen[$key]] : [$seen[$key][0], $seen[$key][1], [$code, $q]];
                    if (in_array($here[0], $codes, true)) {
                        $out[] = new Finding('DUP-03', Finding::ERROR, $here[0], $here[1]['file'], $here[1]['id'].' · soal', 'Soal dan opsinya sama dengan '.$here[2][0].' '.$here[2][1]['id'].'.', TextSignals::plain($q['stem']), $here[1]['line']);
                    }
                }
                $seen[$key] ??= [$code, $q];
            }
        }

        $map = array_map('str_getcsv', array_filter(explode("\n", trim((string) $this->read('database/data/peta-kurikulum.csv')))));
        $slots = array_count_values(array_column(array_slice($map, 1), 0));
        $art = array_count_values((new ReflectionClassConstant(ModuleArt::class, 'BY_CODE'))->getValue());
        $byCode = (new ReflectionClassConstant(ModuleArt::class, 'BY_CODE'))->getValue();
        foreach ($codes as $code) {
            if (($slots[$code] ?? 0) !== 1) {
                $out[] = new Finding('INT-01', Finding::ERROR, $code, 'database/data/peta-kurikulum.csv', 'kode', 'Kode harus muncul tepat satu kali di peta kurikulum; sekarang '.($slots[$code] ?? 0).' kali.');
            }
            if (! isset($byCode[$code]) || $art[$byCode[$code]] > 1) {
                $out[] = new Finding('INT-02', Finding::ERROR, $code, 'app/Support/ModuleArt.php', 'BY_CODE', 'Modul belum punya ilustrasi kartu sendiri.', (string) ($byCode[$code] ?? ''));
            }
        }

        return $out;
    }

    /** @return list<Finding> soal terbit yang hilang atau berubah isi dan kuncinya */
    private function regressions(array $codes, array $baseline): array
    {
        $out = [];
        foreach ($codes as $code) {
            $now = [];
            foreach ($this->questions[$code] as $q) {
                $now[$q['id']] = [self::seal($q), $q];
            }
            foreach ($baseline['questions'][$code] ?? [] as $id => $seal) {
                if (! isset($now[$id])) {
                    $out[] = new Finding('REG-01', Finding::ERROR, $code, 'database/data/bank/'.$code.'.json', $id.' · soal', 'Soal terbit ini hilang. Riwayat jawaban siswa menunjuk ke nomornya.', $id);
                } elseif ($now[$id][0] !== $seal) {
                    $out[] = new Finding('REG-02', Finding::ERROR, $code, $now[$id][1]['file'], $id.' · soal', 'Teks soal, opsi, atau kunci berubah dari versi terbit. Bila disengaja dan sudah ditinjau, perbarui garis dasar.', TextSignals::plain($now[$id][1]['stem']), $now[$id][1]['line']);
                }
            }
        }

        return $out;
    }

    /** Sidik bagian soal yang menentukan nilai siswa. Alasan dan pembahasan sengaja tidak termasuk supaya boleh diperbaiki. */
    private static function seal(array $q): string
    {
        return substr(sha1((string) json_encode([$q['type'], $q['topic'], $q['stem'], array_map(fn ($o) => [$o['text'], $o['right']], $q['options']), $q['options'] ? null : $q['answer']])), 0, 10);
    }

    /** @return array{debt: array<string, list<string>>, questions: array<string, array<string,string>>} */
    public function baseline(): array
    {
        $json = $this->read(self::BASELINE);
        if ($json === null) {
            return ['debt' => [], 'questions' => []];
        }
        $data = json_decode($json, true);
        if (! is_array($data['debt'] ?? null) || ! is_array($data['questions'] ?? null)) {
            throw new RuntimeException('Garis dasar mutu rusak: '.self::BASELINE);
        }

        return $data;
    }

    /** Menulis ulang garis dasar untuk modul terpilih dari keadaan sekarang. Dipakai hanya setelah perubahan disetujui. */
    public function writeBaseline(array $codes): array
    {
        $codes = array_map('strtoupper', $codes);
        if ($codes === [] && $this->baseline()['questions'] !== []) {
            throw new InvalidArgumentException('Sebut kode modul yang perubahannya sudah disetujui, supaya cacat modul lain tidak ikut tercatat sebagai utang.');
        }
        $result = $this->run($codes);
        $base = $this->baseline();
        foreach (array_keys($result['modules']) as $code) {
            // Temuan REG hilang sendiri begitu sidik soal diperbarui, jadi tidak disimpan sebagai utang.
            $debt = array_map(fn ($f) => $f->fingerprint(), array_filter($result['findings'], fn ($f) => $f->module === $code && $f->level === Finding::ERROR && ! str_starts_with($f->rule, 'REG')));
            $debt = array_values(array_unique($debt));
            sort($debt);
            $base['debt'][$code] = $debt;
            $base['questions'][$code] = array_map(fn ($q) => self::seal($q), array_column($this->questions[$code], null, 'id'));
        }
        $base['debt'] = array_filter($base['debt']);
        ksort($base['debt']);
        ksort($base['questions']);
        $path = $this->root.'/'.self::BASELINE;
        is_dir(dirname($path)) || mkdir(dirname($path), 0775, true);
        file_put_contents($path, json_encode($base, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        return $base;
    }

    /**
     * Daftar yang harus dinilai manusia. Mesin hanya memilih apa yang dibaca, tidak menilai hasilnya.
     *
     * @return list<array{hal:string, letak:string, tanya:string}>
     */
    public function humanReview(string $code): array
    {
        $out = [];
        foreach ($this->questions[$code] ?? [] as $q) {
            if ($q['type'] === 'essay') {
                $out[] = ['hal' => 'Uraian', 'letak' => $q['id'], 'tanya' => 'Apakah jawaban model benar dan tiap kriteria rubrik bisa dinilai sama oleh dua guru?'];
            } elseif (in_array($q['level'], ['C4', 'C5', 'C6'], true) && count(TextSignals::words($q['stem'])) <= 12) {
                $out[] = ['hal' => 'Level '.$q['level'], 'letak' => $q['id'], 'tanya' => 'Soalnya ringkas. Apakah benar menuntut analisis, bukan ingatan atau hitungan biasa?'];
            }
        }
        // Contoh tetap (bukan acak) supaya dua peninjau membaca soal yang sama.
        $rest = array_values(array_filter($this->questions[$code] ?? [], fn ($q) => $q['type'] !== 'essay'));
        usort($rest, fn ($a, $b) => strcmp(sha1($code.$a['id']), sha1($code.$b['id'])));
        foreach (array_slice($rest, 0, 10) as $q) {
            $out[] = ['hal' => 'Contoh soal', 'letak' => $q['id'], 'tanya' => 'Apakah kuncinya benar, soalnya tidak bermakna ganda, dan pengecohnya kekeliruan nyata?'];
        }
        foreach (['Kebenaran ilmiah materi dan batas berlakunya', 'Kewajaran adegan dan angka langsung di Studio', 'Dasar akademik nilai lulus misi', 'Ketepatan bahasa untuk usia siswa'] as $hal) {
            $out[] = ['hal' => 'Seluruh modul', 'letak' => $code, 'tanya' => $hal.'.'];
        }

        return $out;
    }

    private function fromBank(array $q, int $n, string $file, string $json): array
    {
        $right = array_map('strval', (array) ($q['y'] === 'short' || $q['y'] === 'essay' ? [] : $q['a']));
        $options = [];
        foreach (array_values((array) ($q['o'] ?? [])) as $i => $o) {
            $key = chr(65 + $i);
            $options[] = ['key' => $key, 'text' => (string) $o[0], 'why' => (string) ($o[1] ?? ''), 'right' => in_array($key, $right, true)];
        }

        return [
            'id' => sprintf('BANK-%03d', $n + 1), 'file' => $file, 'line' => $this->line($json, (string) $q['q']),
            'type' => $q['y'], 'level' => $q['l'], 'topic' => $q['t'] ?? null, 'stem' => (string) $q['q'], 'options' => $options,
            'answer' => $q['a'], 'explanation' => (string) $q['e'], 'keys' => array_keys($q),
            'model' => (string) ($q['y'] === 'essay' ? $q['a']['model_answer'] : ''), 'rubric' => $q['y'] === 'essay' ? (array) $q['a']['rubric'] : [],
        ];
    }

    private function fromPackage(array $q, string $file, string $html): array
    {
        return [
            'id' => $q['external_id'], 'file' => $file, 'line' => $this->line($html, $q['stem']),
            'type' => 'mcq', 'level' => $q['level'], 'topic' => $q['topic_index'], 'stem' => $q['stem'],
            'options' => array_map(fn ($o) => $o + ['right' => $o['key'] === $q['answer']], $q['options']),
            'answer' => $q['answer'], 'explanation' => $q['explanation'], 'keys' => [], 'model' => '', 'rubric' => [],
        ];
    }

    private function line(string $source, string $text): ?int
    {
        $escaped = substr((string) json_encode($text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
        foreach ([$text, $escaped] as $needle) {
            $pos = $needle === '' ? false : strpos($source, $needle);
            if ($pos !== false) {
                return substr_count($source, "\n", 0, $pos) + 1;
            }
        }

        return null;
    }

    private function read(string $file): ?string
    {
        $path = $this->root.'/'.$file;

        return is_file($path) ? (string) file_get_contents($path) : null;
    }

    /** Penilai misi server membaca paket lewat PackageImporter; di sini hanya jalurnya yang diperlukan. */
    private function importer(): PackageImporter
    {
        return new class($this->root) extends PackageImporter
        {
            public function __construct(private string $root) {}

            public function absolutePath(string $packagePath): string
            {
                return $this->root.'/'.$packagePath;
            }
        };
    }
}
