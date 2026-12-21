<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('showdown_room_missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showdown_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->unsignedInteger('time_limit_seconds')->default(60);
            $table->string('status')->default('pending'); // pending, active, scored
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('scored_at')->nullable();
            $table->timestamps();
        });

        Schema::table('showdown_rooms', function (Blueprint $table) {
            $table->foreignId('current_round_id')->nullable()->after('mission_id')->constrained('showdown_room_missions')->nullOnDelete();
            $table->unsignedInteger('default_time_limit')->default(60)->after('status');
        });

        Schema::table('showdown_submissions', function (Blueprint $table) {
            $table->foreignId('showdown_room_mission_id')->nullable()->after('showdown_room_id')->constrained('showdown_room_missions')->cascadeOnDelete();
            $table->boolean('points_awarded')->default(false)->after('score');
        });
    }

    public function down(): void
    {
        Schema::table('showdown_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('showdown_room_mission_id');
            $table->dropColumn('points_awarded');
        });

        Schema::table('showdown_rooms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_round_id');
            $table->dropColumn('default_time_limit');
        });

        Schema::dropIfExists('showdown_room_missions');
    }
};
