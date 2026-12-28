<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Support\Collection;
use Inovector\Mixpost\Models\Media;
use KvEmsland\MixpostTeilen\Models\Kommentar;

/**
 * Bild-Kommentare merken sich Nummer und Dateiname ihres Bildes, damit nach dem Entfernen
 * „Image 2 (removed) · bild-2.jpg“ dastehen kann statt nur „Removed image“.
 */
class KommentarBilder
{
    /**
     * Nummer/Name aller Kommentare zu noch vorhandenen Bildern auf den aktuellen Stand bringen
     * und für die Anzeige zurückgeben: [media_id => ['nr' => …, 'name' => …, 'vorhanden' => bool]].
     *
     * @param  Collection<int, Kommentar>  $kommentare
     * @param  Collection<int, Media>  $medien  Bilder des Beitrags in Reihenfolge
     */
    public static function abgleichen(Collection $kommentare, Collection $medien): array
    {
        $aktuell = [];
        foreach ($medien->values() as $i => $m) {
            $aktuell[(int) $m->id] = ['nr' => $i + 1, 'name' => $m->name, 'vorhanden' => true];
        }

        foreach ($kommentare as $k) {
            $id = (int) $k->media_id;
            if ($id && isset($aktuell[$id])) {
                $soll = $aktuell[$id];
                if ((int) $k->media_nr !== $soll['nr'] || $k->media_name !== $soll['name']) {
                    $k->forceFill(['media_nr' => $soll['nr'], 'media_name' => $soll['name']])->saveQuietly();
                }
            }
        }

        // Entfernte Bilder: gemerkte Angaben, bei alten Kommentaren den Namen aus der Media Library
        $fehlend = $kommentare
            ->filter(fn ($k) => $k->media_id && ! isset($aktuell[(int) $k->media_id]) && ! $k->media_name)
            ->pluck('media_id')->unique()->all();
        $namen = $fehlend ? Media::whereIn('id', $fehlend)->pluck('name', 'id')->all() : [];

        $ergebnis = $aktuell;
        foreach ($kommentare as $k) {
            $id = (int) $k->media_id;
            if ($id && ! isset($aktuell[$id]) && ! isset($ergebnis[$id])) {
                $ergebnis[$id] = [
                    'nr' => $k->media_nr ? (int) $k->media_nr : null,
                    'name' => $k->media_name ?: ($namen[$id] ?? null),
                    'vorhanden' => false,
                ];
            }
        }

        return $ergebnis;
    }

    /** Anzeigetext für ein entferntes Bild, z. B. „Bild 2 (entfernt) · bild-2.jpg“ */
    public static function entferntText(?array $info, string $bild = 'Bild', string $entfernt = 'entfernt'): string
    {
        $nr = $info['nr'] ?? null;
        $text = $bild.($nr ? ' '.$nr : '').' ('.$entfernt.')';

        return ! empty($info['name']) ? $text.' · '.$info['name'] : $text;
    }
}
