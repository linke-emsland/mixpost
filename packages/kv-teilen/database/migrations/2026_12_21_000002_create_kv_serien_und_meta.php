<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kv_serien')) {
            Schema::create('kv_serien', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('titel_vorlage', 160)->nullable();     // z. B. "Termine {bereich} {monat}"
                $table->json('profile')->nullable();                 // Profil-IDs, erstes = Hauptprofil
                $table->json('tags')->nullable();                    // Mixpost-Tag-IDs
                $table->string('bereich', 60);                        // kv, lingen, ov-el-nord …
                $table->string('zeitraum', 10)->default('monat');    // monat | woche
                $table->string('bezug', 12)->default('naechster');   // aktuell | naechster
                $table->string('rhythmus', 12)->default('monatlich');// woechentlich | monatlich
                $table->unsignedTinyInteger('wochentag')->default(1); // 1 = Montag … 7 = Sonntag
                $table->tinyInteger('monatstag')->default(25);       // 1–28, 0 = letzter Tag
                $table->string('uhrzeit', 5)->default('18:00');
                $table->unsignedInteger('vorwarnung_minuten')->nullable(); // leer = Standard
                $table->unsignedSmallInteger('vorlauf_tage')->default(35);   // so weit im Voraus anlegen
                $table->boolean('aktiv')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('kv_beitragsstatus', function (Blueprint $table) {
            if (! Schema::hasColumn('kv_beitragsstatus', 'titel')) {
                $table->string('titel', 160)->nullable()->after('post_id');
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'art')) {
                $table->string('art', 12)->default('normal')->after('titel'); // normal | termin | serie
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'kalender_pfad')) {
                $table->string('kalender_pfad', 160)->nullable()->after('art'); // "32763" oder "lingen/2027-01"
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'serie_id')) {
                $table->unsignedBigInteger('serie_id')->nullable()->index()->after('kalender_pfad');
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'serie_slot')) {
                $table->timestamp('serie_slot')->nullable()->after('serie_id'); // ursprünglicher Termin der Serie
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'serie_bearbeitet')) {
                $table->boolean('serie_bearbeitet')->default(false)->after('serie_slot');
            }
            if (! Schema::hasColumn('kv_beitragsstatus', 'vorwarnung_minuten')) {
                $table->unsignedInteger('vorwarnung_minuten')->nullable()->after('serie_bearbeitet');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kv_serien');
    }
};
