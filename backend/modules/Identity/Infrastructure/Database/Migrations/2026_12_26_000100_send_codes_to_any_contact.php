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
        // Codes live fifteen minutes, so the few open ones are simply asked for again.
        DB::table('verification_codes')->delete();
        Schema::table('verification_codes', fn (Blueprint $table) => $table->string('sent_to', 160));
        DB::table('roles')->where('key', 'admin')->update(['permissions' => DB::raw("permissions || '[\"messaging.manage\"]'::jsonb")]);
    }

    public function down(): void
    {
        DB::table('roles')->where('key', 'admin')->update(['permissions' => DB::raw("permissions - 'messaging.manage'")]);
        Schema::table('verification_codes', fn (Blueprint $table) => $table->dropColumn('sent_to'));
    }
};
