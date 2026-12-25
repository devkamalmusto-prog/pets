<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Shared\Infrastructure\Database\PartialIndex;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 30);
            $table->jsonb('name');
            $table->string('icon', 40)->default('paw-print');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });
        PartialIndex::unique('species', 'key');

        Schema::create('breeds', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('species_id')->index()->constrained();
            $table->string('slug', 60);
            $table->jsonb('name');
            $table->string('origin_country', 60)->nullable();
            $table->unsignedSmallInteger('avg_lifespan_years')->nullable();
            $table->jsonb('genetic_risks')->nullable();
            $table->jsonb('care_guidelines')->nullable();
            $table->auditColumns();
        });
        PartialIndex::unique('breeds', 'species_id', 'slug');
    }

    public function down(): void
    {
        Schema::dropIfExists('breeds');
        Schema::dropIfExists('species');
    }
};
