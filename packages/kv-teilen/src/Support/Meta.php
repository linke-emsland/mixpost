<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Support\Facades\Schema;
use Inovector\Mixpost\Models\Post;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Profile;
use KvEmsland\MixpostTeilen\Models\Serie;

/** Verbindung zwischen Mixpost-Beitrag und den KV-Daten (Titel, Art, Profile, Status). */
class Meta
{
    protected static ?bool $bereit = null;

    public static function bereit(): bool
    {
        return self::$bereit ??= Schema::hasTable('kv_beitragsstatus') && Schema::hasColumn('kv_beitragsstatus', 'art');
    }

    /** Für PostResource (Liste, Kalender, Editor). */
    public static function fuerPost(Post $post): array
    {
        $leer = ['title' => null, 'type' => 'normal', 'calendar_path' => null, 'calendar_url' => null,
            'series' => null, 'posted' => false, 'profiles' => [], 'reminder_minutes' => null,
            'format' => 'feed', 'format_manual' => false];

        if (! self::bereit()) {
            return $leer;
        }

        $status = Beitragsstatus::where('post_id', $post->id)->first();

        return [
            'title' => $status?->titel,
            'type' => $status?->art ?: 'normal',
            'calendar_path' => $status?->kalender_pfad,
            'calendar_url' => Kalender::url($status?->kalender_pfad),
            'series' => $status?->serie_id ? Serie::whereKey($status->serie_id)->value('name') : null,
            'posted' => $post->isPublished(),
            'cloud_files' => (int) ($status?->cloud_anzahl ?? 0),
            'profiles' => Profile::fuerPost($post->id)->map->kurz()->values()->all(),
            // eigene Vorwarnzeit (Serie/API); null = Hauptprofil bzw. Standard
            'reminder_minutes' => $status?->vorwarnung_minuten,
            'format' => Format::normal($status?->format, ($status?->art ?: 'normal') !== 'normal'),
            'format_manual' => (bool) ($status?->format_manuell ?? false),
        ];
    }

    /** Aus dem Editor-Formular speichern (StorePost / UpdatePost). */
    public static function ausFormular(Post $post, array $eingabe, bool $update): void
    {
        if (array_key_exists('profiles', $eingabe) && is_array($eingabe['profiles'])) {
            Profile::syncPost($post->id, $eingabe['profiles']);
        }

        if (! self::bereit() || ! isset($eingabe['kv']) || ! is_array($eingabe['kv'])) {
            return;
        }

        $kv = $eingabe['kv'];
        $status = Beitragsstatus::fuer($post->id);
        $daten = [];

        if (array_key_exists('title', $kv)) {
            $daten['titel'] = mb_substr(trim((string) $kv['title']), 0, 160) ?: null;
        }

        if (! $update && in_array($kv['type'] ?? null, ['normal', 'termin'], true)) {
            $daten['art'] = $kv['type'];
        }

        if (($daten['art'] ?? $status->art) === 'termin' && array_key_exists('event', $kv)) {
            $daten['kalender_pfad'] = Kalender::eventId((string) $kv['event']);
        }

        if (array_key_exists('format', $kv) && $kv['format'] !== null) {
            $art = $daten['art'] ?? ($status->art ?: 'normal');
            $daten['format'] = Format::normal((string) $kv['format'], $art !== 'normal');
            $daten['format_manuell'] = (bool) ($kv['format_manual'] ?? false);
        }

        if ($update && $status->serie_id) {
            $daten['serie_bearbeitet'] = true;
        }

        if ($daten) {
            $status->update($daten);
        }
    }
}
