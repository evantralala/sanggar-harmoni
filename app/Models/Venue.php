<?php

namespace App\Models;

use App\Support\Seating;
use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    protected $fillable = ['name', 'layout'];

    protected $casts = ['layout' => 'array'];

    public function grid(): array
    {
        return Seating::normalize($this->layout ?? []);
    }
}
