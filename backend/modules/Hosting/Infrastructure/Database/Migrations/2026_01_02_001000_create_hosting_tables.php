<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('host_profiles', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_open')->default(true);
            $table->string('about', 1000)->nullable();
            $table->jsonb('species')->default('[]');
            $table->jsonb('comforts')->default('[]');
            $table->unsignedSmallInteger('max_pets')->default(1);
            $table->unsignedInteger('price_per_day')->nullable();
            $table->addressColumns();
            $table->unsignedInteger('rating_sum')->default(0);
            $table->unsignedInteger('ratings_count')->default(0);
            $table->auditColumns();
            $table->index(['is_open', 'governorate_id']);
        });

        Schema::create('host_stays', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('owner_id')->index()->constrained('users');
            // Without a host it is an open call: anyone may offer to take the pet.
            $table->foreignUuid('host_id')->nullable()->index()->constrained('users');
            $table->uuid('call_id')->nullable()->index();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('message', 500)->nullable();
            $table->unsignedInteger('price_per_day')->nullable();
            $table->string('status', 20);
            $table->foreignUuid('governorate_id')->nullable()->constrained();
            $table->foreignUuid('city_id')->nullable()->constrained();
            $table->foreignUuid('care_stay_id')->nullable()->constrained('pet_care_stays')->nullOnDelete();
            $table->uuid('conversation_id')->nullable();
            $table->auditColumns();
        });
        DB::statement("CREATE INDEX host_stays_calls ON host_stays (id DESC) WHERE status = 'open' AND deleted_at IS NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('host_stays');
        Schema::dropIfExists('host_profiles');
    }
};
