<?php

namespace App\Services;

use App\Models\Module;
use App\Support\PackageContent;
use App\Support\SafeText;
use App\Support\TrialReading;

/**
 * Jawaban Bara saat Gemini belum aktif atau sedang tidak bisa dihubungi.
 *
 * Maksud pertanyaan dikenali dari kata kuncinya, lalu dijawab dari isi topik atau bab yang sudah diperiksa tim.
 * Petunjuk misi, kunci, dan pembahasan sengaja tidak dipakai supaya Bara menuntun, bukan memberi jawaban.
 */
class BaraFallback
{
    private const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI'];

    /** Langkah studio (label dari nyakola-topic-studio.js) => apa yang dikerjakan siswa. */
    private const STEPS = [
        'Baca dulu' => 'baca materi topik ini, lalu kembali ke studio',
        'Amati' => 'amati adegannya, pilih tebakanmu, lalu mulai Uji A',
        'Coba' => 'jalankan uji yang sedang terbuka dan catat angka di bawah adegan',
        'Bandingkan' => 'bandingkan angka Uji A dan Uji B, lalu pilih kesimpulan yang paling cocok',
        'Misi' => 'atur nilainya sampai semua batas misi terpenuhi, lalu tekan "Periksa misiku"',
        'Refleksi' => 'jawab satu pertanyaan refleksi, lalu lanjut ke soal latihan',
    ];

    /** Jawaban untuk modul topik, dari topik yang sedang dibuka di studio. */
    public function topic(Module $module, string $message, array $state): string
    {
        $t = $this->context($module, $state);
        $q = mb_strtolower($message);
        $where = "Topik {$t['roman']} · {$t['title']}";

        if ($this->isGreeting($q)) {
            return "Halo! Aku Bara, teman belajarmu di modul {$module->title}. Sekarang kamu di {$where}. Kamu bisa menanyakan inti topiknya, rumusnya, beda Uji A dan Uji B, atau cara menyelesaikan misi. Mau mulai dari mana?";
        }
        if ($this->asksForKey($q)) {
            return $this->refuseKey();
        }
        if (($term = $this->glossaryTerm($q, $t['glossary'])) !== null) {
            return "{$term[0]}: {$term[1]} Coba cari di adegan studio, bagian mana yang menunjukkan hal itu?";
        }
        if (preg_match('/\b(misi\w*|lulus|target\w*|batas\w*)\b/u', $q) && $t['mission'] !== '') {
            return "Misinya: {$t['mission']} Tulis dulu setiap batas yang harus dipenuhi, lalu ubah nilainya sedikit demi sedikit sambil membaca angka di bawah adegan. Batas mana yang paling sulit kamu penuhi sekarang?";
        }
        if (preg_match('/uji a\b.*(uji )?b\b/u', $q) || preg_match('/\b(beda\w*|berbeda|perbedaan\w*|banding\w*)\b/u', $q)) {
            return $this->compareTests($t);
        }
        if (preg_match('/\b(tujuan\w*|manfaat\w*|guna\w*|untuk apa|buat apa|kenapa harus|mengapa harus)\b/u', $q)) {
            return $this->join([
                $t['goal'] !== '' ? "Setelah {$where}, kamu diharapkan bisa: ".$this->sentence($t['goal']) : "Tujuan {$where} adalah memahami bahwa ".$this->sentence($t['takeaway']),
                'Uji A dan Uji B memberi buktinya, lalu misi memeriksa apakah kamu bisa memakainya sendiri.',
                'Bagian mana yang sudah terasa jelas buatmu?',
            ]);
        }
        if ($this->asksSimpler($q)) {
            return $this->join([
                $t['life'] !== '' ? "Bayangkan ini: {$t['life']}" : ($t['hook'] !== '' ? "Bayangkan ini: {$t['hook']}" : ''),
                $t['takeaway'] !== '' ? 'Singkatnya: '.$this->sentence($t['takeaway']) : '',
                'Coba ceritakan ulang dengan kata-katamu sendiri. Bagian mana yang masih mengganjal?',
            ]);
        }
        if ($this->asksAbout($q)) {
            return $this->join([
                "Ini {$where}.",
                $t['summary'],
                $t['story'] !== '' ? "Di studio, kasusnya begini: {$t['story']}" : '',
                'Menurutmu, apa yang akan berubah saat uji dijalankan?',
            ]);
        }
        if (preg_match('/rumus|hitung|persamaan|formula/u', $q) && $t['formula'] !== '') {
            return "Rumus kunci {$where} adalah {$t['formula']}. {$t['formula_desc']} Coba pakai rumus itu pada angka di bawah adegan studio. Apakah hasil hitunganmu sama dengan angka yang tampil?";
        }
        if (preg_match('/\b(langkah\w*|selanjutnya|habis ini|setelah ini|mulai dari mana|ngapain|harus apa|cara pakai)\b/u', $q)) {
            $step = is_string($state['langkah'] ?? null) ? $state['langkah'] : '';

            return isset(self::STEPS[$step])
                ? "Kamu sedang di langkah {$step}. Yang perlu kamu lakukan: ".self::STEPS[$step].'. Ada bagian dari langkah ini yang belum jelas?'
                : 'Urutannya: amati adegan, jalankan Uji A dan Uji B, bandingkan hasilnya, selesaikan misi, lalu refleksi. Kamu sudah sampai langkah yang mana?';
        }
        if (preg_match('/\b(hasil\w*|angka\w*|nilai\w*|uji|percobaan\w*|data|arti\w*|maksud\w*)\b/u', $q)) {
            return $this->readResults($t);
        }

        return $this->byWording($t, $where, $q);
    }

