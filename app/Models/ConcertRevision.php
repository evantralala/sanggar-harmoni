<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConcertRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['concert_id', 'data', 'note', 'user_id'];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
