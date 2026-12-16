<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitation extends Model
{
    protected $fillable = ['concert_id', 'name', 'slug', 'opens', 'opened_at'];

    protected $casts = ['opened_at' => 'datetime', 'opens' => 'integer'];

    public function concert(): BelongsTo
    {
        return $this->belongsTo(Concert::class);
    }

    public function url(): string
    {
        return route('invitations.show', $this->slug);
    }
}
