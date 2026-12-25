<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('uploader_id')->nullable()->index();
            $table->string('collection', 20);
            $table->string('disk', 40);
            $table->string('path', 160);
            $table->string('thumb_path', 160)->nullable();
            $table->string('mime', 60);
            $table->unsignedInteger('bytes');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('original_name', 120)->nullable();
            $table->string('attachable_type', 40)->nullable();
            $table->uuid('attachable_id')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->auditColumns();
            $table->index(['attachable_type', 'attachable_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
