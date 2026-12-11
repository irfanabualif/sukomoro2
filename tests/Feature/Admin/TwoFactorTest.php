<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_tanpa_2fa_diarahkan_ke_halaman_keamanan(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->get('/admin')
            ->assertRedirect('/admin/keamanan')
            ->assertSessionHas('warning');

        $this->get('/admin/keamanan')->assertOk()->assertSee('Verifikasi dua langkah');
    }

    public function test_kontributor_tanpa_2fa_tetap_bisa_masuk_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk()->assertSee('Ringkasan');
    }

    public function test_alur_aktivasi_2fa_lengkap(): void
    {
        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user);

        // Tanpa konfirmasi password: tombol mengarah ke halaman konfirmasi.
        $this->get('/admin/keamanan')->assertSee(route('admin.security.confirm'));
        $this->get('/admin/keamanan/konfirmasi')->assertRedirect('/admin/user/confirm-password');
        $this->post('/admin/user/confirm-password', ['password' => 'password'])->assertRedirect('/admin/keamanan/konfirmasi');

        $this->post('/admin/user/two-factor-authentication')->assertRedirect();
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        $this->get('/admin/keamanan')->assertOk()->assertSee('Pindai kode QR')->assertSee('<svg', false);

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
        $this->post('/admin/user/confirmed-two-factor-authentication', ['code' => $code])->assertRedirect();

        $this->assertTrue($user->fresh()->hasConfirmedTwoFactor());
        $this->assertDatabaseHas('activity_logs', ['action' => '2fa_enabled', 'user_id' => $user->id]);

        // Kode cadangan tampil sekali setelah aktivasi, lalu dashboard terbuka.
        $this->withSession(['status' => 'two-factor-authentication-confirmed'])
            ->get('/admin/keamanan')->assertSee('Simpan kode cadangan ini sekarang');
        $this->get('/admin')->assertOk();
    }

    public function test_ganti_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from('/admin/keamanan')->put('/admin/user/password', [
            'current_password' => 'password',
            'password' => 'lemah',
            'password_confirmation' => 'lemah',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->put('/admin/user/password', [
            'current_password' => 'password',
            'password' => 'SekolahHebat2027',
            'password_confirmation' => 'SekolahHebat2027',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\Hash::check('SekolahHebat2027', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'password_changed']);
    }

    public function test_pengguna_yang_dinonaktifkan_langsung_dikeluarkan(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin')->assertOk();

        $user->update(['is_active' => false]);

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }
}
