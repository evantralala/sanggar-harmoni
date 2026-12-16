<?php

use App\Support\Invitations;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Invitations::syncDefaults();
    }

    public function down(): void
    {
    }
};
