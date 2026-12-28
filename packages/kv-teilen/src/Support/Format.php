<?php

namespace KvEmsland\MixpostTeilen\Support;

/** Instagram-Format eines Beitrags: feed (Bild/Karussell), story, reel (ein Video). */
class Format
{
    public const ALLE = ['feed', 'story', 'reel'];

    /** Unbekanntes wird zu feed; Sharepic-Beiträge (Event/Serie) können kein Reel sein. */
    public static function normal(?string $format, bool $sharepic = false): string
    {
        $format = in_array($format, self::ALLE, true) ? $format : 'feed';

        return $sharepic && $format === 'reel' ? 'feed' : $format;
    }

    /** „der Beitrag“ / „die Story“ / „das Reel“ */
    public static function mitArtikel(string $format): string
    {
        return match ($format) {
            'story' => 'die Story',
            'reel' => 'das Reel',
            default => 'der Beitrag',
        };
    }

    /** „Beitrag“ / „Story“ / „Reel“ – für „Jetzt … posten“ */
    public static function wort(string $format): string
    {
        return match ($format) {
            'story' => 'Story',
            'reel' => 'Reel',
            default => '',
        };
    }
}
