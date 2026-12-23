<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use App\Services\NyakolaSystemService;
use App\Support\Curriculum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class PublicPageController extends Controller
{
    public function home()
    {
        // Modul paket (standar terbaru) ditampilkan lebih dulu, lalu urut kelas dan kode.
        $featuredModules = Module::where('status', 'published')
            ->orderByRaw("case when delivery = 'package' then 0 else 1 end")
            ->orderBy('grade')->orderBy('code')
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

    public function modules(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();

        $publishedModules = Module::with(['chapters:id,module_id,title,order_index', 'author:id,name'])
            ->where('status', 'published')
            ->orderByRaw('grade is null')->orderBy('grade')->orderBy('code')
            ->get();

        $roadmapModules = Module::where('status', 'coming_soon')
            ->orderByRaw('grade is null')->orderBy('grade')->orderBy('code')
            ->get(['id', 'code', 'title', 'grade', 'strand', 'category', 'roadmap_votes']);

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

        $progressMap = $user && $user->isStudent()
            ? UserModuleProgress::where('user_id', $user->id)->get()->keyBy('module_id')
            : collect();

        $grade = (int) $request->query('kelas', $user?->isStudent() ? (int) $user->grade : 0);
        $strand = (string) $request->query('rumpun', '');

        return view('modules.index', [
            'publishedModules' => $publishedModules,
            'roadmapModules' => $roadmapModules,
            'pendingModules' => $pendingModules,
            'progressMap' => $progressMap,
            'user' => $user,
            'initialGrade' => array_key_exists($grade, Curriculum::GRADES) ? $grade : 0,
            'initialStrand' => array_key_exists($strand, Curriculum::STRANDS) ? $strand : '',
        ]);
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
