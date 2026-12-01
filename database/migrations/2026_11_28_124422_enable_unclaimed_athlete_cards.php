<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable()->change());
        Schema::table('athlete_invitations', fn (Blueprint $table) => $table->string('purpose')->default('transfer'));
    }

    public function down(): void
    {
        Schema::table('children', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable(false)->change());
        Schema::table('athlete_invitations', fn (Blueprint $table) => $table->dropColumn('purpose'));
    }
};
