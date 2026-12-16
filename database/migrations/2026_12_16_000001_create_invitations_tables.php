<?php

use App\Support\Invitations;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->nullable()->unique();
            $table->string('occasion', 20);
            $table->string('name', 80);
            $table->string('greeting', 120)->default('');
            $table->string('title', 120)->default('');
            $table->text('body');
            $table->string('closing', 300)->default('');
            $table->string('button', 40)->default('');
            $table->timestamps();
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('concert_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 80)->unique();
            $table->unsignedInteger('opens')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();
        });

        Schema::table('concerts', function (Blueprint $table) {
            $table->unsignedBigInteger('invitation_template_id')->nullable();
        });

        Invitations::syncDefaults();
    }

    public function down(): void
    {
        Schema::table('concerts', function (Blueprint $table) {
            $table->dropColumn('invitation_template_id');
        });
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('invitation_templates');
    }
};
