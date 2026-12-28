<?php

namespace KvEmsland\MixpostTeilen\Commands;

use Illuminate\Console\Command;
use Inovector\Mixpost\Models\Media;
use KvEmsland\MixpostTeilen\Support\MedienPruefung;

/** Einmal nach dem Update: alle schon hochgeladenen Bilder/Videos auslesen (neue werden beim Hochladen geprüft). */
class MedienPruefen extends Command
{
    protected $signature = 'kv:medien-pruefen';

    protected $description = 'Maße, JPEG-Qualität und Farbprofil aller Medien auslesen (für die Hinweise im Editor)';

    public function handle(): int
    {
        $ok = 0;
        $ohne = 0;

        Media::query()->orderBy('id')->chunk(100, function ($medien) use (&$ok, &$ohne) {
            foreach ($medien as $m) {
                MedienPruefung::fakten($m) ? $ok++ : $ohne++;
            }
        });

        $this->info("Geprüft: {$ok}".($ohne ? ", ohne Ergebnis: {$ohne} (z. B. Video ohne ffprobe oder Datei fehlt)" : ''));

        return self::SUCCESS;
    }
}
