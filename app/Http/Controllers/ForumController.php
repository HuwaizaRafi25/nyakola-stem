<?php

namespace App\Http\Controllers;

use App\Models\ForumCategory;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ForumController extends Controller
{
    public function index(Request $request)
    {
        $categories = ForumCategory::withCount('threads')->orderBy('order_index')->get();
        $activeCategorySlug = $request->query('tema');
        $search = trim((string) $request->query('cari', ''));

        $query = ForumThread::with(['category', 'user'])
            ->withCount('replies')
            ->orderByDesc('is_pinned')
            ->latest();

        if ($activeCategorySlug) {
            $query->whereHas('category', fn($q) => $q->where('slug', $activeCategorySlug));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        $threads = $query->paginate(10)->withQueryString();

        return view('forum.index', compact('categories', 'threads', 'activeCategorySlug', 'search'));
    }

    public function storeThread(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('status', 'Silakan masuk untuk membuka topik baru.');
        }

        $data = $request->validate([
            'forum_category_id' => ['required', 'exists:forum_categories,id'],
            'title' => ['required', 'string', 'min:8', 'max:180'],
            'body' => ['required', 'string', 'min:15', 'max:3000'],
        ]);

        $baseSlug = Str::slug($data['title']);
        $slug = $baseSlug . '-' . strtolower(Str::random(4));

        $thread = ForumThread::create([
            'forum_category_id' => $data['forum_category_id'],
            'user_id' => $user->id,
            'slug' => $slug,
            'title' => $data['title'],
            'body' => $data['body'],
            'upvotes' => 1,
        ]);
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            $user,
            'forum.thread_created',
            "{$user->name} membuka topik baru di Balai Karsa: {$thread->title}.",
            'ForumThread',
            $thread->id
        );

        return redirect()->route('forum.show', $thread->slug)->with('status', 'Topik diskusimu berhasil diterbitkan di Balai Karsa.');
    }

    public function show(string $slug)
    {
        $thread = ForumThread::with(['category', 'user', 'replies.user'])
            ->where('slug', $slug)
            ->firstOrFail();

        $thread->increment('views_count');

        return view('forum.show', compact('thread'));
    }

    public function storeReply(Request $request, string $slug)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('status', 'Silakan masuk untuk menuliskan balasan.');
        }

        $thread = ForumThread::with('user')->where('slug', $slug)->firstOrFail();

        if ($thread->is_locked) {
            return back()->with('status', 'Topik ini telah dikunci oleh Administrator.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:6', 'max:2000'],
        ]);

        $reply = ForumReply::create([
            'forum_thread_id' => $thread->id,
            'user_id' => $user->id,
            'body' => $data['body'],
            'is_mentor_verified' => $user->isMentor(),
            'upvotes' => 1,
        ]);

        NyakolaSystemService::logActivity(
            $user,
            'forum.reply_posted',
            "{$user->name} membalas topik Balai Karsa: {$thread->title}.",
            'ForumReply',
            $reply->id
        );

        if ($user->isMentor() && $thread->user && $thread->user->id !== $user->id) {
            $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
                . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">BALASAN MENTOR DI BALAI KARSA</p>'
                . '<h2 style="margin:0 0 10px;">' . e($user->name) . ' Menjawab Topikmu</h2>'
                . '<p style="font-size:13px;margin:0 0 10px;"><strong>Topik:</strong> ' . e($thread->title) . '</p>'
                . '<p style="background:#FFFDF8;padding:14px;border-left:4px solid #398B60;border-radius:8px;line-height:1.6;">' . e($data['body']) . '</p>'
                . '</div>';

            NyakolaSystemService::sendAndLogEmail(
                $thread->user,
                'mentor_reply',
                "[NYAKOLA] Mentor {$user->name} Membalas Topikmu di Balai Karsa",
                $html
            );
        }

        return back()->with('status', 'Balasanmu telah ditambahkan.');
    }

    public function markBestReply(ForumReply $reply)
    {
        $user = Auth::user();
        $thread = $reply->thread;

        if (! $user || ($user->id !== $thread->user_id && ! $user->isMentor() && ! $user->isAdmin())) {
            abort(403, 'Hanya pembuat topik, Mentor, atau Admin yang dapat menetapkan jawaban terbaik.');
        }

        if ($thread->is_locked && ! $user->isAdmin()) {
            return back()->with('status', 'Topik telah dikunci oleh Administrator.');
        }

        DB::transaction(function () use ($thread, $reply, $user): void {
            ForumReply::where('forum_thread_id', $thread->id)->update(['is_best_answer' => false]);
            $reply->update(['is_best_answer' => true, 'is_mentor_verified' => $user->isMentor() || $reply->is_mentor_verified]);
            $thread->update(['is_solved' => true]);
        });

        NyakolaSystemService::logActivity(
            $user,
            'forum.best_answer_marked',
            "{$user->name} menandai jawaban terbaik pada topik {$thread->title}.",
            'ForumThread',
            $thread->id
        );

        return back()->with('status', 'Jawaban terbaik ditetapkan dan topik ditandai Terpecahkan.');
    }

    public function upvoteThread(ForumThread $thread)
    {
        $upvoted = session('upvoted_threads', []);
        if (in_array($thread->id, $upvoted, true)) {
            return back()->with('status', 'Dukunganmu pada topik ini sudah tercatat pada sesi ini.');
        }

        $thread->increment('upvotes');
        $upvoted[] = $thread->id;
        session(['upvoted_threads' => $upvoted]);

        return back()->with('status', 'Dukungan pada topik berhasil ditambahkan.');
    }

    public function summarizeThread(string $slug)
    {
        $thread = ForumThread::with(['user', 'replies.user'])->where('slug', $slug)->firstOrFail();

        $text = "Topik: {$thread->title}\nIsi: {$thread->body}\n";
        foreach ($thread->replies as $r) {
            $text .= ($r->user->name ?? 'Anggota') . ': ' . $r->body . "\n";
        }

        $summary = NyakolaSystemService::callGemini(
            [['role' => 'user', 'parts' => [['text' => "Buat ringkasan padat 2-3 kalimat tanpa emoji dari diskusi komunitas pendidikan STEM berikut:\n" . $text]]]],
            null,
            false,
            0.4,
            220
        );

        if (empty($summary)) {
            $count = $thread->replies->count();
            $summary = "Topik ini membahas {$thread->title} dengan {$count} tanggapan komunitas. Inti pembahasan menyoroti penerapan konsep ilmiah yang realistis dan berkelanjutan untuk konteks lapangan Indonesia.";
        }

        $thread->update(['ai_summary_text' => $summary]);

        return back()->with('status', 'Ringkasan AI untuk topik ini berhasil diperbarui.');
    }
}
