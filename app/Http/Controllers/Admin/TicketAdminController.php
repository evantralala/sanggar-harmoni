<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use App\Models\Venue;
use App\Support\Seating;
use App\Support\Ticketing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketAdminController extends Controller
{
    public function show(Request $request, Concert $concert)
    {
        Ticketing::releaseExpired($concert->id);
        $config = $concert->ticketConfig();

        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));
        $orders = $concert->orders()
            ->where('mode', '!=', 'invite')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
                $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $taken = $config['layout'] ? Ticketing::takenSeats($concert) : [];

        return view('admin.tickets.show', [
            'theme' => Concert::adminTheme(),
            'concert' => $concert,
            'config' => $config,
            'venues' => Venue::query()->orderBy('name')->get(['id', 'name']),
            'summary' => Ticketing::summary($concert),
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'grid' => $config['layout'] ? Seating::grid($config['layout']) : [],
            'taken' => $taken,
            'hasOrders' => $this->hasActiveOrders($concert),
            'gatewayReady' => Ticketing::gatewayReady(),
            'production' => (bool) config('midtrans.production'),
        ]);
    }

    public function update(Request $request, Concert $concert)
    {
        $config = $concert->ticketConfig();

        $data = $request->validate([
            'type' => ['nullable', 'in:seated,festival'],
            'categories' => ['nullable', 'array', 'max:12'],
            'mode' => ['required', 'in:free,paid'],
            'maxPerOrder' => ['required', 'integer', 'min:1', 'max:' . Ticketing::MAX_PER_ORDER],
            'buttonLabel' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:2000'],
            'mapNote' => ['nullable', 'string', 'max:500'],
            'mapInfo' => ['nullable', 'string', 'max:500'],
            'mapInfoPos' => ['nullable', 'in:top,bottom'],
            'prices' => ['nullable', 'array'],
            'methods' => ['nullable', 'array'],
            'methods.*' => ['string', 'in:' . implode(',', array_keys(Ticketing::PAY_METHODS))],
        ], [
            'maxPerOrder.max' => __('Maksimal :n kursi per pesanan.', ['n' => Ticketing::MAX_PER_ORDER]),
        ]);

        if ($data['mode'] === 'paid' && empty($data['methods'])) {
            return back()->withErrors(['methods' => __('Pilih minimal satu cara bayar.')])->withInput();
        }

        $open = $request->boolean('open');
        $type = ($data['type'] ?? $config['type']) === 'festival' ? 'festival' : 'seated';

        if ($type !== $config['type'] && $this->hasActiveOrders($concert)) {
            return back()->withErrors(['type' => __('Jenis event tidak bisa diganti karena sudah ada pesanan aktif.')])->withInput();
        }

        $categories = $config['categories'];
        if ($type === 'festival') {
            $rows = [];
            foreach ((array) ($data['categories'] ?? []) as $r) {
                if (!is_array($r)) continue;
                $r['active'] = !empty($r['active']);
                if (trim((string) ($r['label'] ?? '')) === '') {
                    return back()->withErrors(['categories' => __('Nama kategori wajib diisi.')])->withInput();
                }
                if (($r['closesAt'] ?? '') !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $r['closesAt'])) {
                    return back()->withErrors(['categories' => __('Waktu tutup tidak valid.')])->withInput();
                }
                $rows[] = $r;
            }
            $previous = collect($config['categories'])->pluck('key')->all();
            $categories = Ticketing::festivalCategories(array_map(function ($r) use ($previous) {
                if (!in_array((string) ($r['key'] ?? ''), $previous, true)) $r['key'] = '';
                return $r;
            }, $rows));
            $used = Ticketing::festivalUsed($concert);
            $kept = array_column($categories, 'key');
            foreach ($used as $key => $n) {
                if ($n > 0 && in_array($key, $previous, true) && !in_array($key, $kept, true)) {
                    return back()->withErrors(['categories' => __('Kategori yang sudah ada tiketnya tidak bisa dihapus.')])->withInput();
                }
            }
            foreach ($categories as $c) {
                if ($c['quota'] < ($used[$c['key']] ?? 0)) {
                    return back()->withErrors(['categories' => __('Kuota :name tidak boleh kurang dari :n tiket yang sudah dipesan.', ['name' => $c['label'], 'n' => $used[$c['key']]])])->withInput();
                }
            }
            if ($open && !$categories) {
                return back()->withErrors(['categories' => __('Tambah minimal satu kategori tiket.')])->withInput();
            }
        }

        $next = array_merge($config, [
            'type' => $type,
            'categories' => $categories,
            'enabled' => $request->boolean('enabled'),
            'showMap' => $type === 'seated' && ($open || $request->boolean('showMap')),
            'open' => $open,
            'mapNote' => (string) ($data['mapNote'] ?? ''),
            'mapInfo' => (string) ($data['mapInfo'] ?? ''),
            'mapInfoPos' => ($data['mapInfoPos'] ?? 'bottom') === 'top' ? 'top' : 'bottom',
            'mode' => $data['mode'],
            'maxPerOrder' => (int) $data['maxPerOrder'],
            'buttonLabel' => (string) ($data['buttonLabel'] ?? ''),
            'note' => (string) ($data['note'] ?? ''),
            'prices' => array_merge($config['prices'], (array) ($data['prices'] ?? [])),
            'methods' => $data['mode'] === 'paid' ? (array) $data['methods'] : $config['methods'],
        ]);

        $concert->forceFill(['tickets' => Ticketing::config($next)])->save();

        return back()->with('status', __('Pengaturan tiket tersimpan.'));
    }

    public function destroyOrders(Request $request, Concert $concert)
    {
        if (trim((string) $request->input('confirm')) !== $concert->label()) {
            return back()->withErrors(['confirm' => __('Nama event tidak cocok. Pesanan tidak dihapus.')]);
        }

        $count = DB::transaction(function () use ($concert) {
            $ids = Order::query()->where('concert_id', $concert->id)->where('mode', '!=', 'invite')->pluck('id');
            OrderSeat::query()->whereIn('order_id', $ids)->delete();
            return Order::query()->whereIn('id', $ids)->delete();
        });

        return back()->with('status', __(':n pesanan dihapus.', ['n' => $count]));
    }

    public function destroyOrder(Concert $concert, Order $order)
    {
        abort_unless($order->concert_id === $concert->id, 404);

        if (!$order->isDeletable()) {
            return back()->withErrors(['order' => __('Batalkan pesanan dulu sebelum dihapus.')]);
        }

        DB::transaction(function () use ($order) {
            OrderSeat::query()->where('order_id', $order->id)->delete();
            $order->delete();
        });

        return back()->with('status', __('Pesanan :code dihapus.', ['code' => $order->code]));
    }

    public function applyVenue(Request $request, Concert $concert)
    {
        $data = $request->validate(['venue_id' => ['required', 'integer', 'exists:venues,id']], ['venue_id.required' => __('Pilih denah.')]);

        if ($this->hasActiveOrders($concert)) {
            return back()->withErrors(['venue_id' => __('Denah tidak bisa diganti karena sudah ada pesanan aktif.')]);
        }

        $venue = Venue::query()->findOrFail($data['venue_id']);
        $config = $concert->ticketConfig();
        $config['venueId'] = $venue->id;
        $config['venueName'] = $venue->name;
        $config['layout'] = $venue->grid();
        $concert->forceFill(['tickets' => Ticketing::config($config)])->save();

        return back()->with('status', __('Denah ":name" dipakai untuk event ini.', ['name' => $venue->name]));
    }

    public function cancel(Order $order)
    {
        if (!in_array($order->status, ['pending', 'paid', 'confirmed'], true)) {
            return back()->withErrors(['order' => __('Pesanan ini sudah tidak aktif.')]);
        }
        $wasPaid = $order->status === 'paid';
        Ticketing::release($order, 'cancelled');

        return back()->with('status', __('Pesanan :code dibatalkan, kursi dilepas.', ['code' => $order->code]) . ($wasPaid ? ' ' . __('Pengembalian dana dilakukan manual.') : ''));
    }

    public function resend(Order $order)
    {
        if (!$order->isValid()) {
            return back()->withErrors(['order' => __('E-tiket hanya bisa dikirim untuk pesanan lunas atau terkonfirmasi.')]);
        }

        return Ticketing::sendTicket($order)
            ? back()->with('status', __('E-tiket :code dikirim ulang ke :email.', ['code' => $order->code, 'email' => $order->email]))
            : back()->withErrors(['order' => __('Email gagal dikirim.')]);
    }

    public function export(Concert $concert)
    {
        $rows = OrderSeat::query()
            ->where('order_seats.concert_id', $concert->id)
            ->join('orders', 'orders.id', '=', 'order_seats.order_id')
            ->orderBy('orders.id')->orderBy('order_seats.id')
            ->get([
                'orders.code', 'orders.name', 'orders.email', 'orders.phone', 'orders.status', 'orders.paid_at',
                'order_seats.seat', 'order_seats.category', 'order_seats.price', 'order_seats.ticket_code', 'order_seats.checked_in_at',
            ]);

        $fest = $concert->ticketConfig()['type'] === 'festival';
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map(fn ($h) => __($h), ['Kode pesanan', 'Nama', 'Email', 'HP', 'Status', 'Kursi', 'Kategori', 'Harga', 'Kode tiket', 'Waktu bayar', 'Check-in']));
        foreach ($rows as $r) {
            fputcsv($out, [
                $r->code, $r->name, $r->email, "'" . $r->phone, __(Ticketing::STATUS_LABELS[$r->status] ?? $r->status),
                $fest ? '' : $r->seat, Ticketing::categoryLabel($concert, $r->category), $r->price, $r->ticket_code,
                $r->paid_at ? \Illuminate\Support\Carbon::parse($r->paid_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
                $r->checked_in_at ? \Illuminate\Support\Carbon::parse($r->checked_in_at)->timezone(config('app.timezone'))->format('Y-m-d H:i') : '',
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $name = 'tiket-' . \Illuminate\Support\Str::slug($concert->label()) . '-' . now()->format('Ymd-Hi') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
        ]);
    }

    public function checkin(Concert $concert)
    {
        return view('admin.tickets.checkin', [
            'theme' => Concert::adminTheme(),
            'concert' => $concert,
            'summary' => Ticketing::summary($concert),
        ]);
    }

    public function scan(Request $request, Concert $concert)
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->input('code')));
        $ticket = $code === '' ? null : OrderSeat::query()
            ->where('concert_id', $concert->id)
            ->where('ticket_code', $code)
            ->with('order')
            ->first();

        if (!$ticket || !$ticket->order || !$ticket->order->isValid()) {
            return response()->json(['ok' => false, 'title' => __('Tiket tidak valid'), 'detail' => $code ?: __('Kode kosong')]);
        }

        $fest = $ticket->order->isFestival();
        $invite = $ticket->order->isInvite();
        $base = [
            'seat' => $fest || ($invite && $ticket->seat === $ticket->ticket_code) ? '' : $ticket->seat,
            'category' => $invite ? '' : Ticketing::categoryLabel($concert, $ticket->category),
            'name' => $ticket->order->name,
            'code' => $ticket->ticket_code,
        ];
        $extra = '';
        if ($invite) {
            $ids = OrderSeat::query()->where('order_id', $ticket->order_id)->orderBy('id')->pluck('id')->all();
            $extra = __('Tamu undangan, :i dari :n', ['i' => array_search($ticket->id, $ids) + 1, 'n' => count($ids)]);
            if ($base['seat'] === '') $extra .= ', ' . __('kursi belum diatur');
        }

        $won = !$ticket->checked_in_at && OrderSeat::query()->whereKey($ticket->id)->whereNull('checked_in_at')->update(['checked_in_at' => now()]) === 1;

        if (!$won) {
            $at = OrderSeat::query()->whereKey($ticket->id)->value('checked_in_at');
            $at = $at ? \Illuminate\Support\Carbon::parse($at)->timezone(config('app.timezone'))->format('H.i') : '';
            return response()->json($base + [
                'ok' => false,
                'title' => __('Sudah masuk'),
                'detail' => trim(__('Dipakai pukul :time', ['time' => $at]) . ($extra !== '' ? '. ' . $extra : '')),
            ]);
        }

        return response()->json($base + ['ok' => true, 'title' => __('Silakan masuk'), 'detail' => $extra]);
    }

    private function hasActiveOrders(Concert $concert): bool
    {
        return $concert->orders()->whereIn('status', Ticketing::ACTIVE)->exists();
    }
}
