<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvitationTemplate extends Model
{
    protected $fillable = ['key', 'occasion', 'name', 'greeting', 'title', 'body', 'closing', 'button'];

    public function isDefault(): bool
    {
        return $this->key !== null;
    }
}