    /** Isi topik yang sedang dibuka siswa, untuk instruksi Gemini. Petunjuk misi dan kunci tidak disertakan. */
    public function promptContext(Module $module, array $state): string
    {
        $t = $this->context($module, $state);
        $rows = array_filter([
            'Gagasan utama' => $t['big_idea'],
            'Rumus' => trim($t['formula'].' '.$t['formula_desc']),
            'Kasus di studio' => $t['story'],
            'Uji A' => $t['tests']['A'],
            'Uji B' => $t['tests']['B'],
            'Hasil Uji A siswa' => $t['uji']['A'],
            'Hasil Uji B siswa' => $t['uji']['B'],
            'Misi' => $t['mission'],
            'Salah paham yang sering muncul' => $t['misconception'],
            'Intisari' => $t['takeaway'],
        ]);

        return "Topik {$t['roman']} · {$t['title']}. ".collect($rows)->map(fn ($v, $k) => "$k: {$v}")->implode(' | ');
    }

    /** Maksud umum di modul bab. Null bila pertanyaannya lebih cocok dijawab dari angka studio modul itu. */
    public function chapter(Module $module, string $message): ?string
    {
        $q = mb_strtolower($message);
        if ($this->isGreeting($q)) {
            return "Halo! Aku Bara, teman belajarmu di modul {$module->title}. Kamu bisa menanyakan konsep di modul ini, cara mencapai target misi, arti kurva, atau perubahan angka saat menggeser slider di studio ini. Bagian mana yang paling membuatmu penasaran sekarang?";
        }
        if ($this->asksForKey($q)) {
            return $this->refuseKey();
        }
        $chapters = $module->chapters->sortBy('order_index')->values();
        if ($chapters->isEmpty()) {
            return null;
        }
        if (preg_match('/\btujuan\w*\b|\bmanfaat\w*|untuk apa|buat apa/u', $q)) {
            $goals = array_values(array_filter((array) $module->learning_goals_json, 'is_string'));

            return $this->join([
                $goals ? 'Setelah modul ini kamu bisa: '.$this->sentence(implode('; ', array_map(fn ($g) => rtrim($g, '. '), $goals))) : 'Yang dituju modul ini: '.$this->sentence((string) $module->summary),
                'Studio dan misinya dipakai untuk membuktikan hal itu dengan angkamu sendiri. Bagian mana yang ingin kamu pahami dulu?',
            ]);
        }
        if ($this->asksAbout($q)) {
            return $this->join([
                "Ini modul {$module->title}.", $this->sentence((string) $module->summary),
                'Babnya berurutan: '.$chapters->pluck('title')->implode('; ').'. Bab mana yang ingin kamu bahas?',
            ]);
        }
        if ($this->asksSimpler($q)) {
            // Bab yang katanya paling banyak disebut di pertanyaan; tanpa kecocokan, bab pertama.
            $chapter = $chapters->sortByDesc(fn ($c) => count(array_intersect($this->words($q), $this->words($c->title.' '.$c->key_takeaway))))->first();

            return $this->join([
                $chapter->local_analogy ? 'Bayangkan ini: '.$this->sentence(PackageContent::plain($chapter->local_analogy)) : '',
                $chapter->key_takeaway ? 'Singkatnya: '.$this->sentence(PackageContent::plain($chapter->key_takeaway)) : '',
                'Coba ceritakan ulang dengan kata-katamu sendiri. Bagian mana yang masih mengganjal?',
            ]);
        }

        return null;
    }

    private function isGreeting(string $q): bool
    {
        return preg_match('/\b(siapa kamu|kamu siapa|kenalan)\b/u', $q) === 1
            || (count($this->tokens($q)) <= 4 && preg_match('/^\W*(halo|hai|hi|hei|assalamualaikum|selamat (pagi|siang|sore|malam)|pagi|siang|sore|malam)\b/u', $q) === 1);
    }

