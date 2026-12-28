<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AiChatLog;
use App\Models\EmailLog;
use App\Models\ForumCategory;
use App\Models\ForumThread;
use App\Models\MentorApplication;
use App\Models\Module;
use App\Models\StudySession;
use App\Models\User;
use App\Models\UserQuestionAttempt;
use App\Services\ModuleArchive;
use App\Services\ModuleHistory;
use App\Services\ModuleReadiness;
use App\Services\ModuleRevision;
use App\Services\NyakolaSystemService;
use App\Support\StaffLabel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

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
        $pendingGaps = $pendingModules->mapWithKeys(fn (Module $m) => [$m->id => $readiness->gaps($m)]);
        $users = User::withCount(['authoredModules', 'moduleProgress'])->orderBy('id')->get();
        $userRoleCounts = [
            'all' => $users->count(),
            'student' => $users->where('role', 'student')->count(),
            'mentor' => $users->where('role', 'mentor')->count(),
            'admin' => $users->where('role', 'admin')->count(),
        ];
        $userSearch = trim((string) $request->query('cari_pengguna', ''));
        $userRole = (string) $request->query('peran', '');
        $filteredUsers = User::withCount(['authoredModules', 'moduleProgress'])
            ->when(in_array($userRole, ['student', 'mentor', 'admin'], true), fn ($q) => $q->where('role', $userRole))
            ->when($userSearch !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$userSearch}%")
                ->orWhere('email', 'like', "%{$userSearch}%")
                ->orWhere('institution', 'like', "%{$userSearch}%")))
            ->orderBy('id')
            ->paginate(20, ['*'], 'hal_pengguna')
            ->withQueryString();

        $pendingMentors = $users->where('mentor_request_status', 'pending')->where('role', 'student')->values();
        $applications = MentorApplication::with(['user:id,name,email,role', 'reviewer:id,name'])->latest()->get();
        $pendingApplications = $applications->where('status', 'pending')->sortBy('created_at')->values();
        $reviewedApplications = $applications->where('status', '!=', 'pending')->sortByDesc('reviewed_at')->values();
        // Email pelamar yang sudah punya akun, dan mentor yang belum membuat kata sandi dari tautan undangannya.
        $usersByEmail = $users->keyBy(fn (User $u) => strtolower($u->email));
        $openInvites = DB::table('mentor_invite_tokens')->pluck('email')->all();

        $forumCategories = ForumCategory::withCount('threads')->orderBy('order_index')->get();
        $forumSearch = trim((string) $request->query('cari_topik', ''));
        $forumThreads = ForumThread::with(['category', 'user'])
            ->withCount('replies')
            ->when($forumSearch !== '', fn ($q) => $q->where('title', 'like', "%{$forumSearch}%"))
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(15, ['*'], 'hal_topik')
            ->withQueryString();

        $reportedSessionIds = ActivityLog::where('action', 'session.reported')
            ->where('target_type', 'StudySession')
            ->pluck('target_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
        $studySessions = StudySession::with(['host', 'module'])
            ->withCount('participants')
            ->where(function ($q) use ($reportedSessionIds): void {
                $q->where(fn ($s) => $s->where('status', 'scheduled')->where('starts_at', '>=', now()->subHours(3)));
                if ($reportedSessionIds) {
                    $q->orWhereIn('id', $reportedSessionIds);
                }
            })
            ->orderByRaw("case when status = 'scheduled' then 0 else 1 end")
            ->orderBy('starts_at')
            ->take(25)
            ->get();

        $logSearch = trim((string) $request->query('cari_log', ''));
        $logRole = (string) $request->query('peran_log', '');
        $activityLogs = ActivityLog::query()
            ->when(in_array($logRole, ['student', 'mentor', 'admin', 'system'], true), fn ($q) => $logRole === 'system'
                ? $q->whereNull('actor_role')
                : $q->where('actor_role', $logRole))
            ->when($logSearch !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('actor_name', 'like', "%{$logSearch}%")
                ->orWhere('description', 'like', "%{$logSearch}%")))
            ->latest()
            ->paginate(30, ['*'], 'hal_log')
            ->withQueryString();

        $geminiStatus = Cache::get('nyakola_gemini_last_status', NyakolaSystemService::hasGeminiKey() ? 'configured' : 'unconfigured');

        $health = [
            'gemini_ready' => NyakolaSystemService::isGeminiStatusHealthy((string) $geminiStatus),
            'gemini_status' => $geminiStatus,
            'gemini_model' => config('services.gemini.model', 'gemini-2.5-flash'),
            'smtp_ready' => config('mail.default') === 'smtp' && ! empty(config('mail.mailers.smtp.username')),
            'users_count' => $users->count(),
            'modules_published' => $modules->where('status', 'published')->count(),
            'pending_count' => $pendingModules->count(),
            'pending_mentors_count' => $pendingMentors->count() + $pendingApplications->count(),
            'reported_sessions_count' => StudySession::where('status', 'scheduled')->whereIn('id', $reportedSessionIds)->count(),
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
            'pendingGaps',
            'pendingMentors',
            'pendingApplications',
            'reviewedApplications',
            'usersByEmail',
            'openInvites',
            'users',
            'filteredUsers',
            'userRoleCounts',
            'userSearch',
            'userRole',
            'forumCategories',
            'forumThreads',
            'forumSearch',
            'studySessions',
            'reportedSessionIds',
            'activityLogs',
            'logSearch',
            'logRole',
            'health'
        ));
    }

    public function approveModule(Request $request, Module $module, ModuleReadiness $readiness, ModuleRevision $revisions, ModuleHistory $history)
    {
        $admin = Auth::user();

        // Draf mentor terbit hanya setelah diajukan. Modul resmi yang ditarik dari katalog boleh diterbitkan kembali.
        abort_unless($module->status === 'pending_review' || ($module->status === 'draft' && $module->isFlagship()), 422,
            'Hanya modul yang sudah diajukan untuk ditinjau yang bisa diterbitkan.');
        // Berlaku untuk semua bentuk modul, supaya siswa tidak bertemu modul setengah jadi.
        if ($gaps = $readiness->gaps($module)) {
            return back()->with('status', "Modul {$module->curriculumCode()} belum bisa terbit. Kurang: ".implode('; ', $gaps).'.');
        }
        // Mesin tidak bisa memastikan kebenaran ilmiah, jadi admin menyatakan sudah meninjaunya.
        $request->validate(['tinjauan' => ['accepted']], [
            'tinjauan.accepted' => 'Centang pernyataan bahwa materi, kunci jawaban, dan studionya sudah ditinjau, lalu terbitkan lagi.',
        ]);
        if ($module->status === 'pending_review' && $request->input('pengajuan') !== ($module->internal('pengajuan')['nomor'] ?? null)) {
            return back()->with('status', 'Kiriman ini berubah sejak halamanmu dibuka. Tinjau isi terbarunya dulu.');
        }

        if ($isRevision = $module->isRevision()) {
            try {
                $module = $revisions->publish($module, $admin);
            } catch (\RuntimeException $e) {
                return back()->with('status', $e->getMessage());
            }
        } else {
            $again = collect($module->internal('riwayat'))->contains(fn ($r) => in_array($r['jenis'] ?? '', ['terbit', 'terbit_lagi'], true));
            DB::transaction(function () use ($module, $history, $admin, $again): void {
                $module->update(['status' => 'published', 'revision_note' => null]);
                if (! $module->isFlagship()) {
                    $history->add($module, $again ? 'terbit_lagi' : 'terbit', $admin, ['penyusun' => $module->authorName()]);
                }
            });
        }
        Cache::forget('nyakola_landing_stats');

        NyakolaSystemService::logActivity(
            $admin,
            'module.published',
            "Administrator meninjau isi, menyetujui, dan menerbitkan ".($isRevision ? 'revisi ' : '')."modul {$module->code} ({$module->title}).",
            'Module',
            $module->id
        );

        if ($module->author) {
            $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:26px;color:#123F30;border-radius:14px;">'
                . '<p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">PUBLIKASI MODUL NYAKOLA</p>'
                . '<h2 style="margin:0 0 10px;">' . ($isRevision ? 'Revisi modul ' : 'Modul ') . e($module->code) . ' sudah terbit</h2>'
                . '<p style="line-height:1.6;">Selamat, <strong>' . e($module->author->name) . '</strong>. Modul <strong>' . e($module->title) . '</strong> telah disetujui Administrator dan kini aktif di Katalog STEM NYAKOLA.</p>'
                . '</div>';

            NyakolaSystemService::sendAndLogEmail(
                $module->author,
                'module_approval',
                '[NYAKOLA] '.($isRevision ? 'Revisi modul' : 'Modul')." {$module->code} sudah terbit",
                $html
            );
        }

        $done = $isRevision
            ? "Revisi {$module->code} terbit. Progres siswa tetap."
            : "Modul {$module->code} disetujui dan kini aktif untuk seluruh pelajar.";

        // Halaman studio revisi sudah tidak ada setelah terbit, jadi admin dibawa ke modulnya.
        return $isRevision ? redirect()->route('mentor.studio.show', $module)->with('status', $done) : back()->with('status', $done);
    }

    /** Mengembalikan kiriman ke penyusun beserta catatan revisi. Untuk revisi, versi terbit tetap dipakai siswa. */
    public function returnModule(Request $request, Module $module, ModuleHistory $history)
    {
        $field = $request->has('catatan') && ! $request->has('revision_note') ? 'catatan' : 'revision_note';
        $data = $request->validate([$field => ['required', 'string', 'min:5', 'max:1000']], [
            "{$field}.required" => 'Tulis apa yang perlu diperbaiki mentor.',
            "{$field}.min" => 'Tulis catatan revisi sedikit lebih jelas.',
        ]);
        abort_unless($module->status === 'pending_review', 422, 'Hanya modul yang menunggu tinjauan yang bisa dikembalikan.');

        $note = trim($data[$field]);
        $live = $module->revisionTarget();
        DB::transaction(function () use ($module, $live, $history, $note): void {
            $history->add($module, $live ? 'revisi_ditolak' : 'dikembalikan', Auth::user(), ['catatan' => $note]);
            if ($live) {
                $history->add($live, 'revisi_ditolak', Auth::user(), ['catatan' => $note]);
            }
            $module->update(['status' => 'draft', 'revision_note' => $note]);
        });
        $code = $module->curriculumCode();
        $what = $live ? "Revisi modul {$code}" : "Modul {$code}";
        NyakolaSystemService::logActivity(Auth::user(), 'module.returned', "{$what} dikembalikan ke penyusun untuk direvisi.", 'Module', $live->id ?? $module->id);

        if ($module->author) {
            NyakolaSystemService::sendAndLogEmail($module->author, 'module_approval', "[NYAKOLA] {$what} perlu revisi",
                '<div style="font-family:sans-serif;background:#FDF4E3;padding:26px;color:#123F30;border-radius:14px;">'
                .'<h2 style="margin:0 0 10px;">'.e($what).' perlu revisi</h2>'
                .'<p style="line-height:1.6;">Catatan admin: '.nl2br(e($note)).'</p>'
                .'<p style="line-height:1.6;margin:0;">'.($live ? 'Versi terbit tetap dipakai siswa. ' : '').'Perbaiki di Studio Modul, lalu ajukan lagi.</p></div>');
        }

        return back()->with('status', $what.' dikembalikan ke mentor untuk direvisi.'.($live ? ' Versi terbit tetap dipakai siswa.' : ''));
    }

    public function transferModule(Request $request, Module $module, ModuleHistory $history)
    {
        $data = $request->validate([
            'mentor_id' => ['required', 'integer', 'exists:users,id'],
            'catatan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'mentor_id.required' => 'Pilih mentor penerimanya.',
            'catatan.required' => 'Tulis alasan pengalihan. Alasan ini tercatat di riwayat modul.',
        ]);
        $from = $module->authorName();
        $to = User::findOrFail($data['mentor_id']);
        try {
            $history->transfer($module, $to, Auth::user(), $data['catatan']);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['mentor_id' => $e->getMessage()]);
        }
        NyakolaSystemService::logActivity(Auth::user(), 'module.transferred', "Kepemilikan modul {$module->code} dialihkan dari {$from} ke {$to->name}.", 'Module', $module->id);

        return back()->with('status', "Modul {$module->code} sekarang milik {$to->name}. Pemilik sebelumnya tetap tercatat.");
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

    /** Mengarsipkan draf atau kiriman mentor. Isinya tetap tersimpan dan slotnya kosong kembali. */
    public function archiveModule(Module $module, ModuleArchive $archive)
    {
        abort_if($module->isFlagship(), 422, 'Modul resmi tidak bisa diarsipkan dari panel ini.');
        abort_if($module->isArchived(), 422, 'Modul ini sudah menjadi arsip.');
        abort_if($module->isRevision() || $module->revision() !== null, 422, 'Modul ini punya revisi yang berjalan. Batalkan atau putuskan revisinya dulu.');
        abort_unless(in_array($module->status, ['draft', 'pending_review'], true), 422, 'Hanya draf dan modul yang menunggu tinjauan yang bisa diarsipkan. Tarik modul terbit dari katalog dulu.');

        $code = $module->code;
        $archived = $archive->archive($module, Auth::user());
        Cache::forget('nyakola_landing_stats');
        NyakolaSystemService::logActivity(Auth::user(), 'module.archived', "Mengarsipkan draf modul {$code} sebagai {$archived->code}.", 'Module', $module->id);

        return back()->with('status', "Draf {$code} diarsipkan. Isinya tetap tersimpan dan slotnya kembali kosong.");
    }

    public function restoreModule(Module $module, ModuleArchive $archive)
    {
        abort_unless($module->isArchived(), 422, 'Modul ini bukan arsip.');
        try {
            $restored = $archive->restore($module);
        } catch (\RuntimeException $e) {
            return back()->with('status', $e->getMessage());
        }
        Cache::forget('nyakola_landing_stats');
        NyakolaSystemService::logActivity(Auth::user(), 'module.restored', "Mengembalikan arsip menjadi draf modul {$restored->code}.", 'Module', $module->id);

        return back()->with('status', "Draf {$restored->code} kembali ke slotnya.");
    }

    public function storeUser(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'institution' => ['nullable', 'string', 'max:120'],
            'grade' => ['nullable', 'integer', 'in:10,11,12'],
            'role' => ['required', 'in:student,mentor,admin'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'name.required' => 'Tulis nama lengkap pengguna.',
            'email.required' => 'Tulis alamat email pengguna.',
            'email.email' => 'Periksa lagi format emailnya.',
            'email.unique' => 'Email ini sudah terdaftar di akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $newUser = User::create([
            'name' => trim($data['name']),
            'email' => $data['email'],
            'institution' => trim((string) ($data['institution'] ?? '')) ?: null,
            'grade' => $data['role'] === 'student' ? ($data['grade'] ?? null) : null,
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'avatar_code' => $data['role'] === 'mentor' ? 'aru-ready' : ($data['role'] === 'admin' ? 'bara-ready' : 'raka-ready'),
        ]);

        $roleLabel = StaffLabel::role($newUser->role);
        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.created',
            "Menambahkan akun pengguna {$newUser->name} sebagai {$roleLabel}.",
            'User',
            $newUser->id
        );

        return back()->with('status', "Akun {$newUser->name} ({$roleLabel}) berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $targetUser)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($targetUser->id)],
            'institution' => ['nullable', 'string', 'max:120'],
            'grade' => ['nullable', 'integer', 'in:10,11,12'],
            'role' => ['required', 'in:student,mentor,admin'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'name.required' => 'Tulis nama lengkap pengguna.',
            'email.required' => 'Tulis alamat email pengguna.',
            'email.email' => 'Periksa lagi format emailnya.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        if ($targetUser->id === Auth::id() && $data['role'] !== 'admin') {
            return back()->withInput()->withErrors([
                'role' => 'Tidak dapat menurunkan peran akun admin yang sedang kamu pakai.',
            ]);
        }

        $update = [
            'name' => trim($data['name']),
            'email' => $data['email'],
            'institution' => trim((string) ($data['institution'] ?? '')) ?: null,
            'grade' => $data['role'] === 'student' ? ($data['grade'] ?? null) : null,
            'role' => $data['role'],
        ];
        if ($data['role'] === 'mentor' && $targetUser->mentor_request_status === 'pending') {
            $update['mentor_request_status'] = 'approved';
        }
        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $update['password'] = Hash::make($data['password']);
            $update['remember_token'] = Str::random(60);
        }

        $targetUser->update($update);

        $roleLabel = StaffLabel::role($targetUser->role);
        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.updated',
            "Memperbarui data akun {$targetUser->name} ({$roleLabel})".($passwordChanged ? ' termasuk kata sandi.' : '.'),
            'User',
            $targetUser->id
        );

        return back()->with('status', "Data akun {$targetUser->name} berhasil diperbarui".($passwordChanged ? ' (kata sandi ikut diubah).' : '.'));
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

        $roleLabel = StaffLabel::role($data['role']);
        NyakolaSystemService::logActivity(
            Auth::user(),
            'user.role_updated',
            "Mengubah peran {$targetUser->name} menjadi {$roleLabel}.",
            'User',
            $targetUser->id
        );

        return back()->with('status', "Peran {$targetUser->name} diubah menjadi {$roleLabel}.");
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
        DB::transaction(fn () => $targetUser->delete());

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

    public function updateForumCategory(Request $request, ForumCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:250'],
        ], [
            'name.required' => 'Tulis nama tema Balai Karsa.',
        ]);

        $category->update([
            'name' => trim($data['name']),
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
        ]);

        NyakolaSystemService::logActivity(
            Auth::user(),
            'forum.category_updated',
            "Memperbarui tema Balai Karsa: {$category->name}.",
            'ForumCategory',
            $category->id
        );

        return back()->with('status', "Tema Balai Karsa \"{$category->name}\" diperbarui.");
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

    public function cancelSession(StudySession $session)
    {
        abort_if($session->status === 'cancelled', 422, 'Sesi ini sudah dibatalkan.');

        $session->loadMissing(['host', 'participants']);
        $session->update(['status' => 'cancelled']);

        $recipients = $session->participants->push($session->host)->filter()->unique('id');
        foreach ($recipients as $recipient) {
            $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
                .'<h2 style="margin:0 0 10px;font-size:19px;">Sesi "'.e($session->title).'" dibatalkan admin</h2>'
                .'<p style="line-height:1.6;margin:0;">Sesi Ruang Bersama ini dibatalkan oleh admin NYAKOLA. Kamu bisa bergabung atau membuat sesi lain di Ruang Bersama.</p>'
                .'</div>';
            NyakolaSystemService::sendAndLogEmail($recipient, 'ruang_bersama', 'Sesi "'.$session->title.'" dibatalkan', $html);
        }

        NyakolaSystemService::logActivity(
            Auth::user(),
            'session.cancelled',
            "Admin membatalkan sesi Ruang Bersama: {$session->title}.",
            'StudySession',
            $session->id
        );

        return back()->with('status', "Sesi \"{$session->title}\" dibatalkan dan peserta sudah diberi tahu.");
    }

}
