<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kv_profiles') && ! Schema::hasColumn('kv_profiles', 'vorwarnung_minuten')) {
            Schema::table('kv_profiles', function (Blueprint $table) {
                // Vorwarnzeit für Beiträge mit diesem Hauptprofil; null = Standard aus KV_VORWARNUNG_MINUTEN
                $table->unsignedInteger('vorwarnung_minuten')->nullable()->after('telegram_gruppe');
            });
        }
    }

    public function down(): void {}
};
