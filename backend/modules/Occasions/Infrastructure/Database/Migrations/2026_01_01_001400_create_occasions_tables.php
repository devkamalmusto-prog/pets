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
        Schema::create('occasions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug', 80);
            $table->foreignUuid('host_pet_id')->index()->constrained('pets')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('title', 80);
            $table->string('about', 1000)->nullable();
            $table->foreignUuid('photo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->timestampTz('starts_at');
            $table->foreignUuid('governorate_id')->nullable()->index()->constrained();
            $table->foreignUuid('city_id')->nullable()->constrained();
            $table->string('district', 80)->nullable();
            $table->string('address', 200)->nullable();
            $table->geography('location', 'point', 4326)->nullable();
            $table->boolean('is_public')->default(false);
            $table->unsignedSmallInteger('max_guests')->nullable();
            $table->unsignedSmallInteger('guests_count')->default(0);
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('reminded_at')->nullable();
            $table->auditColumns();
            $table->index(['is_public', 'starts_at']);
        });
        PartialIndex::unique('occasions', 'slug');

        Schema::create('occasion_guests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('occasion_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->boolean('asked_to_join')->default(false);
            $table->string('status', 20)->default('pending');
            $table->auditColumns();
        });
        DB::statement("CREATE UNIQUE INDEX occasion_guests_once ON occasion_guests (occasion_id, pet_id) WHERE status IN ('pending', 'accepted') AND deleted_at IS NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('occasion_guests');
        Schema::dropIfExists('occasions');
    }
};
