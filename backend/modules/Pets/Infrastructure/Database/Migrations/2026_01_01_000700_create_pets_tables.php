<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Shared\Infrastructure\Database\PartialIndex;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pets', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->index()->constrained('users');
            $table->foreignUuid('organization_id')->nullable()->index()->constrained();
            $table->string('slug', 80);
            $table->string('name', 40);
            $table->foreignUuid('species_id')->index()->constrained();
            $table->foreignUuid('breed_id')->nullable()->index()->constrained();
            $table->string('gender', 10)->nullable();
            $table->date('birth_date')->nullable();
            $table->boolean('is_birth_estimated')->default(false);
            $table->boolean('is_age_verified')->default(false);
            $table->string('microchip_number', 15)->nullable();
            $table->string('passport_number', 40)->nullable();
            $table->string('color', 60)->nullable();
            $table->string('coat_type', 60)->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->string('blood_type', 20)->nullable();
            $table->boolean('is_neutered')->nullable();
            $table->string('distinctive_marks', 500)->nullable();
            $table->string('temperament', 500)->nullable();
            $table->string('allergies', 500)->nullable();
            $table->string('chronic_conditions', 500)->nullable();
            $table->string('dietary_notes', 1000)->nullable();
            $table->string('emergency_instructions', 1000)->nullable();
            $table->jsonb('insurance')->nullable();
            $table->jsonb('attributes')->nullable();
            $table->addressColumns();
            $table->uuid('sire_id')->nullable()->index();
            $table->uuid('dam_id')->nullable()->index();
            $table->uuid('litter_id')->nullable()->index();
            $table->foreignUuid('photo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->boolean('is_public')->default(true);
            $table->unsignedInteger('followers_count')->default(0);
            $table->auditColumns();
        });
        PartialIndex::unique('pets', 'slug');
        PartialIndex::unique('pets', 'microchip_number');
        DB::statement("CREATE INDEX pets_for_adoption ON pets (id DESC) WHERE status = 'for_adoption' AND deleted_at IS NULL");
        Schema::table('pets', function (Blueprint $table): void {
            $table->foreign('sire_id')->references('id')->on('pets')->nullOnDelete();
            $table->foreign('dam_id')->references('id')->on('pets')->nullOnDelete();
        });

        Schema::create('qr_tokens', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->string('code', 12);
            $table->string('nfc_uid', 40)->nullable();
            $table->jsonb('privacy');
            $table->string('vet_pin_hash')->nullable();
            $table->timestampTz('vet_pin_expires_at')->nullable();
            $table->unsignedTinyInteger('vet_pin_attempts')->default(0);
            $table->auditColumns();
        });
        PartialIndex::unique('qr_tokens', 'code');
        PartialIndex::unique('qr_tokens', 'nfc_uid');

        Schema::create('qr_scans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('qr_token_id')->index()->constrained()->cascadeOnDelete();
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 200)->nullable();
            $table->string('mode', 20);
            $table->geography('location', 'point', 4326)->nullable();
            $table->auditColumns();
        });

        Schema::create('pet_ownership_history', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('owner_id')->index()->constrained('users');
            $table->string('reason', 20);
            $table->timestampTz('started_at');
            $table->timestampTz('ended_at')->nullable();
            $table->auditColumns();
        });

        Schema::create('pet_transfers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('from_user_id')->index()->constrained('users');
            $table->foreignUuid('to_user_id')->index()->constrained('users');
            $table->string('message', 500)->nullable();
            $table->string('status', 20)->default('pending');
            $table->auditColumns();
        });
        DB::statement("CREATE UNIQUE INDEX pet_transfers_one_pending ON pet_transfers (pet_id) WHERE status = 'pending' AND deleted_at IS NULL");

        Schema::create('adoption_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained();
            $table->string('message', 1000);
            $table->string('status', 20)->default('pending');
            $table->auditColumns();
        });
        DB::statement("CREATE UNIQUE INDEX adoption_requests_one_pending ON adoption_requests (pet_id, user_id) WHERE status = 'pending' AND deleted_at IS NULL");

        Schema::create('pet_care_stays', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->string('token', 40)->unique();
            $table->string('caretaker_name', 80);
            $table->string('caretaker_phone', 20)->nullable();
            $table->string('notes', 1000)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestampTz('closed_at')->nullable();
            $table->auditColumns();
        });
    }

    public function down(): void
    {
        foreach (['pet_care_stays', 'adoption_requests', 'pet_transfers', 'pet_ownership_history', 'qr_scans', 'qr_tokens', 'pets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
