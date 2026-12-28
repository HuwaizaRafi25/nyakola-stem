<?php

namespace App\Services\Quality;

use App\Models\Module;
use App\Services\ExtraMaterial;
use App\Services\MissionCheck;
use App\Services\PackageImporter;
use App\Services\Quality\TextSignals as T;
use App\Support\SafeText;

/** Aturan modul topik: kelengkapan studio, misi, materi pendalaman, dan kecocokan antarbagian. */
class PackageRules
{
    /** @param \Closure(string $rule, string $level, string $file, string $where, string $reason, string $excerpt): void $add */
    public function studio(string $file, array $topics, string $html, \Closure $add): void
    {
        foreach ($topics as $k => $topic) {
            $at = 'topik '.($k + 1);
            $st = $topic['studio'] ?? [];
            $need = [
                'langkah Amati' => $st['observe'] ?? '',
                'pertanyaan tebakan' => $st['pred']['q'] ?? '',
                'Uji A' => $st['tests']['A']['desc'] ?? '',
                'Uji B' => $st['tests']['B']['desc'] ?? '',
                'pertanyaan bandingkan' => $st['cmp']['q'] ?? '',
                'penjelasan bandingkan' => $st['cmp']['exp'] ?? '',
                'tugas misi' => $st['mission']['task'] ?? '',
                'pertanyaan refleksi' => $st['ref']['q'] ?? '',
                'penjelasan refleksi' => $st['ref']['exp'] ?? '',
            ];
            // Misi pilihan menampilkan petunjuk dan hasilnya dari adegan, jadi hanya misi berpenggeser yang diperiksa di sini.
            if (($st['mission']['control']['type'] ?? '') === 'range') {
                $need['petunjuk misi'] = $st['mission']['hint'] ?? '';
                $need['kalimat berhasil misi'] = $st['mission']['success'] ?? '';
            }
            foreach ($need as $part => $text) {
                if (T::plain((string) $text) === '') {
                    $add('STU-01', Finding::ERROR, $file, $at, 'Studio belum punya '.$part.'.', $part);
                }
            }
            if ($need['Uji A'] !== '' && T::normal($need['Uji A']) === T::normal($need['Uji B'])) {
                $add('STU-02', Finding::ERROR, $file, $at, 'Uji A dan Uji B sama, jadi tidak ada yang bisa dibandingkan.', $need['Uji A']);
            }
            foreach (['pred' => 'tebakan', 'cmp' => 'bandingkan', 'ref' => 'refleksi'] as $key => $name) {
                $q = $st[$key] ?? [];
                $opts = array_map(fn ($o) => T::plain((string) $o), (array) ($q['opts'] ?? []));
                if (count(array_unique($opts)) < count($opts)) {
                    $add('STU-03', Finding::ERROR, $file, $at.', '.$name, 'Ada pilihan yang sama.', implode(' | ', $opts));
                }
                // Tebakan boleh tanpa kunci: jawabannya ditunjukkan oleh Uji A dan B.
                if ($key !== 'pred' && $opts && ! array_key_exists((int) ($q['ans'] ?? -1), $opts)) {
                    $add('STU-03', Finding::ERROR, $file, $at.', '.$name, 'Kunci jawabannya tidak ada di pilihan.', json_encode($q['ans'] ?? null));
                }
            }
            $this->texts($file, $at, $topic, $add);
        }
        // Adegan datar menulis labelnya langsung di gambar. Baris panjang adalah pustaka Three.js yang ikut di paket.
        $own = implode("\n", array_filter(explode("\n", $html), fn ($l) => strlen($l) < 60000));
        if (! preg_match('/NYAKOLA_STUDIO\s*\.\s*(label|note)\s*\(|\bfillText\s*\(|<text\b/', $own)) {
            $add('STU-04', Finding::ERROR, $file, 'adegan', 'Tidak ada label benda di adegan (NYAKOLA_STUDIO.label).', '');
        }
    }

    /**
     * Tanda "<" yang hilang atau terbaca sebagai tag sesudah dilewatkan ke pembaca platform (SafeText),
     * misalnya "a<b>c" yang bagi peramban adalah tag tebal.
     */
    public function lostText(string $file, string $at, mixed $node, \Closure $add): void
    {
        $node = (array) $node;
        array_walk_recursive($node, function ($text) use ($file, $at, $add) {
            if (! is_string($text) || str_contains($text, '<svg')) {
                return;
            }
            $read = SafeText::plain($text);
            $lost = preg_match_all('/<(?![\/a-z!])/i', $text) > substr_count($read, '<');
            preg_match_all('/<(\/?)(?:b|strong|i|em|sub|sup|code|small|u)>/i', $text, $tags);
            $open = count(array_keys($tags[1], '', true));
            if ($lost || $open !== count($tags[1]) - $open) {
                $add('STR-06', Finding::ERROR, $file, $at, 'Tanda "<" terbaca sebagai tag sehingga sebagian teks hilang, atau tag penekanannya tidak ditutup. Beri spasi sesudah "<" atau lengkapi tagnya.', mb_substr($text, 0, 160).' → '.mb_substr($read, 0, 160));
            }
        });
    }

