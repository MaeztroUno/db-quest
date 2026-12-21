<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('student')->after('email');
            $table->unsignedInteger('xp')->default(0)->after('role');
            $table->unsignedInteger('level')->default(1)->after('xp');
            $table->unsignedInteger('streak_days')->default(0)->after('level');
            $table->timestamp('last_played_at')->nullable()->after('streak_days');
            $table->string('avatar_badge')->default('engineer-01')->after('last_played_at');
            $table->string('title')->default('Apprentice Querier')->after('avatar_badge');
        });

        Schema::create('worlds', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->unsignedInteger('number')->unique();
            $table->string('title');
            $table->string('subtitle');
            $table->text('description');
            $table->string('theme_color')->default('cyan');
            $table->string('icon')->default('database');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('world_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('code');
            $table->string('title');
            $table->string('difficulty')->default('beginner'); // beginner, intermediate, advanced, boss
            $table->string('mode')->default('adventure'); // adventure, arena, dba
            $table->text('scenario');
            $table->text('objective');
            $table->text('hint')->nullable();
            $table->text('starter_sql')->nullable();
            $table->longText('seed_sql');
            $table->string('evaluation_type')->default('result_set'); // result_set, ordered_result_set, state_assertion
            $table->text('expected_sql')->nullable();
            $table->text('assertion_sql')->nullable();
            $table->string('expected_assertion_value')->nullable();
            $table->unsignedInteger('xp_reward')->default(100);
            $table->unsignedInteger('boss_max_hp')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mission_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->longText('submitted_sql');
            $table->boolean('is_passed')->default(false);
            $table->unsignedInteger('execution_ms')->default(0);
            $table->unsignedInteger('rows_returned')->default(0);
            $table->text('error_message')->nullable();
            $table->unsignedInteger('xp_awarded')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'mission_id', 'is_passed']);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('description');
            $table->string('icon')->default('trophy');
            $table->unsignedInteger('xp_bonus')->default(50);
            $table->timestamps();
        });

        Schema::create('user_achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('achievement_id')->constrained()->cascadeOnDelete();
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->unique(['user_id', 'achievement_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('mission_attempts');
        Schema::dropIfExists('missions');
        Schema::dropIfExists('worlds');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'xp',
                'level',
                'streak_days',
                'last_played_at',
                'avatar_badge',
                'title',
            ]);
        });
    }
};
