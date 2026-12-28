<?php

namespace KvEmsland\MixpostTeilen\Models;

use Illuminate\Database\Eloquent\Model;

/** Ein regelmäßiger Beitrag, z. B. „jeden 25. die Termine Lingen für den nächsten Monat“. */
class Serie extends Model
{
    protected $table = 'kv_serien';

    protected $fillable = [
        'name', 'titel_vorlage', 'profile', 'tags', 'bereich', 'format', 'zeitraum', 'bezug', 'rhythmus',
        'wochentag', 'monatstag', 'uhrzeit', 'vorwarnung_minuten', 'vorlauf_tage', 'aktiv',
    ];

    protected $casts = [
        'profile' => 'array',
        'tags' => 'array',
        'aktiv' => 'boolean',
        'wochentag' => 'integer',
        'monatstag' => 'integer',
        'vorwarnung_minuten' => 'integer',
        'vorlauf_tage' => 'integer',
    ];
}
