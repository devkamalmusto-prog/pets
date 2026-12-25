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
        Schema::create('messaging_channels', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('channel', 10);
            $table->text('values');
            $table->unsignedInteger('revision')->default(1);
            $table->auditColumns();
        });
        PartialIndex::unique('messaging_channels', 'channel');

        Schema::create('delivery_rules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 80);
            $table->boolean('push');
            $table->boolean('mail');
            $table->auditColumns();
        });
        PartialIndex::unique('delivery_rules', 'key');

        Schema::create('devices', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignId('access_token_id')->unique()->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->string('token', 512);
            $table->string('platform', 10);
            $table->auditColumns();
        });
        PartialIndex::unique('devices', 'token');

        Schema::create('broadcasts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('author_id')->constrained('users');
            $table->jsonb('text');
            $table->string('link', 300)->default('/');
            $table->boolean('push');
            $table->boolean('mail');
            $table->foreignUuid('role_id')->nullable()->constrained();
            $table->foreignUuid('governorate_id')->nullable()->constrained();
            $table->unsignedInteger('people_count')->default(0);
            $table->unsignedInteger('pushed_count')->default(0);
            $table->boolean('finished')->default(false);
            $table->auditColumns();
        });
    }

    public function down(): void
    {
        foreach (['broadcasts', 'devices', 'delivery_rules', 'messaging_channels'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
