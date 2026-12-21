<?php

namespace Tests\Feature;

use App\Models\Concert;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\OrderSeat;
use App\Models\User;
use App\Support\ConcertDefaults;
use App\Support\Invitations;
use App\Support\InviteTickets;
use App\Support\Ticketing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InviteTicketsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->forceCreate(['name' => 'Admin', 'username' => 'adminutama', 'email' => 'admin@contoh.com', 'password' => Hash::make('passwordlama')]);
    }

    private function event(): Concert
    {
        $data = ConcertDefaults::template('natal-messiah');
        $data['meta']['startAt'] = now()->addMonth()->format('Y-m-d') . 'T19:00';
        $concert = Concert::query()->create(['name' => 'Konser', 'data' => $data, 'published_data' => $data, 'is_live' => true, 'tickets' => [
            'enabled' => true, 'open' => true, 'showMap' => true, 'mode' => 'free', 'maxPerOrder' => 5,
            'layout' => ['rows' => 1, 'cols' => 6, 'stage' => 'Panggung', 'cells' => [['a', 'a', 'a', 'a', 'a', 'a']], 'categories' => [['key' => 'a', 'label' => 'Reguler', 'color' => '#c9a227']]],
        ]]);
        $concert->forceFill(['invitation' => array_merge(Invitations::settings($concert), ['rsvp' => true])])->save();
        return $concert;
    }

    private function guest(Concert $concert, string $name, int $slots = 3): Invitation
    {
        return $concert->invitations()->create(['name' => $name, 'slug' => Invitations::slugFor($name), 'slots' => $slots]);
    }

    private function rsvp(Invitation $g, string $answer, int $count = 1)
    {
        return $this->post(route('invitations.rsvp', $g->slug), ['rsvp' => $answer, 'count' => $count]);
    }

    public function test_slot_per_tamu_dari_tambah_tamu(): void
    {
        $concert = $this->event();
        $this->actingAs($this->admin());
        $t = Invitations::templateFor($concert);
        $this->post(route('admin.invitations.save', $concert), [
            'template_id' => (string) $t->id, 'tpl' => $t->only(['occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button']),
            'rsvp' => '1', 'names' => ['Dina', "Ion\nYohanes", 'Maria'], 'slots' => ['3', '2', ''],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Dina' => 3, 'Ion' => 2, 'Yohanes' => 2, 'Maria' => 2], $concert->invitations()->orderBy('id')->pluck('slots', 'name')->all());
        $this->get(route('admin.invitations', $concert))->assertSee('Belum jawab, slot 3 orang')->assertDontSee('Maks orang per undangan');
        auth()->logout();

        $this->get('/u/dina')->assertSee('maksimal 3 orang')->assertSee('name="count" value="3"', false)->assertDontSee('name="count" value="4"', false);
        $this->get('/u/ion')->assertSee('maksimal 2 orang')->assertDontSee('name="count" value="3"', false);
        $this->rsvp(Invitation::query()->where('slug', 'ion')->first(), 'yes', 3)->assertSessionHasErrors('count');
    }

    public function test_qr_satu_per_orang_dan_ikut_jawaban(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');

        $this->get('/u/dina')->assertDontSee('Tiket masuk');
        $this->rsvp($g, 'yes', 3);
        $tickets = InviteTickets::tickets($g->fresh());
        $this->assertCount(3, $tickets);
        $this->assertSame(3, $tickets->pluck('ticket_code')->unique()->count());
        $order = Order::query()->where('invitation_id', $g->id)->firstOrFail();
        $this->assertSame(['invite', 'confirmed', 'Dina'], [$order->mode, $order->status, $order->name]);

        $html = $this->get('/u/dina')->assertSee('Tiket masuk')->assertSee('Tamu 3 dari 3')->assertSee('Kursi menyusul')->assertSee('Unduh semua QR')->getContent();
        foreach ($tickets as $t) $this->assertStringContainsString($t->ticket_code, $html);

        $png = $this->get(route('invitations.qr', ['dina', $tickets[0]->ticket_code]));
        $png->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $png->getContent());
        $this->assertStringContainsString('qr-dina-1.png', $png->headers->get('Content-Disposition'));

        $other = $this->guest($concert, 'Evan');
        $this->get(route('invitations.qr', ['evan', $tickets[0]->ticket_code]))->assertNotFound();

        $this->rsvp($g, 'yes', 1);
        $this->assertCount(1, InviteTickets::tickets($g->fresh()));
        $this->assertSame($tickets[0]->ticket_code, InviteTickets::tickets($g->fresh())[0]->ticket_code);
        $this->get('/u/dina')->assertDontSee('Unduh semua QR')->assertSee('Unduh QR');

        $this->rsvp($g, 'no');
        $this->assertCount(0, InviteTickets::tickets($g->fresh()));
        $this->assertSame(0, Order::query()->where('invitation_id', $g->id)->count());
        $this->get('/u/dina')->assertDontSee('Tiket masuk');
        $this->get(route('invitations.qr', ['dina', $tickets[0]->ticket_code]))->assertNotFound();
    }

    public function test_admin_atur_kursi_dan_kursi_terkunci(): void
    {
        Mail::fake();
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');
        $this->rsvp($g, 'yes', 3);
        $buyer = Ticketing::createOrder($concert, ['A6'], ['name' => 'Budi', 'email' => 'b@contoh.com', 'phone' => '081234567890']);

        $this->actingAs($this->admin());
        $this->get(route('admin.invitations', $concert))->assertSee('Hadir 3 dari 3 orang')->assertSee('Kursi belum diatur')->assertSee(route('admin.invitations.seats', $g));
        $this->get(route('admin.invitations.seats', $g))->assertOk()->assertSee('Pilih 3 kursi di denah')->assertSee('data-seat="A6"', false);

        $this->post(route('admin.invitations.seats.save', $g), ['seats' => ['A1', 'A2']])->assertRedirect(route('admin.invitations', $concert));
        $t = InviteTickets::tickets($g->fresh());
        $this->assertSame(['A1', 'A2', $t[2]->ticket_code], $t->pluck('seat')->all());
        $this->get(route('admin.invitations', $concert))->assertSee('Kursi A1, A2, 1 belum diatur');

        $this->post(route('admin.invitations.seats.save', $g), ['seats' => ['A1', 'A2', 'A6']])->assertSessionHasErrors('seats');
        $this->post(route('admin.invitations.seats.save', $g), ['seats' => ['A1', 'A2', 'A3', 'A4']])->assertSessionHasErrors('seats');
        $this->post(route('admin.invitations.seats.save', $g), ['seats' => ['Z9']])->assertSessionHasErrors('seats');
        $this->assertSame(['A1', 'A2'], InviteTickets::seatList(InviteTickets::tickets($g->fresh())));

        $this->post(route('admin.invitations.seats.save', $g), ['seats' => ['A3', 'A4', 'A5']]);
        $this->assertSame(['A3', 'A4', 'A5'], InviteTickets::seatList(InviteTickets::tickets($g->fresh())));
        $this->assertEqualsCanonicalizing(['A3', 'A4', 'A5', 'A6'], array_values(array_filter(Ticketing::takenSeats($concert), fn ($s) => strlen($s) <= 3)));

        auth()->logout();
        $this->post('/tiket', ['seats' => ['A3'], 'name' => 'X', 'email' => 'x@contoh.com', 'phone' => '081234567890'])->assertSessionHasErrors();
        $this->get('/u/dina')->assertSee('Kursi A3')->assertSee('Kursi A5')->assertDontSee('Kursi menyusul');

        $this->actingAs(User::query()->first());
        $this->get(route('admin.tickets', $concert))->assertSee($buyer->code)->assertDontSee(Order::query()->where('invitation_id', $g->id)->value('code'));

        $this->post(route('admin.invitations.update', $g), ['name' => 'Dina Pratiwi', 'slots' => 2]);
        $this->assertSame(['A3', 'A4'], InviteTickets::seatList(InviteTickets::tickets($g->fresh())));
        $this->assertSame([2, 2], [$g->fresh()->slots, $g->fresh()->rsvp_count]);
        $this->assertSame('Dina Pratiwi', Order::query()->where('invitation_id', $g->id)->value('name'));

        $this->post(route('admin.invitations.destroy', $g));
        $this->assertSame(0, OrderSeat::query()->whereIn('seat', ['A3', 'A4'])->count());
    }

    public function test_atur_kursi_hanya_untuk_tamu_hadir_dan_butuh_login(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina');
        $this->get(route('admin.invitations.seats', $g))->assertRedirect(route('login'));
        $this->actingAs($this->admin());
        $this->get(route('admin.invitations.seats', $g))->assertNotFound();
    }

    public function test_checkin_tamu_undangan_sekali_pakai(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina', 2);
        $this->rsvp($g, 'yes', 2);
        [$a, $b] = InviteTickets::tickets($g->fresh())->all();
        $this->actingAs($this->admin());
        $this->post(route('admin.invitations.seats.save', $g), ['seats' => ['A2']]);

        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $a->ticket_code])
            ->assertJson(['ok' => true, 'title' => 'Silakan masuk', 'seat' => 'A2', 'name' => 'Dina', 'detail' => 'Tamu undangan, 1 dari 2']);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $a->ticket_code])->assertJson(['ok' => false, 'title' => 'Sudah masuk']);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $b->ticket_code])
            ->assertJson(['ok' => true, 'seat' => '', 'detail' => 'Tamu undangan, 2 dari 2, kursi belum diatur']);
    }

    public function test_checkin_atomik(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina', 1);
        $this->rsvp($g, 'yes', 1);
        $t = InviteTickets::tickets($g->fresh())[0];
        $this->actingAs($this->admin());

        OrderSeat::query()->whereKey($t->id)->update(['checked_in_at' => now()]);
        $this->postJson(route('admin.checkin.scan', $concert), ['code' => $t->ticket_code])->assertJson(['ok' => false, 'title' => 'Sudah masuk']);
    }

    public function test_hapus_semua_pesanan_tidak_menyentuh_undangan(): void
    {
        $concert = $this->event();
        $g = $this->guest($concert, 'Dina', 2);
        $this->rsvp($g, 'yes', 2);
        Ticketing::createOrder($concert, ['A6'], ['name' => 'Budi', 'email' => 'b@contoh.com', 'phone' => '081234567890']);
        $this->actingAs($this->admin());

        $this->post(route('admin.tickets.destroy-orders', $concert), ['confirm' => $concert->label()])->assertSessionHas('status', '1 pesanan dihapus.');
        $this->assertCount(2, InviteTickets::tickets($g->fresh()));
    }

    public function test_halaman_checkin_punya_pembaca_qr_cadangan(): void
    {
        $concert = $this->event();
        $this->actingAs($this->admin());
        $this->get(route('admin.checkin', $concert))->assertOk()->assertSee('jsqr-1.4.0.js')->assertSee('playsinline', false);
        $this->assertFileExists(public_path('assets/admin/lib/jsqr-1.4.0.js'));
    }
}