    /** Sisa penyusunan dan hitungan yang keliru di semua teks satu bagian. */
    private function texts(string $file, string $at, array $node, \Closure $add): void
    {
        array_walk_recursive($node, function ($text) use ($file, $at, $add) {
            if (! is_string($text) || str_contains($text, '<svg')) {
                return;
            }
            if (preg_match('/\b(TODO|lorem ipsum|undefined|NaN|sedang disusun|coming soon)\b|\[object Object\]/', $text, $m)) {
                $add('MAT-04', Finding::ERROR, $file, $at, 'Teks masih memuat sisa penyusunan.', $m[0]);
            }
            foreach (T::arithmetic($text)['wrong'] as $eq) {
                $add('HIT-01', Finding::ERROR, $file, $at, 'Hitungan di teks tidak cocok dengan hasilnya.', $eq);
            }
        });
    }

    /** Nilai lulus diuji lewat MissionCheck yang dipakai server, termasuk nilai gagal dan nilai di batasnya. */
    public function missions(string $file, string $path, array $topics, PackageImporter $importer, \Closure $add): void
    {
        $studio = dirname($file).'/studio/'.basename($file, '.html').'.json';
        $data = json_decode((string) @file_get_contents(dirname($path).'/studio/'.basename($path, '.html').'.json'), true);
        if (! is_array($data['topics'] ?? null)) {
            $add('MIS-01', Finding::ERROR, $studio, 'berkas', 'Nilai lulus misi belum dibuat. Jalankan node tools/studio_pass_sets.mjs.', '');

            return;
        }
        $grader = new MissionCheck($importer);
        $module = new Module(['package_path' => $file]);

        foreach ($topics as $k => $topic) {
            $at = 'misi topik '.($k + 1);
            $control = $topic['studio']['mission']['control'] ?? [];
            $entry = $data['topics'][$k] ?? null;
            $passes = $entry['passes'] ?? null;
            if (! is_array($entry) || ! is_array($passes) || $passes === []) {
                $add('MIS-02', Finding::ERROR, $studio, $at, 'Tidak ada nilai yang lulus, jadi misinya tidak bisa diselesaikan.', '');

                continue;
            }
            if (($control['type'] ?? '') !== 'range') {
                $this->choiceMission($studio, $at, $k, $entry, $grader, $module, $add);

                continue;
            }
            foreach (['min', 'max', 'step'] as $f) {
                if (abs((float) ($entry['control'][$f] ?? INF) - (float) $control[$f]) > 1e-9) {
                    $add('MIS-03', Finding::ERROR, $studio, $at, 'Rentang di berkas nilai lulus berbeda dari paket ('.$f.'). Jalankan ulang tools/studio_pass_sets.mjs.', json_encode($entry['control'] ?? null));

                    continue 2;
                }
            }
            $min = (float) $control['min'];
            $step = (float) $control['step'];
            $grid = [];
            for ($i = 0, $n = (int) round(($control['max'] - $min) / $step); $i <= $n; $i++) {
                $grid[] = round($min + $i * $step, 8);
            }
            $ok = array_map(fn ($v) => $grader->passes($module, $k, $control, $v, false), $grid);
            $won = count(array_filter($ok));
            if ($won !== count($passes)) {
                $add('MIS-04', Finding::ERROR, $studio, $at, 'Ada nilai lulus di luar langkah penggeser, jadi siswa tidak bisa memilihnya.', json_encode($passes));
            }
            if ($won === 0) {
                continue;
            }
            if ($won === count($grid)) {
                $add('MIS-05', Finding::ERROR, $studio, $at, 'Semua nilai lulus. Misi harus bisa gagal.', json_encode($passes));
            }
            // Tepat di luar tiap rentang lulus harus gagal, termasuk bila perangkat mengaku berhasil.
            foreach ([$min - $step, $control['max'] + $step] as $outside) {
                if (MissionCheck::inRange($control, $outside) || $grader->passes($module, $k, $control, $outside, true)) {
                    $add('MIS-06', Finding::ERROR, $studio, $at, 'Nilai di luar rentang penggeser diterima server.', (string) $outside);
                }
            }
            $start = $control['start'] ?? null;
            if ($start !== null && $grader->passes($module, $k, $control, $start, false)) {
                $add('MIS-07', Finding::ERROR, $file, $at, 'Nilai awal penggeser sudah lulus, jadi misi selesai tanpa berpikir.', (string) $start);
            }
            if (count($grid) / $won < 10) {
                $add('MIS-08', Finding::SIGNAL, $file, $at, 'Hanya '.count($grid).' pilihan dengan '.$won.' yang lulus. Misi bisa selesai dengan mencoba satu per satu.', $won.'/'.count($grid));
            }
            if ($won === 1 && (end($ok) || $ok[0])) {
                $add('MIS-09', Finding::SIGNAL, $file, $at, 'Satu-satunya nilai lulus ada di ujung penggeser. Menggeser sampai habis langsung berhasil.', json_encode($passes));
            }
            $this->leak($file, $at, $passes, $topic['studio']['mission'], $add);
        }
    }

