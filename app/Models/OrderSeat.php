<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderSeat extends Model
{
    protected $fillable = ['order_id', 'concert_id', 'seat', 'category', 'price', 'ticket_code', 'checked_in_at'];

    protected $casts = ['checked_in_at' => 'datetime', 'price' => 'integer'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
