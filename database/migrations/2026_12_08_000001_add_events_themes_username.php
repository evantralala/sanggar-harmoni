<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('concerts', function (Blueprint $table) {
            $table->string('name', 120)->nullable()->after('id');
            $table->json('published_data')->nullable()->after('data');
            $table->boolean('is_live')->default(false)->after('published_data');
            $table->timestamp('published_at')->nullable()->after('is_live');
        });

        $first = true;
        foreach (DB::table('concerts')->orderBy('id')->get() as $row) {
            $data = json_decode($row->data, true) ?: [];
            $title = trim(($data['meta']['title'] ?? '') . ' ' . ($data['meta']['titleAccent'] ?? ''));
            DB::table('concerts')->where('id', $row->id)->update([
                'name' => mb_substr($title !== '' ? $title : 'Event ' . $row->id, 0, 120),
                'published_data' => $row->data,
                'is_live' => $first,
                'published_at' => now(),
            ]);
            $first = false;
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique()->after('id');
            $table->string('recovery_code')->nullable()->after('password');
        });

        $used = [];
        foreach (DB::table('users')->orderBy('id')->get() as $u) {
            $base = strtolower(preg_replace('/[^a-zA-Z0-9_.]/', '', strstr($u->email, '@', true) ?: $u->email)) ?: 'admin';
            $name = $base;
            for ($i = 2; in_array($name, $used, true); $i++) $name = $base . $i;
            $used[] = $name;
            DB::table('users')->where('id', $u->id)->update(['username' => $name]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'recovery_code']);
        });
        Schema::dropIfExists('settings');
        Schema::table('concerts', function (Blueprint $table) {
            $table->dropColumn(['name', 'published_data', 'is_live', 'published_at']);
        });
    }
};
