<?php

namespace KvEmsland\MixpostTeilen\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ein Instagram-Profil (z. B. @die.linke.lingen) mit der Telegram-Gruppe, die dafür zuständig ist. */
class Profile extends Model
{
    protected $table = 'kv_profiles';

    protected $fillable = ['name', 'handle', 'telegram_gruppe', 'vorwarnung_minuten', 'sort'];

    protected $casts = ['vorwarnung_minuten' => 'integer'];

    public static function sortiert(): Collection
    {
        if (! Schema::hasTable('kv_profiles')) {
            return collect();
        }

        return self::orderBy('sort')->orderBy('id')->get();
    }

    /** Für die Oberfläche: id, name, handle, Vorwarnzeit (Telegram-Gruppe nur auf der Profiles-Seite). */
    public function kurz(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'handle' => $this->handle,
            'reminder_minutes' => $this->vorwarnung_minuten,
        ];
    }

    /** Profile eines Beitrags, Hauptprofil zuerst. */
    public static function fuerPost(int $postId): Collection
    {
        if (! Schema::hasTable('kv_post_profiles')) {
            return collect();
        }

        return self::query()
            ->join('kv_post_profiles', 'kv_post_profiles.profile_id', '=', 'kv_profiles.id')
            ->where('kv_post_profiles.post_id', $postId)
            ->orderBy('kv_post_profiles.position')
            ->select('kv_profiles.*')
            ->get();
    }

    /** Speichert die Auswahl in der Reihenfolge der IDs (erste = Hauptprofil). */
    public static function syncPost(int $postId, array $profileIds): void
    {
        if (! Schema::hasTable('kv_post_profiles')) {
            return;
        }

        $gueltig = self::whereIn('id', $profileIds)->pluck('id')->all();
        $ids = array_values(array_filter(array_map('intval', $profileIds), fn ($id) => in_array($id, $gueltig, true)));

        DB::transaction(function () use ($postId, $ids) {
            DB::table('kv_post_profiles')->where('post_id', $postId)->delete();

            foreach (array_unique($ids) as $pos => $id) {
                DB::table('kv_post_profiles')->insert(['post_id' => $postId, 'profile_id' => $id, 'position' => $pos]);
            }
        });
    }
}
