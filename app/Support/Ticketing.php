<?php

namespace App\Support;

use App\Mail\TicketMail;
use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class Ticketing
{
    public const HOLD_MINUTES = 15;

    public const MAX_PER_ORDER = 10;

    public const ACTIVE = ['pending', 'paid', 'confirmed'];

    public const PAY_METHODS = [
        'qris' => ['other_qris'],
        'va' => ['bca_va', 'bni_va', 'bri_va', 'permata_va', 'echannel', 'cimb_va', 'other_va'],
        'ewallet' => ['gopay', 'shopeepay'],
        'card' => ['credit_card'],
    ];

    public const PAY_LABELS = [
        'qris' => ['QRIS', 'QRIS', 'Scan dari aplikasi bank atau e-wallet apa saja'],
        'va' => ['Transfer bank', 'transfer bank', 'Virtual account, bayar lewat m-banking atau ATM'],
        'ewallet' => ['E-wallet', 'e-wallet', 'Langsung dibuka di aplikasi e-wallet di HP'],
        'card' => ['Kartu kredit atau debit', 'kartu', 'Visa, Mastercard, JCB'],
    ];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu bayar',
        'paid' => 'Lunas',
        'confirmed' => 'Terkonfirmasi',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        'refund' => 'Perlu refund',
    ];

    public static function config($tickets): array
    {
        $t = is_array($tickets) ? $tickets : [];
        $layout = isset($t['layout']) && is_array($t['layout']) ? Seating::normalize($t['layout']) : null;

        $prices = [];
        if ($layout) {
            foreach ($layout['categories'] as $cat) {
                $p = $t['prices'][$cat['key']] ?? 0;
                $prices[$cat['key']] = max(0, min(100000000, (int) preg_replace('/\D/', '', (string) $p)));
            }
        }

        $showMap = array_key_exists('showMap', $t) ? (bool) $t['showMap'] : true;

        return [
            'enabled' => (bool) ($t['enabled'] ?? false),
            'mode' => ($t['mode'] ?? 'free') === 'paid' ? 'paid' : 'free',
            'showMap' => $showMap,
            'open' => $showMap && (bool) ($t['open'] ?? false),
            'mapNote' => trim(mb_substr(strip_tags((string) ($t['mapNote'] ?? '')), 0, 500)),
            'venueId' => isset($t['venueId']) ? (int) $t['venueId'] : null,
            'venueName' => mb_substr((string) ($t['venueName'] ?? ''), 0, 120),
            'layout' => $layout,
            'prices' => $prices,
            'maxPerOrder' => max(1, min(self::MAX_PER_ORDER, (int) ($t['maxPerOrder'] ?? 5))),
            'buttonLabel' => trim(mb_substr(strip_tags((string) ($t['buttonLabel'] ?? '')), 0, 30)),
            'note' => trim(mb_substr(strip_tags((string) ($t['note'] ?? '')), 0, 2000)),
            'methods' => self::methods($t['methods'] ?? null),
        ];
    }

    public static function methods($value): array
    {
        $all = array_keys(self::PAY_METHODS);
        if (!is_array($value)) return $all;
        $picked = array_values(array_intersect($all, array_map('strval', $value)));
        return $picked ?: $all;
    }

    public static function gatewayRef(Order $order): string
    {
        return $order->gateway_ref ?: $order->code;
    }

    public static function codeFromRef(string $ref): string
    {
        return preg_replace('/-\d+$/', '', $ref);
    }

    public static function gatewayReady(): bool
    {
        return config('midtrans.server_key') !== '' && config('midtrans.client_key') !== '';
    }

    public static function isSelling(?Concert $concert): bool
    {
        if (!$concert || !$concert->is_live) return false;
        $c = $concert->ticketConfig();
        if (!$c['enabled'] || !$c['showMap'] || !$c['open'] || !$c['layout']) return false;
        if (!Seating::seats($c['layout'])) return false;
        return $c['mode'] === 'free' || self::gatewayReady();
    }

    public static function isViewing(?Concert $concert): bool
    {
        if (!$concert || !$concert->is_live) return false;
        $c = $concert->ticketConfig();
        if (!$c['enabled'] || !$c['showMap'] || $c['open'] || !$c['layout']) return false;
        return (bool) Seating::seats($c['layout']);
    }

    public static function button(?Concert $concert): ?array
    {
        if (!self::isSelling($concert) && !self::isViewing($concert)) return null;
        return ['label' => self::buttonLabel($concert->ticketConfig()), 'url' => route('tickets.show')];
    }

    public static function buttonLabel(array $config): string
    {
        if (!$config['open']) return __('Lihat denah');
        if ($config['buttonLabel'] !== '') return $config['buttonLabel'];
        return $config['mode'] === 'paid' ? __('Beli tiket') : __('Pesan tiket');
    }

    public static function rupiah(int $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    public static function releaseExpired(?int $concertId = null): void
    {
        $q = Order::query()->where('status', 'pending')->whereNotNull('expires_at')->where('expires_at', '<', now());
        if ($concertId) $q->where('concert_id', $concertId);

        foreach ($q->get() as $order) {
            DB::transaction(function () use ($order) {
                OrderSeat::query()->where('order_id', $order->id)->delete();
                $order->forceFill(['status' => 'expired'])->save();
            });
        }
    }

    public static function takenSeats(Concert $concert): array
    {
        self::releaseExpired($concert->id);
        return OrderSeat::query()->where('concert_id', $concert->id)->pluck('seat')->all();
    }

    public static function createOrder(Concert $concert, array $seatIds, array $buyer): Order
    {
        $config = $concert->ticketConfig();
        $layout = $config['layout'];
        $all = Seating::seats($layout);

        $items = [];
        $total = 0;
        foreach ($seatIds as $id) {
            $seat = $all[$id];
            $cat = Seating::category($layout, $seat['category']);
            $price = $config['mode'] === 'paid' ? ($config['prices'][$seat['category']] ?? 0) : 0;
            $items[] = ['seat' => $id, 'category' => $seat['category'], 'label' => $cat['label'] ?? $seat['category'], 'price' => $price];
            $total += $price;
        }

        $free = $config['mode'] === 'free' || $total === 0;

        self::releaseExpired($concert->id);

        return DB::transaction(function () use ($concert, $items, $total, $free, $buyer) {
            $order = Order::query()->create([
                'concert_id' => $concert->id,
                'code' => self::uniqueCode(),
                'access_token' => Str::random(40),
                'name' => $buyer['name'],
                'email' => $buyer['email'],
                'phone' => $buyer['phone'],
                'mode' => $free ? 'free' : 'paid',
                'status' => $free ? 'confirmed' : 'pending',
                'total' => $total,
                'seats' => $items,
                'expires_at' => $free ? null : now()->addMinutes(self::HOLD_MINUTES),
                'paid_at' => $free ? now() : null,
            ]);

            foreach ($items as $item) {
                OrderSeat::query()->create([
                    'order_id' => $order->id,
                    'concert_id' => $concert->id,
                    'seat' => $item['seat'],
                    'category' => $item['category'],
                    'price' => $item['price'],
                    'ticket_code' => self::uniqueTicketCode(),
                ]);
            }

            return $order;
        });
    }

    public static function markPaid(Order $order, ?string $paymentType = null, ?string $gatewayStatus = null): Order
    {
        if (in_array($order->status, ['paid', 'confirmed'], true)) {
            return $order;
        }

        if (in_array($order->status, ['cancelled', 'refund'], true)) {
            $order->forceFill(['status' => 'refund', 'payment_type' => $paymentType, 'gateway_status' => $gatewayStatus, 'paid_at' => now()])->save();
            return $order;
        }

        if ($order->status === 'expired') {
            try {
                DB::transaction(function () use ($order) {
                    foreach ($order->seats as $item) {
                        OrderSeat::query()->create([
                            'order_id' => $order->id,
                            'concert_id' => $order->concert_id,
                            'seat' => $item['seat'],
                            'category' => $item['category'],
                            'price' => $item['price'],
                            'ticket_code' => self::uniqueTicketCode(),
                        ]);
                    }
                });
            } catch (QueryException $e) {
                $order->forceFill(['status' => 'refund', 'payment_type' => $paymentType, 'gateway_status' => $gatewayStatus, 'paid_at' => now()])->save();
                return $order;
            }
        }

        $order->forceFill([
            'status' => 'paid',
            'paid_at' => now(),
            'expires_at' => null,
            'payment_type' => $paymentType,
            'gateway_status' => $gatewayStatus,
        ])->save();

        self::sendTicket($order);

        return $order;
    }

    public static function buyerCanCancel(Order $order): bool
    {
        if ($order->status === 'pending') return true;
        if ($order->status !== 'confirmed') return false;

        return !$order->tickets()->whereNotNull('checked_in_at')->exists();
    }

    public static function release(Order $order, string $status): void
    {
        DB::transaction(function () use ($order, $status) {
            OrderSeat::query()->where('order_id', $order->id)->delete();
            $order->forceFill(['status' => $status])->save();
        });
    }

    public static function sendTicket(Order $order): bool
    {
        if (!in_array($order->status, ['paid', 'confirmed'], true)) return false;
        try {
            Mail::to($order->email)->send(new TicketMail($order));
            return true;
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }

    public static function summary(Concert $concert): array
    {
        $config = $concert->ticketConfig();
        $layout = $config['layout'];
        $rows = [];
        if ($layout) {
            $capacity = Seating::countByCategory($layout);
            $sold = OrderSeat::query()
                ->where('order_seats.concert_id', $concert->id)
                ->join('orders', 'orders.id', '=', 'order_seats.order_id')
                ->whereIn('orders.status', ['paid', 'confirmed'])
                ->selectRaw('order_seats.category, count(*) as n, sum(order_seats.price) as amount, sum(case when order_seats.checked_in_at is null then 0 else 1 end) as inside')
                ->groupBy('order_seats.category')
                ->get()
                ->keyBy('category');
            foreach ($layout['categories'] as $cat) {
                $s = $sold[$cat['key']] ?? null;
                $rows[] = [
                    'label' => $cat['label'],
                    'color' => $cat['color'],
                    'capacity' => $capacity[$cat['key']] ?? 0,
                    'sold' => (int) ($s->n ?? 0),
                    'amount' => (int) ($s->amount ?? 0),
                    'inside' => (int) ($s->inside ?? 0),
                ];
            }
        }
        $pending = OrderSeat::query()
            ->where('order_seats.concert_id', $concert->id)
            ->join('orders', 'orders.id', '=', 'order_seats.order_id')
            ->where('orders.status', 'pending')
            ->count();

        return ['rows' => $rows, 'pending' => $pending];
    }

    private static function uniqueCode(): string
    {
        do {
            $code = 'TKT-' . self::randomCode(8);
        } while (Order::query()->where('code', $code)->exists());
        return $code;
    }

    private static function uniqueTicketCode(): string
    {
        do {
            $code = self::randomCode(10);
        } while (OrderSeat::query()->where('ticket_code', $code)->exists());
        return $code;
    }

    private static function randomCode(int $length): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $out;
    }
}
