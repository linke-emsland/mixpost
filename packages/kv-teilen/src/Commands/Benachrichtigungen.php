<?php

namespace KvEmsland\MixpostTeilen\Commands;

use Illuminate\Console\Command;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Models\Post;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Support\Beitrag;
use KvEmsland\MixpostTeilen\Support\N8n;
use KvEmsland\MixpostTeilen\Support\Texte;

/**
 * Läuft jede Minute, nur für „Scheduled“-Beiträge (Termin gesetzt, noch nicht als gepostet markiert):
 *   1. Vorwarnung   – KV_VORWARNUNG_MINUTEN (oder eigene Zeit des Beitrags) vor dem Termin
 *   2. Jetzt posten – zum Termin
 *   3. Nachfrage    – KV_NACHFRAGE_STUNDEN nach dem Termin: „Wurde der Beitrag gepostet?“
 * Jede Nachricht geht pro Termin nur einmal raus; wird der Termin verschoben, beginnt alles neu.
 */
class Benachrichtigungen extends Command
{
    protected $signature = 'kv:benachrichtigungen';

    protected $description = 'Vorwarnung, Termin-Nachricht und Nachfrage an n8n schicken';

    public function handle(): int
    {
        if (! N8n::aktiv()) {
            return self::SUCCESS;
        }

        $jetzt = now()->utc();
        $vorlauf = max(0, (int) config('kv-teilen.vorwarnung_minuten'));
        $nachholen = max(1, (int) config('kv-teilen.termin_nachholen_minuten'));
        $nachfrage = max(0, (int) config('kv-teilen.nachfrage_stunden')) * 60;

        // Serien können eine längere Vorwarnung haben (bis 14 Tage), die Nachfrage kommt erst Stunden danach
        $posts = Post::where('status', PostStatus::SCHEDULED->value)
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [
                $jetzt->copy()->subMinutes($nachfrage + $nachholen),
                $jetzt->copy()->addDays(14),
            ])
            ->whereDoesntHave('accounts')
            ->get();

        foreach ($posts as $post) {
            $status = Beitragsstatus::fuer($post->id);
            $termin = $post->scheduled_at->copy()->utc();
            $b = new Beitrag($post);

            // 3. Nachfrage
            if ($termin->lte($jetzt)) {
                $minutenDanach = (int) floor($termin->diffInSeconds($jetzt, true) / 60);

                if ($nachfrage > 0 && $minutenDanach >= $nachfrage && $minutenDanach <= $nachfrage + $nachholen
                    && (! $status->nachfrage_fuer || ! $status->nachfrage_fuer->eq($termin))) {
                    if (N8n::senden('nachfrage', Texte::nachfrage($b), $b)) {
                        $status->update(['nachfrage_fuer' => $termin]);
                        $this->info("Nachfrage: {$post->uuid}");
                    }
                }

                // 2. Jetzt posten
                if ($minutenDanach <= $nachholen && (! $status->termin_fuer || ! $status->termin_fuer->eq($termin))) {
                    if (N8n::senden('termin', Texte::termin($b), $b)) {
                        $status->update(['termin_fuer' => $termin]);
                        $this->info("Termin: {$post->uuid}");
                    }
                }

                continue;
            }

            // 1. Vorwarnung
            $lead = $status->vorwarnung_minuten !== null ? (int) $status->vorwarnung_minuten : $vorlauf;
            $rest = (int) ceil($jetzt->diffInSeconds($termin, true) / 60);

            if ($lead > 0 && $rest <= $lead && (! $status->vorwarnung_fuer || ! $status->vorwarnung_fuer->eq($termin))) {
                if (N8n::senden('vorwarnung', Texte::vorwarnung($b, $rest), $b)) {
                    $status->update(['vorwarnung_fuer' => $termin]);
                    $this->info("Vorwarnung: {$post->uuid}");
                }
            }
        }

        return self::SUCCESS;
    }
}
