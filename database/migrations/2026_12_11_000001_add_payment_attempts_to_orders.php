<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pay_method', 20)->nullable()->after('payment_type');
            $table->unsignedSmallInteger('pay_attempt')->default(0)->after('pay_method');
            $table->string('gateway_ref', 40)->nullable()->after('pay_attempt');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['pay_method', 'pay_attempt', 'gateway_ref']);
        });
    }
};
