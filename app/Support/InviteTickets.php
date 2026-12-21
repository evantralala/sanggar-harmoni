<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\OrderSeat;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InviteTickets
{
    public const CATEGORY = 'undangan';

    public static function sync(Invitation $guest): ?Order
    {
        $want = $guest->rsvp === 'yes' ? max(0, (int) $guest->rsvp_count) : 0;

        return DB::transaction(function () use ($guest, $want) {
            $order = Order::query()->where('invitation_id', $guest->id)->where('mode', 'invite')->lockForUpdate()->first();

            if ($want === 0) {
                if ($order) {
                    OrderSeat::query()->where('order_id', $order->id)->delete();
                    $order->delete();
                }
                return null;
            }

            if (!$order) {
                $order = Order::query()->create([
                    'concert_id' => $guest->concert_id,
                    'invitation_id' => $guest->id,
                    'code' => Ticketing::uniqueCode(),
                    'access_token' => Str::random(40),
                    'name' => mb_substr($guest->name, 0, 100),
                    'email' => '',
                    'phone' => '',
                    'mode' => 'invite',
                    'status' => 'confirmed',
                    'total' => 0,
                    'seats' => [],
                    'paid_at' => now(),
                ]);
            } elseif ($order->name !== mb_substr($guest->name, 0, 100)) {
                $order->forceFill(['name' => mb_substr($guest->name, 0, 100)])->save();
            }

            $rows = OrderSeat::query()->where('order_id', $order->id)->orderBy('id')->get();
            if ($rows->count() > $want) {
                OrderSeat::query()->whereIn('id', $rows->slice($want)->pluck('id'))->delete();
            }
            for ($i = $rows->count(); $i < $want; $i++) {
                $code = Ticketing::uniqueTicketCode();
                OrderSeat::query()->create([
                    'order_id' => $order->id,
                    'concert_id' => $guest->concert_id,
                    'seat' => $code,
                    'category' => self::CATEGORY,
                    'price' => 0,
                    'ticket_code' => $code,
                ]);
            }

            self::refresh($order);
            return $order;
        });
    }

    public static function release(Invitation $guest): void
    {
        $guest->rsvp = null;
        self::sync($guest);
    }

    public static function tickets(Invitation $guest)
    {
        $order = Order::query()->where('invitation_id', $guest->id)->where('mode', 'invite')->first();
        return $order ? OrderSeat::query()->where('order_id', $order->id)->orderBy('id')->get() : collect();
    }

    public static function isAssigned(OrderSeat $t): bool
    {
        return $t->seat !== $t->ticket_code;
    }

    public static function seatList($tickets): array
    {
        return $tickets->filter(fn ($t) => self::isAssigned($t))->pluck('seat')->values()->all();
    }

    public static function assign(Invitation $guest, array $seats): void
    {
        $concert = $guest->concert;
        $layout = $concert->ticketConfig()['layout'];
        $all = $layout ? Seating::seats($layout) : [];
        $seats = array_values(array_unique(array_map(fn ($s) => strtoupper(trim((string) $s)), $seats)));
        $tickets = self::tickets($guest);

        if (count($seats) > $tickets->count()) {
            throw ValidationException::withMessages(['seats' => __('Maksimal :n kursi untuk tamu ini.', ['n' => $tickets->count()])]);
        }
        foreach ($seats as $s) {
            if (!isset($all[$s])) throw ValidationException::withMessages(['seats' => __('Kursi :seat tidak ada di denah.', ['seat' => $s])]);
        }

        try {
            DB::transaction(function () use ($tickets, $seats, $all) {
                foreach ($tickets as $t) {
                    $t->forceFill(['seat' => $t->ticket_code, 'category' => self::CATEGORY])->save();
                }
                foreach ($tickets->values() as $i => $t) {
                    if (!isset($seats[$i])) break;
                    $t->forceFill(['seat' => $seats[$i], 'category' => $all[$seats[$i]]['category']])->save();
                }
                self::refresh($tickets->first()->order);
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['seats' => __('Sebagian kursi sudah terisi. Muat ulang halaman lalu pilih lagi.')]);
        }
    }

    private static function refresh(Order $order): void
    {
        $label = 'Tamu undangan';
        $items = OrderSeat::query()->where('order_id', $order->id)->orderBy('id')->get()->map(fn ($t) => [
            'seat' => $t->seat,
            'category' => $t->category,
            'label' => $label,
            'price' => 0,
            'invite' => true,
        ])->all();
        $order->forceFill(['seats' => $items])->save();
    }
}
