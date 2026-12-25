<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_documents', function (Blueprint $table): void {
            $table->uuid('breed_id')->nullable();
            $table->jsonb('marks')->default('[]');
            $table->decimal('rating', 2, 1)->nullable();
            $table->timestampTz('born_at')->nullable();
        });
        DB::statement('CREATE INDEX search_documents_marks ON search_documents USING gin (marks jsonb_path_ops)');

        // Different words for one thing. Whoever types one of them finds the others too.
        Schema::create('search_synonyms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('words', 300);
            $table->auditColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_synonyms');
        Schema::table('search_documents', fn (Blueprint $table) => $table->dropColumn(['breed_id', 'marks', 'rating', 'born_at']));
    }
};
