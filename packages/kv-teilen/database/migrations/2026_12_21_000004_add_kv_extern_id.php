<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kv_beitragsstatus', 'extern_id')) {
            Schema::table('kv_beitragsstatus', function (Blueprint $table) {
                // Kennung aus n8n (z. B. "fraktionssitzung-lingen-2027-02") – verhindert doppelte Beiträge
                $table->string('extern_id', 120)->nullable()->unique()->after('post_id');
            });
        }
    }

    public function down(): void {}
};
