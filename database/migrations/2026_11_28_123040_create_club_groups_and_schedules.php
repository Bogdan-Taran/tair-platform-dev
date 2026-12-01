<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sport_sections', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('training_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('sport_section_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unique(['branch_id', 'sport_section_id', 'name'], 'training_group_name');
            $table->timestamps();
        });
        Schema::create('group_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->restrictOnDelete();
            $table->foreignId('training_group_id')->constrained()->restrictOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->index(['child_id', 'ended_at']);
            $table->timestamps();
        });
        Schema::create('group_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_group_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
            $table->unique(['training_group_id', 'weekday', 'starts_at'], 'group_lesson_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_lessons');
        Schema::dropIfExists('group_enrollments');
        Schema::dropIfExists('training_groups');
        Schema::dropIfExists('sport_sections');
    }
};
