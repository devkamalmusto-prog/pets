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
        Schema::create('app_releases', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('platform', 10);
            $table->string('version', 20);
            $table->jsonb('notes')->nullable();
            $table->string('link', 300)->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_stopped')->default(false);
            $table->auditColumns();
        });
        PartialIndex::unique('app_releases', 'platform', 'version');

        DB::table('roles')->where('key', 'admin')->update(['permissions' => DB::raw("permissions || '[\"platform.manage\"]'::jsonb")]);
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'admin')->update(['permissions' => DB::raw("permissions - 'platform.manage'")]);
        Schema::dropIfExists('app_releases');
    }
};
