<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Setting;
use App\Models\User;
use App\Support\ConcertDefaults;
use App\Support\Popup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PopupTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $f) File::delete(public_path(ltrim($f, '/')));
        parent::tearDown();
    }

    private function setUpEvent(): Concert
    {
        $data = ConcertDefaults::template('natal-messiah');
        return Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true]);
    }

    private function admin(): User
    {
        return User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('passwordlama')]);
    }

    public function test_mati_secara_bawaan(): void
    {
        $this->setUpEvent();
        $this->assertFalse(Popup::get()['enabled']);
        $this->get('/')->assertOk()->assertDontSee('id="adPop"', false);
    }

    public function test_template_promo_muncul_di_beranda(): void
    {
        $concert = $this->setUpEvent();
        $this->actingAs($this->admin());
        $this->get(route('admin.events'))->assertSee(route('admin.popup'));
        $this->get(route('admin.popup'))->assertOk()->assertSee('Tampilkan di beranda')->assertSee('Acara berikutnya');

        $this->post(route('admin.popup.update'), [
            'enabled' => '1', 'kind' => 'template', 'template' => 'promo', 'link' => 'contoh.com/promo',
            'fields' => ['promo' => ['tag' => 'PROMO', 'big' => '30%', 'sub' => 'DISKON', 'title' => 'Diskon <b>akhir</b> tahun', 'accent' => 'spesial', 'text' => 'Berlaku sampai Minggu.', 'code' => 'HEMAT30', 'button' => 'Pesan sekarang']],
        ])->assertRedirect(route('admin.popup'))->assertSessionHasNoErrors();

        $p = Popup::get();
        $this->assertSame(['template', 'promo', 'https://contoh.com/promo'], [$p['kind'], $p['template'], $p['link']]);
        $this->assertSame('Diskon akhir tahun', $p['fields']['promo']['title']);
        $this->assertSame('Pengumuman', Popup::TEMPLATES['info']);
        $this->assertNotSame('', $p['fields']['info']['title']);

        auth()->logout();
        $this->get('/')->assertSee('id="adPop"', false)->assertSee('30%')->assertSee('HEMAT30')
            ->assertSee('href="https://contoh.com/promo" target="_blank" rel="noopener"', false)->assertDontSee('<b>akhir</b>', false);

        $concert->forceFill(['is_live' => false])->save();
        $this->get('/tiket')->assertDontSee('id="adPop"', false);
    }

    public function test_tiga_template_dan_tombol_tanpa_link_menutup(): void
    {
        $this->setUpEvent();
        foreach (['promo' => 'KONSER20', 'info' => 'Pintu dibuka', 'next' => 'SEGERA HADIR'] as $tpl => $text) {
            Setting::put('popup', Popup::normalize(['enabled' => true, 'kind' => 'template', 'template' => $tpl]));
            $this->get('/')->assertSee('ad-' . $tpl, false)->assertSee($text)->assertSee('<button type="button" class="ad-btn" data-ad-close>', false);
        }
    }

    public function test_upload_gif_dan_matikan(): void
    {
        $this->setUpEvent();
        $this->actingAs($this->admin());
        $gif = UploadedFile::fake()->createWithContent('promo.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));

        $this->post(route('admin.popup.update'), ['enabled' => '1', 'kind' => 'image', 'button' => 'Lihat promo', 'link' => 'https://contoh.com', 'image' => $gif])->assertSessionHasNoErrors();
        $p = Popup::get();
        $this->files[] = $p['image'];
        $this->assertMatchesRegularExpression('#^/uploads/\d{4}/\d{2}/iklan-[a-z0-9]+\.gif$#', $p['image']);
        $this->assertFileExists(public_path(ltrim($p['image'], '/')));

        auth()->logout();
        $this->get('/')->assertSee($p['image'])->assertSee('Lihat promo');

        $this->actingAs(User::query()->first());
        $this->post(route('admin.popup.update'), ['kind' => 'image', 'link' => 'https://contoh.com'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertDontSee('id="adPop"', false);
    }

    public function test_validasi(): void
    {
        $this->setUpEvent();
        $this->actingAs($this->admin());
        $this->post(route('admin.popup.update'), ['enabled' => '1', 'kind' => 'image'])->assertSessionHasErrors('image');
        $this->post(route('admin.popup.update'), ['kind' => 'image', 'image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        $this->post(route('admin.popup.update'), ['kind' => 'image', 'image' => UploadedFile::fake()->create('x.gif', 6000, 'image/gif')])->assertSessionHasErrors('image');
        $this->post(route('admin.popup.update'), ['kind' => 'template', 'link' => 'javascript:alert(1)'])->assertSessionHasErrors('link');
        $this->assertFalse(Popup::get()['enabled']);
    }

    public function test_contoh_tidak_menyimpan_dan_butuh_login(): void
    {
        $this->setUpEvent();
        $this->post(route('admin.popup.preview'), ['kind' => 'template'])->assertRedirect(route('login'));
        $this->get(route('admin.popup'))->assertRedirect(route('login'));

        $this->actingAs($this->admin());
        $this->post(route('admin.popup.preview'), ['kind' => 'template', 'template' => 'next'])->assertOk()->assertSee('id="adPop"', false)->assertSee('Contoh iklan pop-up');
        $this->assertFalse(Popup::get()['enabled']);
        $this->assertNull(Setting::query()->where('key', 'popup')->first());
    }

    public function test_kartu_template_bergambar(): void
    {
        $this->setUpEvent();
        $this->get(route('admin.popup.thumb', 'promo'))->assertRedirect(route('login'));
        $this->actingAs($this->admin());
        $page = $this->get(route('admin.popup'))->assertOk();
        foreach (array_keys(Popup::TEMPLATES) as $key) {
            $page->assertSee(route('admin.popup.thumb', $key), false);
            $this->get(route('admin.popup.thumb', $key))->assertOk()->assertSee('ad-tpl ad-' . $key, false);
        }
        $this->get(route('admin.popup.thumb', 'palsu'))->assertNotFound();
    }

    public function test_video_youtube_tanpa_playlist(): void
    {
        $js = file_get_contents(public_path('assets/js/main.js'));
        $this->assertStringContainsString('YT.Player', $js);
        $this->assertStringNotContainsString('playlist=', $js);
    }
}
