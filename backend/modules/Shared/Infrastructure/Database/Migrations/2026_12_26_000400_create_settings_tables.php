<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Shared\Infrastructure\Database\PartialIndex;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('group', 40);
            $table->jsonb('values');
            $table->auditColumns();
        });
        PartialIndex::unique('settings', '"group"');

        Schema::create('edited_words', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('scope', 10);
            $table->string('key', 160);
            $table->jsonb('value');
            $table->auditColumns();
        });
        PartialIndex::unique('edited_words', 'scope', 'key');
    }

    public function down(): void
    {
        Schema::dropIfExists('edited_words');
        Schema::dropIfExists('settings');
    }
};
