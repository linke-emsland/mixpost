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
 * Läuft jede Minute. Schickt für Entwürfe mit Termin die Vorwarnung und die „Jetzt posten“-Nachricht.
 * Jede Nachricht geht pro Termin nur einmal raus; wird der Termin verschoben, wird neu erinnert.
 */
class Benachrichtigungen extends Command
{
    protected $signature = 'kv:benachrichtigungen';

    protected $description = 'Vorwarnungen und Termin-Nachrichten an n8n schicken';

    public function handle(): int
    {
        if (! N8n::aktiv()) {
            return self::SUCCESS;
        }

        $jetzt = now()->utc();
        $vorlauf = max(0, (int) config('kv-teilen.vorwarnung_minuten'));
        $nachholen = max(1, (int) config('kv-teilen.termin_nachholen_minuten'));

        // Serien können eine eigene, längere Vorwarnung haben – deshalb bis zu 14 Tage vorausschauen.
        $posts = Post::where('status', PostStatus::DRAFT->value)
            ->whereNotNull('scheduled_at')
            ->whereBetween('scheduled_at', [$jetzt->copy()->subMinutes($nachholen), $jetzt->copy()->addDays(14)])
            ->get();

        foreach ($posts as $post) {
            $status = Beitragsstatus::fuer($post->id);

            if ($status->erledigt_at) {
                continue;
            }

            $termin = $post->scheduled_at->copy()->utc();
            $b = new Beitrag($post);

            if ($termin->lte($jetzt)) {
                if (! $status->termin_fuer || ! $status->termin_fuer->eq($termin)) {
                    if (N8n::senden('termin', Texte::termin($b), $b)) {
                        $status->update(['termin_fuer' => $termin]);
                        $this->info("Termin: {$post->uuid}");
                    }
                }

                continue;
            }

            $eigener = $status->vorwarnung_minuten;
            $lead = $eigener !== null ? (int) $eigener : $vorlauf;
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
