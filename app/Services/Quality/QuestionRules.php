<?php

namespace App\Services\Quality;

use App\Services\ModuleReadiness;
use App\Services\Quality\TextSignals as T;

/** Aturan soal: struktur, pengecoh, pembahasan, jawaban model, rubrik, jumlah, dan sebaran. */
class QuestionRules
{
    private const BANK_KEYS = ['t', 'y', 'l', 'c', 'q', 'o', 'a', 'e', 'd'];

    /** Teks utuh berkerangka sama di sekian soal berbeda dianggap cetakan. */
    private const TEMPLATE_WHOLE = 3;

    /** Kalimat yang hanya sebagian dari teksnya baru dianggap cetakan bila jauh lebih sering dipakai. */
    private const TEMPLATE_PART = 6;

    /** @param \Closure(string $rule, string $level, array $q, string $where, string $reason, string $excerpt): void $add */
    public function check(array $questions, int $topicCount, \Closure $add): void
    {
        foreach ($questions as $q) {
            $this->structure($q, $topicCount, $add);
            $this->options($q, $add);
            $this->reasons($q, $add);
            $this->explanation($q, $add);
            $q['type'] === 'short' && $this->shortAnswer($q, $add);
            $q['type'] === 'essay' && $this->essay($q, $add);
        }
        $this->templates($questions, 'ALS-01', 'alasan pengecoh', fn ($q) => array_map(fn ($o) => $o['why'], $this->wrong($q)), $add);
        $this->templates($questions, 'PEM-03', 'pembahasan', fn ($q) => [$q['explanation']], $add);
        $this->rubricReuse($questions, $add);
        $this->duplicates($questions, $add);
        $this->distribution($questions, $topicCount, $add);
    }

    private function structure(array $q, int $topicCount, \Closure $add): void
    {
        foreach (array_diff($q['keys'], self::BANK_KEYS) as $key) {
            $add('STR-02', Finding::ERROR, $q, 'soal', 'Kunci "'.$key.'" tidak dikenal, jadi isinya tidak pernah dibaca platform.', (string) $key);
        }
        if ($q['topic'] !== null && ($q['topic'] < 0 || $q['topic'] >= $topicCount)) {
            $add('STR-03', Finding::ERROR, $q, 'topik', 'Nomor topik di luar 0–'.($topicCount - 1).'.', (string) $q['topic']);
        }
        foreach (['soal' => $q['stem'], 'pembahasan' => $q['explanation'], 'jawaban model' => $q['model']] as $part => $text) {
            if (preg_match('/\b(todo|lorem ipsum|undefined|nan|null|\[object object\]|sedang disusun|coming soon)\b/i', T::plain($text), $m) && ! preg_match('/^(null|undefined|nan)$/i', $m[1])) {
                $add('STR-04', Finding::ERROR, $q, $part, 'Teks masih memuat sisa penyusunan.', $m[1]);
            }
            // Urutan opsi diacak, jadi huruf opsi di teks menunjuk pilihan yang salah.
            if ($q['options'] && preg_match('/\b(?:opsi|pilihan|jawaban)\s+[A-E]\b(?!\s*(?:=|:))/u', T::plain($text), $m)) {
                $add('OPS-03', Finding::ERROR, $q, $part, 'Menyebut huruf opsi, padahal urutan opsi diacak untuk siswa.', $m[0]);
            }
            foreach (T::arithmetic($text)['wrong'] as $eq) {
                $add('HIT-01', Finding::ERROR, $q, $part, 'Hitungan di teks tidak cocok dengan hasilnya.', $eq);
            }
        }
    }

    private function options(array $q, \Closure $add): void
    {
        $seen = [];
        foreach ($q['options'] as $o) {
            // Huruf besar dan tanda kutip bermakna pada soal kode dan satuan ("M" ≠ "m").
            $text = T::plain($o['text']);
            if (isset($seen[$text])) {
                $add('OPS-01', Finding::ERROR, $q, 'opsi '.$o['key'], 'Isinya sama dengan opsi '.$seen[$text].'.', $text);
            }
            $seen[$text] = $o['key'];
            if (preg_match('/^(semua|seluruh|tidak ada)( jawaban| pilihan| opsi)?( di atas)?( yang)?( benar| salah)$|\b[A-D] dan [A-D] (benar|salah)\b/iu', $text)) {
                $add('OPS-02', Finding::ERROR, $q, 'opsi '.$o['key'], 'Opsi merujuk opsi lain, padahal urutannya diacak.', $text);
            }
        }
    }

