<?php

namespace Tests\Feature;

use App\Services\PackageInspector;
use App\Support\PackageContent;
use Tests\TestCase;

/** Kunci jawaban tidak boleh bisa ditebak dari posisi atau panjang teksnya. Data dibaca langsung dari sumbernya. */
class AnswerKeyBalanceTest extends TestCase
{
    /** @return array<string, list<array{n: int, a: int, longest: bool}>> rangkaian soal => soal satu jawaban */
    private function sequences(): array
    {
        static $out = null;
        if ($out !== null) {
            return $out;
        }

        $row = function (array $texts, int $answer): array {
            $length = array_map(fn ($t) => mb_strlen(trim(PackageContent::plain($t))), $texts);
            $key = $length[$answer];
            unset($length[$answer]);

            return ['n' => count($texts), 'a' => $answer, 'longest' => $key > max($length)];
        };

        $out = [];
        foreach (glob(resource_path('nyakola-*-10/*.html')) as $file) {
            $name = basename($file, '.html');
            if ($name === 'index') {
                continue;
            }
            $html = file_get_contents($file);
            foreach (app(PackageInspector::class)->inspect($html)['questions'] as $q) {
                $set = $q['phase'] === 'latihan' ? 'latihan '.$q['topic_index'] : $q['phase'];
                $out["kuis|$name|$set"][] = $row(array_column($q['options'], 'text'), array_search($q['answer'], array_column($q['options'], 'key'), true));
            }
            foreach (PackageContent::parse($html)['topics'] as $k => $topic) {
                foreach (['pred', 'cmp', 'ref'] as $part) {
                    $s = $topic['studio'][$part];
                    if ($s['ans'] !== null) {
                        $out["studio|$name|$k"][] = $row($s['opts'], $s['ans']);
                    }
                }
            }
        }
        foreach (glob(database_path('data/bank/*.json')) as $file) {
            foreach (json_decode(file_get_contents($file), true)['items'] as $q) {
                if ($q['y'] === 'mcq') {
                    $out['kuis|'.basename($file, '.json').'|bank'][] = $row(array_column($q['o'], 0), ord($q['a']) - 65);
                }
            }
        }
        foreach (glob(database_path('data/diagnostik/*.json')) as $file) {
            $set = json_decode(file_get_contents($file), true);
            foreach ([...$set['existing'], ...$set['items']] as $q) {
                $out['kuis|'.basename($file, '.json').'|bab '.$q['phase']][] = $row(array_column($q['options'], 'text'), ord($q['correct_option']) - 65);
            }
        }

        return $out;
    }

    public function test_answer_positions_are_spread_evenly_and_never_repeat_three_times(): void
    {
        $counts = [];
        foreach ($this->sequences() as $name => $items) {
            [$kind, $module] = explode('|', $name);
            $keys = array_column($items, 'a');
            foreach (array_keys($keys) as $i) {
                $this->assertFalse($i > 1 && $keys[$i] === $keys[$i - 1] && $keys[$i] === $keys[$i - 2], "Tiga kunci sama berturut-turut di $name");
            }
            if ($kind === 'studio') {
                $this->assertGreaterThan(1, count(array_unique($keys)), "Semua kunci studio sama di $name");
            }
            foreach ($items as $item) {
                $counts["$kind {$item['n']} opsi"][$item['a']] = ($counts["$kind {$item['n']} opsi"][$item['a']] ?? 0) + 1;
                $counts["$kind $module {$item['n']}"][$item['a']] = ($counts["$kind $module {$item['n']}"][$item['a']] ?? 0) + 1;
            }
        }

        foreach ($counts as $group => $byPosition) {
            $total = array_sum($byPosition);
            $n = (int) filter_var(strrchr(str_replace(' opsi', '', $group), ' '), FILTER_SANITIZE_NUMBER_INT);
            if ($total < 12) {
                continue;
            }
            for ($position = 0; $position < $n; $position++) {
                $share = ($byPosition[$position] ?? 0) / $total;
                $this->assertEqualsWithDelta(1 / $n, $share, 0.10, "Posisi $position terlalu sering atau jarang menjadi kunci di $group");
            }
        }
    }

    public function test_the_longest_option_is_not_a_reliable_guess(): void
    {
        $groups = [];
        foreach ($this->sequences() as $name => $items) {
            [$kind, $module] = explode('|', $name);
            foreach ($items as $item) {
                $groups[$kind][] = $groups["$kind $module"][] = $item['longest'];
            }
        }
        foreach ($groups as $group => $flags) {
            $limit = str_contains($group, ' ') ? 0.45 : 0.35;
            $this->assertLessThanOrEqual($limit, count(array_filter($flags)) / count($flags), "Kunci terlalu sering menjadi pilihan terpanjang di $group");
        }
    }
}
