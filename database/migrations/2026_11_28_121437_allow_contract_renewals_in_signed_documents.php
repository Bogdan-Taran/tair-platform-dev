<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('signed_documents', function (Blueprint $table) {
            $table->index(['user_id', 'kind', 'subject_key'], 'signed_documents_subject');
            $table->index(['child_id', 'kind'], 'signed_documents_child_subject');
        });

        Schema::table('signed_documents', function (Blueprint $table) {
            $table->dropUnique('signed_documents_once');
        });
    }

    public function down(): void
    {
        Schema::table('signed_documents', function (Blueprint $table) {
            $table->unique(['user_id', 'document_template_id', 'subject_key'], 'signed_documents_once');
        });

        Schema::table('signed_documents', function (Blueprint $table) {
            $table->index('child_id', 'signed_documents_child_id_index');
        });

        Schema::table('signed_documents', function (Blueprint $table) {
            $table->dropIndex('signed_documents_subject');
            $table->dropIndex('signed_documents_child_subject');
        });
    }
};
