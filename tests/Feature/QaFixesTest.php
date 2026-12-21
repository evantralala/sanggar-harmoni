<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Order;
use App\Models\User;
use App\Support\ConcertDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QaFixesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('passwordlama')]);
    }

    private function event(array $meta = [], bool $live = true): Concert
    {
        $data = ConcertDefaults::template('natal-messiah');
        $data['meta'] = array_merge($data['meta'], ['date' => '', 'time' => '', 'startAt' => '2026-12-29T19:00'], $meta);
        $data = ConcertDefaults::normalize($data);

        return Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $live ? $data : null, 'is_live' => $live]);
    }

    public function test_tanggal_otomatis_ikut_bahasa(): void
    {
        $this->event();
        $this->get('/')->assertSee('Selasa, 29 Desember 2026');
        $this->withUnencryptedCookie('lang', 'en')->get('/')->assertSee('Tuesday, 29 December 2026')->assertDontSee('Selasa, 29 Desember 2026');

        $this->actingAs($this->admin());
        $this->withUnencryptedCookie('lang', 'en')->get(route('admin.events'))->assertSee('Tuesday, 29 December 2026');
    }

    public function test_tanggal_manual_tidak_diterjemahkan(): void
    {
        $this->event(['date' => 'Malam Natal, 24 Desember']);
        $this->withUnencryptedCookie('lang', 'en')->get('/')->assertSee('Malam Natal, 24 Desember')->assertDontSee('Tuesday');
    }

    public function test_judul_tab_pakai_garis_tegak(): void
    {
        $this->event();
        $html = $this->get('/')->getContent();
        preg_match('/<title>(.*?)<\/title>/s', $html, $m);
        $this->assertStringContainsString(' | ', $m[1]);
        $this->assertStringNotContainsString('·', $m[1]);

        $this->actingAs($this->admin());
        $html = $this->get(route('admin.preview', Concert::query()->first()))->getContent();
        preg_match('/<title>(.*?)<\/title>/s', $html, $m);
        $this->assertStringNotContainsString('·', $m[1]);
    }

    public function test_teks_pratinjau_ikut_status(): void
    {
        $this->actingAs($this->admin());
        $draft = $this->event([], false);
        $this->get(route('admin.preview', $draft))->assertSee('Pratinjau, belum tayang');

        $draft->forceFill(['is_live' => false])->save();
        $live = $this->event();
        Concert::query()->whereKeyNot($live->id)->update(['is_live' => false]);
        $res = $this->get(route('admin.preview', $live));
        $res->assertSee('<div class="preview-chip">Pratinjau ', false)->assertDontSee('belum tayang');

        $data = $live->data;
        $data['meta']['title'] = 'Judul Baru';
        $live->forceFill(['data' => $data])->save();
        $this->get(route('admin.preview', $live))->assertSee('Pratinjau, ada perubahan belum tayang');
        $this->withUnencryptedCookie('lang', 'en')->get(route('admin.preview', $live))->assertSee('Preview, changes not live yet');
    }

    public function test_daftar_pesanan_admin_kursi_jamak(): void
    {
        $concert = $this->event();
        foreach ([['A1'], ['C8', 'C7']] as $i => $seats) {
            Order::query()->create([
                'concert_id' => $concert->id, 'code' => 'TKT-QA00000' . $i, 'access_token' => str_repeat('a', 40),
                'name' => 'Tamu', 'email' => 't@contoh.com', 'phone' => '081234567890', 'mode' => 'free', 'status' => 'confirmed', 'total' => 0,
                'seats' => array_map(fn ($s) => ['seat' => $s, 'category' => 'reguler', 'label' => 'Reguler', 'price' => 0], $seats),
            ]);
        }
        $this->actingAs($this->admin());
        $this->withUnencryptedCookie('lang', 'en')->get(route('admin.tickets', $concert))
            ->assertSee('Seat A1')->assertSee('Seats C8, C7')->assertDontSee('Seat C8, C7');
    }

    public function test_teks_bawaan_ikut_bahasa_dan_og_title(): void
    {
        $this->event();
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('<meta property="og:title" content="', $html);
        $this->assertStringNotContainsString('·', $html);
        app()->setLocale('en');
        $this->assertSame([':n minutes', 'Intermission'], [\App\Support\Lang::js('public')[':n menit'], \App\Support\Lang::js('public')['Istirahat']]);
        app()->setLocale('id');

        $layout = ['rows' => 1, 'cols' => 1, 'stage' => 'Panggung', 'cells' => [['a']], 'categories' => [['key' => 'a', 'label' => 'Tamu Undangan', 'color' => '#ffffff']]];
        Concert::query()->first()->forceFill(['tickets' => ['enabled' => true, 'open' => false, 'showMap' => true, 'mode' => 'free', 'layout' => $layout]])->save();
        $this->withUnencryptedCookie('lang', 'en')->get('/tiket')->assertSee('Stage')->assertSee('Tamu Undangan');

        $layout['stage'] = 'Altar';
        Concert::query()->first()->forceFill(['tickets' => ['enabled' => true, 'open' => false, 'showMap' => true, 'mode' => 'free', 'layout' => $layout]])->save();
        $this->withUnencryptedCookie('lang', 'en')->get('/tiket')->assertSee('Altar')->assertDontSee('>Stage<', false);
    }
}
