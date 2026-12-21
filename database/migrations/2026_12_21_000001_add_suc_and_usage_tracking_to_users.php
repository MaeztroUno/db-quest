<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('suc_name')->nullable()->after('role');
            $table->unsignedInteger('login_count')->default(0)->after('streak_days');
            $table->timestamp('last_active_at')->nullable()->after('last_played_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suc_name', 'login_count', 'last_active_at']);
        });
    }
};
