<?php

namespace KvEmsland\MixpostTeilen\Models;

use Illuminate\Database\Eloquent\Model;

class Kommentar extends Model
{
    protected $table = 'kv_kommentare';

    protected $fillable = ['post_id', 'media_id', 'media_nr', 'media_name', 'user_id', 'name', 'text'];
}
