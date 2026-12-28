<?php

namespace Tests\Feature;

use App\Models\EmailLog;
use App\Models\MentorApplication;
use App\Models\User;
use App\Support\Curriculum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Jalur masuk mentor: /daftar khusus siswa, lamaran di /gabung-mentor, dan mentor yang ditambahkan admin. */
class MentorAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::where('email', 'admin@nyakola.id')->firstOrFail();
    }

    private function application(array $override = []): array
    {
        return $override + [
            'name' => 'Ibu Sari Wulandari',
            'email' => 'Sari.Guru@Contoh.id',
            'institution' => 'SMAN 1 Garut',
            'strands' => ['science', 'mathematics'],
            'experience' => 'Mengajar fisika kelas 10 dan 11 selama delapan tahun.',
            'portfolio_url' => 'https://contoh.id/sari',
            'reason' => 'Ingin membantu siswa di luar kelas saya memahami fisika.',
        ];
    }

    private function submitted(array $override = []): MentorApplication
    {
        $this->post(route('mentor-apply.store'), $this->application($override))->assertSessionHasNoErrors();

        return MentorApplication::latest('id')->firstOrFail();
    }

    // ---------- /daftar ----------

    public function test_register_page_is_for_students_only(): void
    {
        $this->get(route('register'))->assertOk()
            ->assertDontSee('name="role"', false)
            ->assertDontSee('value="mentor"', false);

        $form = ['name' => 'Coba', 'email' => 'coba@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'consent' => '1'];
        $this->post(route('register.submit'), $form + ['role' => 'mentor'])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'coba@contoh.id']);

        $this->post(route('register.submit'), $form)->assertRedirect(route('dashboard'));
        $user = User::where('email', 'coba@contoh.id')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNull($user->mentor_request_status);
    }

    // ---------- /gabung-mentor ----------

    public function test_application_is_stored_without_creating_an_account(): void
    {
        $users = User::count();
        $this->get(route('mentor-apply.create'))->assertOk()->assertSee('Gabung sebagai mentor');
        $this->get(route('tentang'))->assertSee(route('mentor-apply.create'), false);

        $this->post(route('mentor-apply.store'), $this->application())->assertRedirect(route('mentor-apply.sent'));
        $this->get(route('mentor-apply.sent'))->assertOk()->assertSee('sedang ditinjau admin')->assertSee('sari.guru@contoh.id');

        $this->assertGuest();
        $this->assertSame($users, User::count());
        $this->assertDatabaseHas('mentor_applications', ['email' => 'sari.guru@contoh.id', 'status' => 'pending', 'source' => 'form', 'user_id' => null]);
        $this->assertSame(['science', 'mathematics'], MentorApplication::first()->strands_json);
    }

    public function test_application_is_validated_and_a_pending_one_is_not_duplicated(): void
    {
        $this->post(route('mentor-apply.store'), $this->application(['portfolio_url' => 'javascript:alert(1)']))->assertSessionHasErrors('portfolio_url');
        $this->post(route('mentor-apply.store'), $this->application(['strands' => ['sihir']]))->assertSessionHasErrors('strands.0');
        $this->post(route('mentor-apply.store'), ['email' => 'x'])->assertSessionHasErrors(['name', 'email', 'institution', 'strands', 'experience', 'portfolio_url', 'reason']);
        $this->assertSame(0, MentorApplication::count());

        $this->submitted();
        $this->post(route('mentor-apply.store'), $this->application(['name' => 'Orang Lain']))->assertRedirect(route('mentor-apply.sent'));
        $this->assertSame(['Ibu Sari Wulandari'], MentorApplication::pluck('name')->all());
    }

    public function test_application_needs_a_cv_or_portfolio_link(): void
    {
        $html = $this->get(route('mentor-apply.create'))->assertOk()->assertSee('Wajib untuk verifikasi admin.')->assertDontSee('Opsional')->getContent();
        $this->assertMatchesRegularExpression('/<input id="portfolio_url"[^>]*\srequired\s/', $html);

        foreach ([null, '', 'bukan tautan', 'https://contoh.id/'.str_repeat('a', 250)] as $link) {
            $this->post(route('mentor-apply.store'), $this->application(['portfolio_url' => $link]))->assertSessionHasErrors('portfolio_url');
        }
        $this->assertSame(0, MentorApplication::count());

        $link = 'https://drive.google.com/file/d/contoh/view';
        $this->assertSame($link, $this->submitted(['portfolio_url' => $link])->portfolio_url);
    }

    public function test_mentor_link_lives_on_account_pages_not_in_the_navbar(): void
    {
        // Di beranda tamu tautannya hanya ada di footer.
        $html = $this->get(route('home'))->assertOk()->assertDontSee('Jadi mentor')->getContent();
        $this->assertSame(1, substr_count($html, 'href="'.route('mentor-apply.create').'"'));
        $this->assertStringNotContainsString(route('mentor-apply.create'), strstr($html, '</header>', true));

        foreach (['register' => ['Ingin mengajar dan menyusun modul?', 'Gabung sebagai mentor →'], 'login' => ['Ingin bergabung sebagai mentor?', 'Ajukan di sini →']] as $name => $texts) {
            $page = $this->get(route($name))->assertOk()->assertSeeInOrder($texts)->getContent();
            $this->assertSame(2, substr_count($page, 'href="'.route('mentor-apply.create').'"'), $name);
        }
        $this->get(route('tentang'))->assertSee('nyakola-btn-secondary text-sm">Gabung sebagai mentor →', false);
    }

    public function test_confirmation_page_needs_an_application_first(): void
    {
        $this->get(route('mentor-apply.sent'))->assertRedirect(route('mentor-apply.create'));
    }

    // ---------- Tinjauan admin ----------

    public function test_approval_creates_a_mentor_who_lands_in_the_mentor_room(): void
    {
        $application = $this->submitted();
        $this->actingAs($this->admin())->get(route('admin.dashboard', ['tab' => 'mentor']))->assertOk()
            ->assertSee('Lamaran Mentor')->assertSee('Ibu Sari Wulandari')->assertSee('+ Tambah Mentor');

        $response = $this->post(route('admin.applications.approve', $application), ['admin_note' => 'Portofolio bagus.']);
        $response->assertRedirect(route('admin.dashboard', ['tab' => 'mentor']));

        $mentor = User::where('email', 'sari.guru@contoh.id')->firstOrFail();
        $this->assertSame('mentor', $mentor->role);
        $this->assertFalse($mentor->needsOnboarding());
        $application->refresh();
        $this->assertSame(['approved', 'Portofolio bagus.', $mentor->id, $this->admin()->id], [$application->status, $application->admin_note, $application->user_id, $application->reviewed_by]);

        // Email tidak aktif di tes, jadi admin menerima tautannya; tautan itu tidak tersimpan di log email.
        $invite = $response->getSession()->get('mentor_invite');
        $this->assertFalse($invite['sent']);
        $token = basename((string) parse_url($invite['url'], PHP_URL_PATH));
        $log = EmailLog::where('recipient_email', $mentor->email)->firstOrFail();
        $this->assertStringNotContainsString($token, $log->body_html);
        $this->get(route('admin.dashboard', ['tab' => 'mentor']))->assertSee('Buat tautan baru');

        auth()->logout();
        $this->get($invite['url'])->assertOk()->assertSee('Buat kata sandi pertamamu');
        $new = ['token' => $token, 'email' => $mentor->email, 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1'];
        // Token undangan hanya berlaku lewat jalur undangan.
        $this->post(route('password.update'), $new)->assertSessionHasErrors();
        $this->assertGuest();
        $this->post(route('password.update'), $new + ['undangan' => '1'])->assertRedirect(route('mentor.dashboard'));
        $this->assertAuthenticatedAs($mentor->fresh());
        $this->assertTrue(Hash::check('sandibaru1', $mentor->fresh()->password));
        $this->assertSame(0, DB::table('mentor_invite_tokens')->count());
        $this->get(route('mentor.dashboard'))->assertOk();
    }

    public function test_invite_link_expires_after_seven_days(): void
    {
        $application = $this->submitted();
        $url = $this->actingAs($this->admin())->post(route('admin.applications.approve', $application))->getSession()->get('mentor_invite')['url'];
        auth()->logout();
        $payload = ['token' => basename((string) parse_url($url, PHP_URL_PATH)), 'email' => 'sari.guru@contoh.id', 'password' => 'sandibaru1', 'password_confirmation' => 'sandibaru1', 'undangan' => '1'];

        $this->travel(8)->days();
        $this->post(route('password.update'), $payload)->assertSessionHasErrors();
        $this->travelBack();
        $this->post(route('password.update'), $payload)->assertRedirect(route('mentor.dashboard'));
    }

    public function test_reviewed_application_cannot_be_reviewed_again(): void
    {
        $application = $this->submitted();
        $users = User::count();
        $this->actingAs($this->admin())->post(route('admin.applications.reject', $application), ['admin_note' => 'Belum sesuai.']);
        $this->assertSame(['rejected', 'Belum sesuai.'], [$application->fresh()->status, $application->fresh()->admin_note]);
        // Catatan admin bersifat internal.
        $this->assertStringNotContainsString('Belum sesuai.', EmailLog::where('recipient_email', $application->email)->firstOrFail()->body_html);

        $this->post(route('admin.applications.approve', $application));
        $this->assertSame('rejected', $application->fresh()->status);
        $this->assertSame($users, User::count());

        $this->delete(route('admin.applications.delete', $application))->assertRedirect();
        $this->assertModelMissing($application);
    }

    public function test_approval_uses_the_existing_account_of_the_applicant(): void
    {
        $student = User::factory()->create(['email' => 'sari.guru@contoh.id', 'role' => 'student', 'password' => Hash::make('sandilama1')]);
        $application = $this->submitted();
        $this->actingAs($this->admin())->get(route('admin.dashboard', ['tab' => 'mentor']))->assertSee('sudah dipakai akun siswa');
        $this->post(route('admin.applications.approve', $application))->assertSessionMissing('mentor_invite');

        $this->assertSame('mentor', $student->fresh()->role);
        $this->assertTrue(Hash::check('sandilama1', $student->fresh()->password));
        $this->assertSame(1, User::where('email', 'sari.guru@contoh.id')->count());
    }

    public function test_application_from_a_staff_email_is_not_approved(): void
    {
        $application = $this->submitted(['email' => 'mentor.ebt@nyakola.id']);
        $this->actingAs($this->admin())->post(route('admin.applications.approve', $application));
        $this->assertSame('pending', $application->fresh()->status);
    }

    // ---------- Tambah mentor manual ----------

    public function test_admin_adds_a_mentor_with_a_temporary_password(): void
    {
        $data = ['name' => 'Pak Dedi', 'email' => 'Dedi@Contoh.id', 'institution' => 'SMKN 2 Cimahi', 'strands' => ['engineering'], 'access' => 'password', 'password' => 'sementara9'];
        $this->actingAs($this->admin())->post(route('admin.mentors.store'), $data)->assertSessionHasNoErrors()->assertSessionMissing('mentor_invite');

        $mentor = User::where('email', 'dedi@contoh.id')->firstOrFail();
        $this->assertSame('mentor', $mentor->role);
        $this->assertDatabaseHas('mentor_applications', ['user_id' => $mentor->id, 'source' => 'admin', 'status' => 'approved']);
        $this->assertStringNotContainsString('sementara9', EmailLog::where('recipient_email', $mentor->email)->firstOrFail()->body_html);

        auth()->logout();
        $this->post(route('login.submit'), ['email' => 'dedi@contoh.id', 'password' => 'sementara9'])->assertRedirect(route('mentor.dashboard'));
    }

    public function test_admin_adds_a_mentor_with_a_link_and_can_renew_it(): void
    {
        $data = ['name' => 'Pak Dedi', 'email' => 'dedi@contoh.id', 'institution' => 'SMKN 2 Cimahi', 'strands' => ['engineering'], 'access' => 'link'];
        $first = $this->actingAs($this->admin())->post(route('admin.mentors.store'), $data)->getSession()->get('mentor_invite')['url'];
        $mentor = User::where('email', 'dedi@contoh.id')->firstOrFail();
        $second = $this->post(route('admin.mentors.invite', $mentor))->getSession()->get('mentor_invite')['url'];
        $this->assertNotSame($first, $second);

        $this->post(route('admin.mentors.store'), $data)->assertSessionHasErrorsIn('mentor', ['email']);
        $this->post(route('admin.mentors.store'), ['access' => 'password', 'email' => 'baru@contoh.id'] + $data)->assertSessionHasErrorsIn('mentor', ['password']);
        $this->assertSame(1, User::where('name', 'Pak Dedi')->count());
    }

    public function test_only_admin_manages_applications(): void
    {
        $application = $this->submitted();
        $this->actingAs(User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail());
        $this->post(route('admin.applications.approve', $application))->assertForbidden();
        $this->post(route('admin.mentors.store'), [])->assertForbidden();
        $this->assertSame('pending', $application->fresh()->status);
    }

    // ---------- Mentor lama tidak tersasar ke alur siswa ----------

    public function test_existing_mentor_never_reaches_student_onboarding(): void
    {
        $mentor = User::factory()->create(['role' => 'mentor', 'onboarded_at' => null, 'mentor_request_status' => null]);
        $this->actingAs($mentor);
        foreach (['dashboard', 'onboarding.show', 'login', 'register', 'mentor-apply.create'] as $name) {
            $this->get(route($name))->assertRedirect(route('mentor.dashboard'));
        }
        $this->actingAs($this->admin())->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_there_are_still_only_three_roles_and_four_strands(): void
    {
        $this->assertSame(['admin', 'mentor', 'student'], User::distinct()->orderBy('role')->pluck('role')->all());
        $this->assertCount(4, Curriculum::STRANDS);
    }

    public function test_deleting_an_account_removes_its_application(): void
    {
        $this->submitted(['email' => 'siswa.hapus@contoh.id']);
        $student = User::factory()->create(['email' => 'siswa.hapus@contoh.id', 'role' => 'student', 'password' => Hash::make('sandilama1')]);
        $this->actingAs($student)->delete(route('profile.destroy'), ['delete_password' => 'sandilama1'])->assertSessionHasNoErrors();
        $this->assertSame(0, MentorApplication::count());
    }
}
