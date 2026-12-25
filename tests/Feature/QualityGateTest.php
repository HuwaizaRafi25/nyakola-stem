<?php

namespace Tests\Feature;

use App\Services\BankImporter;
use App\Services\Quality\Finding;
use App\Services\Quality\QualityGate;
use App\Services\Quality\TextSignals;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Gerbang mutu isi modul. Tes cacat bekerja pada salinan M11-01 di folder sementara:
 * satu cacat ditanam, lalu aturannya harus menyala tanpa menyalakan hasil palsu di salinan yang utuh.
 */
class QualityGateTest extends TestCase
{
    private const HTML = 'resources/nyakola-matematika-11/komposisi-dan-invers-fungsi.html';

    private const EXTRA = 'resources/nyakola-matematika-11/extra/komposisi-dan-invers-fungsi.json';

    private const STUDIO = 'resources/nyakola-matematika-11/studio/komposisi-dan-invers-fungsi.json';

    private const BANK = 'database/data/bank/M11-01.json';

    private ?string $root = null;

    protected function tearDown(): void
    {
        if ($this->root) {
            app('files')->deleteDirectory($this->root);
        }
        parent::tearDown();
    }

    private function sandbox(): string
    {
        $this->root = str_replace('\\', '/', sys_get_temp_dir()).'/nyakola-gate-'.bin2hex(random_bytes(6));
        foreach ([self::HTML, self::EXTRA, self::STUDIO, self::BANK, QualityGate::BASELINE, 'database/data/peta-kurikulum.csv'] as $f) {
            is_dir(dirname($this->root.'/'.$f)) || mkdir(dirname($this->root.'/'.$f), 0777, true);
            copy(base_path($f), $this->root.'/'.$f);
        }

        return $this->root;
    }

