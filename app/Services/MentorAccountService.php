<?php

namespace App\Services;

use App\Models\MentorApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Satu-satunya tempat akun mentor dibuat: dari lamaran yang disetujui atau ditambahkan langsung oleh admin.
 * Kata sandi tidak pernah dikirim lewat email. Mentor membuatnya sendiri lewat tautan pribadi yang berlaku 7 hari.
 */
class MentorAccountService
{
    public const INVITE_BROKER = 'mentor_invites';

    /** @param  array{name:string, email:string, institution:string}  $data */
    public function create(array $data, ?string $password = null): User
    {
        // Tautan lama milik akun yang pernah dihapus tidak boleh berlaku untuk akun baru ini.
        DB::table('mentor_invite_tokens')->where('email', strtolower(trim($data['email'])))->delete();

        return User::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'institution' => trim($data['institution']),
            'role' => 'mentor',
            'password' => Hash::make($password ?? Str::random(48)),
            'avatar_code' => 'aru-teaching',
            'is_demo' => false,
        ]);
    }

    /** Akun siswa yang sudah ada naik menjadi mentor; kata sandinya tetap. */
    public function promote(User $user): User
    {
        $user->update(['role' => 'mentor', 'mentor_request_status' => 'approved', 'avatar_code' => 'aru-teaching']);

        return $user;
    }

    /**
     * Mengirim tautan atur kata sandi. Bila email tidak benar-benar terkirim (SMTP belum aktif), tautannya
     * dikembalikan supaya admin bisa menyampaikannya sendiri. Tautan tidak disimpan di log email.
     *
     * @return array{name:string, email:string, sent:bool, url:?string}
     */
    public function invite(User $user): array
    {
        $token = Password::broker(self::INVITE_BROKER)->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => $user->email, 'undangan' => 1]);

        $body = fn (string $action) => $this->html('Akun mentormu sudah siap', $user->name,
            '<p style="line-height:1.7;margin:0 0 16px;">Akunmu sebagai mentor NYAKOLA sudah dibuat. Buat kata sandimu dulu, lalu kamu langsung masuk ke Ruang mentor.</p>'
            .$action
            .'<p style="line-height:1.7;margin:16px 0 0;font-size:13px;">Tautan ini berlaku 7 hari dan hanya untukmu. Kalau sudah lewat, buka halaman masuk lalu pilih "Lupa kata sandi".</p>');

        $log = NyakolaSystemService::sendAndLogEmail(
            $user, 'welcome', 'Akun mentor NYAKOLA-mu sudah siap',
            $body('<p style="margin:0;"><a href="'.e($url).'" style="display:inline-block;background:#FED13A;color:#123F30;font-weight:700;padding:12px 22px;border-radius:999px;text-decoration:none;">Buat kata sandi</a></p>'),
            $body('<p style="margin:0;font-weight:700;">Tautan pribadi untuk membuat kata sandi tidak disimpan di sini demi keamanan.</p>'),
        );
        $sent = $log->delivery_status === 'sent';

        return ['name' => $user->name, 'email' => $user->email, 'sent' => $sent, 'url' => $sent ? null : $url];
    }

    /** Kabar akun aktif untuk mentor yang sudah punya kata sandi. */
    public function announce(User $user): void
    {
        NyakolaSystemService::sendAndLogEmail($user, 'welcome', 'Akun mentormu sudah aktif', $this->html(
            'Akun mentormu sudah aktif', $user->name,
            '<p style="line-height:1.7;margin:0 0 12px;">Sekarang kamu bisa membuka Ruang mentor dan menyusun modul di Studio Modul.</p>'
            .'<p style="line-height:1.7;margin:0;">Kalau kata sandimu diberikan admin, ganti dengan milikmu sendiri lewat "Lupa kata sandi" di halaman masuk.</p>'
        ));
    }

    public function announceRejection(MentorApplication $application): void
    {
        NyakolaSystemService::sendAndLogEmailTo(
            null, $application->email, $application->name, 'info', 'Kabar pengajuan mentormu di NYAKOLA',
            $this->html('Terima kasih sudah melamar', $application->name,
                '<p style="line-height:1.7;margin:0;">Kami sudah membaca pengajuanmu. Untuk saat ini kami belum bisa menerimanya. Kamu boleh mengajukan lagi kapan saja bila ada pengalaman atau karya baru yang ingin kamu ceritakan.</p>')
        );
    }

    private function html(string $title, string $name, string $body): string
    {
        return '<div style="font-family:sans-serif;background:#FDF4E3;padding:28px;color:#123F30;border-radius:16px;">'
            .'<h2 style="margin:0 0 12px;font-size:22px;">'.e($title).'</h2>'
            .'<p style="line-height:1.7;margin:0 0 12px;">Halo, '.e($name).'.</p>'.$body.'</div>';
    }
}
