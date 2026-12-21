<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use App\Models\User;
use App\Support\ConcertDefaults;
use App\Support\Ticketing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('passwordlama')]);
    }

    private function festival(string $name = 'Fest'): Concert
    {
        $data = ConcertDefaults::template('festival-pop');
        return Concert::query()->create(['name' => $name, 'data' => $data, 'published_data' => $data, 'is_live' => false, 'tickets' => [
            'enabled' => true, 'type' => 'festival', 'open' => true, 'mode' => 'free', 'maxPerOrder' => 5,
            'categories' => [['key' => 'reguler', 'label' => 'Reguler', 'quota' => 10, 'active' => true]],
        ]]);
    }

    private function order(Concert $concert, int $n = 2): Order
    {
        return Ticketing::createFestivalOrder($concert, ['reguler' => $n], ['name' => 'Sari', 'email' => 'sari@contoh.com', 'phone' => '081234567890']);
    }

    public function test_hapus_pesanan_dibatalkan(): void
    {
        Mail::fake();
        $concert = $this->festival();
        $order = $this->order($concert);
        $keep = $this->order($concert, 1);
        $url = $order->url();
        $this->actingAs($this->admin());

        $this->get(route('admin.tickets', $concert))->assertDontSee(route('admin.orders.destroy', [$concert, $order]));
        $this->post(route('admin.orders.destroy', [$concert, $order]))->assertSessionHasErrors('order');
        $this->assertNotNull($order->fresh());

        $this->post(route('admin.orders.cancel', $order));
        $this->get(route('admin.tickets', $concert))->assertSee(route('admin.orders.destroy', [$concert, $order]))->assertSee('Hapus pesanan ini');

        $this->from(route('admin.tickets', $concert))->post(route('admin.orders.destroy', [$concert, $order]))
            ->assertRedirect(route('admin.tickets', $concert))->assertSessionHas('status', 'Pesanan ' . $order->code . ' dihapus.');

        $this->assertNull(Order::query()->find($order->id));
        $this->assertSame(0, OrderSeat::query()->where('order_id', $order->id)->count());
        $this->assertNotNull($keep->fresh());
        $this->get($url)->assertNotFound();
        $this->assertSame(1, Ticketing::summary($concert)['rows'][0]['sold']);
        $this->assertStringNotContainsString($order->code, $this->get(route('admin.tickets.export', $concert))->getContent());
    }

    public function test_kursi_lepas_setelah_hapus(): void
    {
        $concert = $this->festival();
        $order = $this->order($concert, 10);
        $this->actingAs($this->admin());
        $this->post(route('admin.orders.cancel', $order));
        $this->post(route('admin.orders.destroy', [$concert, $order]));
        $this->assertSame(10, Ticketing::festivalState($concert)[0]['left']);
    }

    public function test_menunggu_bayar_dan_refund_tidak_bisa_dihapus(): void
    {
        $concert = $this->festival();
        $order = $this->order($concert);
        $this->actingAs($this->admin());
        foreach (['pending', 'paid', 'confirmed', 'refund'] as $status) {
            $order->forceFill(['status' => $status])->save();
            $this->post(route('admin.orders.destroy', [$concert, $order]))->assertSessionHasErrors('order');
        }
        $order->forceFill(['status' => 'expired'])->save();
        $this->post(route('admin.orders.destroy', [$concert, $order]))->assertSessionHasNoErrors();
        $this->assertNull($order->fresh());
    }

    public function test_pesanan_event_lain_404(): void
    {
        $a = $this->festival('A');
        $b = $this->festival('B');
        $order = $this->order($b);
        $order->forceFill(['status' => 'cancelled'])->save();
        $this->actingAs($this->admin());

        $this->post(route('admin.orders.destroy', [$a, $order]))->assertNotFound();
        $this->assertNotNull($order->fresh());
    }

    public function test_tanpa_login_dialihkan(): void
    {
        $concert = $this->festival();
        $order = $this->order($concert);
        $order->forceFill(['status' => 'cancelled'])->save();

        $this->post(route('admin.orders.destroy', [$concert, $order]))->assertRedirect(route('login'));
        $this->assertNotNull($order->fresh());
    }
}
