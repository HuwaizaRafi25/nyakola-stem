<?php

namespace App\Support;

/**
 * Membuang tag HTML dari teks tanpa merusak tanda "<" dan ">" pada matematika dan kode.
 *
 * strip_tags() menganggap setiap "<" yang tidak diikuti spasi sebagai awal tag, sehingga "stok <= 2" menjadi "stok ".
 * Di sini "<" hanya dianggap tag bila benar-benar membentuk tag HTML yang dikenal; selain itu ia teks biasa.
 *
 * Keamanannya tidak bergantung pada tebakan itu: inline() tidak pernah mengeluarkan "<" yang bisa dibaca peramban
 * sebagai tag, kecuali tag sebaris yang diizinkan dan sudah tanpa atribut.
 */
final class SafeText
{
    /** Elemen HTML dan SVG. Nama lain sesudah "<" (misalnya "x<y") adalah teks. */
    private const ELEMENTS = 'abbr|address|animate\w*|applet|area|article|aside|audio|base|bdi|bdo|blockquote|body|br|button|canvas|caption|center|circle|cite|clippath|code|col|colgroup|data|datalist|dd|defs|del|desc|details|dfn|dialog|div|dl|dt|ellipse|em|embed|fieldset|figcaption|figure|font|footer|foreignobject|form|frame|frameset|h[1-6]|head|header|hr|html|iframe|image|img|input|ins|kbd|label|legend|li|line|lineargradient|link|main|map|mark|marker|marquee|mask|math|menu|meta|meter|nav|noscript|object|ol|optgroup|option|output|param|path|pattern|picture|polygon|polyline|pre|progress|radialgradient|rect|samp|script|section|select|set|slot|small|source|span|stop|strike|strong|style|sub|summary|sup|svg|symbol|table|tbody|td|template|text|textarea|textpath|tfoot|th|thead|time|title|tr|track|tspan|tt|ul|use|var|video|wbr|xmp';

    /** Nama satu huruf juga lazim sebagai variabel, jadi atributnya wajib berbentuk nama=nilai: "a<b dan c>d" tetap teks. */
    private const TAG = '#<!--.*?(?:-->|$)|<(/?)('.self::ELEMENTS.')(?=[\s/>])(?:"[^"]*"|\'[^\']*\'|[^<>"\'])*+>|<(/?)([abgipqsu])(?:\s+[\w:-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s<>"\']+))*+\s*/?>#isu';

    /** Isi elemen ini bukan bacaan, jadi dibuang bersama tagnya. */
    private const HIDDEN = '#<(script|style)\b[^>]*>.*?</\1\s*>#isu';

    /** Teks polos untuk ditampilkan lewat {{ }} atau x-text. Entitas seperti &lt; diuraikan; jangan dicetak sebagai HTML mentah. */
    public static function plain(mixed $value): string
    {
        $text = (string) preg_replace([self::HIDDEN, self::TAG], '', self::string($value));

        return trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Teks dengan tag sebaris yang diizinkan saja, tanpa atribut. Aman dicetak sebagai HTML mentah.
     *
     * @param  list<string>  $allowed
     */
    public static function inline(mixed $value, array $allowed): string
    {
        $source = (string) preg_replace(self::HIDDEN, '', self::string($value));
        $out = '';
        $from = 0;
        preg_match_all(self::TAG, $source, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($tags as $m) {
            $out .= substr($source, $from, $m[0][1] - $from);
            $from = $m[0][1] + strlen($m[0][0]);
            $name = strtolower(($m[2][0] ?? '') ?: ($m[4][0] ?? ''));
            if (in_array($name, $allowed, true)) {
                $slash = ($m[1][0] ?? '') ?: ($m[3][0] ?? '');
                $out .= '<'.$slash.$name.'>';
            }
        }
        $out .= substr($source, $from);

        // Peramban membaca "<" sebagai tag hanya bila langsung diikuti huruf, "/", "!", atau "?". Spasi memutusnya tanpa
        // mengubah makna, dan tetap terbaca benar bila teksnya ternyata dicetak lewat {{ }}.
        $keep = $allowed === [] ? '' : '(?!/?(?:'.implode('|', array_map(fn ($t) => preg_quote($t, '#'), $allowed)).')>)';

        return trim((string) preg_replace('#<'.$keep.'(?=[a-z/!?])#i', '< ', $out));
    }

    private static function string(mixed $value): string
    {
        $text = is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';

        return str_replace("\0", '', mb_check_encoding($text, 'UTF-8') ? $text : mb_scrub($text, 'UTF-8'));
    }
}
