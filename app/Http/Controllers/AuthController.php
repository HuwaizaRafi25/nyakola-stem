<?php

namespace App\Http\Controllers;

use App\Models\EmailLog;
use App\Models\User;
use App\Services\NyakolaSystemService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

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

        if (Auth::attempt($credentials, $request->boolean('remember', true))) {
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
            'email' => ['required', 'email', 'unique:users,email'],
            'institution' => ['required', 'string', 'max:120'],
            'role' => ['required', 'in:student,mentor'],
            'prior_exposure' => ['nullable', 'in:pemula_murni,pernah_teori,praktisi_vokasi'],
            'math_comfort' => ['nullable', 'in:worked_example,tantangan_rumus'],
            'learning_goal' => ['nullable', 'in:konsep_dasar,proyek_vokasi'],
            'password' => ['required', 'min:6', 'confirmed'],
        ]);

        $prior = $data['prior_exposure'] ?? 'pemula_murni';
        $math = $data['math_comfort'] ?? 'worked_example';
        $goal = $data['learning_goal'] ?? 'konsep_dasar';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'institution' => $data['institution'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'avatar_code' => $data['role'] === 'mentor' ? 'tara-cendrawasih' : 'bara-badak',
            'is_demo' => false,
            'cognitive_profile_json' => $data['role'] === 'student' ? [
                'prior_exposure' => $prior,
                'math_comfort' => $math,
                'learning_goal' => $goal,
                'auto_tour' => $prior === 'pemula_murni',
            ] : null,
        ]);

        Auth::login($user, true);

        NyakolaSystemService::logActivity(
            $user,
            'auth.register',
            "Pendaftaran akun baru {$user->name} ({$user->institution}) dengan peran {$user->role}.",
            'User',
            $user->id
        );

        $welcomeHtml = '<div style="font-family:sans-serif;background:#FDF4E3;padding:28px;color:#123F30;border-radius:16px;">'
            .'<p style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#398B60;font-weight:700;margin:0 0 8px;">NYAKOLA — PENDIDIKAN ENERGI NUSANTARA</p>'
            .'<h2 style="margin:0 0 12px;font-size:22px;">Wilujeng Sumping, '.e($user->name).'</h2>'
            .'<p style="line-height:1.7;margin:0 0 16px;">Terima kasih telah bergabung bersama ekosistem pembelajaran STEM terbuka NYAKOLA. Profil belajarmu telah disesuaikan agar perjalanan memahami energi terbarukan berlangsung bertahap, tenang, dan bermakna.</p>'
            .'<div style="background:#E9F2DF;padding:16px;border-radius:12px;margin-bottom:16px;">'
            .'<strong>Ringkasan Profil Akun:</strong><br>'
            .'Institusi: '.e($user->institution).'<br>'
            .'Peran: '.e(ucfirst($user->role))
            .'</div>'
            .'<p style="font-size:13px;color:#398B60;margin:0;">Cikaracak ninggang batu, laun-laun jadi legok.</p>'
            .'</div>';

        NyakolaSystemService::sendAndLogEmail(
            $user,
            'welcome',
            '[NYAKOLA] Selamat Datang & Ringkasan Profil Belajarmu',
            $welcomeHtml
        );

        return $this->redirectByRole($user)->with('status', 'Akun berhasil dibuat dan email sambutan telah dikirim ke Kotak Surat.');
    }

    public function demoLogin(string $persona)
    {
        $emailMap = [
            'siswa_baru' => 'siswa.baru@nyakola.id',
            'siswa_aktif' => 'siswa.aktif@nyakola.id',
            'mentor' => 'mentor.ebt@nyakola.id',
            'admin' => 'admin@nyakola.id',
        ];

        $targetEmail = $emailMap[$persona] ?? 'siswa.aktif@nyakola.id';
        $user = User::where('email', $targetEmail)->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun demo belum tersedia. Pastikan database sudah di-seed.',
            ]);
        }

        Auth::login($user, true);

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

    public function emailInbox()
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user && ($user->isAdmin() || $user->is_demo)) {
            $emails = EmailLog::latest('sent_at')->take(25)->get();
        } elseif ($user) {
            $emails = EmailLog::where('user_id', $user->id)->latest('sent_at')->take(25)->get();
        } else {
            $emails = EmailLog::latest('sent_at')->take(10)->get();
        }

        return view('emails.inbox', compact('emails', 'user'));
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
