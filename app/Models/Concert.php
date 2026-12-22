<?php

namespace App\Models;

use App\Support\ConcertDefaults;
use App\Support\Ticketing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Concert extends Model
{
    protected $fillable = ['name', 'data', 'published_data', 'tickets', 'is_live', 'published_at', 'invitation_template_id', 'invitation', 'booklet'];

    protected $casts = [
        'data' => 'array',
        'published_data' => 'array',
        'tickets' => 'array',
        'invitation' => 'array',
        'booklet' => 'array',
        'is_live' => 'boolean',
        'published_at' => 'datetime',
    ];

    public static function live(): ?self
    {
        return static::query()->where('is_live', true)->orderBy('id')->first();
    }

    public static function adminTheme(): array
    {
        try {
            $live = static::live();
        } catch (\Throwable $e) {
            $live = null;
        }
        return $live ? $live->publishedContent()['theme'] : ConcertDefaults::blank()['theme'];
    }

    public static function withIdentity(array $data): array
    {
        $live = static::live() ?? static::query()->latest('updated_at')->first();
        if (!$live) return $data;

        $src = $live->content();
        foreach (['brandName', 'logo', 'favicon'] as $k) {
            if ($src['meta'][$k] !== '') $data['meta'][$k] = $src['meta'][$k];
        }
        foreach (['socials', 'contacts'] as $k) {
            if ($src['footer'][$k]) $data['footer'][$k] = $src['footer'][$k];
        }
        if ($src['footer']['copyright'] !== '') $data['footer']['copyright'] = $src['footer']['copyright'];
        return $data;
    }

    public function content(): array
    {
        return ConcertDefaults::normalize($this->data ?? []);
    }

    public function publishedContent(): array
    {
        return ConcertDefaults::display(ConcertDefaults::normalize($this->published_data ?? $this->data ?? []));
    }

    public function hasUnpublished(): bool
    {
        if ($this->published_data === null) return true;
        return json_encode($this->content()) !== json_encode(ConcertDefaults::normalize($this->published_data));
    }

    public function label(): string
    {
        return $this->name ?: 'Event ' . $this->id;
    }

    public function ticketConfig(): array
    {
        return Ticketing::config($this->tickets);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ConcertRevision::class)->latest('id');
    }
}
