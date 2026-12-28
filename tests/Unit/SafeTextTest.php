<?php

namespace Tests\Unit;

use App\Support\SafeText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafeTextTest extends TestCase
{
    private const TAGS = ['b', 'strong', 'i', 'em', 'sub', 'sup', 'br', 'code', 'small', 'u'];

    #[DataProvider('mathAndCode')]
    public function test_math_and_code_signs_survive(string $text): void
    {
        $this->assertSame($text, SafeText::plain($text));
        // Di HTML mentah hanya boleh ada tambahan spasi sesudah "<" yang menempel pada huruf.
        $this->assertSame(str_replace(' ', '', $text), str_replace(' ', '', SafeText::inline($text, self::TAGS)));
    }

    public static function mathAndCode(): array
    {
        return array_map(fn ($t) => [$t], [
            'stok <= 2', 'stok < 3 dan stok >= 1', '4 + 5x <= 25. Berapa x?', '2⁴=16<20', 'x<1', '−1<x≤3', 'a<b dan c>d', 'a < b > c',
            'x<y', 'i<n; i++', 'if (p<q && r>s)', 'a == b, a != b', '0 < r < 1', 'simbol <, >, ≤, ≥.', 'A <-> B', 'x<<2', 'f<', '<', '1<2<3',
        ]);
    }

    public function test_tags_are_removed_and_allowed_ones_lose_their_attributes(): void
    {
        $html = 'Gaya <b onclick="alert(1)" class="x">10 N</b> &amp; <span style="color:red">x<sup>2</sup></span> <= 5<br/>';

        $this->assertSame('Gaya 10 N & x2 <= 5', SafeText::plain($html));
        $this->assertSame('Gaya <b>10 N</b> &amp; x<sup>2</sup> <= 5<br>', SafeText::inline($html, self::TAGS));
        $this->assertSame('x < 3', SafeText::plain('x &lt; 3'));
        $this->assertSame('', SafeText::inline(['bukan teks'], self::TAGS));
    }

    #[DataProvider('attacks')]
    public function test_inline_output_never_contains_an_active_tag(string $attack): void
    {
        $out = SafeText::inline($attack, self::TAGS);
        // Peramban memulai tag hanya pada "<" yang diikuti huruf, "/", "!", atau "?".
        $rest = preg_replace('#</?('.implode('|', self::TAGS).')>#', '', $out);
        $this->assertDoesNotMatchRegularExpression('#<[a-z/!?]#i', $rest, $out);

        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?><body>'.$out.'</body>');
        foreach ((new \DOMXPath($dom))->query('//body//*') as $node) {
            $this->assertContains($node->nodeName, [...self::TAGS, 'p'], $out);
            $this->assertSame(0, $node->attributes->length, $out);
        }
        // Teks polos selalu dicetak lewat {{ }} atau x-text; setelah di-escape tidak ada tag tersisa.
        $this->assertStringNotContainsString('<', htmlspecialchars(SafeText::plain($attack)));
    }

    public static function attacks(): array
    {
        return array_map(fn ($t) => [$t], [
            '<script>alert(1)</script>', '<img src=x onerror=alert(1)>', '<img src=x onerror=alert(1) ', '<IMG SRC=x OnErRoR=alert(1)//',
            '<svg/onload=alert(1)>', '<svg><animate onbegin=alert(1) attributeName=x>', '<scr<script>ipt>alert(1)</scr</script>ipt>',
            '<<script>script>alert(1)</script>', '<b onmouseover=alert(1)>x</b>', '<b/onmouseover=alert(1)>x', '<b x="y>z" onclick=alert(1)>',
            '<b <img src=x onerror=alert(1)>>', '<i <u>x onclick=alert(1)>', '<a href="javascript:alert(1)">x</a>', '<iframe srcdoc="<script>alert(1)</script>">',
            '<!--><img src=x onerror=alert(1)>-->', '<!-- <img --> src=x onerror=alert(1)>', '<?php echo 1 ?><img src=x onerror=alert(1)>', "<img\nsrc=x\nonerror=alert(1)>",
            "<scr\0ipt>alert(1)</scr\0ipt>", "<\0img src=x onerror=alert(1)>", '<x onclick=alert(1)>klik', '<my-tag onfocus=alert(1) autofocus tabindex=1>', '<style>@import "x"</style>',
            '<math><mtext><img src=x onerror=alert(1)>', '<img alt="a>b" src=x onerror=alert(1)>', 'x<=<img src=x onerror=alert(1)>', "<img src=x \xFFonerror=alert(1)>", '</b><script>alert(1)', '<b><script</b>>alert(1)</script>',
        ]);
    }

    public function test_long_broken_input_is_read_quickly(): void
    {
        $t = microtime(true);
        foreach (['<b "', '<img a="', '<', '<a x=1 '] as $bit) {
            $out = SafeText::inline(str_repeat($bit, 20000), self::TAGS);
            $this->assertNotSame('', $out, $bit);
        }
        $this->assertLessThan(5, microtime(true) - $t);
    }
}
