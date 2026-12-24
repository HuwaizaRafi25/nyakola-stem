<?php

namespace App\Support;

use Throwable;

/**
 * Membaca isi paket modul menjadi satu bentuk untuk semua templat, tanpa menjalankan kode paket.
 *
 * Sumbernya hanya literal data: TITLES, LESSONS, ARU_SCRIPTS, dan untuk templat Teknologi
 * konstanta `cases` beserta judul misi di templatnya. Hasilnya disimpan per bab (`chapters.content_json`)
 * dan dirender oleh halaman bab dan Studio NYAKOLA.
 */
final class PackageContent
{
    /** Tag sebaris yang boleh tetap ada di teks paket. Atributnya selalu dibuang. */
    private const INLINE_TAGS = ['b', 'strong', 'i', 'em', 'sub', 'sup', 'br', 'code', 'small', 'u'];

    /**
     * @return array{titles: list<string>, topics: list<array<string, mixed>>}
     *
     * @throws \RuntimeException bila TITLES atau LESSONS tidak bisa dibaca
     */
    public static function parse(string $html): array
    {
        $titles = array_values(array_map(fn ($t) => self::plain($t), (array) JsLiteral::extractConst($html, 'TITLES')));
        $lessons = array_values((array) JsLiteral::extractConst($html, 'LESSONS'));
        $cases = self::optionalConst($html, 'cases');
        $aru = self::optionalConst($html, 'ARU_SCRIPTS');
        $missionTitles = self::missionTitles($html);

        $topics = [];
        foreach ($lessons as $k => $lesson) {
            $lesson = is_array($lesson) ? $lesson : [];
            $case = is_array($cases) && is_array($cases[$k] ?? null) ? $cases[$k] : null;
            $studio = $case ? self::studioFromCase($case, $missionTitles[$k] ?? '', (string) ($lesson['hook'] ?? '')) : self::studioFromLesson($lesson);
            $studio['aru'] = self::aruLines(is_array($aru) ? ($aru[$k] ?? []) : []);
            $topics[] = self::topic($lesson, $case) + ['studio' => $studio];
        }

        return ['titles' => $titles, 'topics' => $topics];
    }

    /** SVG ilustrasi paket tanpa skrip, penangan peristiwa, atau tautan javascript. */
    public static function svg(string $svg): string
    {
        $svg = trim($svg);
        if (! preg_match('/^<svg\b/i', $svg)) {
            // Sebagian paket membungkus gambarnya dengan <div>; ambil SVG di dalamnya saja.
            preg_match_all('#<svg\b.*?</svg>#is', $svg, $found);
            $svg = implode('', $found[0]);
            if ($svg === '') {
                return '';
            }
        }

        $svg = (string) preg_replace('#<(script|foreignObject|iframe|object|embed|style)\b.*?</\1\s*>#is', '', $svg);
        $svg = (string) preg_replace('#<(script|foreignObject|iframe|object|embed|style)\b[^>]*>#is', '', $svg);
        $svg = (string) preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);

