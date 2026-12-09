<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'recovery_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('recovery_code');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'recovery_code')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('recovery_code')->nullable()->after('password');
            });
        }
    }
};
