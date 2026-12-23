<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\PackageImporter;
use App\Services\PackageProgressService;
use App\Support\LearnerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pemutar modul paket: halaman NYAKOLA yang membingkai paket HTML di iframe ber-sandbox,
 * menyajikan paket beserta jembatan progres, dan menerima progres untuk disimpan ke akun.
 */
class PackagePlayerController extends Controller
{
    public function __construct(
        private PackageImporter $importer,
        private PackageProgressService $progressService,
    ) {}

    public function player(Request $request, string $slug)
    {
        $module = $this->findPackageModule($slug);
        /** @var User|null $user */
        $user = Auth::user();

        $tracksProgress = $user !== null && $user->isStudent();
        $progress = $tracksProgress
            ? UserModuleProgress::where('user_id', $user->id)->where('module_id', $module->id)->first()
            : null;

        $savedState = $progress?->package_state_json ? json_decode($progress->package_state_json, true) : null;

        return view('learn.player', [
            'module' => $module,
            'user' => $user,
            'tracksProgress' => $tracksProgress,
            'savedState' => $savedState,
            'autoGuide' => $user === null || $user->needsModuleGuide(),
            // Tautan "Ulangi" cek awal dari ringkasan modul. Tahap yang masih terkunci tetap tidak terbuka.
            'startStage' => ['cek' => 1][$request->query('tahap')] ?? null,
            'summary' => $this->progressService->summary($progress),
            'title' => $module->code.' · '.$module->title.' — NYAKOLA',
        ]);
    }

    /** Paket HTML mentah + jembatan. Disajikan dengan CSP sandbox agar terisolasi walau dibuka langsung. */
    public function package(string $slug)
    {
        $module = $this->findPackageModule($slug);
        $path = $this->importer->absolutePath((string) $module->package_path);
        abort_unless(is_file($path), 404);

        /** @var User|null $viewer */
        $viewer = Auth::user();
        $config = [
            'storeKey' => $module->package_store_key,
            'label' => $module->code.' · '.$module->title,
            'signedIn' => $viewer !== null && $viewer->isStudent(),
            'staff' => $viewer !== null && $viewer->isStaff(),
            'art' => asset('images/nyakola').'/',
            'slow' => $viewer !== null && $viewer->isStudent() && LearnerProfile::slowPace($viewer),
        ];

        $bridge = str_replace(
            '/*__CONFIG__*/ {}',
            json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG),
            (string) file_get_contents(resource_path('js/package-bridge.js'))
        );

        // Tema, alur (kunci tahap, balon maskot), dan bacaan tambahan NYAKOLA. Bacaan tambahan ada di folder extra/ di samping paket,
        // bernama sama dengan paketnya (mis. extra/hukum-newton.json). Paket tanpa file itu berjalan apa adanya.
        $theme = (string) file_get_contents(resource_path('css/package-theme.css'));
        $extra = '';
        $extraPath = dirname($path).'/extra/'.basename($path, '.html').'.json';
        if (is_file($extraPath)) {
            $data = json_decode((string) file_get_contents($extraPath), true);
            if (is_array($data)) {
                $extra = 'window.NYAKOLA_EXTRA='.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).';'
                    .(string) file_get_contents(resource_path('js/package-extra.js'));
            }
        }

        $inject = '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            .'<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">'
            .'<script>'.$bridge.'</script>'
            .'<style>#hdrAruBtn,#aruFilePick{display:none!important}</style>';

        // Disisipkan dengan posisi string (bukan preg_replace) karena isi skrip memuat $ dan \.
        $extra .= "\n".(string) file_get_contents(resource_path('js/package-flow.js'));
        $html = (string) file_get_contents($path);
        if (($pos = strripos($html, '</body>')) !== false) {
            $html = substr_replace($html, '<script>'.$extra.'</script>', $pos, 0);
        }
        // Tema diletakkan tepat sebelum </head> supaya menang atas gaya bawaan paket.
        if (($pos = stripos($html, '</head>')) !== false) {
            $html = substr_replace($html, '<style>'.$theme.'</style>', $pos, 0);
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

    public function save(Request $request, string $slug)
    {
        $module = $this->findPackageModule($slug);
        /** @var User $user */
        $user = $request->user();

        if (! $user->isStudent()) {
            return response()->json(['status' => 'preview', 'message' => 'Mode pratinjau: progres mentor/admin tidak dicatat.']);
        }

        $data = $request->validate(['state' => ['required', 'array']]);
        if (strlen((string) json_encode($data['state'])) > 300000) {
            return response()->json(['status' => 'too_large'], 413);
        }

        $progress = $this->progressService->sync($module, $user, $data['state']);

        return response()->json([
            'status' => 'ok',
            'saved_at' => now()->format('H.i'),
            'summary' => $this->progressService->summary($progress),
        ]);
    }

    private function findPackageModule(string $slug): Module
    {
        $module = Module::where('slug', $slug)->where('delivery', 'package')->firstOrFail();

        /** @var User|null $user */
        $user = Auth::user();
        $visible = $module->status === 'published'
            || ($user && ($user->isAdmin() || ($user->isMentor() && $module->author_id === $user->id)));
        abort_unless($visible, 404);

        return $module;
    }
}
