<?php

namespace App\Services\Quality;

/**
 * Isyarat teks yang dipakai gerbang mutu. Semua fungsi murni: teks masuk, ukuran keluar.
 * Panjang teks tidak pernah menjadi satu-satunya alasan sebuah temuan.
 */
class TextSignals
{
    /** Kata yang hanya menyatakan "salah" atau menyuruh memeriksa, tanpa isi konsep. */
    private const GENERIC = [
        'salah', 'keliru', 'kurang', 'tepat', 'benar', 'bukan', 'tidak', 'belum', 'jawaban', 'jawabannya', 'pilihan', 'opsi',
        'periksa', 'cek', 'baca', 'lihat', 'hitung', 'cocokkan', 'perhatikan', 'pelajari', 'coba', 'kembali', 'lagi', 'ulang', 'ulangi',
        'definisi', 'konsep', 'konsepnya', 'soal', 'soalnya', 'materi', 'sesuai', 'dengan', 'yang', 'ini', 'itu', 'adalah', 'merupakan',
        'dan', 'atau', 'pada', 'di', 'ke', 'dari', 'untuk', 'karena', 'sudah', 'saja', 'hasil', 'hasilnya', 'nilai', 'nilainya', 'hitungan',
        'perhitungan', 'cukup', 'sangat', 'dalam', 'secara', 'baik', 'lengkap',
        'jelas', 'logis', 'runtut', 'rapi', 'penjelasan', 'pembahasan', 'menjelaskan', 'menjawab', 'memberi', 'memberikan', 'menulis', 'menuliskan',
    ];

    private const STOP = [
        'yang', 'dan', 'atau', 'dari', 'pada', 'untuk', 'dengan', 'dalam', 'karena', 'adalah', 'tidak', 'bukan', 'akan', 'agar', 'saat',
        'jika', 'bila', 'maka', 'oleh', 'sama', 'lebih', 'satu', 'dua', 'tiga', 'itu', 'ini', 'juga', 'sebuah', 'setiap', 'semua', 'hanya',
        'masih', 'sudah', 'belum', 'dapat', 'bisa', 'harus', 'tetap', 'antara', 'sebagai', 'mana', 'berapa', 'mengapa', 'bagaimana', 'pilih',
        'nilai', 'hasil', 'kamu', 'jadi', 'lalu', 'tetapi', 'padahal', 'sehingga', 'seperti', 'terhadap', 'setelah', 'sebelum', 'hingga',
    ];

