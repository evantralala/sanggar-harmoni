<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private function assertHeaders($res): void
    {
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_header_di_halaman_publik_dan_admin(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);

        $this->assertHeaders($this->get('/'));
        $this->assertHeaders($this->get('/admin/login'));
        $this->assertHeaders($this->get('/tidak-ada'));

        $this->actingAs(User::query()->forceCreate(['name' => 'A', 'username' => 'adminutama', 'email' => 'a@contoh.com', 'password' => Hash::make('passwordlama')]));
        $this->assertHeaders($this->get('/admin'));
    }

    public function test_hsts_hanya_https_di_production(): void
    {
        $this->get('/admin/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/admin/login')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->get('http://localhost/admin/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/admin/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }
}
