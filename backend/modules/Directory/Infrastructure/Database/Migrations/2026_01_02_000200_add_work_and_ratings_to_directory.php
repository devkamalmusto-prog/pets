<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array RATED = ['vet_profiles', 'organizations'];

    public function up(): void
    {
        foreach (self::RATED as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedInteger('rating_sum')->default(0);
                $table->unsignedInteger('ratings_count')->default(0);
                $table->boolean('takes_bookings')->default(false);
            });
        }
        Schema::table('organization_members', fn (Blueprint $table) => $table->jsonb('abilities')->nullable());
    }

    public function down(): void
    {
        Schema::table('organization_members', fn (Blueprint $table) => $table->dropColumn('abilities'));
        foreach (self::RATED as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['rating_sum', 'ratings_count', 'takes_bookings']));
        }
    }
};
