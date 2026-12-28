<?php

namespace KvEmsland\MixpostTeilen\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Inovector\Mixpost\Models\Media;
use Throwable;

/**
 * Liest beim Hochladen ein paar Fakten aus einer Bild- oder Videodatei:
 * Breite, Höhe, geschätzte JPEG-Qualität, Farbprofil, Videolänge.
 * Gespeichert in mixpost_media.data → "kv". Welche Hinweise daraus folgen,
 * entscheidet die Oberfläche (hängt vom Format des Beitrags und der Reihenfolge ab).
 */
class MedienPruefung
{
    public const VERSION = 1;

    /** Fakten zu einem Medium – aus dem Cache in data.kv, sonst jetzt ermitteln und speichern. */
    public static function fakten(Media $media): ?array
    {
        $daten = self::daten($media);

        if (($daten['kv']['v'] ?? null) === self::VERSION) {
            return $daten['kv'];
        }

        $fakten = self::analysieren($media);

        if ($fakten !== null && $media->exists) {
            try {
                $daten['kv'] = $fakten;
                $media->forceFill(['data' => json_encode($daten)])->saveQuietly();
            } catch (Throwable $e) {
                // nur Cache – Fehler hier dürfen nichts kaputt machen
            }
        }

        return $fakten;
    }

    /** Beim Anlegen (Media::creating) gleich mitschreiben. */
    public static function beimAnlegen(Media $media): void
    {
        $fakten = self::analysieren($media);

        if ($fakten !== null) {
            $daten = self::daten($media);
            $daten['kv'] = $fakten;
            $media->setAttribute('data', json_encode($daten));
        }
    }

    protected static function daten(Media $media): array
    {
        $roh = $media->getAttributes()['data'] ?? null;
        if (is_array($roh)) {
            return $roh;
        }
        $wert = is_string($roh) ? json_decode($roh, true) : null;

        return is_array($wert) ? $wert : [];
    }

