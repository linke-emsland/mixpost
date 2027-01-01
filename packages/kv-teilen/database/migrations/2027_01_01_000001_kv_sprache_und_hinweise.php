<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pro Person: Sprache der Oberfläche und wann sie Mixpost zuletzt geöffnet hat
        if (! Schema::hasTable('kv_nutzer')) {
            Schema::create('kv_nutzer', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->primary();
                $table->string('sprache', 2)->default('de');
                $table->timestamp('zuletzt_da')->nullable();
                $table->timestamps();
            });
        }

        // Pop-ups mit Neuigkeiten: von Updates mitgebracht (quelle = update) oder in der Admin-Konsole angelegt
        if (! Schema::hasTable('kv_hinweise')) {
            Schema::create('kv_hinweise', function (Blueprint $table) {
                $table->id();
                $table->string('schluessel', 80)->nullable()->unique(); // nur bei Update-Pop-ups, damit sie genau einmal entstehen
                $table->string('quelle', 10)->default('admin');
                $table->string('titel', 160);
                $table->text('text');
                $table->boolean('aktiv')->default(true);
                $table->unsignedBigInteger('erstellt_von')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kv_hinweis_gesehen')) {
            Schema::create('kv_hinweis_gesehen', function (Blueprint $table) {
                $table->unsignedBigInteger('hinweis_id');
                $table->unsignedBigInteger('user_id');
                $table->timestamp('gesehen_at')->nullable();
                $table->primary(['hinweis_id', 'user_id']);
                $table->index('user_id');
            });
        }

        // Pop-up zu diesem Update
        if (! DB::table('kv_hinweise')->where('schluessel', 'update-2027-01-deutsch')->exists()) {
            DB::table('kv_hinweise')->insert([
                'schluessel' => 'update-2027-01-deutsch',
                'quelle' => 'update',
                'titel' => 'Mixpost spricht jetzt Deutsch',
                'text' => "Die Oberfläche ist ab sofort auf Deutsch. Lieber Englisch? Das stellst du unter „Meine Einstellungen“ um.\n\nAußerdem ist die Liste unter Posts jetzt strukturierter sortiert und nicht mehr alles durcheinander 🙂",
                'aktiv' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
