<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kv_kommentare')) {
            Schema::create('kv_kommentare', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('mixpost_posts')->onDelete('cascade');
                $table->unsignedBigInteger('media_id')->nullable()->index(); // null = Kommentar zum ganzen Beitrag
                $table->string('name', 80);
                $table->text('text');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('kv_beitragsstatus')) {
            Schema::create('kv_beitragsstatus', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->unique()->constrained('mixpost_posts')->onDelete('cascade');
                // Für welchen Termin die Nachrichten verschickt wurden. Wird der Termin verschoben,
                // passen die Werte nicht mehr und es wird neu erinnert.
                $table->timestamp('vorwarnung_fuer')->nullable();
                $table->timestamp('termin_fuer')->nullable();
                $table->timestamp('erledigt_at')->nullable();
                $table->string('erledigt_von', 80)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kv_kommentare');
        Schema::dropIfExists('kv_beitragsstatus');
    }
};
