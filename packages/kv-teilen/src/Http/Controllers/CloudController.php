<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inovector\Mixpost\Models\Post;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Support\Beitrag;
use KvEmsland\MixpostTeilen\Support\Cloud;
use KvEmsland\MixpostTeilen\Support\ProjektOrdner;
use Throwable;

/** Projektdateien in der Parteicloud. Nur Verwaltung – keine Datei läuft über diesen Server. */
class CloudController extends Controller
{
    protected function fehler(Throwable $e): JsonResponse
    {
        report($e);

        return response()->json(['message' => 'Cloud: '.$e->getMessage()], 502);
    }

    protected function beitrag(string $uuid): Beitrag
    {
        return new Beitrag(Post::where('uuid', $uuid)->firstOrFail());
    }

    /** Editor: Dateien des Beitrags */
    public function beitragDateien(string $post): JsonResponse
    {
        if (! Cloud::aktiv()) {
            return response()->json(['aktiv' => false]);
        }

        try {
            $b = $this->beitrag($post);
            $ordner = ProjektOrdner::abgleichen($b);
            $dateien = $ordner ? ProjektOrdner::dateien($ordner) : [];

            Beitragsstatus::fuer($b->post->id)->update(['cloud_anzahl' => count($dateien)]);

            return response()->json([
                'aktiv' => true,
                'ordner' => $ordner,
                'ordner_link' => $ordner ? Cloud::ordnerLink($ordner) : null,
                'dateien' => $dateien,
                'speicher' => Cloud::speicher(),
            ]);
        } catch (Throwable $e) {
            return $this->fehler($e);
        }
    }

    /** Editor: Ordner anlegen/umbenennen und Link zum Hochladen liefern */
    public function beitragOrdner(string $post): JsonResponse
    {
        try {
            $ordner = ProjektOrdner::abgleichen($this->beitrag($post), true);

            return response()->json(['ordner' => $ordner, 'ordner_link' => Cloud::ordnerLink($ordner)]);
        } catch (Throwable $e) {
            return $this->fehler($e);
        }
    }

    /** Editor: eine Datei des Beitrags löschen */
    public function beitragLoeschen(Request $request, string $post): JsonResponse
    {
        $pfad = (string) $request->validate(['pfad' => ['required', 'string', 'max:1000']])['pfad'];
        $status = Beitragsstatus::where('post_id', $this->beitrag($post)->post->id)->first();

        abort_unless($status?->cloud_ordner && Str::startsWith(trim($pfad, '/'), trim($status->cloud_ordner, '/').'/'), 422, 'File is not in this post\'s folder.');
        abort_if(str_contains($pfad, '..'), 422);

        try {
            Cloud::loeschen($pfad);
            $status->decrement('cloud_anzahl');

            return response()->json(['ok' => true]);
        } catch (Throwable $e) {
            return $this->fehler($e);
        }
    }

    /** Media Library → Cloud: alle Dateien zum Aufräumen */
    public function uebersicht(): JsonResponse
    {
        if (! Cloud::aktiv()) {
            return response()->json(['aktiv' => false]);
        }

        try {
            $alles = Cloud::alles('', 5);
            $stati = Beitragsstatus::whereNotNull('cloud_ordner')->get();
            $posts = Post::whereIn('id', $stati->pluck('post_id'))->get()->keyBy('id');

            $zuBeitrag = function (string $pfad) use ($stati, $posts) {
                foreach ($stati as $s) {
                    if (Str::startsWith($pfad.'/', trim($s->cloud_ordner, '/').'/')) {
                        $p = $posts->get($s->post_id);

                        return $p ? ['id' => $p->uuid, 'titel' => (new Beitrag($p))->kurz(60)] : null;
                    }
                }

                return null;
            };

            $dateien = collect($alles)->reject(fn ($e) => $e['ordner'])->map(fn ($e) => [
                ...ProjektOrdner::fuerOberflaeche($e),
                'name' => $e['name'],
                'ordner' => trim(dirname('/'.$e['pfad']), '/'),
                'ordner_link' => Cloud::ordnerLink(trim(dirname('/'.$e['pfad']), '/')),
                'beitrag' => $zuBeitrag($e['pfad']),
            ])->values();

            // Ordner ohne Dateien (auch nicht in Unterordnern)
            $leer = collect($alles)->filter(fn ($e) => $e['ordner'])
                ->filter(fn ($e) => ! $dateien->contains(fn ($d) => Str::startsWith($d['pfad'], $e['pfad'].'/')))
                ->pluck('pfad')->values();

            // Dateizahl je Beitrag für die 📎-Anzeige auffrischen
            foreach ($stati as $s) {
                $anzahl = $dateien->filter(fn ($d) => Str::startsWith($d['pfad'], trim($s->cloud_ordner, '/').'/'))->count();
                if ($anzahl !== (int) $s->cloud_anzahl) {
                    $s->update(['cloud_anzahl' => $anzahl]);
                }
            }

            return response()->json([
                'aktiv' => true,
                'dateien' => $dateien,
                'leere_ordner' => $leer,
                'speicher' => Cloud::speicher(),
                'wurzel_link' => Cloud::ordnerLink(''),
            ]);
        } catch (Throwable $e) {
            return $this->fehler($e);
        }
    }

    /** Media Library → Cloud: ausgewählte Dateien/Ordner löschen */
    public function loeschen(Request $request): JsonResponse
    {
        $pfade = $request->validate(['pfade' => ['required', 'array', 'max:500'], 'pfade.*' => ['string', 'max:1000']])['pfade'];

        $fehler = [];

        foreach ($pfade as $pfad) {
            if (trim($pfad, '/') === '' || str_contains($pfad, '..')) {
                continue;
            }

            try {
                Cloud::loeschen($pfad);
            } catch (Throwable $e) {
                $fehler[] = $pfad.': '.$e->getMessage();
            }
        }

        return response()->json(['ok' => empty($fehler), 'fehler' => $fehler], empty($fehler) ? 200 : 207);
    }
}
