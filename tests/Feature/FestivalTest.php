<?php

namespace Tests\Feature;

use App\Mail\TicketMail;
use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use App\Models\User;
use App\Support\ConcertDefaults;
use App\Support\Ticketing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FestivalTest extends TestCase
{
    use RefreshDatabase;

    private const FESTIVAL_TEMPLATES = ['festival-pop', 'festival-ceria', 'festival-retro', 'festival-terbuka'];

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Admin',
            'username' => 'adminutama',
            'email' => 'admin@contoh.com',
            'password' => Hash::make('passwordlama'),
        ]);
    }

    private function festival(array $tickets = []): Concert
    {
        $data = ConcertDefaults::template('festival-pop');

        return Concert::query()->create([
            'name' => 'Festival',
            'data' => $data,
            'published_data' => $data,
            'is_live' => true,
            'tickets' => array_merge([
                'enabled' => true,
                'type' => 'festival',
                'open' => true,
                'mode' => 'free',
                'maxPerOrder' => 5,
                'categories' => [
                    ['key' => 'presale', 'label' => 'Presale', 'price' => 75000, 'quota' => 3, 'active' => true],
                    ['key' => 'reguler', 'label' => 'Reguler', 'price' => 100000, 'quota' => 20, 'active' => true],
                ],
            ], $tickets),
        ]);
    }

    private function buyer(array $qty): array
    {
        return ['qty' => $qty, 'name' => 'Sari', 'email' => 'sari@contoh.com', 'phone' => '0812 3456 7890'];
    }

    private function midtrans(): void
    {
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client', 'midtrans.signature_key' => '', 'midtrans.production' => false]);
    }

    public function test_festival_tanpa_denah(): void
    {
        $concert = $this->festival(['showMap' => true, 'layout' => ['rows' => 1, 'cols' => 2, 'cells' => [['a', 'a']], 'categories' => [['key' => 'a', 'label' => 'A', 'color' => '#ffffff']]]]);
        $config = $concert->ticketConfig();

        $this->assertSame('festival', $config['type']);
        $this->assertFalse($config['showMap']);
        $this->assertFalse(Ticketing::isViewing($concert));
        $this->get('/')->assertSee('Daftar')->assertDontSee('Lihat denah');
        $this->get('/tiket')->assertOk()->assertSee('Pilih tiket')->assertSee('Presale')->assertSee('Reguler')
            ->assertDontSee('id="seatMap"', false)->assertDontSee('data-seat=', false)->assertDontSee('Rp75.000');

        $concert->forceFill(['tickets' => array_merge($concert->tickets, ['open' => false])])->save();
        $this->get('/')->assertDontSee('Daftar')->assertDontSee('Lihat denah');
        $this->get('/tiket')->assertSee('Tiket belum tersedia');
    }

    public function test_gratis_langsung_terkonfirmasi_dengan_qr_per_orang(): void
    {
        Mail::fake();
        $this->festival();

        $res = $this->post('/tiket', $this->buyer(['presale' => 2, 'reguler' => 1]));
        $order = Order::query()->firstOrFail();
        $res->assertRedirect($order->url());

        $this->assertSame('confirmed', $order->status);
        $this->assertSame(0, $order->total);
        $this->assertTrue($order->isFestival());
        $this->assertSame('Presale x2, Reguler x1', $order->seatList());
        $this->assertSame(3, OrderSeat::query()->where('order_id', $order->id)->count());
        $this->assertSame(3, OrderSeat::query()->distinct()->count('ticket_code'));
        Mail::assertSent(TicketMail::class, fn ($m) => $m->hasTo('sari@contoh.com'));

        $this->get($order->url())->assertOk()->assertSee('Tiket 1 dari 3')->assertSee('Festival, berdiri')
            ->assertSee('Satu QR untuk satu orang.')->assertDontSee('Satu QR untuk satu kursi.');
    }

    public function test_kuota_tidak_terlampaui(): void
    {
        Mail::fake();
        $this->festival();

        $this->post('/tiket', $this->buyer(['presale' => 2]));
        $this->from('/tiket')->post('/tiket', $this->buyer(['presale' => 2]))
            ->assertSessionHasErrors(['qty' => 'Kuota Presale tinggal 1 tiket.']);
        $this->post('/tiket', $this->buyer(['presale' => 1]));
        $this->from('/tiket')->post('/tiket', $this->buyer(['presale' => 1]))
            ->assertSessionHasErrors(['qty' => 'Tiket Presale sudah habis.']);

        $this->assertSame(3, OrderSeat::query()->where('category', 'presale')->count());
        $this->get('/tiket')->assertSee('Habis');
    }

    public function test_kuota_dicek_di_dalam_transaksi_terkunci(): void
    {
        $concert = $this->festival();
        $orders = [];
        foreach (range(1, 3) as $i) {
            $orders[] = Ticketing::createFestivalOrder($concert, ['presale' => 1], ['name' => 'A' . $i, 'email' => "a$i@contoh.com", 'phone' => '081234567890']);
        }
        $this->assertCount(3, $orders);

        try {
            Ticketing::createFestivalOrder($concert, ['presale' => 1], ['name' => 'B', 'email' => 'b@contoh.com', 'phone' => '081234567890']);
            $this->fail('Kuota terlampaui');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertSame(3, OrderSeat::query()->where('category', 'presale')->count());
            $this->assertSame(3, Order::query()->count());
        }
    }

    public function test_maks_per_pesanan_untuk_total_semua_kategori(): void
    {
        $this->festival(['maxPerOrder' => 3]);

        $this->from('/tiket')->post('/tiket', $this->buyer(['presale' => 2, 'reguler' => 2]))->assertSessionHasErrors('count');
        $this->from('/tiket')->post('/tiket', $this->buyer(['presale' => 0]))->assertSessionHasErrors('count');
        $this->from('/tiket')->post('/tiket', $this->buyer(['vip' => 1]))->assertSessionHasErrors('count');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_kategori_ditutup_manual_dan_otomatis(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-07-10 12:00', config('app.timezone')));
        $this->festival(['categories' => [
            ['key' => 'presale', 'label' => 'Presale', 'quota' => 10, 'closesAt' => '2027-07-10T18:00', 'active' => true],
            ['key' => 'reguler', 'label' => 'Reguler', 'quota' => 10, 'active' => false],
            ['key' => 'vip', 'label' => 'VIP', 'quota' => 100, 'active' => true],
        ]]);
        Order::query()->delete();

        $this->get('/tiket')->assertSee('Ditutup 10 Jul 2027, 18.00 WIB')->assertSee('Ditutup')->assertSee('Dijual sampai kuota habis');
        $this->from('/tiket')->post('/tiket', $this->buyer(['reguler' => 1]))->assertSessionHasErrors(['qty' => 'Tiket Reguler sudah ditutup.']);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-07-10 18:01', config('app.timezone')));
        $this->from('/tiket')->post('/tiket', $this->buyer(['presale' => 1]))->assertSessionHasErrors(['qty' => 'Tiket Presale sudah ditutup.']);
        $state = collect(Ticketing::festivalState(Concert::query()->firstOrFail()))->keyBy('key');
        $this->assertSame(['closed', 'closed', 'open'], [$state['presale']['status'], $state['reguler']['status'], $state['vip']['status']]);
    }

    public function test_label_hampir_habis_di_bawah_sepuluh_persen(): void
    {
        Mail::fake();
        $this->festival(['categories' => [['key' => 'reguler', 'label' => 'Reguler', 'quota' => 20, 'active' => true]], 'maxPerOrder' => 10]);

        $this->post('/tiket', $this->buyer(['reguler' => 10]));
        $this->get('/tiket')->assertDontSee('Hampir habis');
        $this->post('/tiket', $this->buyer(['reguler' => 9]));
        $this->get('/tiket')->assertSee('Hampir habis');
    }

    public function test_berbayar_lewat_midtrans_dan_harga_tampil(): void
    {
        Mail::fake();
        $this->midtrans();
        $settled = false;
        Http::fake(function ($req) use (&$settled) {
            if (str_contains($req->url(), 'snap/v1/transactions')) return Http::response(['token' => 'snap-fest', 'redirect_url' => 'x']);
            if (!$settled) return Http::response(['status_code' => '404'], 404);
            return Http::response(['status_code' => '200', 'transaction_status' => 'settlement', 'gross_amount' => '250000.00', 'payment_type' => 'qris', 'fraud_status' => 'accept']);
        });
        $this->festival(['mode' => 'paid', 'methods' => ['qris']]);

        $this->get('/')->assertSee('Beli tiket');
        $this->get('/tiket')->assertSee('Rp75.000')->assertSee('Rp100.000')->assertSee('Lanjut bayar');
        $this->post('/tiket', $this->buyer(['presale' => 2, 'reguler' => 1]));

        $order = Order::query()->firstOrFail();
        $this->assertSame(['pending', 250000], [$order->status, $order->total]);
        $this->assertNotNull($order->expires_at);
        Mail::assertNothingSent();
        $this->get($order->url())->assertOk()->assertSee('Tiket ditahan selama')->assertSee('3 tiket: Presale x2, Reguler x1');

        $this->postJson(route('tickets.pay', $order->code), ['t' => $order->access_token, 'method' => 'qris'])->assertOk()->assertJson(['token' => 'snap-fest']);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'snap/v1/transactions')
            && $req['transaction_details']['gross_amount'] === 250000
            && $req['item_details'][0]['name'] === 'Tiket Presale');

        $settled = true;
        $payload = ['order_id' => $order->code, 'status_code' => '200', 'gross_amount' => '250000.00', 'transaction_status' => 'settlement'];
        $payload['signature_key'] = hash('sha512', $order->code . '200' . '250000.00' . 'SB-server');
        $this->postJson('/tiket/midtrans/notifikasi', $payload)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        Mail::assertSent(TicketMail::class);
    }

    public function test_berbayar_tanpa_kunci_midtrans_tidak_dibuka(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);
        $this->festival(['mode' => 'paid']);

        $this->get('/')->assertDontSee('Beli tiket');
        $this->get('/tiket')->assertSee('Tiket belum tersedia');
    }

    public function test_kedaluwarsa_dan_batal_mengembalikan_kuota(): void
    {
        $this->midtrans();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404)]);
        $this->festival(['mode' => 'paid']);

        $this->post('/tiket', $this->buyer(['presale' => 3]));
        $first = Order::query()->firstOrFail();
        $this->from('/tiket')->post('/tiket', $this->buyer(['presale' => 1]))->assertSessionHasErrors('qty');

        $this->travel(16)->minutes();
        $this->get('/tiket')->assertOk();
        $this->assertSame('expired', $first->fresh()->status);
        $this->assertSame(0, OrderSeat::query()->count());
        $this->get($first->url())->assertSee('Waktu pembayaran habis dan tiket sudah dilepas.');

        $this->post('/tiket', $this->buyer(['presale' => 3]));
        $second = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(3, OrderSeat::query()->where('order_id', $second->id)->count());

        $this->post(route('tickets.cancel', $second->code), ['t' => $second->access_token])
            ->assertRedirect(route('tickets.show'))->assertSessionHasInput('qty', ['presale' => 3]);
        $this->assertSame('cancelled', $second->fresh()->status);
        $this->assertSame(0, OrderSeat::query()->count());

        $this->post('/tiket', $this->buyer(['presale' => 3]));
        $this->assertSame(3, OrderSeat::query()->count());
    }

    public function test_bayar_setelah_kedaluwarsa_cek_ulang_kuota(): void
    {
        Mail::fake();
        $this->midtrans();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404)]);
        $concert = $this->festival(['mode' => 'paid']);

        $this->post('/tiket', $this->buyer(['presale' => 2]));
        $late = Order::query()->firstOrFail();
        $this->travel(16)->minutes();
        Ticketing::releaseExpired($concert->id);
        $this->assertSame('expired', $late->fresh()->status);

        Ticketing::markPaid($late->fresh(), 'qris', 'settlement');
        $this->assertSame('paid', $late->fresh()->status);
        $this->assertSame(2, OrderSeat::query()->where('order_id', $late->id)->count());

        $this->post('/tiket', $this->buyer(['presale' => 1]));
        $other = Order::query()->latest('id')->firstOrFail();
        $this->travel(16)->minutes();
        Ticketing::releaseExpired($concert->id);
        $this->post('/tiket', $this->buyer(['presale' => 1]));
        $other->refresh();
        $this->assertSame('expired', $other->status);

        Ticketing::markPaid($other, 'qris', 'settlement');
        $this->assertSame('refund', $other->fresh()->status);
        $this->assertSame(3, OrderSeat::query()->where('category', 'presale')->count());
    }

    public function test_checkin_sekali_pakai(): void
    {
        Mail::fake();
        $concert = $this->festival();
        $this->post('/tiket', $this->buyer(['reguler' => 2]));
        [$a, $b] = OrderSeat::query()->orderBy('id')->get()->all();

        $this->actingAs($this->admin());
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => strtolower($a->ticket_code)])
            ->assertJson(['ok' => true, 'seat' => '', 'category' => 'Reguler', 'name' => 'Sari']);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $a->ticket_code])
            ->assertJson(['ok' => false, 'title' => 'Sudah masuk']);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $b->ticket_code])
            ->assertJson(['ok' => true]);
    }

    public function test_admin_atur_festival_dan_kategori(): void
    {
        Mail::fake();
        $concert = $this->festival();
        $this->actingAs($this->admin());

        $this->get(route('admin.tickets', $concert))->assertOk()->assertSee('Kategori tiket')->assertSee('Tiket berbayar (Midtrans)')
            ->assertDontSee('Kursi terisi')->assertDontSee('Pilih denah');

        $form = fn (array $cats, array $extra = []) => array_merge([
            'type' => 'festival', 'enabled' => '1', 'open' => '1', 'mode' => 'free', 'maxPerOrder' => 4, 'categories' => $cats,
        ], $extra);

        $this->post(route('admin.tickets.update', $concert), $form([
            ['key' => 'presale', 'label' => 'Presale', 'price' => '80.000', 'quota' => '50', 'closesAt' => '2027-07-01T23:59', 'active' => '1'],
            ['key' => 'reguler', 'label' => 'Reguler', 'price' => '120000', 'quota' => '100', 'closesAt' => ''],
            ['key' => '', 'label' => 'VIP', 'price' => '250000', 'quota' => '10', 'active' => '1'],
        ]))->assertSessionHasNoErrors();

        $config = $concert->fresh()->ticketConfig();
        $this->assertSame('festival', $config['type']);
        $this->assertFalse($config['showMap']);
        $this->assertSame(4, $config['maxPerOrder']);
        $this->assertSame(['presale', 'reguler', 'vip'], array_column($config['categories'], 'key'));
        $this->assertSame([80000, 50, '2027-07-01T23:59', true], [$config['categories'][0]['price'], $config['categories'][0]['quota'], $config['categories'][0]['closesAt'], $config['categories'][0]['active']]);
        $this->assertFalse($config['categories'][1]['active']);

        $this->post('/tiket', $this->buyer(['presale' => 3]));

        $this->post(route('admin.tickets.update', $concert), $form([
            ['key' => 'presale', 'label' => 'Presale', 'quota' => '2', 'active' => '1'],
        ]))->assertSessionHasErrors('categories');
        $this->post(route('admin.tickets.update', $concert), $form([
            ['key' => 'reguler', 'label' => 'Reguler', 'quota' => '100', 'active' => '1'],
        ]))->assertSessionHasErrors('categories');
        $this->post(route('admin.tickets.update', $concert), $form([
            ['key' => 'presale', 'label' => 'Presale', 'quota' => '3', 'active' => '1'],
        ], ['type' => 'seated']))->assertSessionHasErrors('type');

        $this->post(route('admin.tickets.update', $concert), $form([
            ['key' => 'presale', 'label' => 'Presale Kilat', 'quota' => '3', 'active' => '1'],
        ]))->assertSessionHasNoErrors();
        $this->assertSame([['presale', 'Presale Kilat']], array_map(fn ($c) => [$c['key'], $c['label']], $concert->fresh()->ticketConfig()['categories']));

        $this->get(route('admin.tickets', $concert))->assertSee('Presale x3')->assertSee('Terjual');
        $csv = $this->get(route('admin.tickets.export', $concert))->getContent();
        $this->assertStringContainsString('Presale Kilat', $csv);
    }

    public function test_ganti_jenis_event_tanpa_pesanan(): void
    {
        $concert = $this->festival();
        $this->actingAs($this->admin());

        $this->post(route('admin.tickets.update', $concert), [
            'type' => 'seated', 'enabled' => '1', 'mode' => 'free', 'maxPerOrder' => 3,
        ])->assertSessionHasNoErrors();
        $config = $concert->fresh()->ticketConfig();
        $this->assertSame('seated', $config['type']);
        $this->assertCount(2, $config['categories']);
    }

    public function test_empat_template_festival(): void
    {
        $this->actingAs($this->admin());
        foreach (self::FESTIVAL_TEMPLATES as $key) {
            $this->assertArrayHasKey($key, ConcertDefaults::TEMPLATES);
            $data = ConcertDefaults::template($key);
            $this->assertNotNull($data, $key);
            $this->assertStringStartsWith('festival-', $data['theme']['preset']);
            $this->assertArrayHasKey($data['theme']['preset'], ConcertDefaults::THEME_PRESETS);
            $raw = file_get_contents(resource_path('templates/' . $key . '.json'));
            $json = json_decode($raw, true);
            $this->assertSame(['', ''], [$json['meta']['brandName'], $json['footer']['copyright']], $key);

            $tickets = ConcertDefaults::templateTickets($key);
            $this->assertSame(['festival', false, 'paid'], [$tickets['type'], $tickets['showMap'], $tickets['mode']], $key);
            $this->assertSame(['Presale', 'Reguler'], array_column($tickets['categories'], 'label'));

            $this->post(route('admin.events.store'), ['name' => 'Baru ' . $key, 'from' => 'tpl:' . $key, 'type' => 'festival'])->assertSessionHasNoErrors();
            $event = Concert::query()->where('name', 'Baru ' . $key)->firstOrFail();
            $this->assertFalse($event->is_live);
            $config = $event->ticketConfig();
            $this->assertSame(['festival', false, 'paid', 2], [$config['type'], $config['showMap'], $config['mode'], count($config['categories'])]);
        }

        $this->artisan('event:template')->assertSuccessful();
        $event = Concert::query()->where('name', 'Template: ' . ConcertDefaults::TEMPLATES['festival-retro'])->firstOrFail();
        $this->assertSame('festival', $event->ticketConfig()['type']);
    }

    public function test_event_baru_kosong_bisa_langsung_festival(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.events.store'), ['name' => 'Fest Kosong', 'from' => 'blank', 'type' => 'festival'])->assertSessionHasNoErrors();
        $this->post(route('admin.events.store'), ['name' => 'Konser Kosong', 'from' => 'tpl:festival-pop', 'type' => 'seated'])->assertSessionHasNoErrors();

        $this->assertSame('festival', Concert::query()->where('name', 'Fest Kosong')->firstOrFail()->ticketConfig()['type']);
        $this->assertSame('seated', Concert::query()->where('name', 'Konser Kosong')->firstOrFail()->ticketConfig()['type']);
    }
}
