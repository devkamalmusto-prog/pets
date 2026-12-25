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
        foreach (['specialties', 'services'] as $list) {
            Schema::create($list, function (Blueprint $table) use ($list): void {
                $table->uuid('id')->primary();
                $table->jsonb('name');
                if ($list === 'services') {
                    $table->string('icon', 40)->default('paw-print');
                }
                $table->auditColumns();
            });
        }

        Schema::create('organizations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('created_by')->index()->constrained('users');
            $table->string('kind', 20);
            $table->string('name', 120);
            $table->string('slug', 80);
            $table->string('about', 1500)->nullable();
            $table->foreignUuid('logo_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignUuid('cover_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('phone', 20)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('website', 200)->nullable();
            $table->string('license_number', 60)->nullable();
            $table->foreignUuid('license_id')->nullable()->constrained('media')->nullOnDelete();
            $table->jsonb('services')->nullable();
            $table->boolean('is_emergency')->default(false);
            $table->unsignedInteger('followers_count')->default(0);
            $this->reviewColumns($table);
            $table->auditColumns();
            $table->index(['status', 'kind']);
        });
        PartialIndex::unique('organizations', 'slug');
        DB::statement('CREATE INDEX organizations_services ON organizations USING gin (services jsonb_path_ops)');

        Schema::create('organization_branches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name', 80)->nullable();
            $table->string('phone', 20)->nullable();
            $table->addressColumns();
            $table->jsonb('working_hours')->nullable();
            $table->boolean('is_main')->default(false);
            $table->auditColumns();
        });

        Schema::create('organization_members', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained();
            $table->string('role', 20);
            $table->timestampTz('accepted_at')->nullable();
            $table->auditColumns();
        });
        PartialIndex::unique('organization_members', 'organization_id', 'user_id');

        Schema::create('vet_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->string('slug', 80);
            $table->foreignUuid('specialty_id')->nullable()->constrained();
            $table->string('license_number', 60);
            $table->foreignUuid('license_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('about', 1500)->nullable();
            $table->string('phone', 20)->nullable();
            $table->unsignedSmallInteger('experience_years')->nullable();
            $table->unsignedInteger('followers_count')->default(0);
            $table->addressColumns();
            $this->reviewColumns($table);
            $table->auditColumns();
            $table->index('status');
        });
        PartialIndex::unique('vet_profiles', 'user_id');
        PartialIndex::unique('vet_profiles', 'slug');
    }

    private function reviewColumns(Blueprint $table): void
    {
        $table->string('status', 20)->default('pending');
        $table->string('review_note', 300)->nullable();
        $table->timestampTz('reviewed_at')->nullable();
    }

    public function down(): void
    {
        foreach (['vet_profiles', 'organization_members', 'organization_branches', 'organizations', 'services', 'specialties'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
