<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\User;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember', false))) {
            $request->session()->regenerate();
            /** @var User $user */
            $user = Auth::user();

            NyakolaSystemService::logActivity(
                $user,
                'auth.login',
                "{$user->name} masuk ke sistem sebagai {$user->role}.",
                'User',
                $user->id
            );

            return $this->redirectByRole($user)->with('status', "Selamat datang kembali, {$user->name}.");
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi belum cocok. Silakan periksa kembali.',
        ])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', 'in:student,mentor'],
            'institution' => ['required_if:role,mentor', 'nullable', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'consent' => ['accepted'],
        ], [
            'consent.accepted' => 'Centang persetujuan dulu. Kalau umurmu di bawah 18 tahun, minta izin orang tua atau walimu.',
            'email.unique' => 'Email ini sudah terdaftar. Coba masuk, atau pakai "Lupa kata sandi".',
            'institution.required_if' => 'Tulis sekolah atau lembaga tempatmu mengajar.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Kedua kata sandi belum sama.',
        ]);

        $requestedMentor = $data['role'] === 'mentor';

        $user = User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'institution' => $data['institution'] ?? null,
            'role' => 'student',
            'mentor_request_status' => $requestedMentor ? 'pending' : null,
            'password' => Hash::make($data['password']),
            'avatar_code' => $requestedMentor ? 'aru-teaching' : 'raka-ready',
            'is_demo' => false,
            'privacy_consent_at' => now(),
        ]);

        Auth::login($user, true);
        $request->session()->regenerate();

        NyakolaSystemService::logActivity(
            $user,
            'auth.register',
            $requestedMentor
                ? "Akun baru {$user->name} ({$user->institution}) mengajukan peran mentor."
                : "Akun baru {$user->name} sebagai pelajar.",
            'User',
            $user->id
        );

        $mentorNote = $requestedMentor
            ? '<p style="background:#FFF8D6;padding:12px 14px;border-left:4px solid #FED13A;border-radius:10px;margin:0 0 16px;font-size:13px;">Pengajuanmu sebagai <strong>guru/mentor</strong> sedang ditinjau admin. Setelah disetujui, menu Studio Modul terbuka di akunmu. Sambil menunggu, kamu bisa mencoba modul seperti pelajar.</p>'
            : '';

        $welcomeHtml = '<div style="font-family:sans-serif;background:#FDF4E3;padding:28px;color:#123F30;border-radius:16px;">'
            .'<h2 style="margin:0 0 12px;font-size:22px;">Selamat datang, '.e($user->name).'</h2>'
            .'<p style="line-height:1.7;margin:0 0 16px;">Akunmu sudah siap. Langkah pertama: jawab beberapa pertanyaan singkat supaya kami bisa menyiapkan modul yang pas untukmu. Setelah itu, dasbor selalu menunjukkan satu langkah berikutnya.</p>'
            .$mentorNote
            .'<p style="line-height:1.7;margin:0;">Sedikit setiap hari lebih baik daripada banyak sekali lalu berhenti. Sampai jumpa di modul pertamamu.</p>'
            .'</div>';

        NyakolaSystemService::sendAndLogEmail($user, 'welcome', 'Selamat datang di NYAKOLA', $welcomeHtml);

        return $this->redirectByRole($user)->with('status', $requestedMentor
            ? 'Akun dibuat. Pengajuan mentor sedang ditinjau admin.'
            : 'Akun dibuat. Yuk kenalan sebentar.');
    }

    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Jawaban selalu sama agar tidak membocorkan email mana yang terdaftar.
        Password::sendResetLink($request->only('email'));

        return back()->with('status', 'Jika email itu terdaftar, tautan atur ulang sudah dikirim. Periksa kotak masuk dan folder spam.');
    }

    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], ['password.min' => 'Kata sandi minimal 8 karakter.', 'password.confirmed' => 'Kedua kata sandi belum sama.']);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                Auth::login($user, true);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors([
                'email' => 'Tautan ini sudah tidak berlaku atau emailnya tidak cocok. Minta tautan baru.',
            ]);
        }

        $request->session()->regenerate();

        return $this->redirectByRole(Auth::user())->with('status', 'Kata sandi baru tersimpan.');
    }

    public function demoLogin(Request $request, string $persona)
    {
        if (! config('nyakola.demo_login_enabled', false)) {
            abort(404);
        }

        $emailMap = [
            'siswa_baru' => 'siswa.baru@nyakola.id',
            'siswa_aktif' => 'siswa.aktif@nyakola.id',
            'mentor' => 'mentor.ebt@nyakola.id',
            'admin' => 'admin@nyakola.id',
        ];

        if (! isset($emailMap[$persona])) {
            abort(404, 'Persona demo tidak dikenali.');
        }

        $user = User::where('email', $emailMap[$persona])->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun demo belum tersedia. Pastikan database sudah di-seed.',
            ]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        NyakolaSystemService::logActivity(
            $user,
            'auth.demo_switch',
            "Berpindah ke akun demo {$user->name} ({$user->role}).",
            'User',
            $user->id
        );

        return $this->redirectByRole($user)->with('status', "Aktif sebagai {$user->name} ({$this->roleLabel($user->role)}).");
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            NyakolaSystemService::logActivity(
                $user,
                'auth.logout',
                "{$user->name} keluar dari sesi aplikasi.",
                'User',
                $user->id
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Kamu telah keluar dengan aman.');
    }

    public function emailInbox(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();
        $scope = ($user->isAdmin() && $request->query('cakupan') === 'sistem') ? 'sistem' : 'pribadi';

        $unreadIds = [];
        if ($user->isAdmin() && $scope === 'sistem') {
            $emails = EmailLog::latest('sent_at')->take(40)->get();
        } else {
            $emails = EmailLog::where('user_id', $user->id)->latest('sent_at')->take(30)->get();
            $unreadIds = $emails->whereNull('read_at')->pluck('id')->all();
            EmailLog::where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
        }

        return view('emails.inbox', compact('emails', 'user', 'scope', 'unreadIds'));
    }

    protected function redirectByRole(User $user)
    {
        if ($user->isAdmin() && Route::has('admin.dashboard')) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isMentor() && Route::has('mentor.dashboard')) {
            return redirect()->route('mentor.dashboard');
        }
        if (Route::has('dashboard')) {
            return redirect()->route('dashboard');
        }

        return redirect()->route('modules.index');
    }

    protected function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'mentor' => 'Mentor Pendidik',
            default => 'Pelajar',
        };
    }
}
