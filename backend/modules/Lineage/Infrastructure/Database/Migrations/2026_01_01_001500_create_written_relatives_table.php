<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('written_relatives', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('place', 4)->nullable();
            $table->string('name', 60);
            $table->string('gender', 10)->nullable();
            $table->foreignUuid('breed_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('photo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('note', 300)->nullable();
            $table->auditColumns();
        });
        DB::statement('CREATE UNIQUE INDEX written_relatives_one_place ON written_relatives (pet_id, place) WHERE place IS NOT NULL AND deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('written_relatives');
    }
};
