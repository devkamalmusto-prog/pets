<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medical_records', function (Blueprint $table): void {
            $table->string('advice', 1000)->nullable();
            // Printed on the prescription as a QR code, so a pharmacy can check it.
            $table->string('rx_code', 24)->nullable()->unique();
        });
        DB::statement("UPDATE medical_records SET rx_code = substr(md5(random()::text || id::text), 1, 20) WHERE jsonb_array_length(COALESCE(prescriptions, '[]')) > 0");
    }

    public function down(): void
    {
        Schema::table('medical_records', fn (Blueprint $table) => $table->dropColumn(['advice', 'rx_code']));
    }
};
