<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('venues', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->json('layout');
            $table->timestamps();
        });

        Schema::table('concerts', function (Blueprint $table) {
            $table->json('tickets')->nullable()->after('published_data');
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('concert_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->unique();
            $table->string('access_token', 64);
            $table->string('name', 100);
            $table->string('email', 190);
            $table->string('phone', 25);
            $table->string('mode', 10);
            $table->string('status', 20)->index();
            $table->unsignedInteger('total')->default(0);
            $table->json('seats');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->string('snap_token', 100)->nullable();
            $table->string('gateway_status', 30)->nullable();
            $table->timestamps();
            $table->index(['concert_id', 'status']);
        });

        Schema::create('order_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('concert_id')->constrained()->cascadeOnDelete();
            $table->string('seat', 12);
            $table->string('category', 40);
            $table->unsignedInteger('price')->default(0);
            $table->string('ticket_code', 20)->unique();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
            $table->unique(['concert_id', 'seat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_seats');
        Schema::dropIfExists('orders');
        Schema::table('concerts', function (Blueprint $table) {
            $table->dropColumn('tickets');
        });
        Schema::dropIfExists('venues');
    }
};
