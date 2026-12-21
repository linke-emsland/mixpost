<?php

namespace KvEmsland\MixpostTeilen\Support;

use KvEmsland\MixpostTeilen\Models\Beitragsstatus;

/** Ein Cloud-Ordner pro Beitrag, z. B. "2027/2027-01-12 Genoss-innen-Abend Januar (fab9a6)". */
class ProjektOrdner
{
    public static function soll(Beitrag $b): string
    {
        $titel = Cloud::sicher($b->kurz(60));
        $kurzId = substr(str_replace('-', '', $b->post->uuid), 0, 6);
        $termin = $b->termin();

        return $termin
            ? $termin->format('Y').'/'.$termin->format('Y-m-d')." {$titel} ({$kurzId})"
            : "ohne-termin/{$titel} ({$kurzId})";
    }

    /**
     * Bringt den Ordner auf den aktuellen Namen (Titel/Termin geändert) und legt ihn bei Bedarf an.
     *
     * @return string|null Pfad des Ordners, null wenn es (noch) keinen gibt
     */
    public static function abgleichen(Beitrag $b, bool $anlegen = false): ?string
    {
        $status = Beitragsstatus::fuer($b->post->id);
        $soll = self::soll($b);
        $ist = $status->cloud_ordner;

        if ($ist && $ist !== $soll) {
            if (Cloud::existiert($ist)) {
                Cloud::verschieben($ist, $soll);
            } elseif (! $anlegen) {
                $status->update(['cloud_ordner' => null, 'cloud_anzahl' => 0]);

                return null;
            } else {
                Cloud::ordnerAnlegen($soll);
            }

            $status->update(['cloud_ordner' => $soll]);

            return $soll;
        }

        if (! $ist && $anlegen) {
            Cloud::ordnerAnlegen($soll);
            $status->update(['cloud_ordner' => $soll]);

            return $soll;
        }

        return $ist;
    }

    /** Dateien im Ordner (auch in Unterordnern) für die Oberfläche. */
    public static function dateien(string $ordner): array
    {
        $dateien = collect(Cloud::alles($ordner, 3))
            ->reject(fn ($e) => $e['ordner'])
            ->map(fn ($e) => self::fuerOberflaeche($e, $ordner))
            ->sortByDesc('geaendert')
            ->values()
            ->all();

        return $dateien;
    }

    public static function fuerOberflaeche(array $e, string $basis = ''): array
    {
        $rel = ltrim(substr($e['pfad'], strlen(trim($basis, '/'))), '/');

        return [
            'name' => $basis === '' ? $e['name'] : $rel,
            'pfad' => $e['pfad'],
            'groesse' => $e['groesse'],
            'geaendert' => $e['geaendert'] ? date(DATE_ATOM, $e['geaendert']) : null,
            'download' => Cloud::downloadLink($e['pfad']),
        ];
    }
}