    protected static function pfad(Media $media): ?string
    {
        try {
            if (! $media->disk || $media->disk === 'external_media' || ! $media->path) {
                return null;
            }
            $pfad = Storage::disk($media->disk)->path($media->path);

            return is_file($pfad) ? $pfad : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function analysieren(Media $media): ?array
    {
        $pfad = self::pfad($media);
        if (! $pfad) {
            return null;
        }

        try {
            $mime = (string) $media->mime_type;

            if (str_starts_with($mime, 'video/')) {
                return self::video($pfad);
            }

            if (str_starts_with($mime, 'image/')) {
                return self::bild($pfad, $mime);
            }
        } catch (Throwable $e) {
            Log::info('[kv-teilen] Medienprüfung fehlgeschlagen: '.$e->getMessage(), ['media' => $media->id]);
        }

        return null;
    }

    /** Öffentlich für Tests: Fakten zu einer Bilddatei. */
    public static function bild(string $pfad, string $mime): ?array
    {
        $info = @getimagesize($pfad);
        if (! $info) {
            return null;
        }

        [$breite, $hoehe] = $info;
        $fakten = ['v' => self::VERSION, 'art' => 'bild', 'breite' => (int) $breite, 'hoehe' => (int) $hoehe,
            'format' => match ($info[2]) { IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif', default => $mime },
            'qualitaet' => null, 'profil' => null];

        // EXIF-Drehung: Hochkant-Fotos vom Handy sind oft quer gespeichert und nur markiert
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data($pfad);
            if (in_array((int) ($exif['Orientation'] ?? 1), [5, 6, 7, 8], true)) {
                [$fakten['breite'], $fakten['hoehe']] = [$fakten['hoehe'], $fakten['breite']];
            }
        }

        $kopf = (string) @file_get_contents($pfad, false, null, 0, 4 * 1024 * 1024);

        if ($fakten['format'] === 'jpeg') {
            [$fakten['qualitaet'], $icc] = self::jpeg($kopf);
            $fakten['profil'] = $icc !== null ? self::iccName($icc) : null;
        } elseif ($fakten['format'] === 'png') {
            $fakten['profil'] = self::pngProfil($kopf);
        }

        return $fakten;
    }

    /** @return array{0: ?int, 1: ?string} geschätzte Qualität (1–100) und ICC-Profil-Bytes */
    protected static function jpeg(string $d): array
    {
        $qualitaet = null;
        $icc = [];
        $i = 2;
        $n = strlen($d);

        while ($i + 4 <= $n) {
            if (ord($d[$i]) !== 0xFF) {
                break;
            }
            $marker = ord($d[$i + 1]);
            if ($marker === 0xD8 || ($marker >= 0xD0 && $marker <= 0xD7) || $marker === 0x01) {
                $i += 2;
                continue;
            }
            if ($marker === 0xDA || $marker === 0xD9) {
                break; // Bilddaten beginnen
            }
            $laenge = (ord($d[$i + 2]) << 8) | ord($d[$i + 3]);
            $segment = substr($d, $i + 4, $laenge - 2);

            if ($marker === 0xDB && $qualitaet === null) {
                $qualitaet = self::qualitaetAusDqt($segment);
            }
            if ($marker === 0xE2 && str_starts_with($segment, "ICC_PROFILE\0")) {
                $icc[ord($segment[12])] = substr($segment, 14);
            }
            $i += 2 + $laenge;
        }

        ksort($icc);

        return [$qualitaet, $icc ? implode('', $icc) : null];
    }

    /** Qualität aus der Luminanz-Quantisierungstabelle schätzen (IJG/libjpeg-Skala, wie Affinity, Photoshop, Canva). */
    protected static function qualitaetAusDqt(string $s): ?int
    {
        $standard = [16, 11, 10, 16, 24, 40, 51, 61, 12, 12, 14, 19, 26, 58, 60, 55, 14, 13, 16, 24, 40, 57, 69, 56,
            14, 17, 22, 29, 51, 87, 80, 62, 18, 22, 37, 56, 68, 109, 103, 77, 24, 35, 55, 64, 81, 104, 113, 92,
            49, 64, 78, 87, 103, 121, 120, 101, 72, 92, 95, 98, 112, 100, 103, 99];

        $p = 0;
        while ($p < strlen($s)) {
            $pq = ord($s[$p]) >> 4;
            $tq = ord($s[$p]) & 0x0F;
            $groesse = $pq ? 128 : 64;
            $tabelle = substr($s, $p + 1, $groesse);
            if (strlen($tabelle) < $groesse) {
                return null;
            }
            if ($tq === 0) {
                $summe = 0;
                for ($k = 0; $k < 64; $k++) {
                    $summe += $pq ? ((ord($tabelle[2 * $k]) << 8) | ord($tabelle[2 * $k + 1])) : ord($tabelle[$k]);
                }
                $skala = $summe * 100 / array_sum($standard);
                $q = $skala <= 100 ? (200 - $skala) / 2 : 5000 / $skala;

                return (int) max(1, min(100, round($q)));
            }
            $p += 1 + $groesse;
        }

        return null;
    }

    protected static function pngProfil(string $d): ?string
    {
        $p = 8;
        $n = strlen($d);
        while ($p + 8 <= $n) {
            $laenge = unpack('N', substr($d, $p, 4))[1];
            $typ = substr($d, $p + 4, 4);
            if ($typ === 'sRGB') {
                return 'sRGB';
            }
            if ($typ === 'iCCP') {
                $inhalt = substr($d, $p + 8, $laenge);
                $null = strpos($inhalt, "\0");
                $roh = $null !== false ? @gzuncompress(substr($inhalt, $null + 2)) : false;

                return $roh ? self::iccName($roh) : 'unknown';
            }
            if ($typ === 'IDAT' || $typ === 'IEND') {
                return null;
            }
            $p += 12 + $laenge;
        }

        return null;
    }

    /** Beschreibung („sRGB IEC61966-2.1“, „Display P3“ …) aus einem ICC-Profil. */
    public static function iccName(string $icc): string
    {
        if (strlen($icc) < 132) {
            return 'unknown';
        }
        $anzahl = unpack('N', substr($icc, 128, 4))[1];
        for ($k = 0; $k < min($anzahl, 100); $k++) {
            $eintrag = substr($icc, 132 + 12 * $k, 12);
            if (strlen($eintrag) < 12 || substr($eintrag, 0, 4) !== 'desc') {
                continue;
            }
            $start = unpack('N', substr($eintrag, 4, 4))[1];
            $tag = substr($icc, $start, unpack('N', substr($eintrag, 8, 4))[1]);
            $typ = substr($tag, 0, 4);
            if ($typ === 'desc') {
                $laenge = unpack('N', substr($tag, 8, 4))[1];

                return trim(substr($tag, 12, max(0, $laenge - 1))) ?: 'unknown';
            }
            if ($typ === 'mluc') {
                $versatz = unpack('N', substr($tag, 24, 4))[1];
                $laenge = unpack('N', substr($tag, 20, 4))[1];
                $text = @mb_convert_encoding(substr($tag, $versatz, $laenge), 'UTF-8', 'UTF-16BE');

                return trim((string) $text) ?: 'unknown';
            }
        }

        return 'unknown';
    }

    /** Videofakten per ffprobe (dasselbe Programm, das Mixpost für Video-Vorschaubilder nutzt). */
    public static function video(string $pfad): ?array
    {
        $ffprobe = (string) config('mixpost.ffprobe_path', '/usr/bin/ffprobe');
        if (! is_file($ffprobe)) {
            return null; // dann liest die Oberfläche die Maße im Browser
        }

        $ergebnis = Process::timeout(20)->run([$ffprobe, '-v', 'error', '-select_streams', 'v:0',
            '-show_entries', 'stream=width,height:stream_tags=rotate:stream_side_data=rotation:format=duration',
            '-of', 'json', $pfad]);

        if (! $ergebnis->successful()) {
            return null;
        }

        $j = json_decode($ergebnis->output(), true);
        $s = $j['streams'][0] ?? null;
        if (! $s || empty($s['width'])) {
            return null;
        }

        $drehung = (int) ($s['tags']['rotate'] ?? 0);
        foreach ($s['side_data_list'] ?? [] as $sd) {
            if (isset($sd['rotation'])) {
                $drehung = (int) $sd['rotation'];
            }
        }
        [$b, $h] = [(int) $s['width'], (int) $s['height']];
        if (abs($drehung) % 180 === 90) {
            [$b, $h] = [$h, $b];
        }

        return ['v' => self::VERSION, 'art' => 'video', 'breite' => $b, 'hoehe' => $h,
            'dauer' => isset($j['format']['duration']) ? round((float) $j['format']['duration'], 1) : null,
            'format' => 'video', 'qualitaet' => null, 'profil' => null];
    }
}
