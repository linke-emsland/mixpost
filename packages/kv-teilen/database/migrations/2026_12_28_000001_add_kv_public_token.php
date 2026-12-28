<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kv_beitragsstatus', 'public_token')) {
            Schema::table('kv_beitragsstatus', function (Blueprint $table) {
                // Öffentlicher Nur-Lesen-Link /view/{token}; null = kein Link
                $table->string('public_token', 48)->nullable()->unique()->after('extern_id');
            });
        }
    }

    public function down(): void {}
};
