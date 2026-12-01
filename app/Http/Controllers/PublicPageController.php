<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ForumThread;
use App\Models\Module;
use App\Services\NyakolaSystemService;
use Illuminate\Support\Facades\Auth;

class PublicPageController extends Controller
{
    public function home()
    {
        $featuredModules = Module::with(['chapters' => fn ($q) => $q->orderBy('order_index')])
            ->where('status', 'published')
            ->orderBy('order_index')
            ->get();

        $roadmapCount = Module::whereIn('status', ['coming_soon', 'pending_review'])->count();

        $stats = [
            'published_modules' => $featuredModules->count(),
            'total_chapters' => Chapter::count(),
            'roadmap_modules' => $roadmapCount,
            'forum_threads' => ForumThread::count(),
        ];

        return view('welcome', compact('featuredModules', 'stats'));
    }

    public function modules()
    {
        $publishedModules = Module::with(['chapters', 'author'])
            ->where('status', 'published')
            ->orderBy('order_index')
            ->get();

        $roadmapModules = Module::where('status', 'coming_soon')
            ->orderBy('order_index')
            ->get();

        $pendingCount = Module::where('status', 'pending_review')->count();

        $categories = Module::whereIn('status', ['published', 'coming_soon'])
            ->pluck('category')
            ->unique()
            ->values();

        return view('modules.index', compact(
            'publishedModules',
            'roadmapModules',
            'pendingCount',
            'categories'
        ));
    }

    public function voteModule(Module $module)
    {
        $voted = session('voted_modules', []);
        if (in_array($module->id, $voted, true)) {
            return back()->with('status', "Dukunganmu untuk modul {$module->code} sudah tercatat pada sesi ini.");
        }

        $module->increment('roadmap_votes');
        $voted[] = $module->id;
        session(['voted_modules' => $voted]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'module.roadmap_voted',
            "Pengguna memberikan dukungan prioritas pada modul {$module->code} ({$module->title}).",
            'Module',
            $module->id
        );

        return back()->with('status', "Dukunganmu untuk modul {$module->code} telah tercatat.");
    }

    public function about()
    {
        return view('tentang');
    }
}
