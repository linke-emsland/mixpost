<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kv_beitragsstatus', 'format')) {
            Schema::table('kv_beitragsstatus', function (Blueprint $table) {
                // feed | story | reel; null = feed
                $table->string('format', 10)->nullable()->after('art');
                // true = von Hand gewählt → Mixpost stellt nicht mehr automatisch um
                $table->boolean('format_manuell')->default(false)->after('format');
            });
        }

        if (Schema::hasTable('kv_serien') && ! Schema::hasColumn('kv_serien', 'format')) {
            Schema::table('kv_serien', function (Blueprint $table) {
                $table->string('format', 10)->nullable()->after('bereich');
            });
        }
    }

    public function down(): void {}
};
