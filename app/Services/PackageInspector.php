<?php

namespace App\Services;

use App\Support\JsLiteral;
use Throwable;

/**
 * Memeriksa paket modul HTML mandiri hasil produksi Master Prompt NYAKOLA:
 * apakah kontraknya lengkap, apa judul topiknya, dan soal apa saja yang ada di dalamnya.
 * Tidak pernah menjalankan skrip paket.
 */
class PackageInspector
{
    /** @var bool apakah digit pada tag konsep benar-benar menunjuk nomor topik */
    private bool $topicDigits = false;

    /** Setiap modul topik NYAKOLA berisi tepat tiga topik. */
    public const TOPIC_COUNT = 3;

    /** Fungsi/variabel global yang dipakai jembatan progres. */
    public const REQUIRED_SYMBOLS = [
        'STORE_KEY' => '/\bconst\s+STORE_KEY\s*=/',
        'TITLES' => '/\bconst\s+TITLES\s*=/',
        'DIAGNOSTIC_Q' => '/\bconst\s+DIAGNOSTIC_Q\s*=/',
        'LESSONS' => '/\bconst\s+LESSONS\s*=/',
        'POST_Q' => '/\bconst\s+POST_Q\s*=/',
        'state s' => '/\blet\s+s\s*=\s*defaultState\(\)/',
        'evalPhase()' => '/\bfunction\s+evalPhase\s*\(/',
        'masterySummary()' => '/\bfunction\s+masterySummary\s*\(/',
        'topicComplete()' => '/\bfunction\s+topicComplete\s*\(/',
    ];

    public function inspect(string $html): array
    {
        $errors = [];
        $warnings = [];
        $checks = [];

        foreach (self::REQUIRED_SYMBOLS as $label => $pattern) {
            $checks[$label] = (bool) preg_match($pattern, $html);
            if (! $checks[$label]) {
                $errors[] = "Paket tidak memiliki {$label}. Pastikan modul disusun dari kerangka Hukum Newton v9.3.";
            }
        }

        // Studio NYAKOLA membuka adegan paket lewat jembatan resources/js/package-scene.js.
        if (! preg_match('/\bfunction\s+openTopic\s*\(/', $html)) {
            $errors[] = 'Paket tidak memiliki fungsi openTopic(k, mode). Studio NYAKOLA memakainya untuk membuka adegan tiap topik.';
        }
        if (! preg_match('/\bfunction\s+(runStudentTrial|runTrial|run)\s*\(/', $html)) {
            $errors[] = 'Paket tidak memiliki fungsi uji runStudentTrial (atau runTrial/run). Tanpa fungsi itu tombol Jalankan uji di studio tidak bekerja.';
        }

        $storeKey = null;
        if (preg_match('/\bconst\s+STORE_KEY\s*=\s*([\'"])([^\'"]{3,120})\1/', $html, $m)) {
            $storeKey = $m[2];
        }

        $titles = $this->safeConst($html, 'TITLES', $errors);
        $short = $this->safeConst($html, 'SHORT', $warnings) ?? [];
        $diag = $this->safeConst($html, 'DIAGNOSTIC_Q', $errors) ?? [];
        $post = $this->safeConst($html, 'POST_Q', $errors) ?? [];
        $lessonQuizzes = $this->lessonQuizzes($html, $errors);

        $topics = [];
        foreach ((array) $titles as $i => $title) {
            $topics[] = ['title' => (string) $title, 'summary' => (string) ($short[$i] ?? '')];
        }

        $this->topicDigits = $this->conceptTopicDigits(array_merge((array) $diag, (array) $post));

        $questions = [];
        foreach ($diag as $q) {
            $questions[] = $this->normalise($q, 'diagnostik', null);
        }
        foreach ($lessonQuizzes as $k => $quiz) {
            foreach ($quiz as $q) {
                $questions[] = $this->normalise($q, 'latihan', $k);
            }
        }
        foreach ($post as $q) {
            $questions[] = $this->normalise($q, 'evaluasi', null);
        }
        $questions = array_values(array_filter($questions));

        $ids = array_column($questions, 'external_id');
        if (count($ids) !== count(array_unique($ids))) {
            $errors[] = 'Ada ID soal yang dipakai lebih dari sekali.';
        }

        // TITLES atau LESSONS yang tidak terbaca sudah dilaporkan di atas; di sini hanya jumlah yang memang terbaca.
        if (is_array($titles) && count($topics) !== self::TOPIC_COUNT) {
            $errors[] = 'Setiap modul NYAKOLA berisi tepat 3 topik (Topik I, II, dan III). Paket ini berisi '.count($topics).' topik. Minta chat AI menyusun ulang menjadi 3 topik, lalu unggah lagi.';
        } elseif (is_array($titles) && $checks['LESSONS'] && count($lessonQuizzes) !== self::TOPIC_COUNT) {
            $errors[] = 'Paket ini punya 3 judul topik, tetapi materi dan soal latihannya terbaca untuk '.count($lessonQuizzes).' topik. Lengkapi isi Topik I, II, dan III, lalu unggah lagi.';
        }
        if (count($diag) < 5) {
            $warnings[] = 'Cek awal berisi '.count($diag).' soal (standar: 5).';
        }
        if (count($post) < 10) {
            $warnings[] = 'Evaluasi berisi '.count($post).' soal (standar: 10).';
        }
        foreach ($lessonQuizzes as $k => $quiz) {
            if (count($quiz) < 5) {
                $warnings[] = 'Latihan Topik '.($k + 1).' berisi '.count($quiz).' soal (standar: 5).';
            }
        }
        if (! $this->topicDigits) {
            $warnings[] = 'Tag konsep soal Cek awal dan Evaluasi belum menunjuk nomor topik (pakai pola T1-..., T2-..., T3-...), sehingga soal itu dicatat sebagai lintas topik.';
        }
        if (str_contains($html, 'hdrAruBtn')) {
            $warnings[] = 'Tombol pengembang "Pasang aru.png" masih ada di paket. NYAKOLA menyembunyikannya otomatis.';
        }

        if (! array_filter(array_column($questions, 'level'))) {
            $warnings[] = 'Soal belum diberi level kognitif (tambahkan level:\'C2\' s.d. \'C6\' pada tiap soal), sehingga soal penalaran (HOTS) di paket belum terhitung.';
        }

        $missingExplanation = count(array_filter($questions, fn ($q) => trim($q['explanation']) === ''));
        if ($missingExplanation > 0) {
            $warnings[] = "{$missingExplanation} soal belum memiliki pembahasan.";
        }

        return [
            'ok' => empty($errors),
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'checks' => $checks,
            'store_key' => $storeKey,
            'topics' => $topics,
            'questions' => $questions,
            'counts' => [
                'diagnostik' => count($diag),
                'latihan' => array_sum(array_map('count', $lessonQuizzes)),
                'evaluasi' => count($post),
            ],
            'title' => $this->documentTitle($html),
        ];
    }

