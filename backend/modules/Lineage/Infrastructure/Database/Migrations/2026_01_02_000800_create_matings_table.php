<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('species', fn (Blueprint $table) => $table->unsignedSmallInteger('gestation_days')->nullable());
        Schema::table('pets', fn (Blueprint $table) => $table->boolean('seeks_mate')->default(false));
        DB::statement('CREATE INDEX pets_seeking ON pets (species_id, id DESC) WHERE seeks_mate AND is_public AND deleted_at IS NULL');

        Schema::create('matings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('male_id')->index()->constrained('pets');
            $table->foreignUuid('female_id')->index()->constrained('pets');
            $table->foreignUuid('requested_by')->constrained('users');
            $table->foreignUuid('answer_by')->index()->constrained('users');
            $table->string('status', 20)->default('pending');
            $table->date('met_on')->nullable();
            $table->date('expected_on')->nullable()->index();
            $table->string('note', 300)->nullable();
            $table->timestampTz('reminded_at')->nullable();
            $table->auditColumns();
        });

        Schema::table('litters', fn (Blueprint $table) => $table->foreignUuid('mating_id')->nullable()->index()->constrained()->nullOnDelete());
        // The question may go either way: "is he the father?" or "is she the mother of yours?". This is who answers.
        Schema::table('pedigree_verifications', fn (Blueprint $table) => $table->foreignUuid('answer_by')->nullable()->index()->constrained('users'));
        DB::statement('UPDATE pedigree_verifications v SET answer_by = p.owner_id FROM pets p WHERE p.id = v.parent_id');
    }

    public function down(): void
    {
        Schema::table('pedigree_verifications', fn (Blueprint $table) => $table->dropConstrainedForeignId('answer_by'));
        Schema::table('litters', fn (Blueprint $table) => $table->dropConstrainedForeignId('mating_id'));
        Schema::dropIfExists('matings');
        Schema::table('pets', fn (Blueprint $table) => $table->dropColumn('seeks_mate'));
        Schema::table('species', fn (Blueprint $table) => $table->dropColumn('gestation_days'));
    }
};