    /** Petunjuk yang menyebut nilai lulus lengkap dengan satuan atau pengaturnya membuat misi tinggal menyalin. */
    private function leak(string $file, string $at, array $passes, array $mission, \Closure $add): void
    {
        $unit = trim((string) ($mission['control']['unit'] ?? ''));
        if (count($passes) !== 1 || $unit === '') {
            return;
        }
        $v = str_replace('.', '[.,]', preg_quote((string) $passes[0], '/'));
        $text = T::plain($mission['task'].' '.$mission['hint']);
        if (preg_match('/(?<![\d.,])'.$v.'\s*'.preg_quote($unit, '/').'(?![\p{L}\d])/u', $text, $m)) {
            $add('MIS-10', Finding::SIGNAL, $file, $at, 'Tugas atau petunjuk memuat angka yang sama dengan jawaban misi. Pastikan itu bukan bocoran.', $m[0]);
        }
    }

    private function choiceMission(string $studio, string $at, int $k, array $entry, MissionCheck $grader, Module $module, \Closure $add): void
    {
        $kind = $entry['control']['kind'] ?? null;
        if (($entry['control']['type'] ?? '') !== 'custom' || ! in_array($kind, ['number', 'set', 'tuple'], true)) {
            $add('MIS-03', Finding::ERROR, $studio, $at, 'Bentuk pengatur di berkas nilai lulus tidak cocok dengan misi pilihan di paket.', json_encode($entry['control'] ?? null));

            return;
        }
        foreach ($entry['passes'] as $pass) {
            if (! $grader->passes($module, $k, ['type' => 'custom'], $pass, true)) {
                $add('MIS-04', Finding::ERROR, $studio, $at, 'Pilihan lulus ini ditolak penilai server.', json_encode($pass));
            }
            if ($grader->passes($module, $k, ['type' => 'custom'], $pass, false)) {
                $add('MIS-06', Finding::ERROR, $studio, $at, 'Pilihan diterima walau adegan belum menyatakan selesai.', json_encode($pass));
            }
        }
        // Tetangga terdekat tiap pilihan lulus: ubah satu keputusan. Setidaknya satu harus gagal.
        $fails = 0;
        foreach ($entry['passes'] as $pass) {
            foreach (array_keys((array) $pass) as $i) {
                foreach ([-1, 1] as $d) {
                    $near = is_array($pass) ? array_replace($pass, [$i => max(0, $pass[$i] + $d)]) : $pass + $d;
                    $fails += $near !== $pass && ! $grader->passes($module, $k, ['type' => 'custom'], $near, true) ? 1 : 0;
                }
            }
        }
        if ($fails === 0) {
            $add('MIS-05', Finding::ERROR, $studio, $at, 'Tidak ada pilihan di sekitar jawaban yang gagal. Misi harus bisa gagal.', json_encode($entry['passes']));
        }
    }

