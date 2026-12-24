<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Services\PackageImporter;
use App\Support\LearnerProfile;
use App\Support\PackageScene;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Paket HTML modul topik. Isinya (materi, soal, misi) dibaca server saat impor; paket hanya disajikan sebagai
 * adegan Studio NYAKOLA di iframe ber-sandbox. Progres tidak pernah diterima dari paket: langkah belajar ditulis
 * server lewat TopicStepController.
 */
class PackagePlayerController extends Controller
{
    public function __construct(private PackageImporter $importer) {}

    /**
     * Alamat lama pemutar paket. Modul topik kini dipelajari di halaman NYAKOLA (bab, studio, Cek awal, Evaluasi),
     * jadi tautan lama diarahkan ke ringkasan modulnya.
     */
    public function player(string $slug)
    {
        $module = $this->findPackageModule($slug);

        return redirect()->route('learn.overview', $module->slug);
    }

    /**
     * Adegan studio dari paket, untuk iframe Studio NYAKOLA (alamatnya dari PackageScene::url). Paket disajikan
     * dengan CSP sandbox, tanpa kunci jawaban, dan hanya menampilkan kartu studionya; langkah belajar dan
     * penilaian ada di halaman NYAKOLA.
     */
    public function package(Request $request, string $slug)
    {
        $module = $this->findPackageModule($slug);
        $path = $this->importer->absolutePath((string) $module->package_path);
        abort_unless(is_file($path), 404);
        $topic = (int) $request->query('topik', '1');
        abort_unless($topic >= 1 && $topic <= max(1, count($module->topicTitles())), 404);

        /** @var User|null $viewer */
        $viewer = Auth::user();
        $config = [
            'topic' => $topic - 1,
            'origin' => $request->getSchemeAndHttpHost(),
            // Siswa yang memilih belajar pelan mendengar Aru sedikit lebih lambat.
            'slow' => $viewer !== null && $viewer->isStudent() && LearnerProfile::slowPace($viewer),
        ];
        $scene = str_replace(
            '/*__SCENE__*/ {}',
            json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG),
            (string) file_get_contents(resource_path('js/package-scene.js'))
        );

        // Gaya Studio NYAKOLA (toon, kontur, panggung, label) harus jalan sebelum three.js di paket, dan penyimpanan
        // pengganti harus ada sebelum skrip paket membaca progres lamanya, jadi keduanya diletakkan paling awal di <head>.
        $inject = '<script>'.file_get_contents(public_path('js/nyakola-studio-look.js')).'</script>'
            .'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            .'<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">'
            .'<script>'.$scene.'</script>';
        $style = '<style>'.file_get_contents(resource_path('css/package-theme.css'))
            ."\n".file_get_contents(resource_path('css/package-scene.css')).'</style>';

        // Disisipkan dengan posisi string (bukan preg_replace) karena isi skrip memuat $ dan \.
        $html = PackageScene::shareImages(PackageScene::sanitize((string) file_get_contents($path)));
        if (($pos = stripos($html, '</head>')) !== false) {
            $html = substr_replace($html, $style, $pos, 0); // tema menang atas gaya bawaan paket
        }
        $html = preg_match('/<head[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)
            ? substr_replace($html, $inject, $m[0][1] + strlen($m[0][0]), 0)
            : $inject.$html;

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Security-Policy' => 'sandbox allow-scripts allow-modals',
            'Cache-Control' => 'private, max-age=300',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function findPackageModule(string $slug): Module
    {
        $module = Module::where('slug', $slug)->where('delivery', 'package')->firstOrFail();

        abort_unless($module->isOpenTo(Auth::user()), 404);

        return $module;
    }
}
