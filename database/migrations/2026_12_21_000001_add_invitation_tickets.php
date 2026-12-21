<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('invitations', 'slots')) {
            Schema::table('invitations', function (Blueprint $table) {
                $table->unsignedTinyInteger('slots')->default(2)->after('slug');
            });
        }

        if (!Schema::hasColumn('orders', 'invitation_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('invitation_id')->nullable()->after('concert_id');
                $table->index('invitation_id');
            });
        }

        foreach (DB::table('concerts')->select('id', 'invitation')->get() as $c) {
            $s = json_decode((string) $c->invitation, true);
            $max = max(1, min(10, (int) ($s['rsvpMax'] ?? 2)));
            DB::table('invitations')->where('concert_id', $c->id)->update(['slots' => $max]);
            DB::table('invitations')->where('concert_id', $c->id)->where('rsvp_count', '>', $max)->update(['slots' => DB::raw('rsvp_count')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'invitation_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['invitation_id']);
                $table->dropColumn('invitation_id');
            });
        }
        if (Schema::hasColumn('invitations', 'slots')) {
            Schema::table('invitations', function (Blueprint $table) {
                $table->dropColumn('slots');
            });
        }
    }
};
