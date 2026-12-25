<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ratings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('author_id')->index()->constrained('users');
            $table->string('subject_type', 40);
            $table->uuid('subject_id');
            $table->string('about_type', 40);
            $table->uuid('about_id');
            $table->unsignedTinyInteger('stars');
            $table->string('words', 600)->nullable();
            $table->string('reply', 600)->nullable();
            $table->timestampTz('replied_at')->nullable();
            $table->auditColumns();
            $table->unique(['about_type', 'about_id']);
            $table->index(['subject_type', 'subject_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
