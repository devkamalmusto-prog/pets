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
        Schema::create('qr_designs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->jsonb('look');
            $table->boolean('is_main')->default(false);
            $table->auditColumns();
        });
        DB::statement('CREATE UNIQUE INDEX qr_designs_one_main ON qr_designs (pet_id) WHERE is_main AND deleted_at IS NULL');

        Schema::create('print_products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->jsonb('name');
            $table->jsonb('summary')->nullable();
            $table->string('icon', 40)->default('tag');
            $table->string('shape', 20);
            $table->decimal('price_usd', 8, 2);
            $table->decimal('offer_usd', 8, 2)->nullable();
            $table->date('offer_ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });

        Schema::create('print_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->index()->constrained();
            $table->foreignUuid('pet_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->index()->constrained('print_products');
            $table->jsonb('look');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->string('receiver', 80);
            $table->string('phone', 20);
            $table->foreignUuid('governorate_id')->constrained();
            $table->foreignUuid('city_id')->nullable()->constrained();
            $table->string('district', 80)->nullable();
            $table->string('address', 200)->nullable();
            $table->geography('location', 'point', 4326)->nullable();
            $table->string('notes', 300)->nullable();
            $table->string('status', 20)->default('waiting');
            $table->string('tracking', 120)->nullable();
            $table->auditColumns();
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['print_orders', 'print_products', 'qr_designs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
