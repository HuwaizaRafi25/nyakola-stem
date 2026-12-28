<?php

namespace Tests\Feature;

use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\User;
use App\Services\Gamification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityProfileUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_profiles_show_role_stats_and_hide_student_widgets(): void
    {
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();
        $mentor = User::where('email', 'mentor.ebt@nyakola.id')->firstOrFail();

        $this->actingAs($admin)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Admin')
            ->assertSee('Buka Panel admin')
            ->assertSee('Modul terbit')
            ->assertSee('Antrean tinjauan')
            ->assertSee('Ganti kata sandi')
            ->assertDontSee('Target tetes harian')
            ->assertDontSee('Tampilkan aku di Papan Pekan')
            ->assertDontSee('Buat tautan pendamping')
            ->assertDontSee('Perjalanan modul');

        $this->actingAs($mentor)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Mentor')
            ->assertSee('Buka Ruang mentor')
            ->assertSee('Modul disusun')
            ->assertDontSee('Target tetes harian')
            ->assertDontSee('Buat tautan pendamping');

        $this->actingAs($admin)->post(route('profile.guardian.create'))->assertForbidden();
        $this->actingAs($mentor)->delete(route('profile.guardian.revoke'))->assertForbidden();

        // Staf bisa memperbarui profil tanpa daily_goal.
        $this->actingAs($admin)->post(route('profile.update'), [
            'name' => 'Administrator Kurikulum',
            'bio' => 'Menjaga mutu kurikulum dan kurasi modul NYAKOLA.',
            'institution' => 'Tim Inti NYAKOLA',
            'avatar_code' => 'aru-happy',
        ])->assertRedirect();

        $this->assertSame('Administrator Kurikulum', $admin->fresh()->name);
        $this->assertSame('aru-happy', $admin->fresh()->avatar_code);
    }

    public function test_user_can_upload_replace_and_remove_custom_profile_photo(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@nyakola.id')->firstOrFail();

        $this->actingAs($admin)->post(route('profile.update'), [
            'name' => $admin->name,
            'bio' => 'Pengelola platform.',
            'institution' => 'NYAKOLA',
            'avatar_photo' => UploadedFile::fake()->image('profil-pertama.jpg', 240, 240),
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue($admin->hasUploadedAvatar());
        $this->assertLessThanOrEqual(30, strlen((string) $admin->avatar_code));
        $firstFile = $admin->uploadedAvatarFile();
        $this->assertNotNull($firstFile);
        Storage::disk('public')->assertExists('avatars/'.$firstFile);
        $this->get(route('profile.avatar', ['file' => $firstFile]))->assertOk();

        // Ganti dengan foto kedua: foto lama terhapus.
        $this->actingAs($admin)->post(route('profile.update'), [
            'name' => $admin->name,
            'avatar_photo' => UploadedFile::fake()->image('profil-kedua.png', 240, 240),
        ])->assertRedirect();

        $admin->refresh();
        $secondFile = $admin->uploadedAvatarFile();
        $this->assertNotSame($firstFile, $secondFile);
        Storage::disk('public')->assertMissing('avatars/'.$firstFile);
        Storage::disk('public')->assertExists('avatars/'.$secondFile);

        // Kembali ke maskot: foto kedua terhapus.
        $this->actingAs($admin)->post(route('profile.update'), [
            'name' => $admin->name,
            'avatar_code' => 'bara-happy',
            'remove_photo' => '1',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertFalse($admin->hasUploadedAvatar());
        $this->assertSame('bara-happy', $admin->avatar_code);
        Storage::disk('public')->assertMissing('avatars/'.$secondFile);
    }

    public function test_user_can_change_password_from_profile(): void
    {
        $student = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();

        $this->actingAs($student)->post(route('profile.password'), [
            'current_password' => 'salah-banget',
            'new_password' => 'sandiBaru2026!',
            'new_password_confirmation' => 'sandiBaru2026!',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($student)->post(route('profile.password'), [
            'current_password' => 'nyakola2026',
            'new_password' => 'sandiBaru2026!',
            'new_password_confirmation' => 'sandiBaru2026!',
        ])->assertRedirect()->assertSessionHas('status', 'Kata sandi diperbarui.');

        $this->assertTrue(Hash::check('sandiBaru2026!', $student->fresh()->password));
    }

    public function test_unseen_badge_triggers_global_celebration_modal_once(): void
    {
        $student = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        $this->assertTrue(app(Gamification::class)->grant($student, 'penjelajah-lab'));

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lencana baru diraih')
            ->assertSee('Penjelajah lab');

        // Kunjungan berikutnya tidak mengulang popup karena sudah ditandai terlihat.
        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Penjelajah lab');
    }

    public function test_forum_reply_appreciation_and_custom_indonesian_pagination(): void
    {
        $this->assertGreaterThanOrEqual(16, ForumThread::count());

        $this->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Berikutnya');

        $this->get(route('forum.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Sebelumnya');

        $student = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();
        $otherReply = ForumReply::where('user_id', '!=', $student->id)->firstOrFail();
        $before = (int) $otherReply->upvotes;

        $this->actingAs($student)->post(route('forum.reply-helpful', $otherReply))->assertRedirect();
        $this->assertSame($before + 1, (int) $otherReply->fresh()->upvotes);

        // Klik kedua idempoten.
        $this->actingAs($student)->post(route('forum.reply-helpful', $otherReply))->assertRedirect();
        $this->assertSame($before + 1, (int) $otherReply->fresh()->upvotes);

        // Tidak bisa menandai balasan sendiri.
        $ownReply = ForumReply::where('user_id', $student->id)->firstOrFail();
        $ownBefore = (int) $ownReply->upvotes;
        $this->actingAs($student)->post(route('forum.reply-helpful', $ownReply))->assertRedirect();
        $this->assertSame($ownBefore, (int) $ownReply->fresh()->upvotes);
    }

    public function test_social_peers_and_nusantara_copy_render_cleanly(): void
    {
        $student = User::where('email', 'siswa.aktif@nyakola.id')->firstOrFail();

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Teman sekelas pekan ini');

        $this->actingAs($student)->get(route('learn.overview', 'battery-energy-storage'))
            ->assertOk()
            ->assertSee('Balai Karsa & teman belajar', false)
            ->assertSee('pelajar lain juga sedang menekuni modul ini.');

        $this->get(route('tentang'))
            ->assertOk()
            ->assertSee('khazanah tutur Nusantara')
            ->assertSee('Sabang sampai Merauke')
            ->assertDontSee('Kampung Naga');
    }
}
