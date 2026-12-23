<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\PackageImporter;
use App\Services\PackageProgressService;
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

    public function player(string $slug)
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

        $config = [
            'storeKey' => $module->package_store_key,
            'label' => $module->code.' · '.$module->title,
            'signedIn' => Auth::check() && Auth::user()->isStudent(),
        ];

        $bridge = str_replace(
            '/*__CONFIG__*/ {}',
            json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG),
            (string) file_get_contents(resource_path('js/package-bridge.js'))
        );

        $inject = '<script>'.$bridge.'</script>'
            .'<style>#hdrAruBtn,#aruFilePick{display:none!important}</style>';

        $html = (string) file_get_contents($path);
        $html = preg_match('/<head[^>]*>/i', $html)
            ? preg_replace('/<head[^>]*>/i', '$0'.$inject, $html, 1)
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
