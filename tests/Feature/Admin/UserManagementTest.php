<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->withTwoFactor()->create(['name' => 'Admin Utama']);
    }

    public function test_hanya_super_admin_yang_bisa_mengelola_pengguna(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/pengguna')->assertForbidden();
        $this->actingAs(User::factory()->editor()->withTwoFactor()->create())->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/pengguna')->assertOk()->assertSee('Admin Utama');
    }

    public function test_menambah_pengguna(): void
    {
        $this->actingAs($this->admin())->post('/admin/pengguna', [
            'name' => 'Siti Rahmawati',
            'email' => 'Siti@Sekolah.test',
            'role' => 'editor',
            'is_active' => '1',
            'password' => 'GuruHebat2027',
            'password_confirmation' => 'GuruHebat2027',
        ])->assertRedirect('/admin/pengguna');

        $user = User::where('email', 'siti@sekolah.test')->firstOrFail();
        $this->assertSame(Role::Editor, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user_created', 'subject_id' => $user->id]);
    }

    public function test_validasi_password_lemah_dan_email_ganda(): void
    {
        User::factory()->create(['email' => 'ada@sekolah.test']);

        $this->actingAs($this->admin())->post('/admin/pengguna', [
            'name' => 'Coba',
            'email' => 'ADA@sekolah.test',
            'role' => 'contributor',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_tidak_bisa_menonaktifkan_atau_menghapus_diri_sendiri(): void
    {
        $admin = $this->admin();
        User::factory()->superAdmin()->create(); // agar bukan satu-satunya super admin

        $this->actingAs($admin)->put("/admin/pengguna/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'super_admin', 'is_active' => '0',
        ])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        $this->delete("/admin/pengguna/{$admin->id}")->assertSessionHas('error');
        $this->assertModelExists($admin);
    }

    public function test_super_admin_terakhir_dilindungi(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put("/admin/pengguna/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'editor', 'is_active' => '1',
        ])->assertSessionHas('error');
        $this->assertSame(Role::SuperAdmin, $admin->fresh()->role);
    }

    public function test_mengubah_peran_dan_password_pengguna_lain(): void
    {
        $admin = $this->admin();
        $guru = User::factory()->create(['name' => 'Rina']);

        $this->actingAs($admin)->put("/admin/pengguna/{$guru->id}", [
            'name' => 'Rina Kurniasih', 'email' => $guru->email, 'role' => 'editor', 'is_active' => '1',
            'password' => 'PasswordBaru2027', 'password_confirmation' => 'PasswordBaru2027',
        ])->assertRedirect('/admin/pengguna');

        $guru->refresh();
        $this->assertSame('Rina Kurniasih', $guru->name);
        $this->assertSame(Role::Editor, $guru->role);
        $this->assertTrue(\Hash::check('PasswordBaru2027', $guru->password));
        $log = \App\Models\ActivityLog::where('action', 'user_updated')->firstOrFail();
        $this->assertStringContainsString('peran', $log->description);
        $this->assertStringNotContainsString('PasswordBaru2027', $log->description);
    }

    public function test_reset_2fa_dan_hapus_pengguna(): void
    {
        $admin = $this->admin();
        $editor = User::factory()->editor()->withTwoFactor()->create();

        $this->actingAs($admin)->post("/admin/pengguna/{$editor->id}/reset-2fa")->assertSessionHas('success');
        $this->assertFalse($editor->fresh()->hasConfirmedTwoFactor());

        $this->delete("/admin/pengguna/{$editor->id}")->assertRedirect('/admin/pengguna');
        $this->assertModelMissing($editor);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user_deleted']);
    }

    public function test_pencarian_dan_filter_peran(): void
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Budi Santoso']);
        User::factory()->editor()->create(['name' => 'Dewi Lestari']);

        $this->actingAs($admin)->get('/admin/pengguna?cari=budi')->assertSee('Budi Santoso')->assertDontSee('Dewi Lestari');
        $this->get('/admin/pengguna?peran=editor')->assertSee('Dewi Lestari')->assertDontSee('Budi Santoso');
    }
}
