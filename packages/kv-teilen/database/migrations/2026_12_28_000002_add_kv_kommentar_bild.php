<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kv_kommentare', 'media_nr')) {
            Schema::table('kv_kommentare', function (Blueprint $table) {
                // zuletzt bekannte Nummer und Dateiname des Bildes – für „Image 2 (removed) · bild-2.jpg“
                $table->unsignedSmallInteger('media_nr')->nullable()->after('media_id');
                $table->string('media_name')->nullable()->after('media_nr');
            });
        }
    }

    public function down(): void {}
};
