<?php

namespace KvEmsland\MixpostTeilen\Models;

use Illuminate\Database\Eloquent\Model;

class Beitragsstatus extends Model
{
    protected $table = 'kv_beitragsstatus';

    protected $fillable = [
        'post_id', 'extern_id', 'public_token', 'titel', 'art', 'format', 'format_manuell', 'kalender_pfad', 'serie_id', 'serie_slot', 'serie_bearbeitet', 'vorwarnung_minuten', 'cloud_ordner', 'cloud_anzahl',
        'vorwarnung_fuer', 'termin_fuer', 'nachfrage_fuer', 'erledigt_at', 'erledigt_von',
    ];

    protected $casts = [
        'format_manuell' => 'boolean',
        'vorwarnung_fuer' => 'datetime',
        'termin_fuer' => 'datetime',
        'nachfrage_fuer' => 'datetime',
        'erledigt_at' => 'datetime',
        'serie_slot' => 'datetime',
        'serie_bearbeitet' => 'boolean',
    ];

    public static function fuer(int $postId): self
    {
        return self::firstOrCreate(['post_id' => $postId]);
    }
}
