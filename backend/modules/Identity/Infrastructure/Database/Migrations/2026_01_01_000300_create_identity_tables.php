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
        Schema::create('roles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('key', 40);
            $table->jsonb('name');
            $table->jsonb('permissions');
            $table->auditColumns();
        });
        PartialIndex::unique('roles', 'key');

        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('role_id')->index()->constrained();
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->string('email', 160)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('password');
            $table->string('bio', 300)->nullable();
            $table->foreignUuid('avatar_id')->nullable()->constrained('media')->nullOnDelete();
            $table->addressColumns();
            $table->string('emergency_contact_name', 80)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->jsonb('settings')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('locale', 5)->default('ar');
            $table->unsignedInteger('followers_count')->default(0);
            $table->timestampTz('verified_at')->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->auditColumns();
        });
        PartialIndex::unique('users', 'email');
        PartialIndex::unique('users', 'phone');
        PartialIndex::unique('users', 'slug');
        DB::statement('CREATE INDEX users_name_trgm ON users USING gin (name gin_trgm_ops)');

        Schema::create('verification_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 10);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestampTz('expires_at');
            $table->auditColumns();
            $table->index(['user_id', 'purpose']);
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->uuidMorphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestampTz('last_used_at')->nullable();
            $table->timestampTz('expires_at')->nullable()->index();
            $table->timestampsTz();
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->uuidMorphs('notifiable');
            $table->jsonb('data');
            $table->timestampTz('read_at')->nullable();
            $table->timestampsTz();
            $table->index(['notifiable_id', 'read_at']);
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'personal_access_tokens', 'verification_codes', 'users', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
