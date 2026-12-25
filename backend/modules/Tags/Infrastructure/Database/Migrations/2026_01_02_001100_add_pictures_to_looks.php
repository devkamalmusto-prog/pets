<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array TABLES = ['qr_designs', 'print_orders'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->foreignUuid('picture_id')->nullable()->index()->constrained('media')->nullOnDelete();
                $table->foreignUuid('backdrop_id')->nullable()->index()->constrained('media')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('picture_id');
                $table->dropConstrainedForeignId('backdrop_id');
            });
        }
    }
};
