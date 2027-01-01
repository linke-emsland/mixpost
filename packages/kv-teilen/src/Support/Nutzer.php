<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use KvEmsland\MixpostTeilen\Models\Hinweis;

/** Sprache, „zuletzt da“ und offene Pop-ups einer Person. */
class Nutzer
{
    public const SPRACHEN = ['de', 'en'];

    /** So viele ungesehene Pop-ups erscheinen höchstens, die älteren gelten dann als gesehen. */
    public const HOECHSTENS = 3;

    protected static ?bool $bereit = null;

    public static function bereit(): bool
    {
        return self::$bereit ??= Schema::hasTable('kv_nutzer') && Schema::hasTable('kv_hinweise');
    }

    public static function sprache(?Authenticatable $user): string
    {
        if (! $user || ! self::bereit()) {
            return 'de';
        }

        $wert = DB::table('kv_nutzer')->where('user_id', $user->getAuthIdentifier())->value('sprache');

        return in_array($wert, self::SPRACHEN, true) ? $wert : 'de';
    }

    public static function setzeSprache(Authenticatable $user, string $sprache): void
    {
        DB::table('kv_nutzer')->updateOrInsert(
            ['user_id' => $user->getAuthIdentifier()],
            ['sprache' => in_array($sprache, self::SPRACHEN, true) ? $sprache : 'de', 'updated_at' => now()]
        );
    }

    /** Höchstens alle 5 Minuten schreiben, nicht bei jedem Klick. */
    public static function warDa(Authenticatable $user): void
    {
        if (! self::bereit()) {
            return;
        }

        $id = $user->getAuthIdentifier();
        $zuletzt = DB::table('kv_nutzer')->where('user_id', $id)->value('zuletzt_da');

        if ($zuletzt && now()->diffInMinutes($zuletzt, true) < 5) {
            return;
        }

        DB::table('kv_nutzer')->updateOrInsert(['user_id' => $id], ['zuletzt_da' => now(), 'updated_at' => now()]);
    }

    public static function zuletztDa(array $userIds): array
    {
        if (! self::bereit()) {
            return [];
        }

        return DB::table('kv_nutzer')->whereIn('user_id', $userIds)->pluck('zuletzt_da', 'user_id')->all();
    }

    /** Pop-ups, die diese Person noch nicht gesehen hat – nur solche, die nach dem Anlegen ihres Kontos entstanden sind. */
    protected static function offeneAbfrage(Authenticatable $user)
    {
        $id = $user->getAuthIdentifier();

        return Hinweis::query()
            ->where('aktiv', true)
            ->when($user->created_at ?? null, fn ($q, $seit) => $q->where('created_at', '>=', $seit))
            ->whereNotIn('id', DB::table('kv_hinweis_gesehen')->where('user_id', $id)->select('hinweis_id'));
    }

    public static function offeneHinweise(?Authenticatable $user): array
    {
        if (! $user || ! self::bereit()) {
            return [];
        }

        return self::offeneAbfrage($user)
            ->orderByDesc('created_at')->orderByDesc('id')
            ->limit(self::HOECHSTENS)
            ->get(['id', 'titel', 'text', 'created_at'])
            ->map(fn (Hinweis $h) => [
                'id' => $h->id,
                'title' => $h->titel,
                'text' => $h->text,
                'date' => $h->created_at?->toDateString(),
            ])->all();
    }

    /** Beim Schließen: alle offenen gelten als gesehen, auch die älteren, die nicht mehr angezeigt wurden. */
    public static function alleGesehen(Authenticatable $user): void
    {
        $id = $user->getAuthIdentifier();

        $ids = self::offeneAbfrage($user)->pluck('id');

        DB::table('kv_hinweis_gesehen')->insertOrIgnore(
            $ids->map(fn ($h) => ['hinweis_id' => $h, 'user_id' => $id, 'gesehen_at' => now()])->all()
        );
    }
}
