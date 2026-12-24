<?php

namespace App\Support;

use App\Models\Module;
use App\Models\User;
use App\Services\PackageImporter;
use RuntimeException;

/**
 * Alamat adegan studio dari paket modul topik. Paket disajikan dengan konfigurasi per penonton (staf, siswa,
 * mode pelan) dan boleh disimpan peramban beberapa menit, jadi alamatnya diberi kunci per penonton dan per
 * versi berkas. Tanpa kunci itu, isi untuk staf bisa terbawa ke tamu di peramban yang sama.
 */
final class PackageScene
{
    /** $topic dihitung dari 1, sama seperti alamat topik lainnya. */
    public static function url(Module $module, ?User $viewer, int $topic): string
    {
        return route('learn.player.package', [
            'slug' => $module->slug,
            'adegan' => 1,
            'topik' => $topic,
            'k' => self::viewerKey($module, $viewer),
        ]);
    }

    /**
     * Buang kunci jawaban dari paket sebelum dikirim ke peramban: soal Cek awal dan Evaluasi, soal latihan per
     * topik, dan kunci prediksi, perbandingan, serta refleksi. Adegan studio tidak memakainya; semua soal itu
     * ditampilkan dan dinilai oleh halaman NYAKOLA. Literal yang tidak terbaca dibiarkan, karena paket resmi
     * dan paket mentor sudah lolos pemeriksaan isi saat diimpor.
     */
    public static function sanitize(string $html): string
    {
        $edits = [];
        foreach (['DIAGNOSTIC_Q', 'POST_Q'] as $name) {
            if ($span = self::span($html, $name)) {
                $edits[] = [$span[0], $span[1], '[]'];
            }
        }
        if (($span = self::span($html, 'LESSONS')) && is_array($span[2])) {
            $lessons = $span[2];
            foreach ($lessons as $k => $lesson) {
                if (! is_array($lesson)) {
                    continue;
                }
                $lesson['quiz'] = [];
                unset($lesson['predAns'], $lesson['cmpAns'], $lesson['cmpExp'], $lesson['cmpWhy']);
                if (is_array($lesson['mission'] ?? null)) {
                    unset($lesson['mission']['refAns'], $lesson['mission']['refExp']);
                }
                $lessons[$k] = $lesson;
            }
            $edits[] = [$span[0], $span[1], self::js($lessons)];
        }
        if (($span = self::span($html, 'cases')) && is_array($span[2])) {
            $cases = $span[2];
            foreach ($cases as $k => $case) {
                foreach (['cmp', 'ref'] as $key) {
                    if (is_array($case[$key] ?? null)) {
                        // [tanya, opsi1, opsi2, opsi3, kunci, pembahasan, alasan...] menjadi pertanyaan dan opsinya saja.
                        $cases[$k][$key] = array_slice(array_values($case[$key]), 0, 4);
                    }
                }
            }
            $edits[] = [$span[0], $span[1], self::js($cases)];
        }

        // Diganti dari belakang supaya posisi literal sebelumnya tidak bergeser.
        usort($edits, fn (array $a, array $b) => $b[0] <=> $a[0]);
        foreach ($edits as [$start, $length, $text]) {
            $html = substr_replace($html, $text, $start, $length);
        }

        return $html;
    }

    /** @return array{0: int, 1: int, 2: mixed}|null */
    /**
     * Gambar besar yang sama di banyak paket (pose Aru, ±1 MB per paket) diganti URL berkas di public/images/paket,
     * supaya browser mengunduhnya sekali lalu menyimpannya di cache. Nama berkas = 12 huruf pertama md5 isi base64-nya.
     * Gambar yang berkasnya belum ada (misalnya di paket mentor) tetap ikut di HTML.
     */
    public static function shareImages(string $html): string
    {
        if (! preg_match_all('#data:image/png;base64,([A-Za-z0-9+/=]{20000,})#', $html, $found)) {
            return $html;
        }
        foreach (array_unique($found[1]) as $data) {
            $name = substr(md5($data), 0, 12).'.png';
            if (is_file(public_path('images/paket/'.$name))) {
                $html = str_replace('data:image/png;base64,'.$data, asset('images/paket/'.$name), $html);
            }
        }

        return $html;
    }

    private static function span(string $html, string $name): ?array
    {
        try {
            return JsLiteral::constSpan($html, $name);
        } catch (RuntimeException) {
            return null;
        }
    }

    private static function js(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
    }

    public static function viewerKey(Module $module, ?User $viewer): string
    {
        $path = app(PackageImporter::class)->absolutePath((string) $module->package_path);
        $seed = implode('|', [
            $viewer?->id ?? 'tamu',
            $viewer?->role ?? '',
            $viewer !== null && $viewer->isStudent() && LearnerProfile::slowPace($viewer) ? 'pelan' : '',
            is_file($path) ? (string) filemtime($path) : '0',
        ]);

        return substr(hash_hmac('sha256', $seed, (string) config('app.key')), 0, 12);
    }
}
