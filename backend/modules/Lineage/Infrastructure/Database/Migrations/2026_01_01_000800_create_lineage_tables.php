<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('litters', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('dam_id')->index()->constrained('pets');
            $table->foreignUuid('sire_id')->nullable()->index()->constrained('pets');
            $table->date('born_on');
            $table->jsonb('newborns');
            $table->timestampTz('confirmed_at')->nullable();
            $table->auditColumns();
        });
        Schema::table('pets', fn (Blueprint $table) => $table->foreign('litter_id')->references('id')->on('litters')->nullOnDelete());

        Schema::create('pedigree_verifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('litter_id')->nullable()->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('parent_id')->index()->constrained('pets')->cascadeOnDelete();
            $table->string('role', 10);
            $table->foreignUuid('requested_by')->index()->constrained('users');
            $table->string('status', 20)->default('pending');
            $table->auditColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedigree_verifications');
        Schema::table('pets', fn (Blueprint $table) => $table->dropForeign(['litter_id']));
        Schema::dropIfExists('litters');
    }
};