    /** @return list<array{key:string,text:string,why:string,right:bool}> */
    private function wrong(array $q): array
    {
        return array_values(array_filter($q['options'], fn ($o) => ! $o['right'] && trim($o['why']) !== ''));
    }

    private function reasons(array $q, \Closure $add): void
    {
        $sentences = [];
        foreach ($this->wrong($q) as $o) {
            $where = 'alasan opsi '.$o['key'];
            $why = T::plain($o['why']);
            if (T::isGeneric($why)) {
                $add('ALS-03', Finding::ERROR, $q, $where, 'Hanya menyatakan salah atau menyuruh memeriksa. Sebut kekeliruan yang membuat siswa memilih opsi ini.', $why);
            } elseif (T::normal($why) === T::normal($o['text'])) {
                $add('ALS-04', Finding::ERROR, $q, $where, 'Hanya mengulang teks opsinya.', $why);
            } elseif (count(T::words($why)) <= 4 && ! T::hasReasoning($why)) {
                $add('ALS-05', Finding::SIGNAL, $q, $where, 'Menamai kekeliruan tanpa menerangkannya: tidak ada sebab, perbandingan, atau hitungan.', $why);
            }
            if (preg_match('/\bjawaban(nya)?( yang)? (benar|tepat)\b|\byang benar (adalah|ialah)\b/iu', $why)) {
                $add('ALS-06', Finding::SIGNAL, $q, $where, 'Kemungkinan membocorkan jawaban, bukan mengarahkan konsepnya.', $why);
            }
            foreach (T::arithmetic($why)['wrong'] as $eq) {
                $add('HIT-01', Finding::ERROR, $q, $where, 'Hitungan di alasan tidak cocok dengan hasilnya.', $eq);
            }
            foreach (T::sentences($why) as $s) {
                // Satu kalimat boleh dipakai bersama bila sisanya khusus untuk opsi ini.
                $rest = count(T::words($why)) - count(T::words($s));
                $own = $rest >= 4 && ! T::isGeneric(str_ireplace($s, '', T::normal($why)));
                if (isset($sentences[$s]) && $sentences[$s] !== $o['key'] && ! T::isGeneric($s) && ! $own) {
                    $add('ALS-02', Finding::ERROR, $q, $where, 'Kalimatnya sama dengan alasan opsi '.$sentences[$s].', jadi tidak khusus untuk opsi ini.', $s);
                }
                $sentences[$s] ??= $o['key'];
            }
        }
    }

    private function explanation(array $q, \Closure $add): void
    {
        $e = T::plain($q['explanation']);
        if ($e === '') {
            $add('PEM-01', Finding::ERROR, $q, 'pembahasan', 'Pembahasan kosong.', '');

            return;
        }
        $right = implode(' ', array_map(fn ($o) => $o['text'], array_filter($q['options'], fn ($o) => $o['right'])));
        $n = T::normal($e);
        if (T::isGeneric($e) || $n === T::normal($q['stem']) || ($right !== '' && $n === T::normal($right))) {
            $add('PEM-01', Finding::ERROR, $q, 'pembahasan', 'Hanya mengulang soal atau kunci, atau tidak menyebut konsep apa pun.', $e);
        } elseif ($q['type'] === 'essay' && $n === T::normal($q['model'])) {
            $add('PEM-02', Finding::ERROR, $q, 'pembahasan', 'Sama persis dengan jawaban model. Pembahasan harus menjelaskan mengapa jawaban itu kuat.', mb_substr($e, 0, 160));
        } elseif (in_array($q['level'], ['C4', 'C5', 'C6'], true) && count(T::words($e)) <= 6 && ! T::explains($e)) {
            $add('PEM-04', Finding::SIGNAL, $q, 'pembahasan', 'Soal '.$q['level'].' menuntut penalaran, tetapi pembahasannya tidak memuat sebab, perbandingan, atau hitungan.', $e);
        }
    }

