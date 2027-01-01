<?php

namespace KvEmsland\MixpostTeilen\Models;

use Illuminate\Database\Eloquent\Model;

/** Pop-up mit Neuigkeiten, das jede Person genau einmal sieht. */
class Hinweis extends Model
{
    protected $table = 'kv_hinweise';

    protected $fillable = ['schluessel', 'quelle', 'titel', 'text', 'aktiv', 'erstellt_von'];

    protected $casts = ['aktiv' => 'boolean'];
}
