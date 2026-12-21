<?php

namespace KvEmsland\MixpostTeilen\Support;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Nextcloud-Freigabe per WebDAV. Mixpost schickt nur kleine Verwaltungsanfragen
 * (auflisten, Ordner anlegen, umbenennen, löschen) – nie Dateiinhalte.
 */
class Cloud
{
    public static function aktiv(): bool
    {
        return self::teile() !== null;
    }

    /** @return array{basis: string, token: string}|null */
    protected static function teile(): ?array
    {
        $url = trim((string) config('kv-teilen.cloud_share_url'));

        if (! preg_match('~^(https?://[^/]+(?:/[^/]+)*?)/(?:index\.php/)?s/([A-Za-z0-9]+)~', $url, $m)) {
            return null;
        }

        return ['basis' => $m[1], 'token' => $m[2]];
    }

    protected static function davBasis(): string
    {
        $t = self::teile() ?? throw new RuntimeException('KV_CLOUD_SHARE_URL fehlt oder ist kein Freigabe-Link (…/s/<token>).');

        return $t['basis'].'/public.php/dav/files/'.$t['token'];
    }

    protected static function kodiere(string $pfad): string
    {
        $pfad = trim($pfad, '/');

        return $pfad === '' ? '' : '/'.implode('/', array_map('rawurlencode', explode('/', $pfad)));
    }

    protected static function http(): PendingRequest
    {
        $http = Http::timeout(20);
        $passwort = (string) config('kv-teilen.cloud_passwort');

        return $passwort !== '' ? $http->withBasicAuth('anonymous', $passwort) : $http;
    }

    /** Ordner im Browser öffnen (zum Hochladen). */
    public static function ordnerLink(string $pfad): string
    {
        $t = self::teile();

        // Nextcloud erwartet ?dir=/2026/2026-12-30%20Titel%20%28b2e53b%29 – Schrägstriche bleiben stehen
        return $t['basis'].'/s/'.$t['token'].'?dir='.(self::kodiere($pfad) ?: '/');
    }

    /** Datei direkt aus der Cloud herunterladen. */
    public static function downloadLink(string $pfad): string
    {
        $t = self::teile();
        $ordner = '/'.trim(dirname('/'.trim($pfad, '/')), '/');

        return $t['basis'].'/s/'.$t['token'].'/download?path='.rawurlencode($ordner).'&files='.rawurlencode(basename($pfad));
    }

    /**
     * Inhalt eines Ordners (ohne den Ordner selbst).
     *
     * @return array<int, array{name: string, pfad: string, ordner: bool, groesse: int, geaendert: ?int}>
     */
    public static function liste(string $pfad = ''): array
    {
        return array_values(array_filter(
            self::propfind($pfad, 1),
            fn ($e) => trim($e['pfad'], '/') !== trim($pfad, '/')
        ));
    }

    /** Alles unterhalb eines Ordners, bis zu $tiefe Ebenen (Ordner und Dateien). */
    public static function alles(string $pfad = '', int $tiefe = 4): array
    {
        $erg = [];

        foreach (self::liste($pfad) as $e) {
            $erg[] = $e;
            if ($e['ordner'] && $tiefe > 1) {
                array_push($erg, ...self::alles($e['pfad'], $tiefe - 1));
            }
        }

        return $erg;
    }

    /** @return array{belegt: int, frei: ?int, prozent: ?float} */
    public static function speicher(): array
    {
        $wurzel = self::propfind('', 0)[0] ?? null;
        $belegt = (int) ($wurzel['belegt'] ?? 0);
        $frei = $wurzel['frei'] ?? null;

        return [
            'belegt' => $belegt,
            'frei' => $frei,
            'prozent' => $frei !== null && ($belegt + $frei) > 0 ? round($belegt / ($belegt + $frei) * 100, 1) : null,
        ];
    }

    public static function existiert(string $pfad): bool
    {
        return self::http()->withHeaders(['Depth' => '0'])->send('PROPFIND', self::davBasis().self::kodiere($pfad))->status() === 207;
    }

