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
        Schema::create('countries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->char('iso_code', 2);
            $table->jsonb('name');
            $table->string('phone_code', 5);
            $table->auditColumns();
        });
        PartialIndex::unique('countries', 'iso_code');

        Schema::create('governorates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('country_id')->index()->constrained();
            $table->string('slug', 60);
            $table->jsonb('name');
            $table->geography('location', 'point', 4326)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });
        PartialIndex::unique('governorates', 'slug');

        Schema::create('cities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('governorate_id')->index()->constrained();
            $table->string('slug', 60);
            $table->jsonb('name');
            $table->geography('location', 'point', 4326)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });
        PartialIndex::unique('cities', 'governorate_id', 'slug');
    }

    public function down(): void
    {
        Schema::dropIfExists('cities');
        Schema::dropIfExists('governorates');
        Schema::dropIfExists('countries');
    }
};
