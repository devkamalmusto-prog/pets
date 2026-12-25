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
        Schema::create('site_blocks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->jsonb('title');
            $table->jsonb('body')->nullable();
            $table->string('icon', 40)->nullable();
            $table->foreignUuid('picture_id')->nullable()->constrained('media')->nullOnDelete();
            $table->jsonb('button')->nullable();
            $table->string('link', 300)->nullable();
            $table->boolean('is_shown')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });

        // No screen ever showed these. Contact details now live in the settings of the site.
        DB::table('site_texts')->whereIn('key', ['about_title', 'about_body', 'closing_title', 'closing_subtitle', 'contact_phone', 'contact_email'])->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('site_blocks');
    }
};
