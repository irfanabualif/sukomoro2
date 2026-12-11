<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_tampil(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Masuk ke dashboard');
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_login_berhasil_dan_tercatat(): void
    {
        $user = User::factory()->create(['email' => 'guru@sekolah.test']);

        $this->post('/admin/login', ['email' => 'GURU@sekolah.test', 'password' => 'password'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'user_id' => $user->id]);
    }

    public function test_password_salah_ditolak_dan_tercatat(): void
    {
        User::factory()->create(['email' => 'guru@sekolah.test']);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => 'guru@sekolah.test', 'password' => 'salah'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
        $log = ActivityLog::where('action', 'login_failed')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('salah', str_replace('Email atau password salah', '', $log->description));
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::factory()->inactive()->create(['email' => 'lama@sekolah.test']);

        $this->post('/admin/login', ['email' => 'lama@sekolah.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login_inactive']);
    }

    public function test_percobaan_berulang_diblokir_sementara(): void
    {
        User::factory()->create(['email' => 'guru@sekolah.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'guru@sekolah.test', 'password' => 'salah'.$i]);
        }

        $this->post('/admin/login', ['email' => 'guru@sekolah.test', 'password' => 'password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_pengguna_dengan_2fa_harus_memasukkan_kode(): void
    {
        $user = User::factory()->editor()->withTwoFactor()->create(['email' => 'editor@sekolah.test']);

        $this->post('/admin/login', ['email' => 'editor@sekolah.test', 'password' => 'password'])
            ->assertRedirect('/admin/two-factor-challenge');
        $this->assertGuest();

        $this->get('/admin/two-factor-challenge')->assertOk()->assertSee('Verifikasi dua langkah');

        $this->post('/admin/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = app(Google2FA::class)->getCurrentOtp('JBSWY3DPEHPK3PXP');
        $this->post('/admin/two-factor-challenge', ['code' => $code])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_kode_cadangan_bisa_dipakai_sekali(): void
    {
        $user = User::factory()->editor()->withTwoFactor()->create(['email' => 'editor@sekolah.test']);

        $this->post('/admin/login', ['email' => 'editor@sekolah.test', 'password' => 'password']);
        $this->post('/admin/two-factor-challenge', ['recovery_code' => 'kode-cadangan-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('kode-cadangan-1', $user->fresh()->recoveryCodes());
    }

    public function test_logout_tercatat(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/admin/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'logout', 'user_id' => $user->id]);
    }
}
