<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sticker_packs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->jsonb('name');
            $table->string('icon', 40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->auditColumns();
        });

        Schema::create('stickers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pack_id')->index()->constrained('sticker_packs');
            $table->jsonb('name');
            $table->foreignUuid('picture_id')->constrained('media');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->auditColumns();
        });

        Schema::create('conversations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 120)->unique();
            $table->foreignUuid('organization_id')->nullable()->index()->constrained();
            $table->uuid('last_message_id')->nullable();
            $table->timestampTz('last_at')->nullable();
            $table->auditColumns();
        });

        Schema::create('conversation_participants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('for_place')->default(false);
            $table->unsignedInteger('unread')->default(0);
            $table->timestampTz('read_at')->nullable();
            $table->boolean('muted')->default(false);
            $table->timestampTz('hidden_at')->nullable();
            $table->auditColumns();
            $table->unique(['conversation_id', 'user_id']);
            $table->index(['user_id', 'unread']);
        });

        Schema::create('chat_messages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users');
            $table->boolean('for_place')->default(false);
            $table->uuid('key');
            $table->text('body')->nullable();
            $table->foreignUuid('sticker_id')->nullable()->constrained();
            $table->jsonb('link')->nullable();
            $table->uuid('reply_to_id')->nullable();
            $table->auditColumns();
            $table->index(['conversation_id', 'id']);
            $table->unique(['sender_id', 'key']);
        });

        Schema::create('chat_blocks', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('blocked_id')->index()->constrained('users')->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['user_id', 'blocked_id']);
        });
    }

    public function down(): void
    {
        foreach (['chat_blocks', 'chat_messages', 'conversation_participants', 'conversations', 'stickers', 'sticker_packs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