    private function edit(string $file, callable $change): void
    {
        $data = json_decode(file_get_contents($this->root.'/'.$file), true);
        $change($data);
        file_put_contents($this->root.'/'.$file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    /** @return list<Finding> galat baru di salinan */
    private function newErrors(): array
    {
        $r = app(QualityGate::class)->useRoot($this->root)->run(['M11-01']);

        return array_values(array_filter($r['findings'], fn ($f) => $f->level === Finding::ERROR && ! $f->known));
    }

    public function test_all_published_modules_pass_without_touching_the_database(): void
    {
        DB::listen(fn ($q) => $this->fail('Gerbang mutu membuka database: '.$q->sql));

        $r = app(QualityGate::class)->run();
        $new = array_map(fn ($f) => $f->rule.' '.$f->module.' '.$f->where.': '.$f->reason, array_filter($r['findings'], fn ($f) => $f->level === Finding::ERROR && ! $f->known));

        $this->assertCount(35, $r['modules']);
        $this->assertSame([], array_values($new));
        $this->assertSame(0, $r['new_errors']);
    }

    public function test_clean_copy_has_no_new_errors(): void
    {
        $this->sandbox();
        $this->assertSame([], $this->newErrors());
    }

    /** @return array<string, array{string, callable}> aturan dan cacat yang ditanam */
    public static function bankDefects(): array
    {
        $first = fn (array $d, string $type) => array_key_first(array_filter($d['items'], fn ($q) => $q['y'] === $type));
        $wrong = fn (array $q) => array_key_first(array_filter($q['o'], fn ($o) => $o[1] !== ''));

        return [
            'alasan cetakan' => ['ALS-01', function (&$d) use ($wrong) {
                $n = 0;
                foreach ($d['items'] as &$q) {
                    if ($q['y'] === 'mcq' && $n < 4) {
                        $q['o'][$wrong($q)][1] = 'Bandingkan dengan nilai fungsi pada x = '.(++$n).' lalu tentukan.';
                    }
                }
            }],
            'pembuka cetakan yang panjang' => ['ALS-02', function (&$d) use ($first) {
                $i = $first($d, 'mcq');
                $n = 0;
                foreach ($d['items'][$i]['o'] as &$o) {
                    $o[1] === '' || $o[1] = ['Periksa kembali. ', 'Cocokkan dengan definisi. ', 'Hitung ulang. '][$n++].'Daerah hasil fungsi konstan hanya berisi satu nilai saja.';
                }
            }],
            'alasan tanpa isi walau panjang' => ['ALS-03', function (&$d) use ($first, $wrong) {
                $i = $first($d, 'mcq');
                $d['items'][$i]['o'][$wrong($d['items'][$i])][1] = 'Jawaban ini kurang tepat, periksa kembali konsepnya dan baca lagi soalnya dengan baik.';
            }],
            'pembahasan mengulang soal' => ['PEM-01', function (&$d) {
                $d['items'][0]['e'] = $d['items'][0]['q'];
            }],
            'pembahasan menyalin jawaban model' => ['PEM-02', function (&$d) use ($first) {
                $i = $first($d, 'essay');
                $d['items'][$i]['e'] = $d['items'][$i]['a']['model_answer'];
            }],
            'jawaban model tanpa isi' => ['MOD-01', function (&$d) use ($first) {
                $d['items'][$first($d, 'essay')]['a']['model_answer'] = 'Jawaban sesuai dengan konsep dan perhitungan yang benar.';
            }],
            'kriteria rubrik tidak terukur' => ['RUB-03', function (&$d) use ($first) {
                $d['items'][$first($d, 'essay')]['a']['rubric'][1] = 'Penjelasan lengkap, jelas, dan runtut';
            }],
            'rubrik kurang dari tiga kriteria' => ['RUB-01', function (&$d) use ($first) {
                $i = $first($d, 'essay');
                $d['items'][$i]['a']['rubric'] = array_slice($d['items'][$i]['a']['rubric'], 0, 2);
            }],
            'kunci isian bertentangan' => ['ISI-01', function (&$d) use ($first) {
                $d['items'][$first($d, 'short')]['a'] = ['accepted' => ['12'], 'numeric' => 21, 'tolerance' => 0];
            }],
            'hitungan keliru' => ['HIT-01', function (&$d) {
                $d['items'][0]['e'] .= ' Jadi 6 × 3 + 2 = 21.';
            }],
            'soal kembar' => ['DUP-01', function (&$d) {
                $d['items'][] = $d['items'][0];
            }],
            'huruf opsi disebut' => ['OPS-03', function (&$d) use ($first) {
                $d['items'][$first($d, 'mcq')]['e'] .= ' Karena itu pilihan B gugur.';
            }],
            'kunci JSON salah ketik' => ['STR-02', function (&$d) {
                $d['items'][0]['pembahasan'] = 'x';
            }],
            'kunci jawaban terbit berubah' => ['REG-02', function (&$d) use ($first) {
                $i = $first($d, 'truefalse');
                $d['items'][$i]['a'] = $d['items'][$i]['a'] === 'B' ? 'S' : 'B';
            }],
            'soal terbit hilang' => ['REG-01', function (&$d) {
                array_pop($d['items']);
            }],
            'soal kurang dari standar' => ['JML-01', function (&$d) {
                $d['items'] = array_slice($d['items'], 0, 60);
            }],
        ];
    }

    #[DataProvider('bankDefects')]
    public function test_bank_defect_is_caught_with_location(string $rule, callable $plant): void
    {
        $this->sandbox();
        $this->edit(self::BANK, $plant);
        $hits = array_values(array_filter($this->newErrors(), fn ($f) => $f->rule === $rule));

        $this->assertNotEmpty($hits, $rule.' tidak menyala');
        $this->assertSame(self::BANK, str_starts_with($hits[0]->file, 'database') ? $hits[0]->file : self::BANK);
        $this->assertNotSame('', $hits[0]->where);
        $this->assertNotSame('', $hits[0]->reason);
    }

    public function test_mission_must_fail_pass_and_respect_its_limits(): void
    {
        $rules = function (callable $change) {
            $this->sandbox();
            $this->edit(self::STUDIO, $change);
            $out = array_column(array_map(fn ($f) => ['r' => $f->rule], $this->newErrors()), 'r');
            app('files')->deleteDirectory($this->root);

            return $out;
        };

        // Misi I: penggeser 1–10 dengan langkah 1, lulus di 7.
        $this->assertContains('MIS-02', $rules(function (&$d) {
            $d['topics'][0]['passes'] = [];
        }));
        $this->assertContains('MIS-03', $rules(function (&$d) {
            $d['topics'][0]['control']['max'] = 12;
        }));
        $this->assertContains('MIS-04', $rules(function (&$d) {
            $d['topics'][0]['passes'] = [7.5];
        }));
        $this->assertContains('MIS-05', $rules(function (&$d) {
            $d['topics'][0]['passes'] = range(1, 10);
        }));
        $this->assertContains('MIS-06', $rules(function (&$d) {
            $d['topics'][0]['passes'] = [7, 11];
        }));
        $this->assertContains('MIS-07', $rules(function (&$d) {
            $d['topics'][0]['passes'] = range(1, 9);
        }));
    }

    public function test_swapped_topics_and_thin_material_are_caught(): void
    {
        $this->sandbox();
        $this->edit(self::EXTRA, function (&$d) {
            [$d['topics'][0], $d['topics'][2]] = [$d['topics'][2], $d['topics'][0]];
            $d['topics'][1]['examples'] = array_slice($d['topics'][1]['examples'], 0, 1);
        });
        $rules = array_map(fn ($f) => $f->rule, $this->newErrors());

        $this->assertContains('KON-01', $rules);
        $this->assertContains('MAT-01', $rules);
    }

    public function test_sign_read_as_a_tag_is_caught(): void
    {
        $this->sandbox();
        $html = file_get_contents($this->root.'/'.self::HTML);
        $at = strpos($html, 'exp:', strpos($html, 'const POST_Q')) ?: strpos($html, '"exp"', strpos($html, 'const POST_Q'));
        $quote = strcspn($html, '\'"`', $at + 5) + $at + 5;
        file_put_contents($this->root.'/'.self::HTML, substr_replace($html, 'Berlaku untuk a<b>c. ', $quote + 1, 0));

        $this->assertContains('STR-06', array_map(fn ($f) => $f->rule, $this->newErrors()));
    }

    public function test_changed_defect_counts_as_new_even_when_old_one_is_known(): void
    {
        $a = new Finding('ALS-03', Finding::ERROR, 'S10-03', 'x.json', 'BANK-019 · alasan opsi D', 'r', 'Pembagian keliru.');
        $b = new Finding('ALS-03', Finding::ERROR, 'S10-03', 'x.json', 'BANK-019 · alasan opsi D', 'r', 'Hitungan keliru.');

        $this->assertNotSame($a->fingerprint(), $b->fingerprint());
    }

    public function test_short_but_meaningful_text_is_not_an_error(): void
    {
        foreach (['ΣF = 0', 'Enam ditambah tujuh.', 'Bukan penjumlahan.', 'x < 3'] as $ok) {
            $this->assertFalse(TextSignals::isGeneric($ok), $ok);
        }
        $this->assertTrue(TextSignals::isGeneric('Jawaban ini kurang tepat, periksa kembali konsepnya.'));
        $this->assertSame('stok <= 2', TextSignals::plain('stok <= 2'));
    }

    public function test_arithmetic_reads_indonesian_numbers_and_skips_what_it_cannot_judge(): void
    {
        foreach (['600 × 10 = 6.000 N', '9 × 0,4 = 3,6', '10 : 4 = 2,5', 'untuk x = 1: 3 × 1 − 4 = −1', '2 : 3 = 0,67'] as $ok) {
            $this->assertSame([], TextSignals::arithmetic($ok)['wrong'], $ok);
        }
        $this->assertSame(1, TextSignals::arithmetic('10 : 4 = 2,5')['checked']);
        $this->assertCount(1, TextSignals::arithmetic('Jadi 75/12 = 2,5')['wrong']);
        // Variabel, pangkat, dan persen tidak bisa dipastikan, jadi dilewati.
        foreach (['2x + 3 = 7', '5 + 3² = 14', 'a × 3 = 9', '20 / 80 = 25%'] as $skip) {
            $this->assertSame(0, TextSignals::arithmetic($skip)['checked'], $skip);
        }
    }

    public function test_baseline_update_needs_a_module_code(): void
    {
        $this->sandbox();
        $this->expectException(InvalidArgumentException::class);
        app(QualityGate::class)->useRoot($this->root)->writeBaseline([]);
    }

    public function test_mentor_upload_rules_are_unchanged(): void
    {
        // Alasan singkat tetap boleh diunggah mentor; gerbang ini hanya untuk modul resmi.
        $json = json_encode(['items' => [['t' => 0, 'y' => 'mcq', 'l' => 'C2', 'c' => 'x', 'q' => 'Soal?', 'o' => [['a', ''], ['b', 'Keliru.'], ['c', 'Keliru.']], 'a' => 'A', 'e' => 'Ya.']]]);
        $this->assertSame([], app(BankImporter::class)->validateJson($json, 3)['errors']);
    }

    public function test_command_reports_location_and_exit_code(): void
    {
        $this->artisan('nyakola:quality-check', ['codes' => ['M11-02']])->expectsOutputToContain('lolos')->assertExitCode(0);
        $this->artisan('nyakola:quality-check', ['codes' => ['S10-03'], '--strict' => true])->expectsOutputToContain('TERTAHAN')->assertExitCode(1);
        $this->artisan('nyakola:quality-check', ['codes' => ['X99-01']])->assertExitCode(2);
    }
}
