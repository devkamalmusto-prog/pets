<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vaccination_protocols', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('species_id')->index()->constrained();
            $table->string('kind', 20);
            $table->jsonb('name');
            $table->unsignedSmallInteger('min_age_weeks')->default(0);
            $table->unsignedSmallInteger('repeat_days')->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->auditColumns();
        });

        Schema::create('pet_doctors', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('vet_profile_id')->nullable()->index()->constrained();
            $table->string('name', 80);
            $table->string('clinic_name', 120)->nullable();
            $table->string('phone', 20)->nullable()->index();
            $table->boolean('is_primary')->default(false);
            $table->unsignedInteger('visits_count')->default(0);
            $table->date('last_visit_on')->nullable();
            $table->string('notes', 500)->nullable();
            $table->auditColumns();
        });

        Schema::create('medical_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained();
            $table->foreignUuid('author_id')->index()->constrained('users');
            $table->foreignUuid('doctor_id')->nullable()->constrained('pet_doctors')->nullOnDelete();
            $table->foreignUuid('vet_profile_id')->nullable()->index()->constrained();
            $table->foreignUuid('protocol_id')->nullable()->index()->constrained('vaccination_protocols');
            $table->uuid('amends_id')->nullable()->index();
            $table->string('kind', 20);
            $table->string('title', 120);
            $table->string('visit_reason', 300)->nullable();
            $table->string('symptoms', 1000)->nullable();
            $table->string('diagnosis', 1000)->nullable();
            $table->string('notes', 1000)->nullable();
            $table->jsonb('prescriptions')->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->date('recorded_on');
            $table->date('next_due_on')->nullable();
            $table->timestampTz('sealed_at')->nullable();
            $table->auditColumns();
            $table->index(['pet_id', 'recorded_on']);
        });

        Schema::create('pet_reminders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->string('source', 60);
            $table->foreignUuid('protocol_id')->nullable()->constrained('vaccination_protocols')->cascadeOnDelete();
            $table->foreignUuid('record_id')->nullable()->constrained('medical_records')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('title', 120)->nullable();
            $table->date('due_on');
            $table->boolean('is_mandatory')->default(false);
            $table->timestampTz('notified_at')->nullable();
            $table->auditColumns();
            $table->unique(['pet_id', 'source']);
            $table->index(['due_on', 'notified_at']);
        });

        Schema::create('vet_accesses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('vet_user_id')->constrained('users');
            $table->timestampTz('expires_at');
            $table->auditColumns();
            $table->index(['vet_user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        foreach (['vet_accesses', 'pet_reminders', 'medical_records', 'pet_doctors', 'vaccination_protocols'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
