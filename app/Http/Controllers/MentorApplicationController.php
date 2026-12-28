<?php

namespace App\Http\Controllers;

use App\Models\MentorApplication;
use App\Models\User;
use App\Services\MentorAccountService;
use App\Services\NyakolaSystemService;
use App\Support\Curriculum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Jalur masuk mentor: formulir lamaran publik, antrean tinjauan admin, dan penambahan mentor langsung oleh admin.
 * Melamar tidak membuat akun. Akun baru lahir saat admin menyetujui.
 */
class MentorApplicationController extends Controller
{
    public function __construct(private MentorAccountService $accounts) {}

    public function create(Request $request)
    {
        if ($request->user()?->isStaff()) {
            return redirect()->to($request->user()->homeUrl())->with('status', 'Akunmu sudah punya akses mentor.');
        }

        return view('mentor-apply.form', ['title' => 'Gabung sebagai mentor · NYAKOLA']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'institution' => ['required', 'string', 'max:120'],
            'strands' => ['required', 'array', 'min:1'],
            'strands.*' => ['string', Rule::in(array_keys(Curriculum::STRANDS))],
            'experience' => ['required', 'string', 'min:20', 'max:2000'],
            'portfolio_url' => ['required', 'url:http,https', 'max:255'],
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
        ], [
            'name.required' => 'Tulis nama lengkapmu.',
            'email.required' => 'Tulis email yang bisa kami hubungi.',
            'email.email' => 'Periksa lagi penulisan emailmu.',
            'institution.required' => 'Tulis sekolah atau instansi asalmu.',
            'strands.required' => 'Pilih minimal satu bidang yang kamu kuasai.',
            'experience.required' => 'Ceritakan singkat pengalaman mengajarmu.',
            'experience.min' => 'Ceritakan pengalaman mengajarmu sedikit lebih lengkap, minimal 20 karakter.',
            'portfolio_url.required' => 'Isi tautan CV, LinkedIn, atau portofoliomu. Admin memakainya untuk verifikasi.',
            'portfolio_url.max' => 'Tautan terlalu panjang, maksimal 255 karakter. Pakai tautan berbagi yang lebih pendek.',
            'portfolio_url.url' => 'Tautan harus lengkap dan diawali http:// atau https://.',
            'reason.required' => 'Tulis alasanmu ingin bergabung.',
            'reason.min' => 'Tulis alasanmu sedikit lebih lengkap, minimal 20 karakter.',
        ]);
        $email = strtolower(trim($data['email']));

        // Lamaran yang masih ditinjau tidak digandakan atau ditimpa. Jawabannya sama, supaya status orang lain tidak bocor.
        if (! MentorApplication::where('email', $email)->where('status', 'pending')->exists()) {
            $application = MentorApplication::create([
                'name' => trim($data['name']),
                'email' => $email,
                'institution' => trim($data['institution']),
                'strands_json' => array_values(array_unique($data['strands'])),
                'experience' => trim($data['experience']),
                'portfolio_url' => $data['portfolio_url'],
                'reason' => trim($data['reason']),
            ]);
            NyakolaSystemService::logActivity(null, 'mentor.applied', 'Lamaran mentor baru masuk dan menunggu tinjauan.', 'MentorApplication', $application->id);
        }

        $request->session()->put('mentor_applied', $email);

