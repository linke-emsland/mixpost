<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kv_beitragsstatus', function (Blueprint $table) {
            if (! Schema::hasColumn('kv_beitragsstatus', 'cloud_ordner')) {
                $table->string('cloud_ordner', 255)->nullable()->after('vorwarnung_minuten');
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'cloud_anzahl')) {
                $table->unsignedInteger('cloud_anzahl')->default(0)->after('cloud_ordner');
            }
        });
    }

    public function down(): void {}
};
