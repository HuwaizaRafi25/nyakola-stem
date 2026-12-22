<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\User;
use App\Services\NyakolaSystemService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PublicPageController extends Controller
{
    public function home()
    {
        $featuredModules = Module::with(['chapters' => fn ($q) => $q->orderBy('order_index')])
            ->where('status', 'published')
            ->orderBy('order_index')
            ->get();

        $stats = Cache::remember('nyakola_landing_stats', 60, function () use ($featuredModules) {
            $publishedIds = $featuredModules->pluck('id');

            return [
                'published_modules' => $featuredModules->count(),
                'total_chapters' => Chapter::whereIn('module_id', $publishedIds)->count(),
                'roadmap_modules' => Module::whereIn('status', ['coming_soon', 'pending_review'])->count(),
                'forum_threads' => ForumThread::count(),
            ];
        });

        $latestThreads = ForumThread::select('id', 'slug', 'title')
            ->where('is_locked', false)
            ->latest()
            ->limit(3)
            ->get();

        return view('welcome', compact('featuredModules', 'stats', 'latestThreads'));
    }

    public function modules()
    {
        /** @var User|null $user */
        $user = Auth::user();

        $publishedModules = Module::with(['chapters', 'author'])
            ->where('status', 'published')
            ->orderBy('order_index')
            ->get();

        $roadmapModules = Module::where('status', 'coming_soon')
            ->orderBy('order_index')
            ->get();

        $pendingModules = collect();
        if ($user?->isAdmin()) {
            $pendingModules = Module::with(['chapters', 'author'])
                ->whereIn('status', ['pending_review', 'draft'])
                ->latest()
                ->get();
        } elseif ($user?->isMentor()) {
            $pendingModules = Module::with(['chapters', 'author'])
                ->where('author_id', $user->id)
                ->whereIn('status', ['pending_review', 'draft'])
                ->latest()
                ->get();
        }

        $pendingCount = Module::where('status', 'pending_review')->count();

        $categories = $publishedModules->pluck('category')
            ->merge($roadmapModules->pluck('category'))
            ->merge($pendingModules->pluck('category'))
            ->unique()
            ->values();

        return view('modules.index', compact(
            'publishedModules',
            'roadmapModules',
            'pendingModules',
            'pendingCount',
            'categories',
            'user'
        ));
    }

    public function voteModule(Module $module)
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user?->isStaff()) {
            return back()->with('status', 'Fitur dukungan prioritas diperuntukkan bagi pelajar.');
        }

        if ($module->status !== 'coming_soon') {
            return back()->with('status', 'Hanya modul pada peta jalan (Segera Hadir) yang dapat didukung.');
        }

        $voted = session('voted_modules', []);
        if (in_array($module->id, $voted, true)) {
            return back()->with('status', "Dukunganmu untuk modul {$module->code} sudah tercatat pada sesi ini.");
        }

        $module->increment('roadmap_votes');
        $voted[] = $module->id;
        session(['voted_modules' => $voted]);

        NyakolaSystemService::logActivity(
            $user,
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
