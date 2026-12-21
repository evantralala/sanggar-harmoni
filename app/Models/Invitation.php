<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invitation extends Model
{
    protected $fillable = ['concert_id', 'name', 'slug', 'slots', 'opens', 'opened_at', 'rsvp', 'rsvp_count', 'rsvp_at'];

    protected $casts = ['opened_at' => 'datetime', 'opens' => 'integer', 'rsvp_count' => 'integer', 'slots' => 'integer', 'rsvp_at' => 'datetime'];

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

    public function order(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Order::class)->where('mode', 'invite');
    }

    public function statusLabel(): string
    {
        return match ($this->rsvp) {
            'yes' => __('Hadir :n dari :m orang', ['n' => $this->rsvp_count, 'm' => $this->slots]),
            'no' => __('Tidak hadir'),
            default => $this->slots === 1 ? __('Belum jawab, slot 1 orang') : __('Belum jawab, slot :n orang', ['n' => $this->slots]),
        };
    }

    public function url(): string
    {
        return route('invitations.show', $this->slug);
    }
}
