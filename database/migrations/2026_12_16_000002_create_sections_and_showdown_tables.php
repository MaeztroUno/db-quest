<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 16)->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('section_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('max_members')->default(5);
            $table->timestamps();

            $table->unique(['section_id', 'name']);
        });

        Schema::create('section_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_group_id')->nullable()->constrained('section_groups')->nullOnDelete();
            $table->string('status')->default('pending'); // pending, approved, rejected
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['section_id', 'user_id']);
        });

        Schema::create('showdown_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->string('room_code', 16)->unique();
            $table->string('title');
            $table->string('status')->default('live'); // waiting, live, ended
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('showdown_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showdown_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_group_id')->constrained('section_groups')->cascadeOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->longText('submitted_sql');
            $table->boolean('is_passed')->default(false);
            $table->boolean('is_accepted')->default(false);
            $table->unsignedInteger('execution_ms')->default(0);
            $table->unsignedInteger('score')->default(0);
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index(['showdown_room_id', 'section_group_id', 'is_accepted'], 'showdown_group_accepted_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showdown_submissions');
        Schema::dropIfExists('showdown_rooms');
        Schema::dropIfExists('section_memberships');
        Schema::dropIfExists('section_groups');
        Schema::dropIfExists('sections');
    }
};