    private function safeConst(string $html, string $name, array &$bucket): mixed
    {
        try {
            return JsLiteral::extractConst($html, $name);
        } catch (Throwable $e) {
            $bucket[] = "Data {$name} tidak dapat dibaca: ".$e->getMessage();

            return null;
        }
    }

    /**
     * LESSONS berisi SVG dan teks panjang; cukup baca setiap larik `quiz:[...]` secara berurutan.
     *
     * @return array<int, array<int, array>>
     */
    private function lessonQuizzes(string $html, array &$errors): array
    {
        $start = strpos($html, 'const LESSONS');
        $end = strpos($html, 'const POST_Q');
        if ($start === false || $end === false || $end < $start) {
            return [];
        }

        $section = substr($html, $start, $end - $start);
        $out = [];
        $offset = 0;
        while (preg_match('/\bquiz\s*:\s*\[/', $section, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $bracket = $m[0][1] + strlen($m[0][0]) - 1;
            try {
                $out[] = JsLiteral::parse(substr($section, $bracket));
            } catch (Throwable $e) {
                $errors[] = 'Soal latihan topik '.(count($out) + 1).' tidak dapat dibaca: '.$e->getMessage();
                $out[] = [];
            }
            $offset = $bracket + 1;
        }

        return $out;
    }

    private function normalise(mixed $q, string $phase, ?int $topicIndex): ?array
    {
        if (! is_array($q) || ! isset($q['q'], $q['opts'], $q['ans']) || ! is_array($q['opts'])) {
            return null;
        }

        $keys = ['A', 'B', 'C', 'D', 'E', 'F'];
        $why = is_array($q['why'] ?? null) ? $q['why'] : [];
        $options = [];
        foreach (array_values($q['opts']) as $i => $text) {
            $options[] = [
                'key' => $keys[$i] ?? (string) $i,
                'text' => trim(strip_tags((string) $text)),
                'why' => trim(strip_tags((string) ($why[$i] ?? ''))),
            ];
        }

        $answerIndex = (int) $q['ans'];
        if (! isset($options[$answerIndex])) {
            return null;
        }

        return [
            'external_id' => (string) ($q['id'] ?? ''),
            'phase' => $phase,
            'topic_index' => $topicIndex ?? $this->guessTopic((string) ($q['concept'] ?? '')),
            'stem' => trim(strip_tags((string) $q['q'])),
            'options' => $options,
            'answer' => $options[$answerIndex]['key'],
            'explanation' => trim(strip_tags((string) ($q['exp'] ?? ''))),
            'concept' => isset($q['concept']) ? (string) $q['concept'] : null,
            // Opsional: level kognitif per soal (C1–C6). C4 ke atas dihitung sebagai HOTS.
            'level' => preg_match('/^C[1-6]$/', strtoupper((string) ($q['level'] ?? ''))) ? strtoupper((string) $q['level']) : null,
        ];
    }

    /**
     * Digit pada tag konsep (mis. "H2-massa") hanya dianggap nomor topik bila dalam satu modul
     * muncul lebih dari satu digit 1–3. Paket yang memakai "B1-..." di semua soal memakai digit
     * itu sebagai nomor modul, bukan topik.
     */
    private function conceptTopicDigits(array $items): bool
    {
        $digits = [];
        foreach ($items as $q) {
            if (is_array($q) && preg_match('/^[A-Z]{1,2}(\d)\b/', (string) ($q['concept'] ?? ''), $m)) {
                $digits[(int) $m[1]] = true;
            }
        }

        return count($digits) > 1 && max(array_keys($digits)) <= 3;
    }

    private function guessTopic(string $concept): ?int
    {
        if ($this->topicDigits && preg_match('/^[A-Z]{1,2}(\d)\b/', $concept, $m)) {
            $n = (int) $m[1];

            return $n >= 1 && $n <= 3 ? $n - 1 : null;
        }

        return null;
    }

    private function documentTitle(string $html): ?string
    {
        return preg_match('/<title>([^<]{1,200})<\/title>/i', $html, $m) ? html_entity_decode(trim($m[1])) : null;
    }
}
