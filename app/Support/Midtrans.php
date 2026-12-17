<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Midtrans
{
    public static function snapUrl(): string
    {
        return config('midtrans.production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private static function appBase(): string
    {
        return config('midtrans.production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private static function apiBase(): string
    {
        return config('midtrans.production') ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }

    private static function client()
    {
        return Http::withBasicAuth((string) config('midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15);
    }

    public static function createSnapToken(Order $order, string $eventName, ?string $ref = null, array $enabled = []): string
    {
        $minutes = max(1, (int) ceil(now()->diffInSeconds($order->expires_at, false) / 60));

        $items = [];
        foreach ($order->seats as $item) {
            $items[] = [
                'id' => $item['seat'],
                'price' => (int) $item['price'],
                'quantity' => 1,
                'name' => mb_substr(empty($item['ga']) ? 'Kursi ' . $item['seat'] . ' ' . $item['label'] : 'Tiket ' . $item['label'], 0, 50),
            ];
        }

        $body = [
            'transaction_details' => ['order_id' => $ref ?? $order->code, 'gross_amount' => (int) $order->total],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => mb_substr($order->name, 0, 50),
                'email' => $order->email,
                'phone' => $order->phone,
            ],
            'expiry' => ['unit' => 'minute', 'duration' => $minutes],
            'callbacks' => ['finish' => $order->url()],
            'custom_field1' => mb_substr($eventName, 0, 250),
        ];
        if ($enabled) $body['enabled_payments'] = array_values($enabled);

        $response = self::client()->post(self::appBase() . '/snap/v1/transactions', $body);

        if (!$response->successful() || !$response->json('token')) {
            throw new \RuntimeException('Midtrans menolak transaksi: ' . $response->status() . ' ' . mb_substr($response->body(), 0, 300));
        }

        return (string) $response->json('token');
    }

    public static function status(string $code): ?array
    {
        $response = self::client()->get(self::apiBase() . '/v2/' . rawurlencode($code) . '/status');
        if (!$response->successful()) {
            if ($response->status() !== 404) {
                Log::warning('Midtrans status ' . $code . ': ' . $response->status() . ' ' . mb_substr($response->body(), 0, 300));
            }
            return null;
        }
        $data = $response->json();
        return is_array($data) && isset($data['transaction_status']) ? $data : null;
    }

    public static function expire(string $code): void
    {
        if (!Ticketing::gatewayReady()) return;
        try {
            $response = self::client()->post(self::apiBase() . '/v2/' . rawurlencode($code) . '/expire');
            if (!$response->successful() && $response->status() !== 404) {
                Log::warning('Midtrans expire ' . $code . ': ' . $response->status() . ' ' . mb_substr($response->body(), 0, 300));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function signatureKey(): string
    {
        $key = (string) config('midtrans.signature_key');
        return $key !== '' ? $key : (string) config('midtrans.server_key');
    }

    public static function validSignature(array $payload): bool
    {
        $secret = self::signatureKey();
        if ($secret === '' || !isset($payload['signature_key'])) return false;

        $expected = hash('sha512',
            ($payload['order_id'] ?? '') . ($payload['status_code'] ?? '') . ($payload['gross_amount'] ?? '') . $secret);

        return hash_equals($expected, (string) $payload['signature_key']);
    }

    public static function apply(Order $order, array $data): Order
    {
        if ((int) round((float) ($data['gross_amount'] ?? 0)) !== (int) $order->total) {
            return $order;
        }

        $status = (string) ($data['transaction_status'] ?? '');
        $fraud = (string) ($data['fraud_status'] ?? 'accept');
        $type = isset($data['payment_type']) ? (string) $data['payment_type'] : null;

        if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
            return Ticketing::markPaid($order, $type, $status);
        }

        if (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true) && $order->status === 'pending') {
            Ticketing::release($order, 'expired');
            $order->forceFill(['gateway_status' => $status])->save();
            return $order;
        }

        if (in_array($status, ['refund', 'partial_refund', 'chargeback'], true) && $order->isValid()) {
            Ticketing::release($order, 'cancelled');
            $order->forceFill(['gateway_status' => $status])->save();
            return $order;
        }

        if ($order->status === 'pending' && $status !== '') {
            $order->forceFill(['gateway_status' => $status, 'payment_type' => $type ?? $order->payment_type])->save();
        }

        return $order;
    }
}
