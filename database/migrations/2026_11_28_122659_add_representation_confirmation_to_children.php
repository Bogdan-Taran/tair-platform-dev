<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', fn (Blueprint $table) => $table->timestamp('representation_confirmed_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('children', fn (Blueprint $table) => $table->dropColumn('representation_confirmed_at'));
    }
};
