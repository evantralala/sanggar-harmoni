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

        if (!Ticketing::isSelling($concert)) {
            return response()->view('tickets.closed', [
                'theme' => $content['theme'] ?? \App\Support\ConcertDefaults::blank()['theme'],
                'meta' => $content['meta'] ?? null,
            ], 200)->header('Cache-Control', 'no-store');
        }

        $config = $concert->ticketConfig();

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
            return redirect($order->url());
        }

        try {
            $content = $concert->publishedContent();
            $token = Midtrans::createSnapToken($order, trim($content['meta']['title'] . ' ' . $content['meta']['titleAccent']));
            $order->forceFill(['snap_token' => $token])->save();
        } catch (\Throwable $e) {
            report($e);
            Ticketing::release($order, 'cancelled');
            throw ValidationException::withMessages(['seats' => __('Pembayaran sedang bermasalah. Coba lagi beberapa saat lagi.')]);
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
        ])->header('Cache-Control', 'no-store');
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

        if ($order->status === 'pending' && $order->mode === 'paid') {
            Midtrans::expire($order->code);
        }
        Ticketing::release($order, 'cancelled');

        return redirect()->route('tickets.show')
            ->withInput([
                'seats' => array_column($order->seats ?? [], 'seat'),
                'name' => $order->name,
                'email' => $order->email,
                'phone' => $order->phone,
            ])
            ->with('status', __('Pesanan :code dibatalkan dan kursinya sudah dilepas.', ['code' => $order->code]));
    }

    public function notify(Request $request)
    {
        $payload = $request->all();
        if (!Midtrans::validSignature($payload)) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        $order = Order::query()->where('code', (string) ($payload['order_id'] ?? ''))->first();
        if (!$order) {
            return response()->json(['message' => 'ok']);
        }

        $verified = null;
        try {
            $verified = Midtrans::status($order->code);
        } catch (\Throwable $e) {
            report($e);
        }

        Midtrans::apply($order, $verified ?? $payload);

        return response()->json(['message' => 'ok']);
    }

    private function sync(Order $order): void
    {
        if ($order->mode !== 'paid' || !Ticketing::gatewayReady()) return;
        try {
            $data = Midtrans::status($order->code);
            if ($data) Midtrans::apply($order, $data);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