    private function asksForKey(string $q): bool
    {
        return preg_match('/kunci jawaban|bocor|(kasih|beri|minta|apa) (tahu )?jawaban|jawabannya (apa|yang mana)/u', $q) === 1;
    }

    private function refuseKey(): string
    {
        return 'Aku tidak memberi jawabannya langsung, karena nanti kamu kehilangan bagian yang paling berguna. Ceritakan dulu pilihan yang kamu pertimbangkan dan alasannya, lalu kita periksa alasannya bersama. Pilihan mana yang paling masuk akal menurutmu?';
    }

    private function asksSimpler(string $q): bool
    {
        return preg_match('/sederhana|simpel|gampang|perumpamaan|analogi|ibarat|bingung|(belum|nggak|gak|ga|tidak|kurang) (paham|ngerti|mengerti|jelas)|jelaskan (lagi|ulang)/u', $q) === 1;
    }

    private function asksAbout(string $q): bool
    {
        return preg_match('/tentang apa|bahas apa|membahas|apa ini|ini apa|(materi|topik|modul|studio|bab)( ini)? (tentang|apa)|\binti\w*\b|ringkas|rangkum/u', $q) === 1;
    }

    private function compareTests(array $t): string
    {
        $parts = [];
        foreach (['A', 'B'] as $which) {
            $parts[] = $t['tests'][$which] !== '' ? "Uji {$which}: ".$this->sentence($t['tests'][$which]) : '';
            $parts[] = $t['uji'][$which] !== '' ? "Hasil Uji {$which}-mu: ".$this->sentence($t['uji'][$which]) : '';
        }
        $missing = array_keys(array_filter($t['uji'], fn ($v) => $v === ''));
        $parts[] = $missing
            ? 'Jalankan Uji '.implode(' dan Uji ', $missing).' dulu supaya kamu punya angka untuk dibandingkan. Menurutmu, angka mana yang akan berubah?'
            : 'Cari satu hal yang sengaja diubah di antara keduanya, lalu lihat angka mana yang ikut berubah. Apa hubungan keduanya?';

        return $this->join($parts);
    }

    private function readResults(array $t): string
    {
        if ($t['uji']['A'] === '' && $t['uji']['B'] === '') {
            return 'Belum ada hasil uji yang bisa kita baca. Jalankan Uji A dulu, lalu tanyakan lagi angka yang membuatmu penasaran. Sebelum menekan tombolnya, apa tebakanmu?';
        }

        return $this->join([
            $t['uji']['A'] !== '' ? 'Hasil Uji A-mu: '.$this->sentence($t['uji']['A']) : '',
            $t['uji']['B'] !== '' ? 'Hasil Uji B-mu: '.$this->sentence($t['uji']['B']) : '',
            $t['takeaway'] !== '' ? 'Hubungkan dengan inti topik ini: '.$this->sentence($t['takeaway']) : '',
            'Angka mana yang paling jelas menunjukkan hal itu?',
        ]);
    }

    /** Tanpa maksud yang dikenali: cari bagian isi topik yang paling banyak menyebut kata di pertanyaan siswa. */
    private function byWording(array $t, string $where, string $q): string
    {
        $words = $this->words($q);
        $best = '';
        $hits = 0;
        foreach ([$t['big_idea'], $t['misconception'], $t['formula_desc'], $t['limit'], $t['story'], $t['hook'], $t['life'], ...$t['worked']] as $text) {
            $score = count(array_intersect($words, $this->words($text)));
            if ($score > $hits) {
                [$best, $hits] = [$text, $score];
            }
        }
        if ($best !== '') {
            return "Bagian materi yang paling dekat dengan pertanyaanmu: {$best} Apakah itu yang kamu maksud, atau ada kata yang ingin kamu perjelas?";
        }

        return "Aku belum menemukan jawabannya di materi {$where}. Coba sebut istilah, angka, atau langkah yang kamu maksud, misalnya \"apa itu ".($t['glossary'][0][0] ?? 'rumusnya').'" atau "beda Uji A dan Uji B". Kalau pertanyaannya lebih luas, tanyakan di Balai Karsa supaya mentor dan teman bisa ikut menjawab.';
    }

    /** @return array{0: string, 1: string}|null istilah yang disebut siswa, hanya untuk pertanyaan arti */
    private function glossaryTerm(string $q, array $glossary): ?array
    {
        if (! preg_match('/\b(apa itu|apa sih|arti\w*|maksud\w*|pengertian|definisi|istilah)\b/u', $q)) {
            return null;
        }
        foreach ($glossary as $row) {
            // "Kelembaman (Inersia)" dikenali dari kedua namanya.
            foreach (preg_split('/[()\/,]+/u', mb_strtolower($row[0])) as $name) {
                $name = trim($name);
                if (mb_strlen($name) >= 3 && preg_match('/\b'.preg_quote($name, '/').'/u', $q)) {
                    return $row;
                }
            }
        }

        return null;
    }

