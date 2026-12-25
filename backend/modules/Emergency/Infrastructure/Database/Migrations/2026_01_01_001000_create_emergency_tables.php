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
        Schema::create('lost_pet_alerts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('reported_by')->constrained('users');
            $table->timestampTz('last_seen_at');
            $table->addressColumns();
            $table->string('notes', 500)->nullable();
            $table->string('reward', 120)->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('radius_km')->default(0);
            $table->unsignedInteger('notified_count')->default(0);
            $table->timestampTz('resolved_at')->nullable();
            $table->auditColumns();
            $table->index(['status', 'id']);
        });
        DB::statement("CREATE UNIQUE INDEX lost_pet_alerts_one_active ON lost_pet_alerts (pet_id) WHERE status = 'active' AND deleted_at IS NULL");

        Schema::create('lost_pet_sightings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('alert_id')->index()->constrained('lost_pet_alerts')->cascadeOnDelete();
            $table->foreignUuid('reporter_id')->nullable()->constrained('users');
            $table->string('phone', 20)->nullable();
            $table->string('note', 300)->nullable();
            $table->string('source', 10);
            $table->geography('location', 'point', 4326);
            $table->timestampTz('seen_at');
            $table->auditColumns();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lost_pet_sightings');
        Schema::dropIfExists('lost_pet_alerts');
    }
};