    private function shortAnswer(array $q, \Closure $add): void
    {
        $a = $q['answer'];
        $num = $a['numeric'] ?? null;
        if (! is_numeric($num)) {
            return;
        }
        $tol = (float) ($a['tolerance'] ?? 0.02);
        $near = fn (?float $v) => $v !== null && abs($v - $num) <= max(1e-9, abs($num) * 0.02);
        $values = [];
        foreach ((array) ($a['accepted'] ?? []) as $acc) {
            if (preg_match('/^\s*(?:rp\s*)?([−-]?\d+(?:[.,]\d+)*)\s*(\/\s*\d+)?/iu', (string) $acc, $m)) {
                $v = T::number($m[1]);
                $values[] = isset($m[2]) && $v !== null ? $v / max(1, (float) ltrim($m[2], '/ ')) : $v;
            }
        }
        if ($values && ! array_filter($values, $near)) {
            $add('ISI-01', Finding::ERROR, $q, 'kunci isian', 'Tidak ada jawaban diterima yang sama dengan nilai numeriknya ('.$num.').', implode(' | ', array_map('strval', (array) $a['accepted'])));
        }
        if ($tol > 0.1) {
            $add('ISI-02', Finding::SIGNAL, $q, 'kunci isian', 'Toleransi lebih dari 10%, jadi jawaban yang salah bisa diterima.', (string) $tol);
        }
    }

    private function essay(array $q, \Closure $add): void
    {
        $rubric = array_values(array_map(fn ($r) => T::plain((string) $r), $q['rubric']));
        if (count($rubric) < 3) {
            $add('RUB-01', Finding::ERROR, $q, 'rubrik', 'Rubrik punya '.count($rubric).' kriteria. Standarnya 3–4 kriteria yang masing-masing bisa diperiksa.', implode(' | ', $rubric));
        }
        if (count(array_unique(array_map(fn ($r) => T::normal($r), $rubric))) < count($rubric)) {
            $add('RUB-02', Finding::ERROR, $q, 'rubrik', 'Ada kriteria yang sama.', implode(' | ', $rubric));
        }
        if (T::isGeneric($q['model']) || T::normal($q['model']) === T::normal($q['stem'])) {
            $add('MOD-01', Finding::ERROR, $q, 'jawaban model', 'Jawaban model hanya mengulang soal atau tidak menyebut isi apa pun.', $q['model']);
        } elseif (! T::explains($q['model']) && ! preg_match('/\d/', $q['model'])) {
            $add('MOD-02', Finding::SIGNAL, $q, 'jawaban model', 'Tidak terlihat sebab, perbandingan, atau hitungan yang dituntut soal uraian.', mb_substr($q['model'], 0, 160));
        }
        foreach ($rubric as $i => $r) {
            $where = 'kriteria '.($i + 1);
            $words = T::words($r);
            if (T::isGeneric($r) || count($words) === 1) {
                $add('RUB-03', Finding::ERROR, $q, $where, 'Kriteria tidak menyebut apa yang diperiksa, jadi dua penilai bisa memberi nilai berbeda.', $r);
            } elseif (! preg_match('/[\d=]/', $r) && (count($words) === 2 || (count($words) === 3 && ! preg_match('/^(me|ber|di)/', $words[0])))) {
                $add('RUB-04', Finding::SIGNAL, $q, $where, 'Kriteria berupa judul singkat tanpa ukuran. Sebut bukti yang dicari di jawaban siswa.', $r);
            }
        }
    }

    private function templates(array $questions, string $rule, string $what, \Closure $texts, \Closure $add): void
    {
        $uses = [];
        $whole = [];
        foreach ($questions as $i => $q) {
            foreach ($texts($q) as $text) {
                $sentences = T::sentences($text);
                foreach ($sentences as $s) {
                    $k = T::skeleton($s);
                    // Rumus yang disubstitusi wajar berulang; yang dicari adalah kalimatnya.
                    if (preg_match_all('/\p{L}{3,}/u', $k) >= (str_contains($k, '=') ? 3 : 1) && count(T::words($k)) >= 2) {
                        $uses[$k][$i] = $s;
                        count($sentences) === 1 && $whole[$k][$i] = true;
                    }
                }
            }
        }
        foreach ($uses as $k => $by) {
            if (count($whole[$k] ?? []) < self::TEMPLATE_WHOLE && count($by) < self::TEMPLATE_PART) {
                continue;
            }
            foreach ($by as $i => $s) {
                $add($rule, Finding::ERROR, $questions[$i], $what, 'Kalimat cetakan: kerangka yang sama dipakai di '.count($by).' soal.', $s);
            }
        }
    }

    private function rubricReuse(array $questions, \Closure $add): void
    {
        $seen = [];
        foreach ($questions as $q) {
            if ($q['type'] !== 'essay') {
                continue;
            }
            $key = implode('|', array_map(fn ($r) => T::normal((string) $r), $q['rubric']));
            if (isset($seen[$key])) {
                $add('RUB-05', Finding::ERROR, $q, 'rubrik', 'Seluruh rubrik sama dengan '.$seen[$key].', jadi tidak khusus untuk soal ini.', mb_substr($key, 0, 160));
            }
            $seen[$key] ??= $q['id'];
        }
    }

