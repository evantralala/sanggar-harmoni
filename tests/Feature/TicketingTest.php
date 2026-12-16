<?php

namespace Tests\Feature;

use App\Mail\TicketMail;
use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use App\Models\User;
use App\Models\Venue;
use App\Support\ConcertDefaults;
use App\Support\Seating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TicketingTest extends TestCase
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

    private function buyer(array $seats): array
    {
        return ['seats' => $seats, 'name' => 'Budi', 'email' => 'budi@contoh.com', 'phone' => '0812 3456 7890'];
    }

    public function test_penomoran_kursi_melewati_lorong(): void
    {
        $seats = Seating::seats($this->liveEvent()->ticketConfig()['layout']);

        $this->assertSame(['A1', 'A2', 'A3', 'B1', 'B2', 'B3', 'B4'], array_keys($seats));
        $this->assertSame(3, $seats['A3']['col']);
        $this->assertSame('AA', Seating::rowLabel(26));
    }

    public function test_tombol_tiket_muncul_hanya_saat_dibuka(): void
    {
        $concert = $this->liveEvent();
        $this->get('/')->assertSee('Pesan tiket')->assertSee(route('tickets.show'), false);

        $concert->forceFill(['tickets' => array_merge($concert->tickets, ['open' => false, 'showMap' => false])])->save();
        $this->get('/')->assertDontSee('Pesan tiket')->assertDontSee('Lihat denah');
        $this->get('/tiket')->assertOk()->assertSee('Tiket belum tersedia');
    }

    public function test_pesan_gratis_langsung_jadi_dan_email_terkirim(): void
    {
        Mail::fake();
        $concert = $this->liveEvent();

        $this->get('/tiket')->assertOk()->assertSee('data-seat="A1"', false);
        $res = $this->post('/tiket', $this->buyer(['A1', 'B2']));

        $order = Order::query()->firstOrFail();
        $res->assertRedirect($order->url());
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('081234567890', $order->phone);
        $this->assertSame(2, OrderSeat::query()->where('order_id', $order->id)->count());
        Mail::assertSent(TicketMail::class, fn ($m) => $m->hasTo('budi@contoh.com'));

        $this->get($order->url())->assertOk()->assertSee('Terkonfirmasi')->assertSee('<svg', false);
        $this->get('/tiket/' . $order->code . '?t=salah')->assertNotFound();
        $this->get('/tiket')->assertSee('aria-label="Kursi A1, VIP, sudah dipesan"', false);
    }

    public function test_kursi_yang_sudah_dipesan_tidak_bisa_dipesan_lagi(): void
    {
        Mail::fake();
        $this->liveEvent();

        $this->post('/tiket', $this->buyer(['A1']));
        $this->from('/tiket')->post('/tiket', $this->buyer(['A1', 'A2']))->assertSessionHasErrors('seats');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, OrderSeat::query()->count());
    }

    public function test_validasi_maksimal_dan_kursi_tidak_ada(): void
    {
        $this->liveEvent();

        $this->from('/tiket')->post('/tiket', $this->buyer(['A1', 'A2', 'A3', 'B1']))->assertSessionHasErrors('seats');
        $this->from('/tiket')->post('/tiket', $this->buyer(['Z9']))->assertSessionHasErrors('seats.0');
        $this->from('/tiket')->post('/tiket', ['seats' => ['A1'], 'name' => '', 'email' => 'x', 'phone' => '12'])
            ->assertSessionHasErrors(['name', 'email', 'phone']);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_berbayar_menahan_kursi_lalu_token_dibuat_per_cara_bayar(): void
    {
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client']);
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
                ->push(['token' => 'snap-qris', 'redirect_url' => 'x'])
                ->push(['token' => 'snap-va', 'redirect_url' => 'x']),
            'api.sandbox.midtrans.com/*/status' => Http::response(['status_code' => '404'], 404),
            'api.sandbox.midtrans.com/*/expire' => Http::response(['status_code' => '407', 'transaction_status' => 'expire']),
        ]);
        $this->liveEvent(['mode' => 'paid', 'methods' => ['qris', 'va', 'card']]);

        $this->get('/')->assertSee('Beli tiket');
        $this->post('/tiket', $this->buyer(['A1', 'B1']));

        $order = Order::query()->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertSame(225000, $order->total);
        $this->assertNull($order->snap_token);
        $this->assertNotNull($order->expires_at);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), 'snap/v1/transactions'));

        $this->get($order->url())->assertOk()
            ->assertSee('Pilih cara')->assertSee('QRIS')->assertSee('Transfer bank')->assertSee('Kartu kredit atau debit')
            ->assertDontSee('Langsung dibuka di aplikasi e-wallet')->assertSee('Bayar Rp225.000 dengan QRIS')->assertSee('snap.js', false);

        $pay = fn ($method, $t = null) => $this->postJson(route('tickets.pay', $order->code), ['t' => $t ?? $order->access_token, 'method' => $method]);
        $pay('qris', 'salah')->assertNotFound();
        $pay('ewallet')->assertStatus(422);

        $pay('qris')->assertOk()->assertJson(['token' => 'snap-qris']);
        $order->refresh();
        $this->assertSame(['qris', 1, $order->code], [$order->pay_method, $order->pay_attempt, $order->gateway_ref]);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'snap/v1/transactions')
            && $req['transaction_details']['order_id'] === $order->code
            && $req['transaction_details']['gross_amount'] === 225000
            && $req['enabled_payments'] === ['other_qris']
            && $req->hasHeader('Authorization', 'Basic ' . base64_encode('SB-server:')));

        $pay('qris')->assertOk()->assertJson(['token' => 'snap-qris']);
        $this->assertSame(1, $order->fresh()->pay_attempt);

        $pay('va')->assertOk()->assertJson(['token' => 'snap-va']);
        $order->refresh();
        $this->assertSame(['va', 2, $order->code . '-2'], [$order->pay_method, $order->pay_attempt, $order->gateway_ref]);
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/v2/' . $order->code . '/expire'));
        Http::assertSent(fn ($req) => str_contains($req->url(), 'snap/v1/transactions')
            && $req['transaction_details']['order_id'] === $order->code . '-2'
            && in_array('bca_va', $req['enabled_payments'], true));

        $this->get($order->url())->assertSee('Bayar Rp225.000 dengan transfer bank');
    }

    public function test_notifikasi_percobaan_bayar_lama_dan_baru(): void
    {
        Mail::fake();
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client', 'midtrans.signature_key' => '']);
        $this->liveEvent(['mode' => 'paid']);
        $this->post('/tiket', $this->buyer(['A3']));
        $order = Order::query()->firstOrFail();
        $order->forceFill(['snap_token' => 'snap-va', 'pay_method' => 'va', 'pay_attempt' => 2, 'gateway_ref' => $order->code . '-2'])->save();

        Http::fake(fn ($req) => Http::response([
            'status_code' => '200', 'gross_amount' => '150000.00', 'payment_type' => 'bank_transfer',
            'transaction_status' => str_contains($req->url(), '-2/status') ? 'settlement' : 'expire',
        ]));
        $notify = function (string $ref, string $status) {
            $payload = ['order_id' => $ref, 'status_code' => '200', 'gross_amount' => '150000.00', 'transaction_status' => $status];
            $payload['signature_key'] = hash('sha512', $ref . '200' . '150000.00' . 'SB-server');
            return $this->postJson('/tiket/midtrans/notifikasi', $payload);
        };

        $notify($order->code, 'expire')->assertOk();
        $this->assertSame('pending', $order->fresh()->status);

        $notify($order->code . '-2', 'settlement')->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
        Mail::assertSent(TicketMail::class);
    }

    public function test_notifikasi_midtrans_melunasi_pesanan(): void
    {
        Mail::fake();
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client', 'midtrans.signature_key' => '']);
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-123']),
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '200', 'transaction_status' => 'settlement', 'gross_amount' => '150000.00',
                'payment_type' => 'qris', 'fraud_status' => 'accept',
            ]),
        ]);
        $this->liveEvent(['mode' => 'paid']);
        $this->post('/tiket', $this->buyer(['A2']));
        $order = Order::query()->firstOrFail();

        $payload = ['order_id' => $order->code, 'status_code' => '200', 'gross_amount' => '150000.00', 'transaction_status' => 'settlement'];
        $this->postJson('/tiket/midtrans/notifikasi', $payload + ['signature_key' => 'salah'])->assertForbidden();

        $payload['signature_key'] = hash('sha512', $order->code . '200' . '150000.00' . 'SB-server');
        $this->postJson('/tiket/midtrans/notifikasi', $payload)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('qris', $order->payment_type);
        Mail::assertSent(TicketMail::class);
    }

    public function test_notifikasi_midtrans_pakai_signature_secret_key(): void
    {
        Mail::fake();
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client', 'midtrans.signature_key' => 'SB-signature']);
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-123']),
            'api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '200', 'transaction_status' => 'settlement', 'gross_amount' => '150000.00',
                'payment_type' => 'qris', 'fraud_status' => 'accept',
            ]),
        ]);
        $this->liveEvent(['mode' => 'paid']);
        $this->post('/tiket', $this->buyer(['A2']));
        $order = Order::query()->firstOrFail();

        $payload = ['order_id' => $order->code, 'status_code' => '200', 'gross_amount' => '150000.00', 'transaction_status' => 'settlement'];
        $this->postJson('/tiket/midtrans/notifikasi', $payload + ['signature_key' => 'salah'])->assertForbidden();

        $old = hash('sha512', $order->code . '200' . '150000.00' . 'SB-server');
        $this->postJson('/tiket/midtrans/notifikasi', $payload + ['signature_key' => $old])->assertForbidden();

        $payload['signature_key'] = hash('sha512', $order->code . '200' . '150000.00' . 'SB-signature');
        $this->postJson('/tiket/midtrans/notifikasi', $payload)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('qris', $order->payment_type);
        Mail::assertSent(TicketMail::class);
    }

    public function test_pesanan_kedaluwarsa_melepas_kursi(): void
    {
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client']);
        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-123']),
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '404'], 404),
        ]);
        $this->liveEvent(['mode' => 'paid']);
        $this->post('/tiket', $this->buyer(['B1']));
        $order = Order::query()->firstOrFail();

        $this->travel(16)->minutes();
        $this->get('/tiket')->assertOk();

        $this->assertSame('expired', $order->fresh()->status);
        $this->assertSame(0, OrderSeat::query()->count());
        $this->get($order->url())->assertSee('Waktu pembayaran habis');
    }

    public function test_berbayar_tanpa_kunci_midtrans_tidak_dibuka(): void
    {
        config(['midtrans.server_key' => '', 'midtrans.client_key' => '']);
        $this->liveEvent(['mode' => 'paid']);

        $this->get('/')->assertDontSee('Beli tiket');
        $this->get('/tiket')->assertSee('Tiket belum tersedia');
    }

    public function test_admin_denah_dan_pengaturan_tiket(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->liveEvent(['layout' => null, 'enabled' => false]);

        $this->post('/admin/denah', ['name' => 'Gedung B'])->assertRedirect();
        $venue = Venue::query()->firstOrFail();
        $this->get('/admin/denah/' . $venue->id)->assertOk()->assertSee('Gedung B');

        $layout = Seating::blank();
        $layout['rows'] = 3;
        $layout['cells'][0][0] = 'tidak-ada';
        $this->postJson('/admin/denah/' . $venue->id, ['name' => 'Gedung B', 'layout' => $layout])
            ->assertOk()->assertJsonPath('layout.rows', 3)->assertJsonPath('layout.cells.0.0', '');

        $this->post(route('admin.tickets.venue', $concert), ['venue_id' => $venue->id])->assertRedirect();
        $this->post(route('admin.tickets.update', $concert), [
            'enabled' => '1', 'open' => '1', 'mode' => 'paid', 'maxPerOrder' => 4,
            'prices' => ['vip' => '150.000', 'reguler' => '75000'], 'note' => 'Datang 30 menit lebih awal',
        ])->assertSessionHasErrors('methods');
        $this->post(route('admin.tickets.update', $concert), [
            'enabled' => '1', 'open' => '1', 'mode' => 'paid', 'maxPerOrder' => 4, 'methods' => ['qris', 'va', 'ngawur'],
            'prices' => ['vip' => '150.000', 'reguler' => '75000'], 'note' => 'Datang 30 menit lebih awal',
        ])->assertSessionHasErrors('methods.2');
        $this->post(route('admin.tickets.update', $concert), [
            'enabled' => '1', 'open' => '1', 'mode' => 'paid', 'maxPerOrder' => 4, 'methods' => ['va', 'qris'],
            'prices' => ['vip' => '150.000', 'reguler' => '75000'], 'note' => 'Datang 30 menit lebih awal',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $config = $concert->fresh()->ticketConfig();
        $this->assertTrue($config['enabled']);
        $this->assertSame('paid', $config['mode']);
        $this->assertSame(150000, $config['prices']['vip']);
        $this->assertSame(4, $config['maxPerOrder']);
        $this->assertSame(['qris', 'va'], $config['methods']);
        $this->assertSame('Gedung B', $config['venueName']);
        $this->assertSame(35, count(Seating::seats($config['layout'])));

        $this->get(route('admin.tickets', $concert))->assertOk()->assertSee('Gedung B')->assertSee('Kunci Midtrans');
        $this->get('/admin/denah')->assertOk()->assertSee('35 kursi');
    }

    public function test_denah_terkunci_setelah_ada_pesanan_dan_pembatalan_melepas_kursi(): void
    {
        Mail::fake();
        $concert = $this->liveEvent();
        $this->post('/tiket', $this->buyer(['A1']));
        $order = Order::query()->firstOrFail();

        $this->actingAs($this->admin());
        $venue = Venue::query()->create(['name' => 'Lain', 'layout' => Seating::blank()]);
        $this->from(route('admin.tickets', $concert))->post(route('admin.tickets.venue', $concert), ['venue_id' => $venue->id])
            ->assertSessionHasErrors('venue_id');

        $this->get(route('admin.tickets', $concert))->assertOk()->assertSee($order->code)->assertSee('Budi');
        $csv = $this->get(route('admin.tickets.export', $concert))->assertOk()->getContent();
        $this->assertStringContainsString('A1', $csv);

        $this->post(route('admin.orders.cancel', $order))->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, OrderSeat::query()->count());

        $this->post('/tiket', $this->buyer(['A1']))->assertRedirect();
        $this->assertSame(2, Order::query()->count());
    }

    public function test_pembeli_membatalkan_pesanan_lalu_pesan_lagi_kursi_yang_sama(): void
    {
        Mail::fake();
        $this->liveEvent();
        $this->post('/tiket', $this->buyer(['A1', 'A2']));
        $order = Order::query()->firstOrFail();
        $this->assertSame('confirmed', $order->status);

        $this->get($order->url())->assertSee('Batalkan pesanan');
        $this->post(route('tickets.cancel', $order->code), ['t' => 'salah'])->assertNotFound();

        $this->post(route('tickets.cancel', $order->code), ['t' => $order->access_token])
            ->assertRedirect(route('tickets.show'))
            ->assertSessionHas('status')
            ->assertSessionHasInput('seats', ['A1', 'A2'])
            ->assertSessionHasInput('email', 'budi@contoh.com');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, OrderSeat::query()->count());
        $this->get('/tiket')->assertOk()->assertSee('dibatalkan dan kursinya sudah dilepas')->assertSee('selected: ["A1","A2"]', false);

        $this->post('/tiket', $this->buyer(['A1', 'A2']))->assertSessionHasNoErrors();
        $this->assertSame(2, OrderSeat::query()->count());
        $this->assertSame('confirmed', Order::query()->latest('id')->first()->status);
    }

    public function test_pembeli_membatalkan_pesanan_berbayar_yang_belum_dibayar(): void
    {
        config(['midtrans.server_key' => 'SB-server', 'midtrans.client_key' => 'SB-client']);
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-123', 'redirect_url' => 'x']),
            'api.sandbox.midtrans.com/*/status' => Http::response(['status_code' => '201', 'transaction_status' => 'pending', 'gross_amount' => '150000.00']),
            'api.sandbox.midtrans.com/*/expire' => Http::response(['status_code' => '407', 'transaction_status' => 'expire']),
        ]);
        $this->liveEvent(['mode' => 'paid']);
        $this->post('/tiket', $this->buyer(['A3']));
        $order = Order::query()->firstOrFail();
        $this->postJson(route('tickets.pay', $order->code), ['t' => $order->access_token, 'method' => 'qris'])->assertOk();

        $this->post(route('tickets.cancel', $order->code), ['t' => $order->access_token])->assertRedirect(route('tickets.show'));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(0, OrderSeat::query()->count());
        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/v2/' . $order->code . '/expire'));
    }

    public function test_pesanan_lunas_dan_sudah_masuk_tidak_bisa_dibatalkan_pembeli(): void
    {
        Mail::fake();
        $this->liveEvent();
        $this->post('/tiket', $this->buyer(['B1']));
        $order = Order::query()->firstOrFail();
        OrderSeat::query()->update(['checked_in_at' => now()]);

        $this->get($order->url())->assertDontSee('Batalkan pesanan');
        $this->post(route('tickets.cancel', $order->code), ['t' => $order->access_token])
            ->assertRedirect($order->url())
            ->assertSessionHasErrors('order');
        $this->assertSame('confirmed', $order->fresh()->status);

        $order->forceFill(['status' => 'paid', 'mode' => 'paid'])->save();
        OrderSeat::query()->update(['checked_in_at' => null]);
        $this->post(route('tickets.cancel', $order->code), ['t' => $order->access_token])->assertSessionHasErrors('order');
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_checkin_sekali_pakai(): void
    {
        Mail::fake();
        $concert = $this->liveEvent();
        $this->post('/tiket', $this->buyer(['B3']));
        $ticket = OrderSeat::query()->firstOrFail();

        $this->actingAs($this->admin());
        $this->get(route('admin.checkin', $concert))->assertOk();

        $this->postJson(route('admin.checkin.scan', $concert), ['code' => strtolower($ticket->ticket_code)])
            ->assertJson(['ok' => true, 'seat' => 'B3', 'name' => 'Budi']);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $ticket->ticket_code])
            ->assertJson(['ok' => false, 'title' => 'Sudah masuk']);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => 'NGAWUR'])
            ->assertJson(['ok' => false, 'title' => 'Tiket tidak valid']);
    }

    public function test_event_dengan_pesanan_tidak_bisa_dihapus(): void
    {
        Mail::fake();
        $concert = $this->liveEvent();
        $this->post('/tiket', $this->buyer(['A1']));
        $concert->forceFill(['is_live' => false])->save();

        $this->actingAs($this->admin())
            ->from('/admin')
            ->post(route('admin.destroy', $concert))
            ->assertSessionHasErrors('event');
        $this->assertNotNull($concert->fresh());
    }

    public function test_hapus_semua_pesanan_butuh_ketik_nama_event(): void
    {
        $this->actingAs($this->admin());
        $concert = $this->liveEvent();
        $other = $this->liveEvent();
        $other->forceFill(['is_live' => false, 'name' => 'Lain'])->save();
        $this->post('/tiket', $this->buyer(['A1', 'B2']))->assertRedirect();
        $this->assertSame(1, Order::query()->where('concert_id', $concert->id)->count());
        Order::query()->forceCreate(['concert_id' => $other->id, 'code' => 'TKT-LAIN1', 'access_token' => str_repeat('b', 40), 'name' => 'Ani', 'email' => 'a@b.c', 'phone' => '081', 'mode' => 'free', 'status' => 'confirmed', 'total' => 0, 'seats' => ['A1']]);

        $this->get(route('admin.tickets', $concert))->assertSee('Hapus semua pesanan')->assertSee('Hapus 1 pesanan?');

        $this->post(route('admin.tickets.destroy-orders', $concert), ['confirm' => 'salah'])->assertSessionHasErrors('confirm');
        $this->assertSame(1, Order::query()->where('concert_id', $concert->id)->count());

        $this->post(route('admin.tickets.destroy-orders', $concert), ['confirm' => ' Konser '])->assertSessionHas('status', '1 pesanan dihapus.');
        $this->assertSame(0, Order::query()->where('concert_id', $concert->id)->count());
        $this->assertSame(0, OrderSeat::query()->where('concert_id', $concert->id)->count());
        $this->assertSame(1, Order::query()->where('concert_id', $other->id)->count());
        $this->get('/tiket')->assertSee('data-seat="A1"', false)->assertDontSee('class="seat taken"', false);
    }
}