    private function context(Module $module, array $state): array
    {
        $chapters = $module->chapters->sortBy('order_index')->values();
        $k = max(1, min(max(1, $chapters->count()), (int) (is_scalar($state['topik'] ?? null) ? $state['topik'] : 1))) - 1;
        $chapter = $chapters->get($k);
        $c = $chapter?->content() ?? [];
        $plain = fn ($v) => is_string($v) ? trim(PackageContent::plain($v)) : '';
        $goals = array_values((array) $module->learning_goals_json);

        return [
            'roman' => self::ROMAN[$k] ?? (string) ($k + 1),
            'title' => (string) $chapter?->title,
            'summary' => $plain($module->topics_json[$k]['summary'] ?? null) ?: $plain($c['big_idea'] ?? null),
            // Tujuan ditulis satu per topik; bila jumlahnya berbeda, tidak dipasangkan.
            'goal' => count($goals) === $chapters->count() ? $plain($goals[$k] ?? null) : '',
            'life' => $this->everyday($module, $k),
            'glossary' => array_values(array_filter(array_map(fn ($g) => is_array($g) ? [$plain($g[0] ?? null), $plain($g[1] ?? null)] : ['', ''], (array) ($c['glossary'] ?? [])), fn ($g) => $g[0] !== '')),
            'worked' => array_map($plain, (array) ($c['worked'] ?? [])),
            'mission' => $plain($c['studio']['mission']['task'] ?? null),
            'tests' => ['A' => $plain($c['studio']['tests']['A']['desc'] ?? null), 'B' => $plain($c['studio']['tests']['B']['desc'] ?? null)],
            'uji' => ['A' => $this->trialText($module, $k, $state['uji_a'] ?? null), 'B' => $this->trialText($module, $k, $state['uji_b'] ?? null)],
        ] + array_map($plain, array_intersect_key($c, array_flip(['hook', 'big_idea', 'formula', 'formula_desc', 'misconception', 'limit', 'story', 'takeaway'])))
          + array_fill_keys(['hook', 'big_idea', 'formula', 'formula_desc', 'misconception', 'limit', 'story', 'takeaway'], '');
    }

    /** Kaitan sehari-hari dari materi pendalaman topik. */
    private function everyday(Module $module, int $k): string
    {
        $path = app(ExtraMaterial::class)->path($module);
        $extra = $path && is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $life = $extra['topics'][$k]['life'] ?? '';

        return is_string($life) ? trim(PackageContent::plain($life)) : '';
    }

    /** Hasil uji sebagai satu kalimat. Studio mengirim {read, summary: {label: nilai}}; teks biasa juga diterima. */
    private function trialText(Module $module, int $k, mixed $value): string
    {
        if (is_array($value)) {
            $read = is_scalar($value['read'] ?? null) ? trim((string) $value['read']) : '';
            $rows = $value['summary'] ?? ($read === '' ? $value : []);
            $reading = TrialReading::of($module, $k, $rows);
            $value = $read ?: $reading['read'] ?: collect($reading['summary'])->map(fn ($v, $label) => $label.': '.$v)->implode(', ');
        }

        return is_scalar($value) ? mb_substr(trim(SafeText::inline((string) $value, [])), 0, 240) : '';
    }

    private function sentence(string $text): string
    {
        $text = trim($text);

        return $text === '' || preg_match('/[.!?]$/u', $text) ? $text : $text.'.';
    }

    private function join(array $parts): string
    {
        return implode(' ', array_filter(array_map('trim', $parts)));
    }

    /** @return list<string> */
    private function tokens(string $text): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(PackageContent::plain($text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /** Kata yang membawa makna: minimal empat huruf dan bukan kata umum. @return list<string> */
    private function words(string $text): array
    {
        $common = ['yang', 'dengan', 'untuk', 'dari', 'pada', 'adalah', 'karena', 'kenapa', 'mengapa', 'bagaimana', 'gimana', 'apakah', 'bisa', 'tidak',
            'lebih', 'saat', 'kalau', 'jika', 'maka', 'akan', 'sudah', 'juga', 'atau', 'saja', 'tetapi', 'dalam', 'kamu', 'jelaskan', 'tolong', 'bara', 'modul', 'topik', 'dong'];

        return array_values(array_unique(array_filter($this->tokens($text), fn ($w) => mb_strlen($w) >= 4 && ! in_array($w, $common, true))));
    }
}
