<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitation extends Model
{
    protected $fillable = ['concert_id', 'name', 'slug', 'opens', 'opened_at', 'rsvp', 'rsvp_count', 'rsvp_at'];

    protected $casts = ['opened_at' => 'datetime', 'opens' => 'integer', 'rsvp_count' => 'integer', 'rsvp_at' => 'datetime'];

    public function concert(): BelongsTo
    {
        return $this->belongsTo(Concert::class);
    }

    public function rsvpLabel(): string
    {
        return match ($this->rsvp) {
            'yes' => $this->rsvp_count === 1 ? __('Hadir 1 orang') : __('Hadir :n orang', ['n' => $this->rsvp_count]),
            'no' => __('Tidak hadir'),
            default => __('Belum jawab'),
        };
    }

    public function url(): string
    {
        return route('invitations.show', $this->slug);
    }
}