    /** Tag HTML dibuang satu per satu, bukan dengan strip_tags(), karena "x<3" akan ikut terpotong. */
    public static function plain(string $text): string
    {
        $text = (string) preg_replace(['/<br\s*\/?>|<\/(p|li|div)>/i', '/<\/?(b|strong|i|em|u|sub|sup|code|small|span|p|div|ul|ol|li|a)\b[^>]*>/i'], [' ', ''], $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public static function normal(string $text): string
    {
        return rtrim(mb_strtolower(self::plain($text)), '.!? ');
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower(self::plain($text)), $m);

        return $m[0];
    }

    /** @return list<string> kalimat dalam bentuk baku. Titik desimal dan ribuan tidak memotong kalimat. */
    public static function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?])\s+(?=[\p{Lu}\p{N}"“(])/u', self::plain($text)) ?: [];

        return array_values(array_filter(array_map(fn ($s) => self::normal($s), $parts), fn ($s) => $s !== ''));
    }

    /** Kerangka kalimat: angka disamarkan, sehingga "nilai pada t = 3" dan "nilai pada t = 7" dianggap satu cetakan. */
    public static function skeleton(string $text): string
    {
        return (string) preg_replace('/\d+(?:[.,]\d+)*/u', '#', self::normal($text));
    }

    /** Teks tidak menyebut satu pun hal khusus: hanya kata umum, tanpa angka, lambang, atau istilah. */
    public static function isGeneric(string $text): bool
    {
        $plain = self::plain($text);
        if (preg_match('/[\d=<>≤≥≠×÷√πΣΔ°%]/u', $plain)) {
            return false;
        }

        // "Bukan penjumlahan" menyebut kekeliruannya; "Pembagian keliru" tidak.
        if (preg_match('/^(pembagian|perkalian|penjumlahan|pengurangan)(nya)? (salah|keliru|kurang tepat)\W*$/iu', $plain)) {
            return true;
        }

        return array_diff(self::words($plain), self::GENERIC) === [];
    }

    /** Ada hubungan sebab, perbandingan, atau hitungan di dalam teks. */
    public static function hasReasoning(string $text): bool
    {
        $t = mb_strtolower(self::plain($text));

        return preg_match('/[=≈<>≤≥≠→⇒]/u', $t) === 1
            || preg_match('/\b(karena|sebab|sehingga|maka|jadi|agar|supaya|akibat\w*|berarti|artinya|padahal|sedangkan|tetapi|namun|jika|bila|kalau|saat|ketika|sebelum|setelah|sesudah|tanpa|daripada|hanya|masih|justru|menyebabkan|membuat|bergantung|menunjukkan|menghasilkan|memengaruhi|dibanding\w*|lebih|perlu|butuh|membutuhkan|harus)\b/u', $t) === 1;
    }

    /** Seperti hasReasoning, ditambah kata yang menerangkan cara atau aturan. Dipakai untuk pembahasan yang ringkas. */
    public static function explains(string $text): bool
    {
        return self::hasReasoning($text) || preg_match('/\b(belum|bukan|tidak|dikurangi|dikalikan|dibagi|ditambah|kurangi|kalikan|bagi|tambah|hitung|dihitung|menentukan|mengukur|mewajibkan|semestinya|dimulai|merupakan|mencakup|mengikuti|gunakan|memakai)\b/iu', self::plain($text)) === 1;
    }

    /** @return array<string,int> awalan kata isi (pendekatan kata dasar bahasa Indonesia) => jumlah */
    public static function stems(string $text): array
    {
        $out = [];
        foreach (self::words($text) as $w) {
            if (mb_strlen($w) < 4 || is_numeric($w) || in_array($w, self::STOP, true)) {
                continue;
            }
            $s = self::stem($w);
            $out[$s] = ($out[$s] ?? 0) + 1;
        }

        return $out;
    }

    private static function stem(string $w): string
    {
        $base = (string) preg_replace('/(nya|kan|lah|kah)$/u', '', $w);
        $base = mb_strlen($base) >= 4 ? $base : $w;
        // Awalan dilepas hanya bila sisanya masih cukup panjang.
        $cut = (string) preg_replace('/^(memper|diper|meng|meny|mem|men|peng|peny|pem|pen|ber|ter|per|me|di|ke|se)/u', '', $base);
        $base = mb_strlen($cut) >= 4 ? $cut : $base;

        return mb_substr($base, 0, 6);
    }

    /** Kemiripan kosinus dua kantong kata, 0–1. */
    public static function similarity(array $a, array $b): float
    {
        $dot = 0;
        foreach ($a as $k => $n) {
            $dot += $n * ($b[$k] ?? 0);
        }
        $len = fn ($v) => sqrt(array_sum(array_map(fn ($n) => $n * $n, $v)));
        $d = $len($a) * $len($b);

        return $d > 0 ? $dot / $d : 0.0;
    }

    /** Angka gaya Indonesia ("6.000", "3,6") atau titik desimal ("0.5"). */
    public static function number(string $s): ?float
    {
        $s = str_replace(['−', '–', ' '], ['-', '-', ''], trim($s));
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {
            $s = str_replace(['.', ','], ['', '.'], $s);
        } else {
            $s = str_replace(',', '.', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    /**
     * Persamaan angka polos ("6 × 3 + 2 = 20") yang hasilnya tidak cocok. Persamaan yang memuat variabel,
     * satuan di tengah, pangkat, atau tanda hampir sama dilewati karena tidak bisa dipastikan oleh mesin.
     *
     * @return array{checked:int, wrong:list<string>}
     */
    public static function arithmetic(string $text): array
    {
        $t = self::plain($text);
        $n = '\d+(?:[.,]\d+)*';
        // Pasangkan batas bawah dan atas sebelum memeriksa kedua operasi.
        $endpoint = $n.'\s?[+−-]\s?'.$n;
        $range = '/(?<![\p{L}\p{N}.,+−*\/^-])(?<![+−*\/^-]\s)('.$endpoint.') sampai ('.$endpoint.') = ('.$n.')( °C|) sampai ('.$n.')\4(?![\p{L}\p{N}]|[.,]\d)/u';
        $t = preg_replace($range, '; $1 = $3; $2 = $5;', $t) ?? $t;

        $re = '/(?<!\p{L}_)(?<![\p{L}\p{N}.,^√()\/×·÷*+:=%≈²³⁻|\]\[−-])(?<!\S\s[×·÷*+:\/=−^-]\s)(?<![×·÷*+\/=−^(-]\s)(?<!\s:\s)('.$n.'(?:(?:\s?[×·÷*+\/−-]\s?|\s:\s)'.$n.')+)\s=\s([−-]?'.$n.')(?![\p{L}\p{N}^²³⁴⁻°%!√(]|[.,]\d|\s?[×·÷*+\/:−^-]\s?[\p{L}\p{N}(√]|\s?×|\s?\()/u';
        $wrong = [];
        $checked = 0;
        preg_match_all($re, $t, $m, PREG_SET_ORDER);
        foreach ($m as [$all, $left, $right]) {
            $want = self::number($right);
            $got = self::evaluate($left);
            if ($want === null || $got === null) {
                continue;
            }
            $checked++;
            $decimals = preg_match('/^[−-]?\d{1,3}(\.\d{3})+$/u', $right) ? 0 : strlen((string) (preg_split('/[.,]/', $right)[1] ?? ''));
            if (abs($got - $want) > 0.51 * 10 ** (-$decimals) || ($decimals === 0 && abs($got - $want) > 1e-9 && abs($got - round($got)) < 1e-9)) {
                $wrong[] = $all;
            }
        }

        return ['checked' => $checked, 'wrong' => $wrong];
    }

    private static function evaluate(string $expr): ?float
    {
        preg_match_all('/(\d+(?:[.,]\d+)*)|([×·÷*+\/:−-])/u', $expr, $m);
        $sum = 0.0;
        $term = null;
        $sign = 1;
        $op = null;
        foreach ($m[0] as $tok) {
            if (preg_match('/^\d/', $tok)) {
                $v = self::number($tok);
                if ($v === null) {
                    return null;
                }
                if ($term === null) {
                    $term = $v;
                } elseif (in_array($op, ['×', '·', '*'], true)) {
                    $term *= $v;
                } elseif ($v == 0.0) {
                    return null;
                } else {
                    $term /= $v;
                }
            } elseif (in_array($tok, ['+', '−', '-'], true)) {
                $sum += $sign * (float) $term;
                $term = null;
                $sign = $tok === '+' ? 1 : -1;
            } else {
                $op = $tok;
            }
        }

        return $term === null ? null : $sum + $sign * $term;
    }
}
