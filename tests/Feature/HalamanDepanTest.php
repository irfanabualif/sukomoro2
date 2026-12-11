<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HalamanDepanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_depan_tampil_dengan_nama_sekolah(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(setting('identity.name'));
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_selain_production_tidak_diindeks_google(): void
    {
        $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_endpoint_kesehatan_untuk_cek_deploy(): void
    {
        $this->get('/up')->assertOk();
    }
}
