<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->string('rsvp', 10)->nullable();
            $table->unsignedTinyInteger('rsvp_count')->default(0);
            $table->timestamp('rsvp_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropColumn(['rsvp', 'rsvp_count', 'rsvp_at']);
        });
    }
};