        return redirect()->route('mentor-apply.sent');
    }

    public function sent(Request $request)
    {
        $email = $request->session()->get('mentor_applied');
        if (! $email) {
            return redirect()->route('mentor-apply.create');
        }

        return view('mentor-apply.sent', ['email' => $email, 'title' => 'Pengajuan terkirim · NYAKOLA']);
    }

    public function approve(Request $request, MentorApplication $application)
    {
        $note = $this->note($request);
        $existing = User::whereRaw('lower(email) = ?', [$application->email])->first();
        if ($existing?->isStaff()) {
            return $this->back()->with('status', "{$application->email} sudah punya akun {$existing->role}. Tolak lamaran ini bila tidak diperlukan lagi.");
        }

        $user = DB::transaction(function () use ($request, $application, $note, $existing): ?User {
            // Dua admin yang menekan tombol bersamaan tidak boleh membuat dua akun.
            if (! $this->close($application, 'approved', $note, $request->user())) {
                return null;
            }
            $user = $existing ? $this->accounts->promote($existing) : $this->accounts->create($application->only(['name', 'email', 'institution']));
            $application->update(['user_id' => $user->id]);

            return $user;
        });
        if (! $user) {
            return $this->back()->with('status', 'Lamaran ini sudah ditinjau.');
        }

        NyakolaSystemService::logActivity($request->user(), 'user.mentor_approved', "Menyetujui lamaran mentor {$user->name}.", 'User', $user->id);
        if ($existing) {
            $this->accounts->announce($user);

            return $this->back()->with('status', "{$user->name} kini mentor. Ia masuk dengan kata sandi yang sudah dimilikinya.");
        }

        return $this->invited($user, "Lamaran {$user->name} disetujui dan akun mentornya sudah dibuat.");
    }

    public function reject(Request $request, MentorApplication $application)
    {
        if (! $this->close($application, 'rejected', $this->note($request), $request->user())) {
            return $this->back()->with('status', 'Lamaran ini sudah ditinjau.');
        }
        NyakolaSystemService::logActivity($request->user(), 'user.mentor_rejected', "Menolak lamaran mentor {$application->name}.", 'MentorApplication', $application->id);
        $this->accounts->announceRejection($application);

        return $this->back()->with('status', "Lamaran {$application->name} ditolak.");
    }

    /** Hanya lamaran yang ditolak: datanya tidak perlu disimpan lagi. */
    public function destroy(Request $request, MentorApplication $application)
    {
        abort_unless($application->status === 'rejected', 422, 'Hanya lamaran yang ditolak yang bisa dihapus.');
        $application->delete();
        NyakolaSystemService::logActivity($request->user(), 'mentor.application_deleted', 'Menghapus data satu lamaran mentor yang ditolak.');

        return $this->back()->with('status', 'Data lamaran dihapus.');
    }

    /** Menambah mentor langsung, tanpa lamaran. */
    public function storeMentor(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validateWithBag('mentor', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'institution' => ['required', 'string', 'max:120'],
            'strands' => ['required', 'array', 'min:1'],
            'strands.*' => ['string', Rule::in(array_keys(Curriculum::STRANDS))],
            'access' => ['required', 'in:link,password'],
            'password' => ['nullable', 'required_if:access,password', 'string', 'min:8'],
        ], [
            'name.required' => 'Tulis nama mentor.',
            'email.required' => 'Tulis email mentor.',
            'email.email' => 'Periksa lagi penulisan emailnya.',
            'email.unique' => 'Email ini sudah punya akun. Ubah perannya di Pengguna & peran.',
            'institution.required' => 'Tulis sekolah atau instansinya.',
            'strands.required' => 'Pilih minimal satu bidang.',
            'password.required_if' => 'Tulis kata sandi sementara, atau pilih kirim tautan.',
            'password.min' => 'Kata sandi sementara minimal 8 karakter.',
        ]);
        $usesPassword = $data['access'] === 'password';

        $user = DB::transaction(function () use ($request, $data, $usesPassword): User {
            $user = $this->accounts->create($data, $usesPassword ? $data['password'] : null);
            MentorApplication::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'institution' => $user->institution,
                'strands_json' => array_values(array_unique($data['strands'])),
                'source' => 'admin',
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            // Lamaran lama dengan email yang sama tidak perlu ditinjau lagi.
            MentorApplication::where('email', $user->email)->where('status', 'pending')->update([
                'status' => 'approved', 'user_id' => $user->id, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            ]);

            return $user;
        });
        NyakolaSystemService::logActivity($request->user(), 'user.created', "Menambahkan mentor {$user->name}.", 'User', $user->id);

        if ($usesPassword) {
            $this->accounts->announce($user);

            return $this->back()->with('status', "Akun mentor {$user->name} siap. Sampaikan kata sandi sementaranya langsung kepada mentor.");
        }

        return $this->invited($user, "Akun mentor {$user->name} sudah dibuat.");
    }

    /** Tautan baru untuk mentor yang belum sempat membuat kata sandi. */
    public function resendInvite(User $targetUser)
    {
        abort_unless($targetUser->isMentor() && DB::table('mentor_invite_tokens')->where('email', $targetUser->email)->exists(), 422, 'Mentor ini sudah membuat kata sandinya.');

        return $this->invited($targetUser, "Tautan baru untuk {$targetUser->name} sudah dibuat.");
    }

    private function invited(User $user, string $message)
    {
        $invite = $this->accounts->invite($user);

        return $this->back()
            ->with('mentor_invite', $invite)
            ->with('status', $message.($invite['sent'] ? ' Tautan atur kata sandi dikirim ke emailnya.' : ' Email belum aktif di server ini, jadi salin tautannya di bawah.'));
    }

    private function close(MentorApplication $application, string $status, ?string $note, User $admin): bool
    {
        $changed = MentorApplication::whereKey($application->id)->where('status', 'pending')->update([
            'status' => $status, 'admin_note' => $note, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        $application->refresh();

        return $changed === 1;
    }

    private function note(Request $request): ?string
    {
        return $request->validate(['admin_note' => ['nullable', 'string', 'max:1000']])['admin_note'] ?? null;
    }

    private function back()
    {
        return redirect()->route('admin.dashboard', ['tab' => 'mentor']);
    }
}
