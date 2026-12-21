<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('kv_beitragsstatus', 'nachfrage_fuer')) {
            Schema::table('kv_beitragsstatus', function (Blueprint $table) {
                $table->timestamp('nachfrage_fuer')->nullable()->after('termin_fuer'); // „Wurde gepostet?“ verschickt für diesen Termin
            });
        }

        // Einmalige Umstellung der vorhandenen Beiträge (nur solche ohne verbundene Konten):
        //   als gepostet markiert -> Published (2), mit Termin -> Scheduled (1), sonst Draft (0)
        $ohneKonten = fn ($q) => $q->whereNotIn('id', DB::table('mixpost_post_accounts')->select('post_id'));

        $gepostet = DB::table('kv_beitragsstatus')->whereNotNull('erledigt_at')->get(['post_id', 'erledigt_at']);
        foreach ($gepostet as $g) {
            DB::table('mixpost_posts')->where('id', $g->post_id)->where($ohneKonten)
                ->update(['status' => 2, 'schedule_status' => 2, 'published_at' => $g->erledigt_at]);
        }

        DB::table('mixpost_posts')->where($ohneKonten)->whereIn('status', [0, 1])
            ->whereNotNull('scheduled_at')->update(['status' => 1, 'schedule_status' => 0]);

        DB::table('mixpost_posts')->where($ohneKonten)->whereIn('status', [0, 1])
            ->whereNull('scheduled_at')->update(['status' => 0, 'schedule_status' => 0]);
    }

    public function down(): void {}
};
