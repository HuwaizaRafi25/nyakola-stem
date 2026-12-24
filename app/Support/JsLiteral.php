<?php

namespace App\Support;

use RuntimeException;

/**
 * Pembaca literal data JavaScript (objek, larik, string ' " `, angka, true/false/null)
 * yang dipakai paket modul NYAKOLA. Tidak mengeksekusi kode apa pun: fungsi atau
 * ekspresi lain dianggap galat, sehingga aman dipakai pada berkas unggahan mentor.
 */
class JsLiteral
{
    private string $src;

    private int $pos = 0;

    private int $len;

    private function __construct(string $src)
    {
        $this->src = $src;
        $this->len = strlen($src);
    }

    /** Ambil nilai dari `const NAMA = <literal>;` di dalam sumber. */
    public static function extractConst(string $source, string $name): mixed
    {
        if (! preg_match('/\bconst\s+'.preg_quote($name, '/').'\s*=\s*/', $source, $m, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("Konstanta {$name} tidak ditemukan.");
        }

        $parser = new self($source);
        $parser->pos = $m[0][1] + strlen($m[0][0]);

        return $parser->parseValue();
    }

    /**
     * Letak literal `const NAMA = <literal>` di dalam sumber, untuk diganti dengan substr_replace.
     *
     * @return array{0: int, 1: int, 2: mixed}|null [awal, panjang, nilai]; null bila konstanta tidak ada
     */
    public static function constSpan(string $source, string $name): ?array
    {
        if (! preg_match('/\bconst\s+'.preg_quote($name, '/').'\s*=\s*/', $source, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $parser = new self($source);
        $parser->pos = $m[0][1] + strlen($m[0][0]);
        $parser->skip();
        $start = $parser->pos;
        $value = $parser->parseValue();

        return [$start, $parser->pos - $start, $value];
    }

    public static function parse(string $literal): mixed
    {
        $parser = new self($literal);

        return $parser->parseValue();
    }

    private function parseValue(): mixed
    {
        $this->skip();
        $c = $this->src[$this->pos] ?? '';

        return match (true) {
            $c === '{' => $this->parseObject(),
            $c === '[' => $this->parseArray(),
            $c === '\'' || $c === '"' || $c === '`' => $this->parseString(),
            $c === '-' || $c === '.' || ctype_digit($c) => $this->parseNumber(),
            default => $this->parseKeyword(),
        };
    }

    private function parseObject(): array
    {
        $this->pos++;
        $out = [];
        while (true) {
            $this->skip();
            $c = $this->src[$this->pos] ?? '';
            if ($c === '}') {
                $this->pos++;

                return $out;
            }
            $key = ($c === '\'' || $c === '"') ? $this->parseString() : $this->parseIdentifier();
            $this->skip();
            $this->expect(':');
            $out[$key] = $this->parseValue();
            $this->skip();
            $c = $this->src[$this->pos] ?? '';
            if ($c === ',') {
                $this->pos++;
            } elseif ($c !== '}') {
                throw new RuntimeException('Objek tidak valid di posisi '.$this->pos);
            }
        }
    }

    private function parseArray(): array
    {
        $this->pos++;
        $out = [];
        while (true) {
            $this->skip();
            $c = $this->src[$this->pos] ?? '';
            if ($c === ']') {
                $this->pos++;

                return $out;
            }
            $out[] = $this->parseValue();
            $this->skip();
            $c = $this->src[$this->pos] ?? '';
            if ($c === ',') {
                $this->pos++;
            } elseif ($c !== ']') {
                throw new RuntimeException('Larik tidak valid di posisi '.$this->pos);
            }
        }
    }

    private function parseString(): string
    {
        $quote = $this->src[$this->pos++];
        $out = '';
        while ($this->pos < $this->len) {
            $c = $this->src[$this->pos++];
            if ($c === $quote) {
                return $out;
            }
            if ($quote === '`' && $c === '$' && ($this->src[$this->pos] ?? '') === '{') {
                throw new RuntimeException('Template string berinterpolasi tidak didukung.');
            }
            if ($c === '\\') {
                $n = $this->src[$this->pos++] ?? '';
                $out .= match ($n) {
                    'n' => "\n",
                    't' => "\t",
                    'r' => "\r",
                    'u' => $this->readUnicodeEscape(),
                    "\n" => '',
                    default => $n,
                };

                continue;
            }
            $out .= $c;
        }
        throw new RuntimeException('String tidak ditutup.');
    }

    private function readUnicodeEscape(): string
    {
        $hex = substr($this->src, $this->pos, 4);
        $this->pos += 4;

        return mb_chr((int) hexdec($hex), 'UTF-8');
    }

    private function parseNumber(): float|int
    {
        if (! preg_match('/-?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/A', $this->src, $m, 0, $this->pos)) {
            throw new RuntimeException('Angka tidak valid di posisi '.$this->pos);
        }
        $this->pos += strlen($m[0]);

        return str_contains($m[0], '.') || stripos($m[0], 'e') !== false ? (float) $m[0] : (int) $m[0];
    }

    private function parseKeyword(): mixed
    {
        $id = $this->parseIdentifier();

        return match ($id) {
            'true' => true,
            'false' => false,
            'null', 'undefined' => null,
            default => throw new RuntimeException("Nilai \"{$id}\" bukan literal data."),
        };
    }

    private function parseIdentifier(): string
    {
        if (! preg_match('/[A-Za-z_$][A-Za-z0-9_$]*/A', $this->src, $m, 0, $this->pos)) {
            throw new RuntimeException('Nama properti tidak valid di posisi '.$this->pos);
        }
        $this->pos += strlen($m[0]);

        return $m[0];
    }

    private function expect(string $ch): void
    {
        if (($this->src[$this->pos] ?? '') !== $ch) {
            throw new RuntimeException("Diharapkan '{$ch}' di posisi {$this->pos}.");
        }
        $this->pos++;
    }

    private function skip(): void
    {
        while ($this->pos < $this->len) {
            $c = $this->src[$this->pos];
            if (ctype_space($c)) {
                $this->pos++;
            } elseif ($c === '/' && ($this->src[$this->pos + 1] ?? '') === '/') {
                $end = strpos($this->src, "\n", $this->pos);
                $this->pos = $end === false ? $this->len : $end + 1;
            } elseif ($c === '/' && ($this->src[$this->pos + 1] ?? '') === '*') {
                $end = strpos($this->src, '*/', $this->pos + 2);
                $this->pos = $end === false ? $this->len : $end + 2;
            } else {
                return;
            }
        }
    }
}
