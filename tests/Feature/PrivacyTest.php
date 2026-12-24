<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use App\Models\UserModuleProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Kebijakan privasi: persetujuan saat daftar, hak unduh dan hapus, dan mentor hanya melihat siswa di modulnya.
 * Sengaja tanpa DatabaseSeeder agar cepat.
 */
class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function module(string $code, ?User $author = null): Module
    {
        return Module::forceCreate([
            'slug' => strtolower($code).'-uji', 'code' => $code, 'title' => 'Modul '.$code,
            'subtitle' => 'Uji', 'summary' => 'Uji', 'status' => 'published', 'author_id' => $author?->id,
        ]);
    }

    private function student(string $name = 'Siswa Uji'): User
    {
        return User::factory()->create(['name' => $name, 'role' => 'student', 'onboarded_at' => now()]);
    }

    public function test_privacy_page_is_public_and_linked_from_footer(): void
    {
        $this->get('/privasi')->assertOk()
            ->assertSee('Kebijakan privasi')
            ->assertSee('Nomor 27 Tahun 2022')
            ->assertSee('Unduh dataku');
        $this->get('/tentang')->assertSee(route('privasi'), false);
    }

    public function test_register_requires_consent_and_records_it(): void
    {
        $form = ['name' => 'Rina', 'email' => 'rina@contoh.id', 'role' => 'student', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        $this->post('/daftar', $form)->assertSessionHasErrors('consent');
        $this->assertDatabaseMissing('users', ['email' => 'rina@contoh.id']);

        $this->post('/daftar', $form + ['consent' => '1'])->assertRedirect('/dashboard');
        $this->assertNotNull(User::where('email', 'rina@contoh.id')->value('privacy_consent_at'));
    }

    public function test_student_can_download_own_data_without_secrets(): void
    {
        $user = $this->student();
        $module = $this->module('S10-91');
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id]);

        $res = $this->actingAs($user)->get(route('profile.export'))->assertOk();
        $this->assertStringContainsString('attachment;', $res->headers->get('Content-Disposition'));
        $res->assertJsonPath('akun.email', $user->email)->assertJsonCount(1, 'kemajuan_modul');
        $this->assertStringNotContainsString('password', $res->getContent());
        $this->assertStringNotContainsString('remember_token', $res->getContent());
    }

    public function test_student_can_delete_account_with_password(): void
    {
        $user = $this->student('Akan Dihapus');
        $module = $this->module('S10-92');
        UserModuleProgress::create(['user_id' => $user->id, 'module_id' => $module->id]);
        DB::table('activity_logs')->insert(['user_id' => $user->id, 'actor_name' => 'Akan Dihapus', 'actor_role' => 'student', 'action' => 'auth.register', 'description' => 'Akun baru Akan Dihapus', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($user)->delete(route('profile.destroy'), ['delete_password' => 'salah'])
            ->assertSessionHasErrors('delete_password');
        $this->assertModelExists($user);

        $this->delete(route('profile.destroy'), ['delete_password' => 'password'])->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('user_module_progress', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('activity_logs', ['actor_name' => 'Akan Dihapus']);
    }

    public function test_admin_cannot_delete_own_account_from_profile(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->delete(route('profile.destroy'), ['delete_password' => 'password'])
            ->assertSessionHasErrors('delete_password');
        $this->assertModelExists($admin);
    }

    public function test_mentor_only_sees_students_of_own_modules(): void
    {
        $mentor = User::factory()->create(['role' => 'mentor']);
        $own = $this->module('E11-91', $mentor);
        $other = $this->module('E11-92');
        $inOwn = $this->student('Siswa Modulku');
        $inOther = $this->student('Siswa Modul Lain');
        UserModuleProgress::create(['user_id' => $inOwn->id, 'module_id' => $own->id]);
        UserModuleProgress::create(['user_id' => $inOther->id, 'module_id' => $other->id]);

        $this->actingAs($mentor)->get(route('mentor.dashboard'))->assertOk()
            ->assertSee('Siswa Modulku')
            ->assertDontSee('Siswa Modul Lain');

        $csv = $this->get(route('mentor.export-cbm'))->streamedContent();
        $this->assertStringNotContainsString('Siswa Modul Lain', $csv);
    }
}
