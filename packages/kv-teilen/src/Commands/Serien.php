<?php

namespace KvEmsland\MixpostTeilen\Commands;

use Illuminate\Console\Command;
use KvEmsland\MixpostTeilen\Models\Serie;
use KvEmsland\MixpostTeilen\Support\SerienPlaner;

/** Läuft stündlich: legt für alle aktiven Serien die Beiträge der nächsten Wochen an. */
class Serien extends Command
{
    protected $signature = 'kv:serien';

    protected $description = 'Beiträge für regelmäßige Serien anlegen';

    public function handle(): int
    {
        foreach (Serie::where('aktiv', true)->get() as $serie) {
            $neu = SerienPlaner::planen($serie);
            if ($neu) {
                $this->info("{$serie->name}: {$neu} neu");
            }
        }

        return self::SUCCESS;
    }
}
