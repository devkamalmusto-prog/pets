<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Shared\Infrastructure\Database\PartialIndex;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_groups', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->constrained('users');
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->string('about', 500)->nullable();
            $table->foreignUuid('species_id')->nullable()->index()->constrained();
            $table->foreignUuid('governorate_id')->nullable()->index()->constrained();
            $table->foreignUuid('cover_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('members_count')->default(0);
            $table->auditColumns();
        });
        PartialIndex::unique('community_groups', 'slug');

        Schema::create('posts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('author_id')->constrained('users');
            $table->foreignUuid('organization_id')->nullable()->index()->constrained();
            $table->foreignUuid('group_id')->nullable()->constrained('community_groups');
            $table->string('body', 2000);
            $table->string('visibility', 20)->default('everyone');
            $table->unsignedInteger('reactions_count')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->auditColumns();
            $table->index(['author_id', 'id']);
            $table->index(['group_id', 'id']);
        });
        DB::statement("CREATE INDEX posts_feed ON posts (id DESC) WHERE visibility = 'everyone' AND deleted_at IS NULL");

        Schema::create('post_pets', function (Blueprint $table): void {
            $table->foreignUuid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'pet_id']);
            $table->index(['pet_id', 'post_id']);
        });

        Schema::create('post_comments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained();
            $table->string('body', 600);
            $table->auditColumns();
            $table->index(['post_id', 'id']);
        });

        // Likes, follows and memberships are switches: the row is there or it is not, and nothing hangs on it.
        Schema::create('post_reactions', function (Blueprint $table): void {
            $table->foreignUuid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['post_id', 'user_id']);
        });
        Schema::create('follows', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('target_type', 20);
            $table->uuid('target_id');
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['user_id', 'target_type', 'target_id']);
            $table->index(['target_type', 'target_id']);
        });
        Schema::create('group_members', function (Blueprint $table): void {
            $table->foreignUuid('group_id')->constrained('community_groups')->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->primary(['group_id', 'user_id']);
        });

        Schema::create('content_reports', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('reporter_id')->constrained('users');
            $table->string('subject_type', 20);
            $table->uuid('subject_id');
            $table->string('reason', 20);
            $table->string('note', 300)->nullable();
            $table->string('status', 20)->default('open');
            $table->foreignUuid('handled_by')->nullable()->constrained('users');
            $table->auditColumns();
            $table->index(['status', 'id']);
        });
        PartialIndex::unique('content_reports', 'reporter_id', 'subject_id');
    }

    public function down(): void
    {
        foreach (['content_reports', 'group_members', 'follows', 'post_reactions', 'post_comments', 'post_pets', 'posts', 'community_groups'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
