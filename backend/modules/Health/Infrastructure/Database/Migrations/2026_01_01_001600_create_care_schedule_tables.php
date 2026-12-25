<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('vet_profile_id')->nullable()->constrained();
            $table->foreignUuid('doctor_id')->nullable()->constrained('pet_doctors')->nullOnDelete();
            $table->foreignUuid('record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('title', 120);
            $table->timestampTz('starts_at');
            $table->string('notes', 500)->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->timestampTz('reminded_at')->nullable();
            $table->auditColumns();
            $table->index(['pet_id', 'starts_at']);
            $table->index(['vet_profile_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('medicines', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('vet_profile_id')->nullable()->index()->constrained();
            $table->foreignUuid('record_id')->nullable()->constrained('medical_records')->nullOnDelete();
            $table->string('name', 120);
            $table->string('dose', 120)->nullable();
            $table->unsignedSmallInteger('times_per_day')->default(1);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('instructions', 500)->nullable();
            $table->timestampTz('stopped_at')->nullable();
            $table->auditColumns();
            $table->index(['pet_id', 'starts_on']);
        });

        Schema::create('medicine_doses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('medicine_id')->constrained()->cascadeOnDelete();
            $table->date('given_on');
            $table->foreignUuid('given_by')->constrained('users');
            $table->auditColumns();
            $table->index(['medicine_id', 'given_on']);
        });
    }

    public function down(): void
    {
        foreach (['medicine_doses', 'medicines', 'appointments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
