<?php

namespace App\Models;

use App\Support\Ticketing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'concert_id', 'invitation_id', 'code', 'access_token', 'name', 'email', 'phone', 'mode', 'status', 'total',
        'seats', 'expires_at', 'paid_at', 'payment_type', 'pay_method', 'pay_attempt', 'gateway_ref', 'snap_token', 'gateway_status',
    ];

    protected $hidden = ['access_token', 'snap_token'];

    protected $casts = [
        'seats' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'total' => 'integer',
        'pay_attempt' => 'integer',
    ];

    public function concert(): BelongsTo
    {
        return $this->belongsTo(Concert::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(OrderSeat::class)->orderBy('id');
    }

    public function isValid(): bool
    {
        return in_array($this->status, ['paid', 'confirmed'], true);
    }

    public function statusLabel(): string
    {
        return __(Ticketing::STATUS_LABELS[$this->status] ?? $this->status);
    }

    public function isInvite(): bool
    {
        return $this->mode === 'invite';
    }

    public function isDeletable(): bool
    {
        return in_array($this->status, ['cancelled', 'expired'], true);
    }

    public function isFestival(): bool
    {
        return (bool) (($this->seats ?? [])[0]['ga'] ?? false);
    }

    public function seatList(): string
    {
        if ($this->isFestival()) {
            $counts = [];
            foreach ($this->seats as $s) $counts[$s['label']] = ($counts[$s['label']] ?? 0) + 1;
            return implode(', ', array_map(fn ($label, $n) => $label . ' x' . $n, array_keys($counts), $counts));
        }
        return implode(', ', array_column($this->seats ?? [], 'seat'));
    }

    public function url(): string
    {
        return route('tickets.order', ['code' => $this->code, 't' => $this->access_token]);
    }
}
