<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** One indexed row per public record of any kind, so a search over the whole platform reads a single table. */
    public function up(): void
    {
        Schema::create('search_documents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type', 20);
            $table->uuid('entity_id');
            $table->string('title', 160);
            $table->string('subtitle', 200)->nullable();
            $table->string('link', 200);
            $table->string('icon', 40);
            $table->foreignUuid('image_id')->nullable()->constrained('media')->nullOnDelete();
            $table->uuid('species_id')->nullable();
            $table->uuid('governorate_id')->nullable();
            $table->uuid('city_id')->nullable();
            $table->geography('location', 'point', 4326)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->text('normalized');
            $table->auditColumns();
            $table->unique(['type', 'entity_id']);
            $table->index(['type', 'governorate_id', 'species_id']);
            $table->spatialIndex('location');
        });

        DB::statement("ALTER TABLE search_documents ADD COLUMN vector tsvector GENERATED ALWAYS AS (to_tsvector('simple', normalized)) STORED");
        DB::statement('CREATE INDEX search_documents_vector ON search_documents USING gin (vector)');
        DB::statement('CREATE INDEX search_documents_trgm ON search_documents USING gin (normalized gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('search_documents');
    }
};
