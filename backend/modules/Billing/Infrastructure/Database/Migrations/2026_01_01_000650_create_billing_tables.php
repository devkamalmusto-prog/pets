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
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->decimal('rate', 14, 4);
            $table->unsignedInteger('round_to')->default(1);
            $table->foreignUuid('created_by')->constrained('users');
            $table->auditColumns();
        });

        Schema::create('plans', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->jsonb('name');
            $table->jsonb('summary')->nullable();
            $table->jsonb('features')->nullable();
            $table->unsignedSmallInteger('pet_limit')->nullable();
            $table->unsignedSmallInteger('months')->default(1);
            $table->decimal('price_usd', 8, 2);
            $table->decimal('offer_usd', 8, 2)->nullable();
            $table->date('offer_ends_on')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });

        Schema::create('payment_methods', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->jsonb('name');
            $table->jsonb('instructions')->nullable();
            $table->string('icon', 40)->default('wallet');
            $table->boolean('needs_reference')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->auditColumns();
        });

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained();
            $table->foreignUuid('plan_id')->index()->constrained();
            $table->unsignedSmallInteger('pet_limit')->nullable();
            $table->unsignedSmallInteger('months');
            $table->boolean('is_free')->default(false);
            $table->string('status', 20)->default('pending');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestampTz('reminded_at')->nullable();
            $table->auditColumns();
            $table->index(['user_id', 'status', 'ends_on']);
        });
        DB::statement('CREATE UNIQUE INDEX subscriptions_one_free ON subscriptions (user_id) WHERE is_free');

        Schema::create('payments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->bigInteger('number')->generatedAs()->always()->unique();
            $table->foreignUuid('user_id')->index()->constrained();
            $table->uuidMorphs('payable');
            $table->jsonb('title');
            $table->decimal('list_usd', 10, 2);
            $table->decimal('amount_usd', 10, 2);
            $table->decimal('rate', 14, 4)->nullable();
            $table->decimal('amount_syp', 16, 2)->nullable();
            $table->foreignUuid('method_id')->index()->constrained('payment_methods');
            $table->string('reference', 80)->nullable();
            $table->foreignUuid('receipt_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('note', 300)->nullable();
            $table->foreignUuid('decided_by')->nullable()->constrained('users');
            $table->timestampTz('decided_at')->nullable();
            $table->auditColumns();
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['payments', 'subscriptions', 'payment_methods', 'plans', 'exchange_rates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
