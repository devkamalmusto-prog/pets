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
        Schema::create('pages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('slug', 80);
            $table->jsonb('title');
            $table->jsonb('summary')->nullable();
            $table->jsonb('body');
            $table->boolean('is_published')->default(false);
            $table->auditColumns();
        });
        PartialIndex::unique('pages', 'slug');

        Schema::create('faqs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->jsonb('question');
            $table->jsonb('answer');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });

        Schema::create('site_texts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 60);
            $table->jsonb('value');
            $table->auditColumns();
        });
        PartialIndex::unique('site_texts', 'key');
    }

    public function down(): void
    {
        foreach (['site_texts', 'faqs', 'pages'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
