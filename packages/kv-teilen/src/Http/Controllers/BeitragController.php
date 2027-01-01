<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Enums\PostScheduleStatus;
use Inovector\Mixpost\Enums\PostStatus;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Kommentar;
use KvEmsland\MixpostTeilen\Support\Beitrag;
use KvEmsland\MixpostTeilen\Support\N8n;
use KvEmsland\MixpostTeilen\Support\KommentarBilder;
use KvEmsland\MixpostTeilen\Support\Texte;

/** JSON-Endpunkte für den Mixpost-Editor (nur eingeloggt). */
class BeitragController extends Controller
{
    protected function finde(string $uuid): Post
    {
        return Post::where('uuid', $uuid)->firstOrFail();
    }

    protected function kommentarDaten(Kommentar $k, array $bilder = []): array
    {
        $info = $k->media_id ? ($bilder[(int) $k->media_id] ?? null) : null;

        return [
            'id' => $k->id,
            'media_id' => $k->media_id ? (int) $k->media_id : null,
            // zuletzt bekannte Nummer/Dateiname – für entfernte Bilder
            'media_nr' => $info['nr'] ?? ($k->media_nr ? (int) $k->media_nr : null),
            'media_name' => $info['name'] ?? $k->media_name,
            'name' => $k->name,
            'text' => $k->text,
            'zeit' => $k->created_at->tz(Beitrag::zeitzone())->format('d.m. H:i'),
            'eigener' => $k->user_id !== null && (int) $k->user_id === (int) auth()->id(),
        ];
    }

    /** Kommentare + Status in einem Rutsch. */
    public function show(string $post): JsonResponse
    {
        $p = $this->finde($post);
        $status = Beitragsstatus::where('post_id', $p->id)->first();

        $kommentare = Kommentar::where('post_id', $p->id)->orderBy('created_at')->get();
        $bilder = KommentarBilder::abgleichen($kommentare, (new Beitrag($p))->medien());

        return response()->json([
            'kommentare' => $kommentare->map(fn ($k) => $this->kommentarDaten($k, $bilder)),
            'gepostet' => $p->isPublished(),
            'gepostet_von' => $status?->erledigt_von,
            'n8n_aktiv' => N8n::aktiv(),
        ]);
    }

    public function kommentar(Request $request, string $post): JsonResponse
    {
        $p = $this->finde($post);

        $daten = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'media_id' => ['nullable', 'integer'],
            'gruppe' => ['nullable', 'boolean'],
        ]);

        $b = new Beitrag($p);

        $nr = null;
        $bildName = null;
        if (! empty($daten['media_id'])) {
            $medien = $b->medien()->values();
            $index = $medien->search(fn ($m) => (int) $m->id === (int) $daten['media_id']);
            abort_if($index === false, 422, 'Image does not belong to this post.');
            $nr = $index + 1;
            $bildName = $medien[$index]->name;
        }

        $k = Kommentar::create([
            'post_id' => $p->id,
            'media_id' => $daten['media_id'] ?? null,
            'media_nr' => $nr,
            'media_name' => $bildName,
            'user_id' => auth()->id(),
            'name' => (string) (auth()->user()->name ?? 'Unknown'),
            'text' => trim($daten['text']),
        ]);

        $gesendet = null;
        if (! empty($daten['gruppe'])) {
            $gesendet = N8n::senden('kommentar', Texte::kommentar($b, $k->name, $k->text), $b, ['von' => $k->name]);
        }

        return response()->json(['kommentar' => $this->kommentarDaten($k), 'gesendet' => $gesendet]);
    }

    public function kommentarLoeschen(string $post, int $kommentar): JsonResponse
    {
        $p = $this->finde($post);
        $k = Kommentar::where('post_id', $p->id)->findOrFail($kommentar);

        abort_unless((int) $k->user_id === (int) auth()->id(), 403, 'Only your own comments can be deleted.');

        $k->delete();

        return response()->json(['ok' => true]);
    }

    /** Button „Update group“. */
    public function update(Request $request, string $post): JsonResponse
    {
        $daten = $request->validate(['notiz' => ['nullable', 'string', 'max:1000']]);

        $b = new Beitrag($this->finde($post));
        $name = (string) (auth()->user()->name ?? '');

        $ok = N8n::senden('update', Texte::update($b, $name, trim($daten['notiz'] ?? '')), $b, ['von' => $name]);

        return response()->json(['ok' => $ok, 'message' => $ok ? 'Group has been notified.' : 'Could not reach n8n (see logs).'], $ok ? 200 : 502);
    }

    /** Button „Mark as posted“ / „Not posted“: verschiebt nach Published bzw. zurück nach Scheduled/Draft. */
    public function gepostet(Request $request, string $post): JsonResponse
    {
        $daten = $request->validate(['gepostet' => ['required', 'boolean']]);

        $p = $this->finde($post);
        $b = new Beitrag($p);
        $status = Beitragsstatus::fuer($p->id);
        $name = (string) (auth()->user()->name ?? '');

        if (! $daten['gepostet']) {
            $status->update(['erledigt_at' => null, 'erledigt_von' => null]);

            // Zurück aus „Published“ – die Status-Regel macht daraus Scheduled (mit Termin) oder Draft
            $p->status = PostStatus::DRAFT;
            $p->published_at = null;
            $p->schedule_status = PostScheduleStatus::PENDING;
            $p->save();

            return response()->json(['gepostet' => false]);
        }

        $status->update(['erledigt_at' => now(), 'erledigt_von' => $name ?: null]);
        $p->setPublished();

        N8n::senden('erledigt', Texte::erledigt($b, $name), $b, ['von' => $name]);

        return response()->json(['gepostet' => true, 'gepostet_von' => $name]);
    }

    /** Papierkorb im Editor: löschen wie in der Liste, danach zurück zur Post-Liste. */
    public function loeschen(string $post)
    {
        $this->finde($post)->delete();

        return redirect()->route('mixpost.posts.index', [], 303)->with('success', 'Post deleted');
    }
}
