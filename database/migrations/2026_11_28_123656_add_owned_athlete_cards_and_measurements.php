<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->foreignId('athlete_user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->integer('branch_id')->nullable()->change();
        });
        Schema::create('athlete_measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('measured_on');
            $table->decimal('height_cm', 4, 1)->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->string('source', 20);
            $table->index(['child_id', 'measured_on']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('athlete_measurements');
        Schema::table('children', fn (Blueprint $table) => $table->dropConstrainedForeignId('athlete_user_id'));
    }
};
