<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AiChatLog;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\ForumThread;
use App\Models\MentorApplication;
use App\Models\Module;
use App\Models\User;
use App\Models\UserQuestionAttempt;
use App\Services\ModuleReadiness;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'ringkasan');

        $modules = Module::with('author')
            ->withCount(['questionItems', 'forumThreads'])
            ->orderBy('order_index')
            ->get();

        $pendingModules = $modules->where('status', 'pending_review');
        // Daftar periksa yang sama persis dengan Studio Modul, supaya admin tahu sebelum menekan Terbitkan.
        $readiness = app(ModuleReadiness::class);
        $pendingChecks = $pendingModules->mapWithKeys(fn (Module $m) => [$m->id => $readiness->check($m)]);
        $users = User::orderBy('id')->get();
        $pendingMentors = $users->where('mentor_request_status', 'pending')->where('role', 'student')->values();
        $applications = MentorApplication::with(['user:id,name,email,role', 'reviewer:id,name'])->latest()->get();
        $pendingApplications = $applications->where('status', 'pending')->sortBy('created_at')->values();
        $reviewedApplications = $applications->where('status', '!=', 'pending')->sortByDesc('reviewed_at')->values();
        // Email pelamar yang sudah punya akun, dan mentor yang belum membuat kata sandi dari tautan undangannya.
        $usersByEmail = $users->keyBy(fn (User $u) => strtolower($u->email));
        $openInvites = DB::table('mentor_invite_tokens')->pluck('email')->all();
        $forumCategories = ForumCategory::withCount('threads')->orderBy('order_index')->get();
        $forumThreads = ForumThread::with(['category', 'user'])->withCount('replies')->latest()->take(20)->get();
        $activityLogs = ActivityLog::latest()->take(35)->get();

        $geminiStatus = Cache::get('nyakola_gemini_last_status', NyakolaSystemService::hasGeminiKey() ? 'configured' : 'unconfigured');

        $health = [
            'gemini_ready' => NyakolaSystemService::isGeminiStatusHealthy((string) $geminiStatus),
            'gemini_status' => $geminiStatus,
            'gemini_model' => config('services.gemini.model', 'gemini-2.5-flash'),
            'users_count' => $users->count(),
            'modules_published' => $modules->where('status', 'published')->count(),
            'pending_count' => $pendingModules->count(),
            'pending_mentors_count' => $pendingMentors->count() + $pendingApplications->count(),
            'attempts_count' => UserQuestionAttempt::count(),
            'ai_logs_count' => AiChatLog::count(),
            'emails_count' => EmailLog::count(),
            'php_version' => PHP_VERSION,
        ];

        return view('admin.dashboard', compact(
            'activeTab',
            'modules',
            'pendingModules',
            'pendingChecks',
            'pendingMentors',
            'pendingApplications',
            'reviewedApplications',
            'usersByEmail',
            'openInvites',
            'users',
            'forumCategories',
            'forumThreads',
            'activityLogs',
            'health'
        ));
    }

    public function approveModule(Module $module, ModuleReadiness $readiness)
    {
        $admin = Auth::user();

        // Modul hanya terbit bila daftar periksa wajib terpenuhi, supaya siswa tidak bertemu modul setengah jadi.
        if (! $readiness->check($module)['ready']) {
            return back()->with('status', "Modul {$module->code} belum memenuhi syarat wajib. Buka Studio Modul untuk melihat yang kurang.");
        }
        $module->update(['status' => 'published', 'revision_note' => null]);
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            $admin,
            'module.published',
            "Administrator menyetujui dan menerbitkan modul {$module->code} ({$module->title}).",
            'Module',
            $module->id
        );

        if ($module->author) {
            $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:26px;color:#123F30;border-radius:14px;">'
                . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">PUBLIKASI MODUL NYAKOLA</p>'
                . '<h2 style="margin:0 0 10px;">Modul ' . e($module->code) . ' sudah terbit</h2>'
                . '<p style="line-height:1.6;">Selamat, <strong>' . e($module->author->name) . '</strong>. Modul <strong>' . e($module->title) . '</strong> telah disetujui Administrator dan kini aktif di Katalog STEM NYAKOLA.</p>'
                . '</div>';

            NyakolaSystemService::sendAndLogEmail(
                $module->author,
                'module_approval',
                "[NYAKOLA] Modul {$module->code} sudah terbit",
                $html
            );
        }

        return back()->with('status', "Modul {$module->code} disetujui dan kini aktif untuk seluruh pelajar.");
    }

    /** Mengembalikan kiriman ke mentor beserta catatan. Statusnya menjadi "Perlu revisi" sampai diajukan lagi. */
    public function returnModule(Request $request, Module $module)
    {
        $data = $request->validate(['revision_note' => ['required', 'string', 'min:5', 'max:1000']], [
            'revision_note.required' => 'Tulis apa yang perlu diperbaiki mentor.',
            'revision_note.min' => 'Tulis catatan revisi sedikit lebih jelas.',
        ]);
        abort_unless($module->status === 'pending_review', 422, 'Hanya modul yang menunggu tinjauan yang bisa dikembalikan.');

        $module->update(['status' => 'draft', 'revision_note' => trim($data['revision_note'])]);
        NyakolaSystemService::logActivity(Auth::user(), 'module.returned', "Mengembalikan modul {$module->code} untuk direvisi.", 'Module', $module->id);
        if ($module->author) {
            NyakolaSystemService::sendAndLogEmail($module->author, 'module_approval', "Modul {$module->code} perlu revisi",
                '<div style="font-family:sans-serif;background:#FDF4E3;padding:26px;color:#123F30;border-radius:14px;">'
                .'<h2 style="margin:0 0 10px;">Modul '.e($module->code).' perlu revisi</h2>'
                .'<p style="line-height:1.6;">Catatan admin: '.nl2br(e($module->revision_note)).'</p>'
                .'<p style="line-height:1.6;margin:0;">Perbaiki di Studio Modul, lalu ajukan lagi.</p></div>');
        }

        return back()->with('status', "Modul {$module->code} dikembalikan ke mentor untuk direvisi.");
    }

    /**
     * Satu-satunya perubahan status dari panel admin: menarik modul terbit kembali menjadi draf.
     * Menerbitkan selalu lewat approveModule supaya syarat ModuleReadiness tidak terlewati.
     */
    public function updateModule(Request $request, Module $module)
    {
        $request->validate(['action' => ['required', 'in:unpublish']]);
        abort_unless($module->status === 'published', 422, 'Hanya modul terbit yang bisa ditarik dari katalog.');

        $module->update(['status' => 'draft']);
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            Auth::user(),
            'module.unpublished',
            "Menarik modul {$module->code} dari katalog. Statusnya kembali draf.",
            'Module',
            $module->id
        );

        return back()->with('status', "Modul {$module->code} ditarik dari katalog dan kembali menjadi draf.");
    }

    /** Menghapus draf atau kiriman mentor. Modul terbit dan slot kosong tidak bisa dihapus dari sini. */
    public function deleteModule(Module $module)
    {
        abort_unless(in_array($module->status, ['draft', 'pending_review'], true), 422, 'Hanya draf dan modul yang menunggu tinjauan yang bisa dihapus. Tarik modul terbit dari katalog dulu.');

        $code = $module->code;
        $moduleId = $module->id;
        $module->delete();
        // Slot kurikulumnya kembali kosong supaya bisa diambil mentor lain.
        app(\Database\Seeders\CurriculumSeeder::class)->restoreSlot($code);
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            Auth::user(),
            'module.deleted',
            "Menghapus draf modul {$code}.",
            'Module',
            $moduleId
        );

        return back()->with('status', "Draf {$code} dihapus. Slotnya kembali kosong.");
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'institution' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:student,mentor,admin'],
            'password' => ['required', 'min:6'],
        ]);

        $newUser = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'institution' => $data['institution'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'avatar_code' => $data['role'] === 'mentor' ? 'aru-cendrawasih' : 'bara-badak',
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.created',
            "Menambahkan akun pengguna {$newUser->name} ({$newUser->role}).",
            'User',
            $newUser->id
        );

        return back()->with('status', "Akun {$newUser->name} berhasil ditambahkan.");
    }

    public function updateUserRole(Request $request, User $targetUser)
    {
        $data = $request->validate(['role' => ['required', 'in:student,mentor,admin']]);

        if ($targetUser->id === Auth::id() && $data['role'] !== 'admin') {
            return back()->withErrors([
                'role' => 'Tidak dapat menurunkan peran akun admin yang sedang kamu pakai.',
            ]);
        }

        $update = ['role' => $data['role']];
        if ($data['role'] === 'mentor' && $targetUser->mentor_request_status === 'pending') {
            $update['mentor_request_status'] = 'approved';
        }
        $targetUser->update($update);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.role_updated',
            "Mengubah peran {$targetUser->name} menjadi {$data['role']}.",
            'User',
            $targetUser->id
        );

        return back()->with('status', "Peran {$targetUser->name} diubah menjadi {$data['role']}.");
    }

    public function approveMentorRequest(User $targetUser)
    {
        $targetUser->update([
            'role' => 'mentor',
            'mentor_request_status' => 'approved',
            'avatar_code' => 'aru-cendrawasih',
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.mentor_approved',
            "Administrator menyetujui pengajuan peran Mentor untuk {$targetUser->name}.",
            'User',
            $targetUser->id
        );

        $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
            . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">AKUN MENTOR NYAKOLA</p>'
            . '<h2 style="margin:0 0 10px;">Akun mentormu sudah aktif</h2>'
            . '<p style="line-height:1.6;">Selamat, <strong>' . e($targetUser->name) . '</strong>. Pengajuanmu sebagai mentor disetujui admin. Sekarang kamu bisa membuka Ruang mentor dan menyusun modul di Studio Modul.</p>'
            . '</div>';

        NyakolaSystemService::sendAndLogEmail(
            $targetUser,
            'module_approval',
            '[NYAKOLA] Akun mentormu sudah aktif',
            $html
        );

        return back()->with('status', "Pengajuan Mentor untuk {$targetUser->name} telah disetujui.");
    }

    public function rejectMentorRequest(User $targetUser)
    {
        $targetUser->update([
            'mentor_request_status' => 'rejected',
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.mentor_rejected',
            "Administrator menolak pengajuan peran Mentor untuk {$targetUser->name}.",
            'User',
            $targetUser->id
        );

        return back()->with('status', "Pengajuan Mentor untuk {$targetUser->name} ditolak (akun tetap aktif sebagai Pelajar).");
    }

    public function deleteUser(User $targetUser)
    {
        if ($targetUser->id === Auth::id()) {
            return back()->with('status', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }
        $name = $targetUser->name;
        $targetId = $targetUser->id;
        $targetUser->delete();

        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.deleted',
            "Menghapus akun pengguna {$name}.",
            'User',
            $targetId
        );

        return back()->with('status', "Akun {$name} berhasil dihapus.");
    }

    public function storeForumCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:250'],
        ]);

        $cat = ForumCategory::create([
            'slug' => Str::slug($data['name']) . '-' . strtolower(Str::random(3)),
            'name' => $data['name'],
            'description' => $data['description'],
            'order_index' => (int) ForumCategory::max('order_index') + 1,
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'forum.category_created',
            "Menambahkan kanal tema Balai Karsa baru: {$cat->name}.",
            'ForumCategory',
            $cat->id
        );

        return back()->with('status', "Tema Balai Karsa \"{$cat->name}\" berhasil ditambahkan.");
    }

    public function deleteForumCategory(ForumCategory $category)
    {
        $name = $category->name;
        $catId = $category->id;
        $category->delete();
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            Auth::user(),
            'forum.category_deleted',
            "Menghapus kanal tema Balai Karsa: {$name}.",
            'ForumCategory',
            $catId
        );

        return back()->with('status', "Tema \"{$name}\" berhasil dihapus.");
    }

    public function togglePinThread(ForumThread $thread)
    {
        $thread->update(['is_pinned' => ! $thread->is_pinned]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'forum.thread_pinned',
            "Mengubah status sematan topik Balai Karsa: {$thread->title}.",
            'ForumThread',
            $thread->id
        );

        return back()->with('status', 'Status sematan topik diperbarui.');
    }

    public function toggleLockThread(ForumThread $thread)
    {
        $thread->update(['is_locked' => ! $thread->is_locked]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'forum.thread_locked',
            "Mengubah status kunci topik Balai Karsa: {$thread->title}.",
            'ForumThread',
            $thread->id
        );

        return back()->with('status', 'Status kunci topik diperbarui.');
    }

    public function deleteThread(ForumThread $thread)
    {
        $title = $thread->title;
        $threadId = $thread->id;
        $thread->delete();
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            Auth::user(),
            'forum.thread_deleted',
            "Menghapus topik Balai Karsa: {$title}.",
            'ForumThread',
            $threadId
        );

        return back()->with('status', 'Topik diskusi berhasil dihapus.');
    }

}
