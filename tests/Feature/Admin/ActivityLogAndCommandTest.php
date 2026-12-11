<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogAndCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_log_aktivitas_hanya_untuk_super_admin(): void
    {
        $editor = User::factory()->editor()->withTwoFactor()->create();
        $this->actingAs($editor)->get('/admin/log-aktivitas')->assertForbidden();

        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        ActivityLog::record('login_failed', 'Email atau password salah untuk: x@y.test');
        $this->actingAs($admin)->get('/admin/log-aktivitas?jenis=keamanan')->assertOk()->assertSee('Login gagal');
    }

    public function test_perintah_buat_admin(): void
    {
        $this->artisan('sekolah:buat-admin')
            ->expectsQuestion('Nama lengkap', 'Irfan')
            ->expectsQuestion('Email', 'Irfan@Sekolah.test')
            ->expectsQuestion('Password (min. 10 karakter, huruf besar, huruf kecil, angka)', 'RahasiaKuat2027')
            ->expectsQuestion('Ulangi password', 'RahasiaKuat2027')
            ->assertSuccessful();

        $user = User::where('email', 'irfan@sekolah.test')->firstOrFail();
        $this->assertSame(Role::SuperAdmin, $user->role);
    }

    public function test_perintah_buat_admin_menolak_password_lemah(): void
    {
        $this->artisan('sekolah:buat-admin')
            ->expectsQuestion('Nama lengkap', 'Irfan')
            ->expectsQuestion('Email', 'irfan@sekolah.test')
            ->expectsQuestion('Password (min. 10 karakter, huruf besar, huruf kecil, angka)', 'lemah')
            ->expectsQuestion('Ulangi password', 'lemah')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_perintah_reset_2fa(): void
    {
        $user = User::factory()->editor()->withTwoFactor()->create(['email' => 'editor@sekolah.test']);

        $this->artisan('sekolah:reset-2fa', ['email' => 'editor@sekolah.test'])->assertSuccessful();
        $this->assertFalse($user->fresh()->hasConfirmedTwoFactor());
    }
}