    /** Sidik isi soal: teks soal dan himpunan opsinya. */
    public static function identity(array $q): string
    {
        $opts = array_map(fn ($o) => T::plain($o['text']), $q['options']);
        sort($opts);

        return T::normal($q['stem']).'#'.implode('#', $opts);
    }

    private function duplicates(array $questions, \Closure $add): void
    {
        $seen = [];
        $skeletons = [];
        foreach ($questions as $q) {
            $key = self::identity($q);
            if (isset($seen[$key])) {
                $add('DUP-01', Finding::ERROR, $q, 'soal', 'Soal dan opsinya sama dengan '.$seen[$key].'.', T::plain($q['stem']));

                continue;
            }
            $seen[$key] = $q['id'];
            $sk = T::skeleton($q['stem']);
            if (str_contains($sk, '#') && count(T::words($sk)) >= 5) {
                $skeletons[$sk][] = $q;
            }
        }
        foreach ($skeletons as $group) {
            foreach (array_slice($group, 1) as $q) {
                $add('DUP-02', Finding::SIGNAL, $q, 'soal', 'Teksnya sama dengan '.$group[0]['id'].', hanya angkanya yang berbeda.', T::plain($q['stem']));
            }
        }
    }

    private function distribution(array $questions, int $topicCount, \Closure $add): void
    {
        $all = ['id' => 'seluruh soal', 'file' => $questions ? end($questions)['file'] : '', 'line' => null];
        $total = count($questions);
        $hots = count(array_filter($questions, fn ($q) => in_array($q['level'], ['C4', 'C5', 'C6'], true)));
        $essay = count(array_filter($questions, fn ($q) => $q['type'] === 'essay'));
        $pct = $total ? $hots / $total * 100 : 0;
        if ($total < ModuleReadiness::BANK_TARGET) {
            $add('JML-01', Finding::ERROR, $all, 'jumlah', 'Total '.$total.' soal, standarnya '.ModuleReadiness::BANK_TARGET.'.', (string) $total);
        }
        if ($pct < ModuleReadiness::HOTS_TARGET_PCT) {
            $add('JML-02', Finding::ERROR, $all, 'level', sprintf('Soal C4–C6 %.1f%%, standarnya %d%%.', $pct, ModuleReadiness::HOTS_TARGET_PCT), (string) $hots);
        }
        if ($essay < ModuleReadiness::ESSAY_TARGET) {
            $add('JML-03', Finding::ERROR, $all, 'uraian', $essay.' soal uraian, standarnya '.ModuleReadiness::ESSAY_TARGET.'.', (string) $essay);
        }
        $topics = array_filter(array_column($questions, 'topic'), fn ($t) => $t !== null);
        $by = array_count_values($topics);
        for ($t = 0; $t < $topicCount; $t++) {
            if (($by[$t] ?? 0) < count($topics) / $topicCount / 2) {
                $add('JML-04', Finding::ERROR, $all, 'topik '.($t + 1), 'Hanya '.($by[$t] ?? 0).' soal, kurang dari separuh bagian yang seimbang.', (string) ($by[$t] ?? 0));
            }
        }
        $tf = array_filter($questions, fn ($q) => $q['type'] === 'truefalse');
        $true = count(array_filter($tf, fn ($q) => $q['answer'] === 'B'));
        if (count($tf) >= 6 && max($true, count($tf) - $true) / count($tf) > 0.75) {
            $add('JML-05', Finding::SIGNAL, $all, 'benar/salah', $true.' dari '.count($tf).' pernyataan bernilai Benar, jadi polanya mudah ditebak.', $true.'/'.count($tf));
        }
        $single = array_filter($questions, fn ($q) => $q['type'] === 'mcq');
        $longest = count(array_filter($single, function ($q) {
            $len = fn ($o) => mb_strlen(T::plain($o['text']));
            $right = max(array_map(fn ($o) => $o['right'] ? $len($o) : 0, $q['options']));

            return $right > 1.25 * max(array_map(fn ($o) => $o['right'] ? 0 : $len($o), $q['options']));
        }));
        if (count($single) >= 10 && $longest / count($single) > 0.5) {
            $add('OPS-04', Finding::SIGNAL, $all, 'opsi', 'Kunci jauh lebih panjang dari pengecoh di '.$longest.' dari '.count($single).' soal, jadi bisa ditebak dari panjangnya.', $longest.'/'.count($single));
        }
    }
}
