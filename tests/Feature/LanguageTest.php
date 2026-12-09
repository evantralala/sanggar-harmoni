<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_bawaan_bahasa_indonesia(): void
    {
        $this->get('/')->assertOk()->assertSee('Segera hadir')->assertSee('lang="id"', false);
        $this->get('/admin/login')->assertOk()->assertSee('Lupa password?');
    }

    public function test_pilih_bahasa_menyimpan_cookie(): void
    {
        $this->from('/admin/login')->get('/bahasa/en')
            ->assertRedirect('/admin/login')
            ->assertCookie('lang', 'en', false);
    }

    public function test_bahasa_inggris_dari_cookie(): void
    {
        $this->withUnencryptedCookie('lang', 'en')->get('/')
            ->assertOk()->assertSee('Coming soon')->assertSee('lang="en"', false);

        $this->withUnencryptedCookie('lang', 'en')->get('/admin/login')
            ->assertOk()->assertSee('Forgot password?')->assertSee('Remember me');
    }

    public function test_halaman_konser_dan_admin_dalam_bahasa_inggris(): void
    {
        $data = ConcertDefaults::template('natal-messiah');
        $concert = Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);
        $user = User::query()->forceCreate([
            'name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('passwordlama'),
        ]);

        $this->withUnencryptedCookie('lang', 'en')->get('/')
            ->assertOk()->assertSee('Back to top')->assertSee('"Lirik":"Lyrics"', false);

        $this->actingAs($user)->withUnencryptedCookie('lang', 'en')->get(route('admin.edit', $concert))
            ->assertOk()->assertSee('Event <em>info</em>', false)->assertSee('Log out');

        $this->actingAs($user)->withUnencryptedCookie('lang', 'en')->get(route('admin.events'))
            ->assertOk()->assertSee('New event')->assertSee('Christmas Concert: Messiah');
    }

    public function test_bahasa_tidak_dikenal_ditolak(): void
    {
        $this->get('/bahasa/fr')->assertNotFound();
        $this->withUnencryptedCookie('lang', 'fr')->get('/')->assertOk()->assertSee('Segera hadir');
    }

    public function test_semua_kunci_punya_terjemahan(): void
    {
        $en = json_decode(file_get_contents(lang_path('en.json')), true);
        foreach (\App\Support\Lang::JS as $group) {
            foreach ($group as $key) {
                $this->assertArrayHasKey($key, $en, $key);
            }
        }

        $files = array_merge(
            glob(resource_path('views/{,*/,*/*/,*/*/*/}*.blade.php'), GLOB_BRACE),
            glob(app_path('{,*/,*/*/,*/*/*/}*.php'), GLOB_BRACE),
        );
        foreach ($files as $file) {
            preg_match_all("/__\\(\\s*'((?:\\\\.|[^'\\\\])*)'/", file_get_contents($file), $m);
            foreach ($m[1] as $key) {
                $key = stripslashes($key);
                $this->assertArrayHasKey($key, $en, basename($file) . ': ' . $key);
            }
        }
    }
}
