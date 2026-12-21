<?php

namespace KvEmsland\MixpostTeilen\Support;

use Carbon\CarbonInterface;

/** Adressen im Sharepic-Tool (linke-calendar, /insta). */
class Kalender
{
    const MONATE = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    public static function basis(): string
    {
        return (string) config('kv-teilen.kalender_url');
    }

    public static function url(?string $pfad): ?string
    {
        $pfad = trim((string) $pfad, '/ ');

        return $pfad === '' ? null : self::basis().'/insta/'.$pfad;
    }

    /** Aus "32763", "https://…/events/32763" oder "…/insta/32763" wird "32763". */
    public static function eventId(?string $eingabe): ?string
    {
        $eingabe = trim((string) $eingabe);

        if ($eingabe === '') {
            return null;
        }

        if (preg_match('/^\d+$/', $eingabe)) {
            return $eingabe;
        }

        if (preg_match('~(?:/events?/|/insta/)(\d+)~', $eingabe, $m)) {
            return $m[1];
        }

        return preg_match_all('/\d{3,}/', $eingabe, $m) === 1 ? $m[0][0] : null;
    }

    public static function bereichName(string $bereich): string
    {
        return config('kv-teilen.kalender_bereiche')[$bereich] ?? $bereich;
    }

    /**
     * Zeitraum für einen Termin der Serie.
     *
     * @return array{wert: string, name: string} z. B. ['wert' => '2027-01', 'name' => 'Januar 2027']
     */
    public static function zeitraum(CarbonInterface $tag, string $art, string $bezug): array
    {
        $tag = $tag->copy();

        if ($art === 'woche') {
            if ($bezug === 'naechster') {
                $tag = $tag->addWeek();
            }

            $montag = $tag->copy()->startOfWeek(CarbonInterface::MONDAY);

            return [
                'wert' => sprintf('%d-W%02d', $montag->isoWeekYear, $montag->isoWeek),
                'name' => 'KW '.$montag->isoWeek,
            ];
        }

        $monat = $tag->copy()->startOfMonth();

        if ($bezug === 'naechster') {
            $monat = $monat->addMonthNoOverflow();
        }

        return [
            'wert' => $monat->format('Y-m'),
            'name' => self::MONATE[$monat->month - 1].' '.$monat->year,
        ];
    }
}
