<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EventToolsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Admin',
            'username' => 'adminutama',
            'email' => 'admin@contoh.com',
            'password' => Hash::make('passwordlama'),
        ]);
    }

    public function test_hentikan_tayang_kembali_ke_segera_hadir(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        $concert = Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);

        $this->actingAs($this->admin())->post(route('admin.unpublish', $concert))->assertRedirect();

        $this->assertFalse($concert->fresh()->is_live);
        $this->get('/')->assertOk()->assertSee('Segera hadir');
    }

    public function test_kotak_upload_foto_orang_dan_choir_bertuliskan_foto(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        $concert = Concert::query()->create(['name' => 'Konser', 'data' => $data]);

        $page = $this->actingAs($this->admin())->get(route('admin.edit', $concert))->assertOk();
        $page->assertSee('Upload foto')->assertDontSee('Upload Kata penekanan')->assertDontSee('Belum ada Kata penekanan');
    }

    public function test_qr_code_bisa_diunduh(): void
    {
        $this->actingAs($this->admin());

        $svg = $this->get('/admin/qr.svg?unduh=1')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->assertStringStartsWith('<svg', $svg->getContent());
        $this->assertStringContainsString('attachment', $svg->headers->get('Content-Disposition'));

        if (function_exists('imagecreate')) {
            $png = $this->get('/admin/qr.png')->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->assertStringStartsWith("\x89PNG", $png->getContent());
        }
    }

    public function test_qr_code_butuh_login(): void
    {
        $this->get('/admin/qr.svg')->assertRedirect('/admin/login');
    }
}
