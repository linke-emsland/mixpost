<?php

namespace KvEmsland\MixpostTeilen\Commands;

use Illuminate\Console\Command;
use KvEmsland\MixpostTeilen\Support\Cloud;
use KvEmsland\MixpostTeilen\Support\N8n;

/** Läuft wöchentlich: Ist die Cloud für Projektdateien fast voll, geht eine Nachricht in die Standardgruppe. */
class CloudPruefen extends Command
{
    protected $signature = 'kv:cloud-pruefen {--immer : Nachricht auch unter der Schwelle schicken (zum Testen)}';

    protected $description = 'Belegung der Cloud für Projektdateien prüfen';

    public function handle(): int
    {
        if (! Cloud::aktiv()) {
            $this->line('Keine Cloud eingerichtet (KV_CLOUD_SHARE_URL).');

            return self::SUCCESS;
        }

        $s = Cloud::speicher();
        $schwelle = (int) config('kv-teilen.cloud_warnung_prozent');

        $this->line("Belegt: {$s['belegt']} Byte, frei: ".($s['frei'] ?? '?').' Byte, '.($s['prozent'] ?? '?').' %');

        if ($s['prozent'] === null || ($s['prozent'] < $schwelle && ! $this->option('immer'))) {
            return self::SUCCESS;
        }

        $gb = fn ($b) => number_format($b / 1024 ** 3, 2, ',', '.').' GB';
        $gesamt = $s['belegt'] + (int) $s['frei'];

        $text = "☁️ Die Cloud für Projektdateien ist zu ".number_format($s['prozent'], 0, ',', '.')." % voll "
            ."({$gb($s['belegt'])} von {$gb($gesamt)}).\n"
            ."Bitte alte oder große Dateien löschen: Mixpost → Media Library → Cloud\n\n"
            .'👉 '.route('mixpost.media.index').'?tab=cloud';

        N8n::senden('cloud_voll', $text, null, ['speicher' => $s]);

        return self::SUCCESS;
    }
}
