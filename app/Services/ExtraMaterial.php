<?php

namespace App\Services;

use App\Models\Module;

/**
 * Materi pendalaman ("Baca lebih dalam", contoh soal berlangkah, kaitan sehari-hari) untuk modul paket.
 * Berkasnya selalu berada di extra/<nama berkas paket>.json di samping paket. Pemutar paket, Studio Modul,
 * dan daftar periksa membaca dari sini supaya aturannya hanya satu.
 *
 * Bentuk: {"topics": [{"sections": [{"h": "...", "p": ["..."]}], "examples": [{"q": "...", "steps": ["..."], "ans": "..."}], "life": "..."}]}
 */
class ExtraMaterial
{
    /** Standar per topik (lihat skill nyakola-modul). */
    public const MIN_SECTIONS = 4;

    public const MIN_EXAMPLES = 2;

    public const MAX_BYTES = 524288;

    /** Tag yang boleh ada di teks. Atributnya selalu dibuang. */
    private const ALLOWED_TAGS = ['b', 'strong', 'i', 'em', 'sub', 'sup', 'br', 'code'];

    public function __construct(private PackageImporter $importer) {}

    public static function pathFor(string $absolutePackagePath): string
    {
        return dirname($absolutePackagePath).'/extra/'.basename($absolutePackagePath, '.html').'.json';
    }

    public function path(Module $module): ?string
    {
        return $module->package_path ? self::pathFor($this->importer->absolutePath($module->package_path)) : null;
    }

    /** Mentor hanya boleh menulis materi pendalaman untuk paket yang diunggah lewat Studio Modul. Modul resmi dikelola di repo. */
    public function writable(Module $module): bool
    {
        return str_starts_with((string) $module->package_path, 'storage:');
    }

    /** @return array{exists:bool, complete:bool, topics:list<array{sections:int, examples:int, life:bool}>} */
    public function status(Module $module): array
    {
        $path = $this->path($module);
        $data = $path && is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $expected = count((array) ($module->topics_json ?? []));
        $topics = [];
        foreach ((array) ($data['topics'] ?? []) as $t) {
            $topics[] = [
                'sections' => count((array) ($t['sections'] ?? [])),
                'examples' => count((array) ($t['examples'] ?? [])),
                'life' => trim((string) ($t['life'] ?? '')) !== '',
            ];
        }
        $complete = is_array($data) && $expected > 0 && count($topics) === $expected
            && collect($topics)->every(fn ($t) => $t['sections'] >= self::MIN_SECTIONS && $t['examples'] >= self::MIN_EXAMPLES && $t['life']);

        return ['exists' => is_array($data), 'complete' => $complete, 'topics' => $topics];
    }

    /**
     * Memeriksa dan membersihkan isi berkas. Galat membuat berkas ditolak; catatan hanya mengingatkan standar.
     *
     * @return array{ok:bool, errors:list<string>, warnings:list<string>, data:?array}
     */
    public function validate(string $json, int $topicCount): array
    {
        $data = json_decode($json, true);
        if (! is_array($data) || ! is_array($data['topics'] ?? null) || ! array_is_list($data['topics'])) {
            return ['ok' => false, 'errors' => ['Berkas bukan JSON materi pendalaman. Isinya harus {"topics": [ ... ]}.'], 'warnings' => [], 'data' => null];
        }

        $errors = [];
        $warnings = [];
        if (count($data['topics']) !== $topicCount) {
            $errors[] = 'Paket punya '.$topicCount.' topik, tetapi berkas ini berisi '.count($data['topics']).' topik. Urutannya harus sama dengan topik di paket.';
        }

        $clean = [];
        foreach ($data['topics'] as $k => $topic) {
            $label = 'Topik '.($k + 1);
            if (! is_array($topic)) {
                $errors[] = $label.': harus berupa objek.';

                continue;
            }
            $out = ['sections' => [], 'examples' => [], 'life' => ''];

            foreach ((array) ($topic['sections'] ?? []) as $i => $sec) {
                $h = $this->text($sec['h'] ?? null);
                $paragraphs = array_values(array_filter(array_map(fn ($p) => $this->text($p), is_array($sec['p'] ?? null) ? $sec['p'] : [])));
                if ($h === '' || $paragraphs === []) {
                    $errors[] = $label.', bagian '.($i + 1).': butuh judul "h" dan minimal satu paragraf di "p".';

                    continue;
                }
                $out['sections'][] = ['h' => $h, 'p' => $paragraphs];
            }

            foreach ((array) ($topic['examples'] ?? []) as $i => $ex) {
                $q = $this->text($ex['q'] ?? null);
                $steps = array_values(array_filter(array_map(fn ($s) => $this->text($s), is_array($ex['steps'] ?? null) ? $ex['steps'] : [])));
                $ans = $this->text($ex['ans'] ?? null);
                if ($q === '' || $steps === [] || $ans === '') {
                    $errors[] = $label.', contoh '.($i + 1).': butuh soal "q", langkah "steps", dan jawaban "ans".';

                    continue;
                }
                $out['examples'][] = ['q' => $q, 'steps' => $steps, 'ans' => $ans];
            }

            $out['life'] = $this->text($topic['life'] ?? null);

            if (count($out['sections']) < self::MIN_SECTIONS) {
                $warnings[] = $label.': '.count($out['sections']).' bagian bacaan. Standarnya minimal '.self::MIN_SECTIONS.' bagian yang menjawab "mengapa".';
            }
            if (count($out['examples']) < self::MIN_EXAMPLES) {
                $warnings[] = $label.': '.count($out['examples']).' contoh soal. Standarnya minimal '.self::MIN_EXAMPLES.' contoh berlangkah.';
            }
            if ($out['life'] === '') {
                $warnings[] = $label.': belum ada kaitan sehari-hari ("life").';
            }
            $clean[] = $out;
        }

        return ['ok' => $errors === [], 'errors' => array_slice($errors, 0, 20), 'warnings' => $warnings, 'data' => $errors === [] ? ['topics' => $clean] : null];
    }

    public function store(Module $module, array $data): void
    {
        $path = $this->path($module);
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    /** Teks boleh memuat sedikit penekanan (tebal, miring, subskrip). Tag lain dan semua atribut dibuang. */
    private function text(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return '';
        }
        $allowed = implode('', array_map(fn ($t) => '<'.$t.'>', self::ALLOWED_TAGS));
        $text = strip_tags((string) $value, $allowed);
        $text = preg_replace('/<(\/?)('.implode('|', self::ALLOWED_TAGS).')\b[^>]*>/i', '<$1$2>', $text);

        return trim(mb_substr((string) $text, 0, 4000));
    }
}