    /** Legt den Ordner samt fehlender Elternordner an. */
    public static function ordnerAnlegen(string $pfad): void
    {
        $aktuell = '';

        foreach (array_filter(explode('/', trim($pfad, '/'))) as $teil) {
            $aktuell .= '/'.$teil;
            $antwort = self::http()->send('MKCOL', self::davBasis().self::kodiere($aktuell));

            // 201 = angelegt, 405 = gibt es schon
            if (! in_array($antwort->status(), [201, 405], true)) {
                throw new RuntimeException("Ordner {$aktuell} konnte nicht angelegt werden (HTTP {$antwort->status()}).");
            }
        }
    }

    public static function verschieben(string $von, string $nach): void
    {
        $eltern = trim(dirname('/'.trim($nach, '/')), '/');
        if ($eltern !== '') {
            self::ordnerAnlegen($eltern);
        }

        $antwort = self::http()
            ->withHeaders(['Destination' => self::davBasis().self::kodiere($nach), 'Overwrite' => 'F'])
            ->send('MOVE', self::davBasis().self::kodiere($von));

        if (! in_array($antwort->status(), [201, 204], true)) {
            throw new RuntimeException("Verschieben nach {$nach} fehlgeschlagen (HTTP {$antwort->status()}).");
        }
    }

    public static function loeschen(string $pfad): void
    {
        if (trim($pfad, '/') === '') {
            throw new RuntimeException('Der Hauptordner wird nicht gelöscht.');
        }

        $antwort = self::http()->delete(self::davBasis().self::kodiere($pfad));

        if (! in_array($antwort->status(), [204, 404], true)) {
            throw new RuntimeException("Löschen von {$pfad} fehlgeschlagen (HTTP {$antwort->status()}).");
        }
    }

    /** Ordnername aus Titel/Text: nur Zeichen, die überall funktionieren. */
    public static function sicher(string $text, int $laenge = 60): string
    {
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'Ae', 'Ö' => 'Oe', 'Ü' => 'Ue', 'ß' => 'ss', '*' => '-', '/' => '-', '\\' => '-']);
        $text = preg_replace('/[^\p{L}\p{N} ._()-]+/u', '', $text);
        $text = trim(preg_replace('/\s+/', ' ', $text), ' .-');

        return Str::limit($text, $laenge, '') ?: 'Beitrag';
    }

    protected static function propfind(string $pfad, int $tiefe): array
    {
        $xml = '<?xml version="1.0"?><d:propfind xmlns:d="DAV:" xmlns:oc="http://owncloud.org/ns"><d:prop>'
            .'<d:getlastmodified/><d:getcontentlength/><d:resourcetype/><d:quota-used-bytes/><d:quota-available-bytes/><oc:size/>'
            .'</d:prop></d:propfind>';

        $antwort = self::http()
            ->withHeaders(['Depth' => (string) $tiefe])
            ->withBody($xml, 'application/xml')
            ->send('PROPFIND', self::davBasis().self::kodiere($pfad));

        if ($antwort->status() === 404) {
            return [];
        }

        if ($antwort->status() !== 207) {
            throw new RuntimeException("Cloud antwortet mit HTTP {$antwort->status()}.");
        }

        $dom = new DOMDocument;
        $dom->loadXML($antwort->body(), LIBXML_NONET);
        $x = new DOMXPath($dom);
        $x->registerNamespace('d', 'DAV:');
        $x->registerNamespace('oc', 'http://owncloud.org/ns');

        $prefix = parse_url(self::davBasis(), PHP_URL_PATH);
        $erg = [];

        foreach ($x->query('//d:response') as $r) {
            $href = rawurldecode($x->evaluate('string(d:href)', $r));
            $rel = trim(Str::after($href, $prefix), '/');
            $ordner = $x->query('.//d:resourcetype/d:collection', $r)->length > 0;
            $geaendert = strtotime($x->evaluate('string(.//d:getlastmodified)', $r)) ?: null;
            $frei = $x->evaluate('string(.//d:quota-available-bytes)', $r);

            $erg[] = [
                'name' => $rel === '' ? '' : basename($rel),
                'pfad' => $rel,
                'ordner' => $ordner,
                'groesse' => (int) ($ordner ? $x->evaluate('string(.//oc:size)', $r) : $x->evaluate('string(.//d:getcontentlength)', $r)),
                'geaendert' => $geaendert,
                'belegt' => (int) $x->evaluate('string(.//d:quota-used-bytes)', $r),
                'frei' => $frei !== '' && (int) $frei >= 0 ? (int) $frei : null,
            ];
        }

        return $erg;
    }
}
