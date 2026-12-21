<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kv_profiles')) {
            Schema::create('kv_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('handle', 80); // Instagram-Handle ohne @
                $table->string('telegram_gruppe', 80)->nullable(); // leer = Standardgruppe aus KV_TELEGRAM_GRUPPE
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();
            });

            $jetzt = now();
            $start = [
                ['Die Linke Emsland', 'dielinkeemsland'],
                ['Die Linke Lingen', 'die.linke.lingen'],
                ['Die Linke Meppen', 'die.linke.meppen'],
                ['Die Linke Haren', 'die.linke.haren'],
                ['Die Linke Papenburg', 'die.linke.papenburg'],
                ['Die Linke Kreistag Emsland', 'die.linke.kreistag.emsland'],
            ];

            foreach ($start as $i => [$name, $handle]) {
                DB::table('kv_profiles')->insert([
                    'name' => $name, 'handle' => $handle, 'sort' => $i,
                    'created_at' => $jetzt, 'updated_at' => $jetzt,
                ]);
            }
        }

        if (! Schema::hasTable('kv_post_profiles')) {
            Schema::create('kv_post_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('mixpost_posts')->onDelete('cascade');
                $table->foreignId('profile_id')->constrained('kv_profiles')->onDelete('cascade');
                $table->unsignedInteger('position')->default(0); // 0 = Hauptprofil
                $table->unique(['post_id', 'profile_id']);
            });
        }

        if (Schema::hasTable('kv_kommentare') && ! Schema::hasColumn('kv_kommentare', 'user_id')) {
            Schema::table('kv_kommentare', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('media_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kv_post_profiles');
        Schema::dropIfExists('kv_profiles');
    }
};
