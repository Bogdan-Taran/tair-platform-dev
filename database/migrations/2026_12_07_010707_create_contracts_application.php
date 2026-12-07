<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id('role_id');
            $table->string('role_name')->unique();
            $table->string('guard_name')->default('web');
        });

        DB::table('roles')->insert([['role_id' => 1, 'role_name' => 'client'], ['role_id' => 2, 'role_name' => 'admin']]);

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 254)->unique();
            $table->string('phone', 17)->unique();
            $table->string('firstname', 60);
            $table->string('lastname', 60);
            $table->string('patronymic', 60)->default('');
            $table->date('birth_date')->nullable();
            $table->string('password_hash')->nullable();
            $table->foreignId('role_id')->default(1)->constrained('roles', 'role_id');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('children', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parent_id')->constrained('users');
            $table->string('firstname', 60);
            $table->string('lastname', 60);
            $table->string('patronymic', 60)->default('');
            $table->date('birth_date');
            $table->unique(['parent_id', 'lastname', 'firstname', 'patronymic', 'birth_date'], 'children_identity');
        });

        Schema::create('users_passports', function (Blueprint $table): void {
            $table->foreignId('passport_id')->primary()->constrained('users', 'id');
            foreach (['series', 'number', 'issue_date', 'issued_by', 'address'] as $field) {
                $table->text($field);
            }
        });

        Schema::create('contract_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('last_version_no')->default(0);
            $table->timestamp('created_at');
        });

        Schema::create('contract_template_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_id')->constrained('contract_templates');
            $table->unsignedInteger('version_no');
            $table->string('name');
            $table->longText('body');
            $table->string('numbering_rule', 120);
            $table->unsignedSmallInteger('validity_days')->default(365);
            $table->string('public_link_key', 64)->unique();
            $table->timestamp('published_at');
            $table->timestamp('retired_at')->nullable();
            $table->unique(['template_id', 'version_no']);
        });

        Schema::create('contract_number_sequence', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('last_number');
        });

        DB::table('contract_number_sequence')->insert(['id' => 1, 'last_number' => 0]);

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('template_version_id')->constrained('contract_template_versions');
            $table->foreignId('signer_id')->nullable()->constrained('users');
            $table->foreignId('child_id')->nullable()->constrained('children');
            $table->string('contract_no', 150)->nullable()->unique();
            $table->string('signs_for', 8);
            $table->timestamp('created_at');
            $table->timestamp('signed_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->longText('signed_text')->nullable();
            $table->index(['signer_id', 'child_id', 'signed_at']);
        });

        Schema::create('contract_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->unique()->constrained('contracts')->cascadeOnDelete();
            foreach (['signer_firstname', 'signer_lastname', 'signer_patronymic', 'child_firstname', 'child_lastname', 'child_patronymic'] as $field) {
                $table->string($field, 60)->nullable();
            }
            $table->string('signer_search', 182);
            $table->string('athlete_search', 182);
            foreach (['signer_birthdate', 'signer_email', 'signer_phone', 'passport_series', 'passport_number', 'passport_issued_at', 'passport_issued_by', 'address', 'child_birthdate', 'ip_address'] as $field) {
                $table->text($field)->nullable();
            }
        });

        Schema::create('consent_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('version_no')->unique();
            $table->longText('body');
            $table->timestamp('published_at');
            $table->timestamp('retired_at')->nullable();
        });

        Schema::create('consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('consent_version_id')->constrained('consent_versions');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('contract_id')->nullable()->unique()->constrained('contracts');
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45);
            $table->string('name_search', 182);
            foreach (['firstname', 'lastname', 'patronymic'] as $field) {
                $table->string($field, 60);
            }
        });

        Schema::create('purposes', function (Blueprint $table): void {
            $table->id();
            $table->string('purpose_name')->unique();
        });

        foreach (['register', 'login', 'password', 'sign', 'email_change'] as $purpose) {
            DB::table('purposes')->insert(['purpose_name' => $purpose]);
        }

        Schema::create('email_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('contract_id')->nullable()->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('purpose_id')->constrained('purposes');
            $table->string('recipient_email', 254);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('created_at');
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['email_codes', 'purposes', 'consents', 'consent_versions', 'contract_details', 'contracts', 'contract_number_sequence', 'contract_template_versions', 'contract_templates', 'users_passports', 'children', 'sessions', 'users', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
