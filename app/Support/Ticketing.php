<?php

namespace App\Support;

use App\Mail\TicketMail;
use App\Models\Concert;
use App\Models\Order;
use App\Models\OrderSeat;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        $festival = ($t['type'] ?? 'seated') === 'festival';
        $showMap = !$festival && (array_key_exists('showMap', $t) ? (bool) $t['showMap'] : true);

        return [
            'type' => $festival ? 'festival' : 'seated',
            'enabled' => (bool) ($t['enabled'] ?? false),
            'mode' => ($t['mode'] ?? 'free') === 'paid' ? 'paid' : 'free',
            'showMap' => $showMap,
            'open' => ($festival || $showMap) && (bool) ($t['open'] ?? false),
            'categories' => self::festivalCategories($t['categories'] ?? []),
            'mapNote' => trim(mb_substr(strip_tags((string) ($t['mapNote'] ?? '')), 0, 500)),
            'mapInfo' => trim(mb_substr(strip_tags((string) ($t['mapInfo'] ?? '')), 0, 500)),
            'mapInfoPos' => ($t['mapInfoPos'] ?? 'bottom') === 'top' ? 'top' : 'bottom',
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

    public static function festivalCategories($rows): array
    {
        $out = [];
        $keys = [];
        $rows = array_values(array_filter(is_array($rows) ? $rows : [], 'is_array'));
        foreach ($rows as $r) {
            $k = substr(preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($r['key'] ?? ''))), 0, 30);
            if ($k !== '') $reserved[$k] = ($reserved[$k] ?? 0) + 1;
        }
        $reserved = $reserved ?? [];
        foreach ($rows as $r) {
            $label = trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) ($r['label'] ?? ''))), 0, 60));
            if ($label === '') continue;
            $key = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($r['key'] ?? '')));
            $own = $key !== '';
            if (!$own) $key = Str::slug($label) ?: 'tiket';
            $key = substr($key, 0, 30);
            $base = $key;
            $i = 2;
            while (isset($keys[$key]) || (!$own && isset($reserved[$key]))) $key = substr($base, 0, 26) . '-' . $i++;
            $keys[$key] = true;
            $closes = (string) ($r['closesAt'] ?? '');
            $out[] = [
                'key' => $key,
                'label' => $label,
                'price' => max(0, min(100000000, (int) preg_replace('/\D/', '', (string) ($r['price'] ?? 0)))),
                'quota' => max(0, min(1000000, (int) preg_replace('/\D/', '', (string) ($r['quota'] ?? 0)))),
                'closesAt' => preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $closes) ? $closes : '',
                'active' => (bool) ($r['active'] ?? true),
            ];
            if (count($out) >= 12) break;
        }
        return $out;
    }

    public static function festivalDefault(): array
    {
        return self::config([
            'type' => 'festival', 'mode' => 'paid', 'showMap' => false, 'open' => false, 'maxPerOrder' => 5,
            'categories' => [
                ['key' => 'presale', 'label' => 'Presale', 'price' => 75000, 'quota' => 300, 'active' => true],
                ['key' => 'reguler', 'label' => 'Reguler', 'price' => 100000, 'quota' => 700, 'active' => true],
            ],
        ]);
    }

    public static function isFestival(?Concert $concert): bool
    {
        return $concert !== null && $concert->ticketConfig()['type'] === 'festival';
    }

    public static function closesAt(array $cat): ?Carbon
    {
        return $cat['closesAt'] !== '' ? Carbon::createFromFormat('Y-m-d\TH:i', $cat['closesAt'], config('app.timezone')) : null;
    }

    public static function festivalUsed(Concert $concert): array
    {
        return OrderSeat::query()->where('concert_id', $concert->id)
            ->selectRaw('category, count(*) as n')->groupBy('category')->pluck('n', 'category')
            ->map(fn ($n) => (int) $n)->all();
    }

    public static function festivalState(Concert $concert): array
    {
        self::releaseExpired($concert->id);
        $config = $concert->ticketConfig();
        $used = self::festivalUsed($concert);
        $rows = [];
        foreach ($config['categories'] as $c) {
            $taken = $used[$c['key']] ?? 0;
            $left = max(0, $c['quota'] - $taken);
            $closes = self::closesAt($c);
            $status = 'open';
            if (!$c['active'] || ($closes && now()->gt($closes))) $status = 'closed';
            elseif ($left === 0) $status = 'soldout';
            $rows[] = $c + [
                'left' => $left,
                'status' => $status,
                'low' => $status === 'open' && $c['quota'] > 0 && $left < $c['quota'] * 0.1,
                'price' => $config['mode'] === 'paid' ? $c['price'] : 0,
                'closesLabel' => $closes ? $closes->locale(app()->getLocale())->translatedFormat('j M Y, H.i') : '',
            ];
        }
        return $rows;
    }

    public static function categoryLabel(Concert $concert, string $key): string
    {
        $config = $concert->ticketConfig();
        foreach ($config['categories'] as $c) if ($c['key'] === $key) return $c['label'];
        if ($config['layout']) {
            $cat = Seating::category($config['layout'], $key);
            if ($cat) return $cat['label'];
        }
        return $key;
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
        if ($c['type'] === 'festival') {
            if (!$c['enabled'] || !$c['open'] || !$c['categories']) return false;
            return $c['mode'] === 'free' || self::gatewayReady();
        }
        if (!$c['enabled'] || !$c['showMap'] || !$c['open'] || !$c['layout']) return false;
        if (!Seating::seats($c['layout'])) return false;
        return $c['mode'] === 'free' || self::gatewayReady();
    }

    public static function isViewing(?Concert $concert): bool
    {
        if (!$concert || !$concert->is_live) return false;
        $c = $concert->ticketConfig();
        if ($c['type'] === 'festival') return false;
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
        if (($config['type'] ?? 'seated') === 'festival') return $config['mode'] === 'paid' ? __('Beli tiket') : __('Daftar');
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

    public static function createFestivalOrder(Concert $concert, array $qty, array $buyer): Order
    {
        self::releaseExpired($concert->id);

        return DB::transaction(function () use ($concert, $qty, $buyer) {
            $locked = Concert::query()->whereKey($concert->id)->lockForUpdate()->first();
            $config = $locked->ticketConfig();
            $mode = $config['mode'];
            $cats = collect($config['categories'])->keyBy('key');
            $used = self::festivalUsed($locked);

            $items = [];
            $total = 0;
            foreach ($qty as $key => $n) {
                $n = (int) $n;
                if ($n <= 0) continue;
                $c = $cats[$key] ?? null;
                $closes = $c ? self::closesAt($c) : null;
                if (!$c || !$c['active'] || ($closes && now()->gt($closes))) {
                    throw ValidationException::withMessages(['qty' => __('Tiket :name sudah ditutup.', ['name' => $c['label'] ?? $key])]);
                }
                $left = max(0, $c['quota'] - ($used[$key] ?? 0));
                if ($n > $left) {
                    throw ValidationException::withMessages(['qty' => $left > 0
                        ? __('Kuota :name tinggal :n tiket.', ['name' => $c['label'], 'n' => $left])
                        : __('Tiket :name sudah habis.', ['name' => $c['label']])]);
                }
                $price = $mode === 'paid' ? $c['price'] : 0;
                for ($i = 0; $i < $n; $i++) {
                    $code = self::uniqueTicketCode();
                    $items[] = ['seat' => $code, 'category' => $key, 'label' => $c['label'], 'price' => $price, 'ga' => true];
                    $total += $price;
                }
            }

            if (!$items) {
                throw ValidationException::withMessages(['qty' => __('Pilih jumlah tiket dulu.')]);
            }

            $free = $mode === 'free' || $total === 0;
            $order = Order::query()->create([
                'concert_id' => $locked->id,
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
                    'concert_id' => $locked->id,
                    'seat' => $item['seat'],
                    'category' => $item['category'],
                    'price' => $item['price'],
                    'ticket_code' => $item['seat'],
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

        if ($order->status === 'expired' && $order->isFestival()) {
            $restored = DB::transaction(function () use ($order) {
                $concert = Concert::query()->whereKey($order->concert_id)->lockForUpdate()->first();
                $quota = collect($concert ? $concert->ticketConfig()['categories'] : [])->pluck('quota', 'key');
                $used = $concert ? self::festivalUsed($concert) : [];
                $need = array_count_values(array_column($order->seats, 'category'));
                foreach ($need as $key => $n) {
                    if (($used[$key] ?? 0) + $n > (int) ($quota[$key] ?? 0)) return false;
                }
                foreach ($order->seats as $item) {
                    OrderSeat::query()->create([
                        'order_id' => $order->id,
                        'concert_id' => $order->concert_id,
                        'seat' => $item['seat'],
                        'category' => $item['category'],
                        'price' => $item['price'],
                        'ticket_code' => $item['seat'],
                    ]);
                }
                return true;
            });
            if (!$restored) {
                $order->forceFill(['status' => 'refund', 'payment_type' => $paymentType, 'gateway_status' => $gatewayStatus, 'paid_at' => now()])->save();
                return $order;
            }
        } elseif ($order->status === 'expired') {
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
        if ($config['type'] === 'festival') {
            $sold = OrderSeat::query()
                ->where('order_seats.concert_id', $concert->id)
                ->join('orders', 'orders.id', '=', 'order_seats.order_id')
                ->whereIn('orders.status', ['paid', 'confirmed'])
                ->selectRaw('order_seats.category, count(*) as n, sum(order_seats.price) as amount, sum(case when order_seats.checked_in_at is null then 0 else 1 end) as inside')
                ->groupBy('order_seats.category')
                ->get()
                ->keyBy('category');
            $used = self::festivalUsed($concert);
            foreach ($config['categories'] as $cat) {
                $s = $sold[$cat['key']] ?? null;
                $rows[] = [
                    'label' => $cat['label'],
                    'color' => 'var(--accent)',
                    'capacity' => $cat['quota'],
                    'sold' => (int) ($s->n ?? 0),
                    'left' => max(0, $cat['quota'] - ($used[$cat['key']] ?? 0)),
                    'amount' => (int) ($s->amount ?? 0),
                    'inside' => (int) ($s->inside ?? 0),
                ];
            }
        } elseif ($layout) {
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
