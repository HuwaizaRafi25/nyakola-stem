<?php

namespace App\Http\Controllers;

use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\Module;
use App\Models\StudySession;
use App\Services\Gamification;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ForumController extends Controller
{
    /** Batas tetes dari membalas per hari, agar balasan asal-asalan tidak menguntungkan. */
    private const DAILY_REPLY_REWARDS = 5;

    public function index(Request $request)
    {
        $activeCategorySlug = $request->query('tema');
        $search = trim((string) $request->query('cari', ''));
        $moduleSlug = (string) $request->query('modul', '');
        $filterModule = $moduleSlug !== '' ? Module::where('slug', $moduleSlug)->first() : null;
        $statuses = ['menunggu' => 'Menunggu jawaban', 'diperiksa' => 'Diperiksa mentor'];
        if (Auth::user()?->isMentor()) {
            $statuses['perlu-diperiksa'] = 'Perlu diperiksa mentor';
        }
        $activeStatus = $request->query('status');
        $activeStatus = is_string($activeStatus) && isset($statuses[$activeStatus]) ? $activeStatus : null;

        // Satu aturan untuk daftar dan angka di sidebar. Angka tiap kelompok mengikuti filter lain yang aktif,
        // sehingga selalu sama dengan jumlah pertanyaan yang muncul saat pilihan itu ditekan.
        $filter = function ($query, ?string $category, ?string $status) use ($filterModule, $search) {
            return $query
                ->when($category, fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $category)))
                ->when($filterModule, fn ($q) => $q->where('module_id', $filterModule->id))
                ->when($status === 'menunggu', fn ($q) => $q->doesntHave('replies'))
                ->when($status === 'diperiksa', fn ($q) => $q->mentorChecked())
                ->when($status === 'perlu-diperiksa', fn ($q) => $q->needsMentorCheck())
                ->when($search !== '', fn ($q) => $q->where(
                    fn ($w) => $w->where('title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%")
                ));
        };

        $categories = ForumCategory::withCount(['threads' => fn ($q) => $filter($q, null, $activeStatus)])->orderBy('order_index')->get();
        $statusCounts = [];
        foreach (array_keys($statuses) as $status) {
            $statusCounts[$status] = $filter(ForumThread::query(), $activeCategorySlug, $status)->count();
        }

        $query = $filter(ForumThread::with(['category', 'user', 'module']), $activeCategorySlug, $activeStatus)
            ->withAnswerStatus()
            ->orderByDesc('is_pinned')
            ->latest();

        $threads = $query->paginate(12)->withQueryString();

        $upcomingSessions = StudySession::with(['host', 'module'])
            ->withCount('participants')
            ->where('status', 'scheduled')
            ->where('starts_at', '>=', now()->subMinutes(90))
            ->orderBy('starts_at')
            ->take(3)
            ->get()
            ->reject(fn ($s) => $s->isOver());

        $modules = Module::where('status', 'published')->orderBy('grade')->orderBy('code')->get(['id', 'code', 'title', 'slug']);
        $prefillModule = $request->query('tanya') ? Module::where('slug', $request->query('tanya'))->first() : null;

        return view('forum.index', compact(
            'categories', 'threads', 'activeCategorySlug', 'search', 'filterModule', 'statuses', 'activeStatus', 'statusCounts',
            'upcomingSessions', 'modules', 'prefillModule'
        ));
    }

    public function storeThread(Request $request, Gamification $rewards)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('status', 'Masuk dulu untuk membuka topik.');
        }

        $data = $request->validate([
            'forum_category_id' => ['required', 'exists:forum_categories,id'],
            'module_id' => ['nullable', 'exists:modules,id'],
            'title' => ['required', 'string', 'min:8', 'max:180'],
            'body' => ['required', 'string', 'min:15', 'max:3000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=480,min_height=240'],
        ], [
            'title.min' => 'Judul minimal 8 huruf, supaya teman tahu apa yang kamu tanyakan.',
            'body.min' => 'Ceritakan sedikit lebih banyak (minimal 15 huruf): apa yang sudah kamu coba?',
            'cover.dimensions' => 'Sampul minimal 480 × 240 piksel.',
            'cover.max' => 'Sampul maksimal 2 MB.',
        ]);

        $coverPath = $request->hasFile('cover')
            ? $request->file('cover')->store('balai-karsa', 'public')
            : null;

        $thread = ForumThread::create([
            'forum_category_id' => $data['forum_category_id'],
            'module_id' => $data['module_id'] ?? null,
            'user_id' => $user->id,
            'slug' => Str::slug($data['title']).'-'.strtolower(Str::random(4)),
            'title' => $data['title'],
            'body' => $data['body'],
            'cover_path' => $coverPath,
            'upvotes' => 0,
        ]);
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity($user, 'forum.thread_created', "{$user->name} membuka topik baru di Balai Karsa: {$thread->title}.", 'ForumThread', $thread->id);

        return redirect()->route('forum.show', $thread->slug)->with('status', 'Topikmu sudah terbit. Kamu akan mendapat kabar di Kotak Surat saat ada yang membalas.');
    }

    public function show(string $slug)
    {
        $thread = ForumThread::with(['category', 'user', 'module', 'replies' => fn ($q) => $q->orderByDesc('is_best_answer')->oldest(), 'replies.user'])
            ->withAnswerStatus()
            ->where('slug', $slug)
            ->firstOrFail();

        $thread->increment('views_count');

        return view('forum.show', ['thread' => $thread, 'title' => $thread->title.' · Balai Karsa']);
    }

    public function storeReply(Request $request, string $slug, Gamification $rewards)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login')->with('status', 'Masuk dulu untuk membalas.');
        }

        $thread = ForumThread::with('user')->where('slug', $slug)->firstOrFail();
        if ($thread->is_locked) {
            return back()->with('status', 'Topik ini sudah dikunci.');
        }

        $data = $request->validate(['body' => ['required', 'string', 'min:6', 'max:2000']]);

        $reply = ForumReply::create([
            'forum_thread_id' => $thread->id,
            'user_id' => $user->id,
            'body' => $data['body'],
            'is_mentor_verified' => $user->isMentor(),
            'upvotes' => 0,
        ]);

        NyakolaSystemService::logActivity($user, 'forum.reply_posted', "{$user->name} membalas topik Balai Karsa: {$thread->title}.", 'ForumReply', $reply->id);

        if ($thread->user_id !== $user->id) {
            $repliesToday = ForumReply::where('user_id', $user->id)->whereDate('created_at', today())->count();
            if ($repliesToday <= self::DAILY_REPLY_REWARDS) {
                $rewards->award($user, "balas:{$reply->id}", 3, 'bantu', 'Membantu teman di Balai Karsa');
            }
        }

        if ($thread->user && $thread->user->id !== $user->id) {
            $who = $user->isMentor() ? 'Mentor '.$user->name : $user->name;
            $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
                .'<h2 style="margin:0 0 10px;">'.e($who).' membalas topikmu</h2>'
                .'<p style="font-size:13px;margin:0 0 10px;"><strong>Topik:</strong> '.e($thread->title).'</p>'
                .'<p style="background:#FFFDF8;padding:14px;border-left:4px solid #398B60;border-radius:8px;line-height:1.6;">'.e(Str::limit($data['body'], 500)).'</p>'
                .'<p style="font-size:13px;margin:12px 0 0;"><a href="'.e(route('forum.show', $thread->slug)).'">Buka percakapan</a>. Kalau jawabannya membantu, tandai sebagai pilihan penanya.</p>'
                .'</div>';

            NyakolaSystemService::sendAndLogEmail($thread->user, 'forum_reply', "{$who} membalas topikmu di Balai Karsa", $html);
        }

        return redirect()->to(route('forum.show', $thread->slug).'#balasan-'.$reply->id)->with('status', 'Balasanmu terkirim.');
    }

    public function markBestReply(ForumReply $reply, Gamification $rewards)
    {
        $user = Auth::user();
        $thread = $reply->thread;

        if (! $user || $user->id !== $thread->user_id) {
            abort(403, 'Hanya penanya yang bisa menentukan pilihan penanya.');
        }
        if ($thread->is_locked) {
            return back()->with('status', 'Topik sudah dikunci.');
        }

        DB::transaction(function () use ($thread, $reply): void {
            ForumReply::where('forum_thread_id', $thread->id)->update(['is_best_answer' => false]);
            $reply->update(['is_best_answer' => true]);
            $thread->update(['is_solved' => true]);
        });

        $author = $reply->user;
        if ($author && $author->id !== $thread->user_id) {
            $rewards->award($author, "terbaik:{$reply->id}", 20, 'bantu', 'Jawabanmu menjadi pilihan penanya');
            $rewards->grant($author, 'penolong');
        }

        NyakolaSystemService::logActivity($user, 'forum.best_answer_marked', "{$user->name} menentukan pilihan penanya pada topik {$thread->title}.", 'ForumThread', $thread->id);

        return back()->with('status', 'Jawaban ini sekarang menjadi pilihan penanya.');
    }

    /** Mentor memvalidasi jawaban yang konsepnya sudah tepat, atau membatalkannya. Peran dijaga di rute. */
    public function verifyReply(Request $request, ForumReply $reply)
    {
        $verified = (bool) $request->validate(['verified' => ['required', 'boolean']])['verified'];

        if ($reply->isByMentor()) {
            return back()->with('status', 'Jawaban mentor otomatis dianggap sudah diperiksa.');
        }

        $user = Auth::user();
        $reply->update(['is_mentor_verified' => $verified]);

        NyakolaSystemService::logActivity(
            $user,
            $verified ? 'forum.reply_verified' : 'forum.reply_unverified',
            "{$user->name} ".($verified ? 'memverifikasi' : 'membatalkan verifikasi')." jawaban pada topik {$reply->thread->title}.",
            'ForumReply',
            $reply->id
        );

        return redirect()->to(route('forum.show', $reply->thread->slug).'#balasan-'.$reply->id)
            ->with('status', $verified ? 'Jawaban ditandai sudah diperiksa mentor.' : 'Verifikasi jawaban dibatalkan.');
    }

    /** Mentor menyematkan pertanyaan di urutan teratas, atau melepasnya. Peran dijaga di rute. */
    public function pinThread(Request $request, ForumThread $thread)
    {
        $pinned = (bool) $request->validate(['pinned' => ['required', 'boolean']])['pinned'];

        $user = Auth::user();
        $thread->update(['is_pinned' => $pinned]);

        NyakolaSystemService::logActivity($user, 'forum.thread_pinned', "{$user->name} ".($pinned ? 'menyematkan' : 'melepas sematan')." topik Balai Karsa: {$thread->title}.", 'ForumThread', $thread->id);

        return back()->with('status', $pinned ? 'Pertanyaan disematkan di urutan teratas.' : 'Sematan dilepas.');
    }

    public function upvoteThread(ForumThread $thread)
    {
        $user = Auth::user();
        abort_if($user->isMentor(), 403, 'Tanda "ingin tahu" hanya untuk pelajar.');

        $key = 'upvote:thread:'.$thread->id.':'.$user->id;
        if (Cache::has($key)) {
            return back()->with('status', 'Sudah tercatat bahwa kamu juga ingin tahu jawabannya.');
        }

        Cache::forever($key, true);
        $thread->increment('upvotes');

        return back()->with('status', 'Tercatat. Topik yang banyak ditunggu jawabannya lebih mudah terlihat oleh mentor.');
    }

    /** Apresiasi balasan yang membantu: satu kali per pengguna, tidak untuk balasan sendiri. */
    public function thankReply(ForumReply $reply)
    {
        $user = Auth::user();
        $targetUrl = route('forum.show', $reply->thread->slug).'#balasan-'.$reply->id;

        if ($reply->user_id === $user->id) {
            return redirect()->to($targetUrl)->with('status', 'Kamu tidak bisa menandai jawabanmu sendiri.');
        }

        $key = 'helpful:reply:'.$reply->id.':'.$user->id;
        if (Cache::has($key)) {
            return redirect()->to($targetUrl)->with('status', 'Terima kasihmu untuk jawaban ini sudah tercatat.');
        }

        Cache::forever($key, true);
        $reply->increment('upvotes');

        return redirect()->to($targetUrl)->with('status', 'Terima kasihmu tercatat. Ini ikut menyemangati penjawabnya.');
    }

    public function summarizeThread(string $slug)
    {
        $thread = ForumThread::with(['user', 'replies.user'])->where('slug', $slug)->firstOrFail();

        if ($thread->replies->count() < 3) {
            return back()->with('status', 'Ringkasan baru bisa dibuat setelah ada minimal tiga balasan.');
        }

        $text = "Topik: {$thread->title}\nIsi: {$thread->body}\n";
        foreach ($thread->replies as $r) {
            $text .= ($r->user->name ?? 'Anggota').': '.$r->body."\n";
        }

        $summary = NyakolaSystemService::callGemini(
            [['role' => 'user', 'parts' => [['text' => "Ringkas diskusi belajar STEM berikut dalam 2-3 kalimat bahasa Indonesia, tanpa emoji. Sebutkan jawaban yang disepakati dan bagian yang masih diperdebatkan bila ada:\n".$text]]]],
            null,
            false,
            0.3,
            220
        );

        if (empty($summary)) {
            return back()->with('status', 'Ringkasan otomatis sedang tidak tersedia. Coba lagi nanti.');
        }

        $thread->update(['ai_summary_text' => $summary]);

        return back()->with('status', 'Ringkasan diperbarui.');
    }

    /** URL sampul: unggahan pengguna (disk public) atau ilustrasi bawaan di public/. */
    public static function coverUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'images/') ? asset($path) : Storage::disk('public')->url($path);
    }
}
