<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use App\Models\User;
use App\Support\ConcertDefaults;
use App\Support\Seating;
use App\Support\Ticketing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TicketMapTest extends TestCase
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

    private function liveEvent(array $tickets = []): Concert
    {
        $data = ConcertDefaults::template('natal-messiah');
        $layout = Seating::normalize([
            'rows' => 2,
            'cols' => 4,
            'stage' => 'Panggung',
            'categories' => [
                ['key' => 'vip', 'label' => 'VIP', 'color' => '#d8b56a'],
                ['key' => 'reguler', 'label' => 'Reguler', 'color' => '#9aa7b8'],
            ],
            'cells' => [['vip', 'vip', '', 'vip'], ['reguler', 'reguler', 'reguler', 'reguler']],
        ]);

        return Concert::query()->create([
            'name' => 'Konser',
            'data' => $data,
            'published_data' => $data,
            'is_live' => true,
            'tickets' => array_merge([
                'enabled' => true,
                'open' => true,
                'mode' => 'free',
                'layout' => $layout,
                'venueName' => 'Gedung A',
                'prices' => ['vip' => 150000, 'reguler' => 75000],
                'maxPerOrder' => 3,
            ], $tickets),
        ]);
    }

    private function takeSeat(Concert $concert, string $seat): Order
    {
        $order = Order::query()->forceCreate([
            'concert_id' => $concert->id, 'code' => 'TKT-LAMA1', 'access_token' => str_repeat('a', 40),
            'name' => 'Budi', 'email' => 'budi@contoh.com', 'phone' => '081234567890',
            'mode' => 'free', 'status' => 'confirmed', 'total' => 0, 'seats' => [$seat],
        ]);
        OrderSeat::query()->forceCreate(['order_id' => $order->id, 'concert_id' => $concert->id, 'seat' => $seat, 'category' => 'vip', 'price' => 0, 'ticket_code' => 'K' . $seat]);

        return $order;
    }

    public function test_data_lama_tanpa_saklar_denah_dianggap_denah_tampil(): void
    {
        $config = $this->liveEvent()->ticketConfig();

        $this->assertTrue($config['showMap']);
        $this->assertTrue($config['open']);
        $this->assertSame('', $config['mapNote']);
    }

    public function test_denah_mati_otomatis_menutup_pemesanan(): void
    {
        $config = Ticketing::config(['enabled' => true, 'open' => true, 'showMap' => false]);

        $this->assertFalse($config['showMap']);
        $this->assertFalse($config['open']);
    }

    public function test_denah_tampil_tanpa_pemesanan_hanya_untuk_dilihat(): void
    {
        $concert = $this->liveEvent(['open' => false, 'mapNote' => 'Tiket dijual di tempat mulai pukul 17.00.']);
        $this->takeSeat($concert, 'A1');

        $this->get('/')->assertSee('Lihat denah')->assertSee(route('tickets.show'), false)->assertDontSee('Pesan tiket');

        $this->get('/tiket')->assertOk()
            ->assertSee('Denah kursi')
            ->assertSee('Pemesanan online belum dibuka.')
            ->assertSee('Tiket dijual di tempat mulai pukul 17.00.')
            ->assertSee('data-seat="B1"', false)
            ->assertSee('class="seat taken"', false)
            ->assertDontSee('id="orderForm"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('Tiket belum tersedia');

        $this->post('/tiket', ['seats' => ['B1'], 'name' => 'Ani', 'email' => 'ani@contoh.com', 'phone' => '081234567891'])
            ->assertRedirect(route('tickets.show'));
        $this->assertSame(1, Order::query()->count());
    }

    public function test_harga_tampil_di_denah_lihat_untuk_event_berbayar(): void
    {
        $this->liveEvent(['open' => false, 'mode' => 'paid']);

        $this->get('/tiket')->assertOk()->assertSee('Rp150.000')->assertSee('Rp75.000')->assertDontSee('Gratis');
    }

    public function test_event_gratis_tidak_menampilkan_harga_di_denah_lihat(): void
    {
        $this->liveEvent(['open' => false]);

        $this->get('/tiket')->assertOk()->assertDontSee('Rp150.000')->assertDontSee('Gratis');
    }

    public function test_denah_mati_tiket_tertutup_dan_tombol_hilang(): void
    {
        $this->liveEvent(['open' => true, 'showMap' => false]);

        $this->get('/')->assertDontSee('Pesan tiket')->assertDontSee('Lihat denah');
        $this->get('/tiket')->assertOk()->assertSee('Tiket belum tersedia')->assertDontSee('data-seat=', false);
    }

    public function test_fitur_tiket_mati_atau_tanpa_denah_tetap_tertutup(): void
    {
        $concert = $this->liveEvent(['enabled' => false, 'open' => false]);
        $this->get('/tiket')->assertSee('Tiket belum tersedia');
        $this->get('/')->assertDontSee('Lihat denah');

        $concert->forceFill(['tickets' => ['enabled' => true, 'open' => false, 'layout' => null]])->save();
        $this->get('/tiket')->assertSee('Tiket belum tersedia');
        $this->get('/')->assertDontSee('Lihat denah');
    }

    public function test_pesanan_lama_tetap_berlaku_dan_check_in_jalan_saat_pemesanan_ditutup(): void
    {
        $concert = $this->liveEvent(['open' => false, 'showMap' => false]);
        $order = $this->takeSeat($concert, 'A1');
        $this->actingAs($this->admin());

        $this->get($order->url())->assertOk()->assertSee('A1');
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => 'KA1'])->assertOk()->assertJsonPath('ok', true);
    }

    public function test_admin_saklar_saling_terkunci_di_server(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->liveEvent();
        $base = ['enabled' => '1', 'mode' => 'free', 'maxPerOrder' => 3];

        $this->post(route('admin.tickets.update', $concert), $base + ['open' => '1'])->assertSessionHasNoErrors();
        $config = $concert->fresh()->ticketConfig();
        $this->assertTrue($config['showMap']);
        $this->assertTrue($config['open']);

        $this->post(route('admin.tickets.update', $concert), $base + ['showMap' => '1', 'mapNote' => '  Tempat duduk bebas  '])->assertSessionHasNoErrors();
        $config = $concert->fresh()->ticketConfig();
        $this->assertTrue($config['showMap']);
        $this->assertFalse($config['open']);
        $this->assertSame('Tempat duduk bebas', $config['mapNote']);

        $this->post(route('admin.tickets.update', $concert), $base)->assertSessionHasNoErrors();
        $config = $concert->fresh()->ticketConfig();
        $this->assertFalse($config['showMap']);
        $this->assertFalse($config['open']);

        $this->post(route('admin.tickets.update', $concert), $base + ['mapNote' => str_repeat('a', 501)])->assertSessionHasErrors('mapNote');

        $this->get(route('admin.tickets', $concert))->assertOk()->assertSee('Tampilkan denah')->assertSee('Catatan di atas denah');
    }

    public function test_pratinjau_admin_mengikuti_saklar_denah(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->liveEvent(['open' => false]);
        $this->get(route('admin.preview', $concert))->assertSee('Lihat denah');

        $concert->forceFill(['tickets' => array_merge($concert->tickets, ['showMap' => false])])->save();
        $this->get(route('admin.preview', $concert))->assertDontSee('Lihat denah');
    }

    public function test_keterangan_denah_di_bawah_atau_atas(): void
    {
        $concert = $this->liveEvent(['mapInfo' => 'Yang tidak dapat kursi berdiri.']);
        $this->assertSame('bottom', $concert->ticketConfig()['mapInfoPos']);
        $html = $this->get('/tiket')->assertOk()->assertSee('Yang tidak dapat kursi berdiri.')->getContent();
        $this->assertGreaterThan(strpos($html, 'data-seat='), strpos($html, 'tk-map-note below'));

        $concert->forceFill(['tickets' => array_merge($concert->tickets, ['mapInfoPos' => 'top', 'open' => false, 'mapNote' => 'Tiket di tempat'])])->save();
        $html = $this->get('/tiket')->assertOk()->assertSee('Tiket di tempat')->assertSee('Yang tidak dapat kursi berdiri.')->getContent();
        $this->assertLessThan(strpos($html, 'data-seat='), strpos($html, 'Yang tidak dapat kursi berdiri.'));
        $this->assertStringNotContainsString('tk-map-note below', $html);

        $this->actingAs($this->admin());
        $this->post(route('admin.tickets.update', $concert), [
            'enabled' => '1', 'showMap' => '1', 'mode' => 'free', 'maxPerOrder' => 3,
            'mapNote' => 'Catatan lama', 'mapInfo' => 'Berdiri di belakang', 'mapInfoPos' => 'bottom',
        ])->assertSessionHasNoErrors();
        $config = $concert->fresh()->ticketConfig();
        $this->assertSame(['Catatan lama', 'Berdiri di belakang', 'bottom'], [$config['mapNote'], $config['mapInfo'], $config['mapInfoPos']]);
        $this->get(route('admin.tickets', $concert))->assertSee('Keterangan denah')->assertSee('Di bawah denah');
    }
}