    public function extra(string $file, ?string $json, int $topicCount, ExtraMaterial $extra, \Closure $add): array
    {
        if ($json === null) {
            $add('MAT-01', Finding::ERROR, $file, 'berkas', 'Materi pendalaman belum ada.', '');

            return [];
        }
        // Modul bab memakai "chapters" dengan bentuk isi yang sama.
        $raw = json_decode($json, true);
        if (is_array($raw) && isset($raw['chapters']) && ! isset($raw['topics'])) {
            $json = (string) json_encode(['topics' => $raw['chapters']]);
        }
        $r = $extra->validate($json, $topicCount);
        // Bab modul bab punya materi utama di luar berkas ini, jadi standar modul topik hanya menjadi isyarat di sana.
        $native = isset($raw['chapters']);
        foreach ($r['errors'] as $e) {
            $add('MAT-01', Finding::ERROR, $file, 'isi', $e, '');
        }
        foreach ($r['warnings'] as $e) {
            $native ? $add('MAT-06', Finding::SIGNAL, $file, 'isi', $e, '') : $add('MAT-01', Finding::ERROR, $file, 'isi', $e, '');
        }
        $seen = [];
        foreach ($r['data']['topics'] ?? [] as $k => $t) {
            $at = 'topik '.($k + 1);
            $this->texts($file, $at, $t, $add);
            foreach ($t['sections'] as $i => $s) {
                foreach ($s['p'] as $p) {
                    $n = T::normal($p);
                    if (isset($seen[$n])) {
                        $add('MAT-02', Finding::ERROR, $file, $at.', bagian '.($i + 1), 'Paragraf ini sama dengan '.$seen[$n].'.', mb_substr($n, 0, 160));
                    }
                    $seen[$n] ??= $at.', bagian '.($i + 1);
                }
                $body = implode(' ', $s['p']);
                if (count(T::words($body)) < 20 && ! T::hasReasoning($body)) {
                    $add('MAT-03', Finding::SIGNAL, $file, $at.', bagian '.($i + 1), 'Bagian ini belum menjawab "mengapa": tidak ada sebab, perbandingan, atau hitungan.', mb_substr(T::plain($body), 0, 160));
                }
            }
            foreach ($t['examples'] as $i => $ex) {
                if (count($ex['steps']) < 2) {
                    $add('MAT-05', Finding::SIGNAL, $file, $at.', contoh '.($i + 1), 'Contoh hanya punya satu langkah.', T::plain($ex['q']));
                }
            }
        }

        return $r['data']['topics'] ?? [];
    }

    /**
     * Kecocokan materi, bacaan, soal, dan studio memakai kosakata. Tiap bagian topik k harus paling mirip
     * dengan materi topik k. Ini menangkap isi yang tertukar atau salah tempat, bukan menilai kebenarannya.
     */
    public function consistency(array $topics, array $extra, array $questions, array $files, \Closure $add): void
    {
        $flat = function ($node) {
            $out = [];
            array_walk_recursive($node, function ($v) use (&$out) {
                is_string($v) && ! str_contains($v, '<svg') && $out[] = $v;
            });

            return T::stems(implode(' ', $out));
        };
        $base = array_map(fn ($t) => $flat(array_diff_key($t, ['studio' => 1, 'svg' => 1])), $topics);
        $groups = [
            'studio' => [$files['html'], array_map(fn ($t) => $flat(array_diff_key($t['studio'] ?? [], ['aru' => 1])), $topics)],
            'bacaan' => [$files['extra'], array_map(fn ($t) => $flat($t), $extra)],
            'soal' => [$files['bank'], array_map(fn ($k) => $flat(array_map(
                fn ($q) => [$q['stem'], $q['explanation'], array_column($q['options'], 'text')],
                array_values(array_filter($questions, fn ($q) => $q['topic'] === $k))
            )), array_keys($topics))],
        ];
        // Kata yang ada di materi semua topik (nama tokoh, tempat, istilah umum modul) tidak membedakan topik.
        $common = count($base) > 1 ? array_intersect_key(...$base) : [];
        $own = array_map(fn ($b) => array_diff_key($b, $common), $base);
        foreach ($groups as $name => [$file, $parts]) {
            foreach ($parts as $k => $part) {
                if (! isset($base[$k]) || $part === []) {
                    continue;
                }
                $sim = array_map(fn ($b) => T::similarity(array_diff_key($part, $common), $b), $own);
                $best = array_search(max($sim), $sim, true);
                if ($best !== $k && $sim[$best] > 1.5 * $sim[$k]) {
                    $add('KON-01', Finding::ERROR, $file, $name.' topik '.($k + 1), sprintf('Isinya lebih cocok dengan materi topik %d (%.2f) daripada topiknya sendiri (%.2f). Periksa apakah tertukar.', $best + 1, $sim[$best], $sim[$k]), '');
                } elseif ($best !== $k) {
                    $add('KON-02', Finding::SIGNAL, $file, $name.' topik '.($k + 1), sprintf('Kosakatanya sedikit lebih dekat ke topik %d (%.2f) daripada topiknya sendiri (%.2f).', $best + 1, $sim[$best], $sim[$k]), '');
                }
            }
        }
        // Istilah di glosarium harus dipakai lagi di bacaan, studio, atau soal topik yang sama.
        foreach ($topics as $k => $t) {
            $used = ($groups['studio'][1][$k] ?? []) + ($groups['bacaan'][1][$k] ?? []) + ($groups['soal'][1][$k] ?? []);
            foreach ((array) ($t['glossary'] ?? []) as $g) {
                $term = T::stems((string) ($g[0] ?? ''));
                if ($term !== [] && array_intersect_key($term, $used) === []) {
                    $add('KON-03', Finding::SIGNAL, $files['html'], 'istilah topik '.($k + 1), 'Istilah ini tidak muncul lagi di bacaan, studio, atau soal topiknya.', T::plain($g[0]));
                }
            }
        }
    }
}
