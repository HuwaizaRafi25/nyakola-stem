<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\QuestionItem;
use App\Models\User;
use App\Models\UserModuleProgress;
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
                'questions' => QuestionItem::whereIn('module_id', $publishedIds)->where('review_status', '!=', 'rejected')->count(),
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

        $pendingModules = collect();
        if ($user?->isAdmin()) {
            $pendingModules = Module::with(['chapters', 'author'])
                ->whereIn('status', ['pending_review', 'draft'])
                ->latest()
                ->get()
                ->reject->isArchived();
        } elseif ($user?->isMentor()) {
            $pendingModules = Module::with(['chapters', 'author'])
                ->where('author_id', $user->id)
                ->whereIn('status', ['pending_review', 'draft'])
                ->latest()
                ->get()
                ->reject->isArchived();
        }

        $progressMap = $user && $user->isStudent()
            ? UserModuleProgress::where('user_id', $user->id)->get()->keyBy('module_id')
            : collect();

        $grade = (int) $request->query('kelas', $user?->isStudent() ? (int) $user->grade : 0);
        $strand = (string) $request->query('rumpun', '');

        return view('modules.index', [
            'publishedModules' => $publishedModules,
            'pendingModules' => $pendingModules,
            'progressMap' => $progressMap,
            'user' => $user,
            'initialGrade' => array_key_exists($grade, Curriculum::GRADES) ? $grade : 0,
            'initialStrand' => array_key_exists($strand, Curriculum::STRANDS) ? $strand : '',
        ]);
    }

    public function about()
    {
        return view('tentang');
    }

    public function privacy()
    {
        return view('privasi', ['contactEmail' => (string) config('nyakola.contact_email')]);
    }
}
