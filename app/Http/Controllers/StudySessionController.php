<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\StudySession;
use App\Models\User;
use App\Services\Gamification;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Ruang Bersama: belajar lewat video bersama mentor atau teman.
 * Alasan ada: belajar sendirian adalah alasan paling sering siswa berhenti. Sesi punya agenda,
 * terkait modul/topik, dan diakhiri ringkasan tertulis yang bisa dibaca siapa saja yang berhalangan.
 */
class StudySessionController extends Controller
{
    private const STUDENT_UPCOMING_LIMIT = 2;

    public function index(Request $request)
    {
        $user = $request->user();

        $upcoming = StudySession::with(['host', 'module'])->withCount('participants')
            ->where('status', 'scheduled')
            ->where('starts_at', '>=', now()->subHours(3))
            ->orderBy('starts_at')
            ->get()
            ->reject(fn (StudySession $s) => $s->isOver())
            ->values();

        $past = StudySession::with(['host', 'module'])->withCount('participants')
            ->where('status', 'scheduled')
            ->where('starts_at', '<', now())
            ->whereNotNull('summary')
            ->latest('starts_at')
            ->take(6)
            ->get();

        $joinedIds = $user ? $user->belongsToMany(StudySession::class, 'study_session_participants')->pluck('study_sessions.id')->all() : [];

        return view('sessions.index', [
            'upcoming' => $upcoming,
            'past' => $past,
            'joinedIds' => $joinedIds,
            'title' => 'Ruang Bersama · Balai Karsa',
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $this->ensureCanHost($user);

        $modules = Module::where('status', 'published')->orderBy('grade')->orderBy('code')->get(['id', 'code', 'title', 'topics_json']);
        $preselect = $request->query('modul') ? Module::where('slug', $request->query('modul'))->value('id') : null;

        return view('sessions.create', [
            'modules' => $modules,
            'preselect' => $preselect,
            'kind' => $user->isStaff() ? 'mentor' : 'bareng',
            'title' => 'Buat sesi · Ruang Bersama',
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $this->ensureCanHost($user);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:6', 'max:140'],
            'module_id' => ['nullable', 'exists:modules,id'],
            'topic_index' => ['nullable', 'integer', 'min:0', 'max:4'],
            'agenda' => ['required', 'string', 'min:20', 'max:1500'],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'in:30,45,60,90'],
            'capacity' => ['required', 'integer', 'min:2', 'max:50'],
            'external_url' => ['nullable', 'url:https', 'max:255'],
        ], [
            'agenda.min' => 'Tulis agenda minimal 20 huruf: apa yang akan dibahas dan apa yang perlu disiapkan peserta.',
            'external_url.url' => 'Tautan ruang video harus diawali https://',
        ]);

        $startsAt = Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['time']);
        if ($startsAt->lt(now()->addMinutes(15))) {
            return back()->withInput()->withErrors(['time' => 'Jadwalkan minimal 15 menit dari sekarang, supaya teman sempat ikut.']);
        }
        if ($startsAt->gt(now()->addDays(30))) {
            return back()->withInput()->withErrors(['date' => 'Jadwalkan paling lambat 30 hari dari sekarang.']);
        }

        if (! $user->isStaff()) {
            $mine = StudySession::where('host_id', $user->id)->where('status', 'scheduled')->where('starts_at', '>', now())->count();
            if ($mine >= self::STUDENT_UPCOMING_LIMIT) {
                return back()->withInput()->withErrors(['title' => 'Kamu sudah punya dua sesi yang akan datang. Selesaikan salah satunya dulu.']);
            }
        }

        $session = StudySession::create([
            'host_id' => $user->id,
            'module_id' => $data['module_id'] ?? null,
            'topic_index' => $data['topic_index'] ?? null,
            'kind' => $user->isStaff() ? 'mentor' : 'bareng',
            'title' => $data['title'],
            'agenda' => $data['agenda'],
            'starts_at' => $startsAt,
            'duration_minutes' => $data['duration_minutes'],
            'capacity' => $data['capacity'],
            'room_code' => 'Nyakola-'.Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4)),
            'external_url' => $data['external_url'] ?? null,
        ]);
        $session->participants()->attach($user->id);

        NyakolaSystemService::logActivity($user, 'session.created', "{$user->name} membuat sesi Ruang Bersama: {$session->title}.", 'StudySession', $session->id);

        return redirect()->route('sessions.show', $session)->with('status', 'Sesi terjadwal. Bagikan halaman ini ke teman yang ingin ikut.');
    }

    public function show(Request $request, StudySession $session)
    {
        $session->load(['host', 'module', 'participants']);
        $user = $request->user();

        return view('sessions.show', [
            'session' => $session,
            'isHost' => $user && $user->id === $session->host_id,
            'isParticipant' => $user && $session->participants->contains('id', $user->id),
            'title' => $session->title.' · Ruang Bersama',
        ]);
    }

    public function toggle(Request $request, StudySession $session)
    {
        $user = $request->user();
        abort_if($session->status !== 'scheduled' || $session->isOver(), 422, 'Sesi ini sudah berakhir.');
        abort_if($user->id === $session->host_id, 422);

        if ($session->participants()->where('users.id', $user->id)->exists()) {
            $session->participants()->detach($user->id);

            return back()->with('status', 'Kamu batal ikut. Tempatmu terbuka untuk teman lain.');
        }

        if ($session->participants()->count() >= $session->capacity) {
            return back()->with('status', 'Sesi sudah penuh. Coba sesi lain atau buat sesi belajar bareng sendiri.');
        }

        $session->participants()->attach($user->id);
        $this->notify($user, $session, 'Kamu terdaftar di sesi "'.$session->title.'"',
            'Sesi dimulai '.$session->starts_at->translatedFormat('l, j F Y \p\u\k\u\l H.i').'. Tombol masuk ruang aktif 10 menit sebelum mulai.');

        return back()->with('status', 'Kamu terdaftar. Pengingat ada di Kotak Surat.');
    }

    /** Masuk ruang video: catat kehadiran lalu buka ruangnya. */
    public function enter(Request $request, StudySession $session, Gamification $rewards)
    {
        $user = $request->user();
        $isHost = $user->id === $session->host_id;

        if (! $session->isOpen()) {
            return redirect()->route('sessions.show', $session)->with('status', $session->isOver()
                ? 'Sesi sudah selesai.'
                : 'Ruang dibuka 10 menit sebelum sesi mulai.');
        }

        if (! $isHost && ! $session->participants()->where('users.id', $user->id)->exists()) {
            if ($session->participants()->count() >= $session->capacity) {
                return redirect()->route('sessions.show', $session)->with('status', 'Sesi sudah penuh.');
            }
            $session->participants()->attach($user->id);
        }

        $session->participants()->updateExistingPivot($user->id, ['joined_at' => now()]);

        if (! $isHost) {
            $rewards->award($user, 'sesi:'.$session->id, 10, 'sesi', 'Hadir di Ruang Bersama: '.Str::limit($session->title, 60));
            $attended = $user->belongsToMany(StudySession::class, 'study_session_participants')->wherePivotNotNull('joined_at')->count();
            if ($attended >= 3) {
                $rewards->grant($user, 'teman-belajar');
            }
        }

        return redirect()->away($session->roomUrl());
    }

    public function summary(Request $request, StudySession $session, Gamification $rewards)
    {
        $user = $request->user();
        abort_unless($user->id === $session->host_id || $user->isAdmin(), 403);
        abort_unless(now()->gte($session->starts_at), 422, 'Ringkasan ditulis setelah sesi dimulai.');

        $data = $request->validate(['summary' => ['required', 'string', 'min:40', 'max:4000']], [
            'summary.min' => 'Tulis ringkasan minimal 40 huruf: apa yang dibahas, kesimpulan, dan pertanyaan yang masih terbuka.',
        ]);

        $first = $session->summary === null;
        $session->update(['summary' => $data['summary']]);

        $attended = $session->participants()->wherePivotNotNull('joined_at')->where('users.id', '!=', $session->host_id)->count();
        if ($attended >= 2) {
            $rewards->award($session->host, 'tuan-rumah:'.$session->id, 15, 'bantu', 'Memandu Ruang Bersama: '.Str::limit($session->title, 60));
        }

        if ($first) {
            foreach ($session->participants()->where('users.id', '!=', $session->host_id)->get() as $p) {
                $this->notify($p, $session, 'Ringkasan sesi "'.$session->title.'" sudah ada', Str::limit($data['summary'], 400));
            }
        }

        return back()->with('status', 'Ringkasan tersimpan dan dikirim ke peserta.');
    }

    public function cancel(Request $request, StudySession $session)
    {
        $user = $request->user();
        abort_unless($user->id === $session->host_id || $user->isAdmin(), 403);
        abort_if($session->isOver(), 422);

        $session->update(['status' => 'cancelled']);
        foreach ($session->participants()->where('users.id', '!=', $session->host_id)->get() as $p) {
            $this->notify($p, $session, 'Sesi "'.$session->title.'" dibatalkan', 'Tuan rumah membatalkan sesi ini. Lihat sesi lain di Ruang Bersama.');
        }
        NyakolaSystemService::logActivity($user, 'session.cancelled', "{$user->name} membatalkan sesi Ruang Bersama: {$session->title}.", 'StudySession', $session->id);

        return redirect()->route('sessions.index')->with('status', 'Sesi dibatalkan dan peserta sudah diberi tahu.');
    }

    /** Laporan perilaku tidak pantas: diteruskan ke semua admin, yang bisa membatalkan sesi. */
    public function report(Request $request, StudySession $session)
    {
        $user = $request->user();
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']], [
            'reason.min' => 'Ceritakan singkat apa yang terjadi, minimal 10 huruf.',
        ]);

        $subject = 'Laporan sesi Ruang Bersama: '.$session->title;
        $body = 'Pelapor: '.$user->name.' ('.$user->email.")\nTuan rumah: ".($session->host->name ?? '-')."\n\n".$data['reason'];
        foreach (User::where('role', 'admin')->get() as $admin) {
            $this->notify($admin, $session, $subject, $body);
        }
        NyakolaSystemService::logActivity($user, 'session.reported', "{$user->name} melaporkan sesi: {$session->title}.", 'StudySession', $session->id);

        return back()->with('status', 'Laporanmu sudah diteruskan ke admin. Terima kasih sudah menjaga Ruang Bersama tetap aman.');
    }

    private function ensureCanHost(User $user): void
    {
        abort_if($user->isStudent() && $user->needsOnboarding(), 403, 'Selesaikan perkenalan singkat dulu.');
    }

    private function notify(User $to, StudySession $session, string $subject, string $body): void
    {
        $html = '<div style="font-family:sans-serif;background:#FDF4E3;padding:24px;color:#123F30;border-radius:14px;">'
            .'<h2 style="margin:0 0 10px;font-size:19px;">'.e($subject).'</h2>'
            .'<p style="line-height:1.6;margin:0 0 12px;">'.nl2br(e($body)).'</p>'
            .'<p style="margin:0;"><a href="'.e(route('sessions.show', $session)).'">Buka halaman sesi</a></p>'
            .'</div>';

        NyakolaSystemService::sendAndLogEmail($to, 'ruang_bersama', $subject, $html);
    }
}
