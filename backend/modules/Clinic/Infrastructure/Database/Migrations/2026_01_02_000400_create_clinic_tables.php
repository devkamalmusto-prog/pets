<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('vet_profile_id')->nullable()->unique()->constrained();
            $table->foreignUuid('organization_id')->nullable()->unique()->constrained();
            $table->boolean('is_open')->default(false);
            $table->boolean('confirms_itself')->default(false);
            $table->jsonb('hours')->nullable();
            $table->jsonb('days_off')->nullable();
            $table->unsignedSmallInteger('slot_minutes')->default(30);
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->unsignedSmallInteger('days_ahead')->default(30);
            $table->unsignedSmallInteger('notice_hours')->default(2);
            $table->string('note', 300)->nullable();
            $table->auditColumns();
        });

        Schema::create('practice_offers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('practice_id')->index()->constrained();
            $table->string('kind', 20);
            $table->string('name', 80);
            $table->unsignedSmallInteger('minutes')->default(30);
            $table->unsignedBigInteger('price_syp')->nullable();
            $table->boolean('is_active')->default(true);
            $table->auditColumns();
        });

        Schema::create('practice_bookings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('practice_id')->constrained();
            $table->foreignUuid('offer_id')->nullable()->constrained('practice_offers')->nullOnDelete();
            $table->foreignUuid('vet_profile_id')->nullable()->constrained();
            $table->foreignUuid('pet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('client_id')->nullable()->constrained('users');
            $table->string('guest_name', 80)->nullable();
            $table->string('guest_phone', 20)->nullable();
            $table->string('guest_pet', 60)->nullable();
            $table->string('kind', 20);
            $table->string('title', 120);
            $table->unsignedBigInteger('price_syp')->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('status', 20);
            $table->boolean('by_desk')->default(false);
            $table->boolean('shares_file')->default(false);
            $table->string('notes', 500)->nullable();
            $table->string('reply', 300)->nullable();
            $table->auditColumns();
            $table->index(['practice_id', 'starts_at']);
            $table->index(['practice_id', 'status', 'starts_at']);
            $table->index(['client_id', 'starts_at']);
            $table->index(['pet_id', 'practice_id']);
        });

        Schema::create('practice_bills', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('practice_id')->constrained();
            $table->unsignedInteger('number');
            $table->foreignUuid('booking_id')->nullable()->unique()->constrained('practice_bookings')->nullOnDelete();
            $table->foreignUuid('pet_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('client_id')->nullable()->index()->constrained('users');
            $table->string('client_name', 80);
            $table->jsonb('lines');
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total');
            $table->unsignedBigInteger('paid')->default(0);
            $table->date('issued_on');
            $table->timestampTz('voided_at')->nullable();
            $table->string('notes', 300)->nullable();
            $table->auditColumns();
            $table->unique(['practice_id', 'number']);
            $table->index(['practice_id', 'issued_on']);
        });

        Schema::create('practice_receipts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('bill_id')->index()->constrained('practice_bills')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20);
            $table->date('received_on')->index();
            $table->auditColumns();
        });
    }

    public function down(): void
    {
        foreach (['practice_receipts', 'practice_bills', 'practice_bookings', 'practice_offers', 'practices'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
