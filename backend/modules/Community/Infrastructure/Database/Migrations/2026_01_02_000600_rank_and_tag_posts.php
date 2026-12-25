<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->jsonb('tags')->default('[]'));
        DB::statement('CREATE INDEX posts_tags ON posts USING gin (tags jsonb_path_ops)');
        DB::statement('CREATE INDEX posts_recent ON posts (created_at DESC) WHERE deleted_at IS NULL');

        Schema::table('post_comments', fn (Blueprint $table) => $table->foreignUuid('parent_id')->nullable()->index()->constrained('post_comments')->cascadeOnDelete());

        // What one reader did with one post: saw it, kept it, or asked not to see it again.
        Schema::create('post_marks', function (Blueprint $table): void {
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('post_id')->index()->constrained()->cascadeOnDelete();
            $table->timestampTz('seen_at')->nullable();
            $table->timestampTz('saved_at')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->primary(['user_id', 'post_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_marks');
        Schema::table('post_comments', fn (Blueprint $table) => $table->dropColumn('parent_id'));
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('tags'));
    }
};