        return (string) preg_replace('/\b((?:xlink:)?href)\s*=\s*(["\'])\s*javascript:[^"\']*\2/i', '$1="#"', $svg);
    }

    /** Teks paket dengan tag sebaris yang aman saja (tanpa atribut). */
    public static function text(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return '';
        }
        $allowed = implode('', array_map(fn ($t) => '<'.$t.'>', self::INLINE_TAGS));
        $text = strip_tags(trim((string) $value), $allowed);

        return trim((string) preg_replace('/<('.implode('|', self::INLINE_TAGS).')\b[^>]*>/i', '<$1>', $text));
    }

    /** Teks polos untuk judul dan label. */
    public static function plain(mixed $value): string
    {
        return trim(html_entity_decode(strip_tags(self::text($value)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** Diagram alur templat Teknologi (`<div class="ctflow"><b>Langkah</b>…`) menjadi urutan langkah. */
    private static function flow(string $html): array
    {
        if (! preg_match('/class\s*=\s*["\']ctflow["\']/i', $html) || ! preg_match_all('#<b>(.*?)</b>#is', $html, $m)) {
            return [];
        }

        return array_values(array_filter(array_map(fn ($x) => self::plain($x), $m[1])));
    }

    private static function topic(array $l, ?array $case): array
    {
        $glossary = [];
        foreach ((array) ($l['glossary'] ?? []) as $g) {
            if (is_array($g) && count($g) >= 2) {
                $glossary[] = [self::text($g[0]), self::text($g[1])];
            }
        }

        return [
            'tag' => self::plain($l['tag'] ?? ''),
            'hook_title' => self::text($l['hookTitle'] ?? ''),
            'hook' => self::text($l['hook'] ?? ''),
            'big_idea' => self::text($l['bigIdea'] ?? ''),
            'formula' => self::text($l['formula'] ?? ''),
            'formula_desc' => self::text($l['formulaDesc'] ?? ''),
            'glossary' => $glossary,
            'svg' => self::svg((string) ($l['svg'] ?? '')),
            'flow' => self::flow((string) ($l['svg'] ?? '')),
            'worked_title' => self::text($l['workedTitle'] ?? ''),
            'worked' => self::texts($l['worked'] ?? []),
            'misconception' => self::text($l['misconception'] ?? ''),
            'limit' => self::text($l['limit'] ?? ''),
            'story_title' => self::text($l['storyTitle'] ?? ($case['title'] ?? '')),
            'story' => self::text($l['story'] ?? ($case['story'] ?? '')),
            'takeaway' => self::text($l['takeaway'] ?? ''),
        ];
    }

    /** Templat Engineering, Matematika, dan Sains: langkah studio ada di LESSONS. */
    private static function studioFromLesson(array $l): array
    {
        $m = is_array($l['mission'] ?? null) ? $l['mission'] : [];
        $test = fn (string $key, string $fallback) => [
            'title' => self::text($l[$key]['title'] ?? $fallback),
            'desc' => self::text($l[$key]['desc'] ?? ''),
            'result' => self::text($l[$key]['result'] ?? ''),
        ];

        return [
            'observe' => self::text($l['observe'] ?? ''),
            'pred' => ['q' => self::text($l['predQ'] ?? ''), 'opts' => self::texts($l['predOpts'] ?? []), 'ans' => isset($l['predAns']) ? (int) $l['predAns'] : null],
            'tests' => ['A' => $test('testA', 'Uji A'), 'B' => $test('testB', 'Uji B')],
            'cmp' => self::choice($l['cmpQ'] ?? '', $l['cmpOpts'] ?? [], $l['cmpAns'] ?? 0, $l['cmpExp'] ?? '', $l['cmpWhy'] ?? []),
            'mission' => [
                'title' => self::text($m['title'] ?? ''),
                'task' => self::text($m['task'] ?? ''),
                'hint' => self::text($m['hint'] ?? ''),
                'success' => self::text($m['success'] ?? ''),
                'control' => self::rangeControl($m),
            ],
            'ref' => self::choice($m['refQ'] ?? '', $m['refOpts'] ?? [], $m['refAns'] ?? 0, $m['refExp'] ?? '', []),
        ];
    }

    /**
     * Templat Teknologi: langkah studio ada di `cases[k]`. Larik `cmp`/`ref` berbentuk
     * [tanya, opsi1, opsi2, opsi3, kunci, pembahasan, alasan opsi keliru pertama, alasan opsi keliru kedua].
     */
    private static function studioFromCase(array $c, string $missionTitle, string $hook = ''): array
    {
        // Cerita kasus Teknologi sering dibuka dengan kalimat pembuka topik. Yang diamati di studio adalah sisanya.
        $story = self::plain($c['story'] ?? '');
        $opening = self::plain($hook);
        $observe = $opening !== '' && str_starts_with($story, $opening) && trim(mb_substr($story, mb_strlen($opening))) !== ''
            ? trim(mb_substr($story, mb_strlen($opening)))
            : self::text($c['story'] ?? '');
        $pred = self::texts($c['pred'] ?? []);
        $plan = self::texts($c['plan'] ?? []);
        $caseChoice = function ($x): array {
            $x = is_array($x) ? array_values($x) : [];
            $ans = (int) ($x[4] ?? 0);
            $why = [];
            foreach ([0, 1, 2] as $i) {
                $why[] = $i === $ans ? '' : self::text($x[6 + $i - ($i > $ans ? 1 : 0)] ?? '');
            }

            return self::choice($x[0] ?? '', array_slice($x, 1, 3), $ans, $x[5] ?? '', $why);
        };

        return [
            'observe' => $observe,
            'pred' => ['q' => $pred[0] ?? '', 'opts' => array_slice($pred, 1), 'ans' => null],
            'tests' => [
                'A' => ['title' => 'Uji A', 'desc' => $plan[0] ?? '', 'result' => ''],
                'B' => ['title' => 'Uji B', 'desc' => $plan[1] ?? '', 'result' => ''],
            ],
            'cmp' => $caseChoice($c['cmp'] ?? []),
            'mission' => ['title' => self::text($missionTitle), 'task' => self::text($c['goal'] ?? ''), 'hint' => '', 'success' => '', 'control' => ['type' => 'custom']],
            'ref' => $caseChoice($c['ref'] ?? []),
        ];
    }

    /** Pengatur satu angka bila misi punya rentang; selain itu pengatur milik adegan paket. */
    private static function rangeControl(array $m): array
    {
        foreach (['min', 'max', 'step'] as $key) {
            if (! is_int($m[$key] ?? null) && ! is_float($m[$key] ?? null)) {
                return ['type' => 'custom'];
            }
        }
        if ($m['step'] <= 0 || $m['max'] <= $m['min']) {
            return ['type' => 'custom'];
        }
        $start = is_int($m['start'] ?? null) || is_float($m['start'] ?? null) ? $m['start'] : $m['min'];

        return [
            'type' => 'range',
            'label' => self::plain($m['label'] ?? ''),
            'unit' => self::plain($m['unit'] ?? ''),
            'min' => $m['min'],
            'max' => $m['max'],
            'step' => $m['step'],
            'start' => max($m['min'], min($m['max'], $start)),
        ];
    }

    private static function choice(mixed $q, mixed $opts, mixed $ans, mixed $exp, mixed $why): array
    {
        $opts = self::texts($opts);
        $why = array_slice(self::texts($why), 0, count($opts));

        return [
            'q' => self::text($q),
            'opts' => $opts,
            'ans' => max(0, min(max(0, count($opts) - 1), (int) $ans)),
            'exp' => self::text($exp),
            'why' => array_pad($why, count($opts), ''),
        ];
    }

    /** @return list<string> */
    private static function texts(mixed $list): array
    {
        return is_array($list) ? array_values(array_map(fn ($x) => self::text($x), $list)) : [];
    }

    /** @return list<string> naskah Aru per langkah; templat memakai string atau objek {txt, tts}. */
    private static function aruLines(mixed $steps): array
    {
        $lines = [];
        foreach (is_array($steps) ? $steps : [] as $step) {
            $line = is_array($step) ? self::plain($step['txt'] ?? $step['tts'] ?? '') : self::plain($step);
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /** Judul misi templat Teknologi ditulis sebagai larik literal di dalam templat tampilan. */
    private static function missionTitles(string $html): array
    {
        if (! preg_match('/Misi mandiri · Percobaan \$\{t\.missionTries\}<\/span><h2>\$\{(\[[^\]]*\])\[k\]\}/u', $html, $m)) {
            return [];
        }
        try {
            $titles = JsLiteral::parse($m[1]);
        } catch (Throwable) {
            return [];
        }

        return is_array($titles) ? array_values(array_map(fn ($t) => self::plain($t), $titles)) : [];
    }

    private static function optionalConst(string $html, string $name): mixed
    {
        try {
            return JsLiteral::extractConst($html, $name);
        } catch (Throwable) {
            return null;
        }
    }
}
