<?php

namespace App\Http\Controllers;

use App\Models\Concert;
use App\Models\Order;
use App\Support\Midtrans;
use App\Support\Seating;
use App\Support\Ticketing;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    public function show()
    {
        $concert = Concert::live();
        $content = $concert?->publishedContent();

        if (Ticketing::isViewing($concert)) {
            $config = $concert->ticketConfig();

            return response()->view('tickets.view', [
                'meta' => $content['meta'],
                'theme' => $content['theme'],
                'config' => $config,
                'layout' => $config['layout'],
                'grid' => Seating::grid($config['layout']),
                'taken' => Ticketing::takenSeats($concert),
            ])->header('Cache-Control', 'no-store');
        }

        if (!Ticketing::isSelling($concert)) {
            return response()->view('tickets.closed', [
                'theme' => $content['theme'] ?? \App\Support\ConcertDefaults::blank()['theme'],
                'meta' => $content['meta'] ?? null,
            ], 200)->header('Cache-Control', 'no-store');
        }

        $config = $concert->ticketConfig();

        if ($config['type'] === 'festival') {
            return response()->view('tickets.festival', [
                'concert' => $concert,
                'meta' => $content['meta'],
                'theme' => $content['theme'],
                'config' => $config,
                'cats' => Ticketing::festivalState($concert),
            ])->header('Cache-Control', 'no-store');
        }

        return response()->view('tickets.show', [
            'concert' => $concert,
            'meta' => $content['meta'],
            'theme' => $content['theme'],
            'config' => $config,
            'layout' => $config['layout'],
            'grid' => Seating::grid($config['layout']),
            'taken' => Ticketing::takenSeats($concert),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request)
    {
        $concert = Concert::live();
        if (!Ticketing::isSelling($concert)) {
            return redirect()->route('tickets.show');
        }

        $config = $concert->ticketConfig();

        if ($config['type'] === 'festival') {
            return $this->storeFestival($request, $concert, $config);
        }

        $available = array_keys(Seating::seats($config['layout']));

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => preg_replace('/[^\d+]/', '', (string) $request->input('phone')),
            'seats' => array_values(array_unique(array_filter((array) $request->input('seats', []), 'is_string'))),
        ]);

        $data = $request->validate([
            'seats' => ['required', 'array', 'min:1', 'max:' . $config['maxPerOrder']],
            'seats.*' => ['string', 'in:' . implode(',', $available)],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'regex:/^\+?\d{8,15}$/'],
        ], [
            'seats.required' => __('Pilih kursi dulu.'),
            'seats.min' => __('Pilih kursi dulu.'),
            'seats.max' => __('Maksimal :n kursi per pesanan.', ['n' => $config['maxPerOrder']]),
            'seats.*.in' => __('Ada kursi yang tidak tersedia.'),
            'name.required' => __('Isi nama.'),
            'email.required' => __('Isi email.'),
            'email.email' => __('Format email tidak valid.'),
            'phone.required' => __('Isi nomor HP.'),
            'phone.regex' => __('Nomor HP tidak valid.'),
        ]);

        try {
            $order = Ticketing::createOrder($concert, $data['seats'], $data);
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['seats' => __('Ada kursi yang baru saja dipesan orang lain. Pilih kursi lain.')]);
        }

        if ($order->status === 'confirmed') {
            Ticketing::sendTicket($order);
        }

        return redirect($order->url());
    }

    public function order(Request $request, string $code)
    {
        $order = Order::query()->where('code', $code)->first();
        if (!$order || !hash_equals($order->access_token, (string) $request->query('t'))) {
            abort(404);
        }

        if ($order->status === 'pending') {
            if ($order->expires_at && $order->expires_at->isPast()) {
                $this->sync($order);
                if ($order->status === 'pending') {
                    Ticketing::release($order, 'expired');
                }
            } elseif ($order->mode === 'paid') {
                $this->sync($order);
            }
            $order->refresh();
        }

        $content = $order->concert->publishedContent();

        return response()->view('tickets.order', [
            'order' => $order,
            'tickets' => $order->tickets,
            'meta' => $content['meta'],
            'theme' => $content['theme'],
            'snapUrl' => Midtrans::snapUrl(),
            'clientKey' => config('midtrans.client_key'),
            'cancellable' => Ticketing::buyerCanCancel($order),
            'methods' => $order->concert->ticketConfig()['methods'],
            'eventTitle' => trim($content['meta']['title'] . ' ' . $content['meta']['titleAccent']),
        ])->header('Cache-Control', 'no-store');
    }

    public function pay(Request $request, string $code)
    {
        $order = Order::query()->where('code', $code)->first();
        if (!$order || !hash_equals($order->access_token, (string) $request->input('t'))) {
            abort(404);
        }

        $methods = $order->concert->ticketConfig()['methods'];
        $method = (string) $request->input('method');
        if (!in_array($method, $methods, true)) {
            return response()->json(['message' => __('Cara bayar ini tidak tersedia.')], 422);
        }

        if ($order->status === 'pending' && $order->mode === 'paid') {
            $this->sync($order);
            $order->refresh();
        }
        if ($order->status !== 'pending' || $order->mode !== 'paid') {
            return response()->json(['reload' => true]);
        }
        if ($order->expires_at && $order->expires_at->isPast()) {
            Ticketing::release($order, 'expired');
            return response()->json(['reload' => true]);
        }

        if ($order->snap_token && $order->pay_method === $method) {
            return response()->json(['token' => $order->snap_token]);
        }

        $used = max((int) $order->pay_attempt, $order->snap_token ? 1 : 0);
        if ($used > 0) {
            Midtrans::expire(Ticketing::gatewayRef($order));
        }
        $attempt = $used + 1;
        $ref = $attempt === 1 ? $order->code : $order->code . '-' . $attempt;

        try {
            $content = $order->concert->publishedContent();
            $token = Midtrans::createSnapToken($order, trim($content['meta']['title'] . ' ' . $content['meta']['titleAccent']), $ref, Ticketing::PAY_METHODS[$method]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => __('Pembayaran sedang bermasalah. Coba lagi beberapa saat lagi.')], 502);
        }

        $order->forceFill(['snap_token' => $token, 'pay_method' => $method, 'pay_attempt' => $attempt, 'gateway_ref' => $ref])->save();

        return response()->json(['token' => $token]);
    }

    public function cancel(Request $request, string $code)
    {
        $order = Order::query()->where('code', $code)->first();
        if (!$order || !hash_equals($order->access_token, (string) $request->input('t'))) {
            abort(404);
        }

        if ($order->status === 'pending') {
            $this->sync($order);
            $order->refresh();
        }

        if (!Ticketing::buyerCanCancel($order)) {
            return redirect($order->url())->withErrors(['order' => __('Pesanan ini sudah tidak bisa dibatalkan.')]);
        }

        if ($order->status === 'pending' && $order->mode === 'paid' && ($order->snap_token || $order->gateway_ref)) {
            Midtrans::expire(Ticketing::gatewayRef($order));
        }
        Ticketing::release($order, 'cancelled');

        $fest = $order->isFestival();
        return redirect()->route('tickets.show')
            ->withInput([
                'seats' => $fest ? [] : array_column($order->seats ?? [], 'seat'),
                'qty' => $fest ? array_count_values(array_column($order->seats, 'category')) : [],
                'name' => $order->name,
                'email' => $order->email,
                'phone' => $order->phone,
            ])
            ->with('status', $fest
                ? __('Pesanan :code dibatalkan dan tiketnya sudah dilepas.', ['code' => $order->code])
                : __('Pesanan :code dibatalkan dan kursinya sudah dilepas.', ['code' => $order->code]));
    }

    public function notify(Request $request)
    {
        $payload = $request->all();
        if (!Midtrans::validSignature($payload)) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $ref = (string) ($payload['order_id'] ?? '');
        $order = Order::query()->where('code', Ticketing::codeFromRef($ref))->first();
        if (!$order) {
            return response()->json(['message' => 'ok']);
        }

        $verified = null;
        try {
            $verified = Midtrans::status($ref);
        } catch (\Throwable $e) {
            report($e);
        }

        $data = $verified ?? $payload;
        $paid = in_array($data['transaction_status'] ?? '', ['settlement', 'capture'], true);
        if ($ref !== Ticketing::gatewayRef($order) && !$paid) {
            return response()->json(['message' => 'ok']);
        }

        Midtrans::apply($order, $data);

        return response()->json(['message' => 'ok']);
    }

    private function sync(Order $order): void
    {
        if ($order->mode !== 'paid' || !Ticketing::gatewayReady()) return;
        try {
            $data = Midtrans::status(Ticketing::gatewayRef($order));
            if ($data) Midtrans::apply($order, $data);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function storeFestival(Request $request, Concert $concert, array $config)
    {
        $keys = array_column($config['categories'], 'key');
        $qty = [];
        foreach ((array) $request->input('qty', []) as $k => $v) {
            if (in_array((string) $k, $keys, true)) $qty[(string) $k] = max(0, (int) $v);
        }

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => preg_replace('/[^\d+]/', '', (string) $request->input('phone')),
            'qty' => $qty,
            'count' => array_sum($qty),
        ]);

        $data = $request->validate([
            'count' => ['integer', 'min:1', 'max:' . $config['maxPerOrder']],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'regex:/^\+?\d{8,15}$/'],
        ], [
            'count.min' => __('Pilih jumlah tiket dulu.'),
            'count.max' => __('Maksimal :n tiket per pesanan.', ['n' => $config['maxPerOrder']]),
            'name.required' => __('Isi nama.'),
            'email.required' => __('Isi email.'),
            'email.email' => __('Format email tidak valid.'),
            'phone.required' => __('Isi nomor HP.'),
            'phone.regex' => __('Nomor HP tidak valid.'),
        ]);

        $order = Ticketing::createFestivalOrder($concert, $qty, $data);

        if ($order->status === 'confirmed') {
            Ticketing::sendTicket($order);
        }

        return redirect($order->url());
    }
}
