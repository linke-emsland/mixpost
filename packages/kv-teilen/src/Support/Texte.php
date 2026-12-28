<?php

namespace KvEmsland\MixpostTeilen\Support;

/** Die Nachrichtentexte an einer Stelle, damit sie leicht anzupassen sind. */
class Texte
{
    public static function update(Beitrag $b, string $name, string $notiz): string
    {
        return trim(
            "🔄 Update zum Beitrag „{$b->kurz()}“\n".
            "Termin: {$b->terminText()}\n".
            ($notiz !== '' ? "\n{$notiz}\n" : '').
            ($name !== '' ? "\n– {$name}\n" : '').
            "\n👉 {$b->link()}"
        );
    }

    /** „1 Minute“, „45 Minuten“, „1 Stunde“, „2 Stunden 30 Minuten“, „2 Tage“ … */
    public static function dauer(int $minuten): string
    {
        $minuten = max(1, $minuten);

        if ($minuten >= 2 * 24 * 60) {
            return round($minuten / 1440).' Tage';
        }

        if ($minuten < 60) {
            return $minuten === 1 ? '1 Minute' : "{$minuten} Minuten";
        }

        $h = intdiv($minuten, 60);
        $m = $minuten % 60;
        $text = $h === 1 ? '1 Stunde' : "{$h} Stunden";

        return $m ? "{$text} {$m} Minuten" : $text;
    }

    /** $minuten = tatsächliche Zeit bis zum Termin */
    public static function vorwarnung(Beitrag $b, int $minuten): string
    {
        return "⏰ In ".self::dauer($minuten)." soll ".Format::mitArtikel($b->format())." „{$b->kurz()}“ online gehen ({$b->terminText()}).\n\n👉 {$b->link()}";
    }

    public static function termin(Beitrag $b): string
    {
        $profile = $b->profile();
        $collab = $profile->count() > 1
            ? "\nCollab mit: ".$profile->skip(1)->map(fn ($p) => '@'.$p->handle)->implode(' ')."\n"
            : '';
        $auf = $profile->isNotEmpty() ? ' auf @'.$profile->first()->handle : '';

        $wie = $b->art() === 'normal'
            ? 'In Mixpost auf „Share now“ klicken.'
            : 'In Mixpost öffnen – die Sharepics kommen aus dem Kalender-Tool.';
        if ($b->format() === 'story') {
            $wie .= ' Beim Teilen „Instagram Stories“ wählen.';
        }
        $was = Format::wort($b->format());

        return "📣 Jetzt ".($was !== '' ? $was.' ' : '')."posten{$auf}: „{$b->kurz()}“\n{$collab}{$wie}\n\n👉 {$b->link()}";
    }

    public static function nachfrage(Beitrag $b): string
    {
        $auf = ($p = $b->profile()->first()) ? ' auf @'.$p->handle : '';

        return "❓ Wurde ".Format::mitArtikel($b->format())." „{$b->kurz()}“{$auf} tatsächlich gepostet?\n".
            "Termin war {$b->terminText()}.\n\n".
            "Wenn ja: bitte in Mixpost auf „Mark as posted“ klicken. Wenn nicht: jetzt nachholen oder den Termin verschieben.\n\n".
            "👉 {$b->link()}";
    }

    public static function erledigt(Beitrag $b, string $name): string
    {
        return "✅ „{$b->kurz()}“ ist gepostet".($name !== '' ? " (von {$name})" : '').'.';
    }

    public static function kommentar(Beitrag $b, string $name, string $text): string
    {
        return "💬 {$name} zu „{$b->kurz()}“:\n{$text}\n\n👉 {$b->link()}";
    }
}
