<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inovector\Mixpost\Models\Media;
use Inovector\Mixpost\Models\Post;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Kommentar;
use KvEmsland\MixpostTeilen\Models\Profile;
use KvEmsland\MixpostTeilen\Support\Beitrag;
use KvEmsland\MixpostTeilen\Support\KommentarBilder;
use Symfony\Component\HttpFoundation\Response;

/**
 * Öffentlicher Nur-Lesen-Link zu einem Beitrag: Titel, Text, Bilder, Termin, Profile, Kommentare.
 * Ohne Login, ohne Bearbeiten, ohne Kommentieren. Projektdateien und Telegram-Gruppen bleiben verborgen.
 */
class OeffentlichController extends Controller
{
    protected function finde(string $uuid): Post
    {
        return Post::where('uuid', $uuid)->firstOrFail();
    }

    protected function link(?string $token): ?string
    {
        return $token ? route('kv.view', ['token' => $token]) : null;
    }

    /** Editor: aktuellen Link abfragen */
    public function status(string $post): JsonResponse
    {
        $p = $this->finde($post);

        return response()->json(['url' => $this->link(Beitragsstatus::where('post_id', $p->id)->value('public_token'))]);
    }

    /** Editor: Link anlegen (oder bestehenden zurückgeben) */
    public function anlegen(string $post): JsonResponse
    {
        $p = $this->finde($post);
        $status = Beitragsstatus::fuer($p->id);

        if (! $status->public_token) {
            $status->public_token = Str::random(32);
            $status->save();
        }

        return response()->json(['url' => $this->link($status->public_token)]);
    }

    /** Editor: Link abschalten – die alte Adresse zeigt danach nichts mehr */
    public function abschalten(string $post): JsonResponse
    {
        $p = $this->finde($post);
        Beitragsstatus::where('post_id', $p->id)->update(['public_token' => null]);

        return response()->json(['url' => null]);
    }

    /** Die öffentliche Seite */
    public function zeigen(string $token): Response
    {
        $status = Beitragsstatus::where('public_token', $token)->first();
        $post = $status ? Post::find($status->post_id) : null;

        abort_unless($post && strlen($token) >= 32, 404);

        $b = new Beitrag($post);

        $kommentare = Kommentar::where('post_id', $post->id)->orderBy('created_at')->get();
        $bilder = KommentarBilder::abgleichen($kommentare, $b->medien());

        // Kommentare zum ganzen Beitrag und zu inzwischen entfernten Bildern stehen unten in der Liste
        $vorhanden = $b->medien()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $unten = $kommentare->filter(fn ($k) => ! $k->media_id || ! in_array((int) $k->media_id, $vorhanden, true))
            ->map(function ($k) use ($bilder) {
                $k->bild_hinweis = $k->media_id ? KommentarBilder::entferntText($bilder[(int) $k->media_id] ?? null) : null;

                return $k;
            })->values();
        $zeit = fn ($k) => $k->created_at?->copy()->tz(Beitrag::zeitzone())->locale('de')->isoFormat('DD.MM.YYYY, HH:mm');

        $medien = $b->medien()->values()->map(fn (Media $m, int $i) => [
            'nr' => $i + 1,
            'name' => $m->name,
            'url' => $m->getUrl(),
            'thumb' => $m->getThumbUrl() ?: $m->getUrl(),
            'video' => $m->isVideo(),
            'kommentare' => $kommentare->where('media_id', $m->id)->values(),
        ]);

        $status = $post->isPublished() ? 'Gepostet' : ($post->scheduled_at ? 'Geplant' : 'Entwurf');

        $antwort = response()->view('kv-teilen::oeffentlich', [
            'titel' => $b->titel() ?: 'Beitrag',
            'text' => $b->text(),
            'termin' => $post->scheduled_at ? $b->terminText() : null,
            'status' => $status,
            'profile' => Profile::fuerPost($post->id),
            'medien' => $medien,
            'kommentare' => $unten,
            'anzahlKommentare' => $kommentare->count(),
            'zeit' => $zeit,
            'kalender' => $b->kalenderUrl(),
            'format' => $b->format(),
            'hashtags' => preg_match_all('/(^|\s)#[\p{L}\p{N}_]+/u', $b->text()),
        ]);

        // nicht in Suchmaschinen, nicht zwischenspeichern, keine Adresse an fremde Seiten weitergeben
        $antwort->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $antwort->headers->set('Cache-Control', 'private, no-store');
        $antwort->headers->set('Referrer-Policy', 'no-referrer');

        return $antwort;
    }
}
