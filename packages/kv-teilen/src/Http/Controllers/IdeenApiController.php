<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\Tag;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Kommentar;
use KvEmsland\MixpostTeilen\Models\Profile;
use KvEmsland\MixpostTeilen\Support\Beitrag;
use KvEmsland\MixpostTeilen\Support\Format;
use KvEmsland\MixpostTeilen\Support\Kalender;
use Throwable;

/**
 * API für n8n. Alle Aufrufe mit Header  Authorization: Bearer <KV_API_TOKEN>
 *
 * POST  /api/kv/ideen                 Beitrag anlegen (gibt es extern_id schon: aktualisieren)
 * GET   /api/kv/beitraege/{id}        Beitrag lesen        – {id} = Mixpost-ID (uuid) oder extern_id
 * PATCH /api/kv/beitraege/{id}        Beitrag ändern       – nur die mitgeschickten Felder
 *
 * Felder (alle optional außer text bei regulären Beiträgen):
 *   art               "normal" (Standard) | "termin" (Event post, Sharepics aus dem Kalender-Tool)
 *   format            "feed" (Standard) | "story" | "reel" (ein Video; nicht bei art = termin)
 *   event             Zetkin-ID oder -Link (bei art = termin)
 *   text              Beitragstext (Pflicht bei art = normal beim Anlegen)
 *   titel             interner Titel
 *   termin            Due date, z. B. "2027-02-06 18:00" (Zeitzone aus den Mixpost-Einstellungen); "" = entfernen
 *   profile           ["die.linke.lingen", …]  erstes = Hauptprofil (bestimmt die Telegram-Gruppe)
 *   tags              ["Idee", …]   beim Anlegen Standard: KV_IDEEN_TAG; beim Ändern ersetzt
 *   vorwarnung_minuten  eigene Vorwarnzeit für diesen Beitrag; null = Standard
 *   notiz, name       wird als Kommentar angehängt
 *   extern_id         eigene Kennung (z. B. "fraktionssitzung-lingen-2027-02") – schützt vor Doppelten
 */
class IdeenApiController extends Controller
{
    protected function regeln(bool $neu, ?string $art): array
    {
        return [
            'art' => ['nullable', Rule::in(['normal', 'termin'])],
            'event' => ['nullable', 'string', 'max:255'],
            'format' => ['nullable', Rule::in(Format::ALLE)],
            'text' => [$neu && $art !== 'termin' ? 'required' : 'nullable', 'string', 'max:5000'],
            'titel' => ['nullable', 'string', 'max:160'],
            'termin' => ['nullable', 'string', 'max:40'],
            'name' => ['nullable', 'string', 'max:80'],
            'notiz' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:60'],
            'profile' => ['nullable', 'array', 'max:10'],
            'profile.*' => ['string', 'max:80'],
            'vorwarnung_minuten' => ['nullable', 'integer', 'min:0', 'max:20160'],
            'extern_id' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9._:-]+$/'],
        ];
    }

    protected function finde(string $id): ?Post
    {
        if (Str::isUuid($id) && $post = Post::where('uuid', $id)->first()) {
            return $post;
        }

        $status = Beitragsstatus::where('extern_id', $id)->first();

        return $status ? Post::find($status->post_id) : null;
    }

    protected function antwort(Post $post, int $code, bool $neu): JsonResponse
    {
        $b = new Beitrag($post->fresh());

        return response()->json(['ok' => true, 'neu' => $neu, 'extern_id' => $b->status()?->extern_id] + $b->alsArray(), $code);
    }

    /** POST /api/kv/ideen */
    public function store(Request $request): JsonResponse
    {
        $vorhanden = $request->filled('extern_id') ? $this->finde((string) $request->input('extern_id')) : null;

        if ($vorhanden) {
            return $this->speichern($request, $vorhanden);
        }

        return $this->speichern($request, null);
    }

    /** GET /api/kv/beitraege/{id} */
    public function show(string $id): JsonResponse
    {
        $post = $this->finde($id);

        return $post
            ? $this->antwort($post, 200, false)
            : response()->json(['ok' => false, 'fehler' => 'Beitrag nicht gefunden.'], 404);
    }

    /** PATCH /api/kv/beitraege/{id} */
    public function update(Request $request, string $id): JsonResponse
    {
        $post = $this->finde($id);

        return $post
            ? $this->speichern($request, $post)
            : response()->json(['ok' => false, 'fehler' => 'Beitrag nicht gefunden.'], 404);
    }

    protected function speichern(Request $request, ?Post $post): JsonResponse
    {
        $neu = $post === null;
        $artVorher = $post ? (Beitragsstatus::where('post_id', $post->id)->value('art') ?: 'normal') : null;
        $art = $request->input('art') ?: ($artVorher ?? 'normal');

        $daten = $request->validate($this->regeln($neu, $art));

        // Termin
        $terminGesetzt = $request->has('termin');
        $termin = null;
        if (! empty($daten['termin'])) {
            try {
                $termin = Carbon::parse($daten['termin'], Beitrag::zeitzone())->utc();
            } catch (Throwable) {
                return response()->json(['ok' => false, 'fehler' => 'termin nicht lesbar, z. B. "2027-02-06 18:00"'], 422);
            }
        }

        // Event
        $eventPfad = null;
        if ($art === 'termin' && ! empty($daten['event'])) {
            $eventPfad = Kalender::eventId($daten['event']);
            if (! $eventPfad) {
                return response()->json(['ok' => false, 'fehler' => 'event: keine Zetkin-ID erkannt.'], 422);
            }
        }

        if ($art !== 'normal' && ($daten['format'] ?? null) === 'reel') {
            return response()->json(['ok' => false, 'fehler' => 'Event posts können kein Reel sein (Sharepics).'], 422);
        }

        if (! empty($daten['extern_id'])) {
            $belegt = Beitragsstatus::where('extern_id', $daten['extern_id'])->when($post, fn ($q) => $q->where('post_id', '!=', $post->id))->exists();
            if ($belegt) {
                return response()->json(['ok' => false, 'fehler' => 'extern_id gehört schon zu einem anderen Beitrag.'], 409);
            }
        }

        $post = DB::transaction(function () use ($post, $neu, $daten, $art, $termin, $terminGesetzt, $eventPfad, $request) {
            if ($neu) {
                $post = Post::create(['status' => PostStatus::DRAFT, 'scheduled_at' => $termin]);
                $post->versions()->create([
                    'account_id' => 0,
                    'is_original' => true,
                    'content' => [['body' => '', 'media' => []]],
                ]);
            } elseif ($terminGesetzt) {
                $post->update(['scheduled_at' => $termin]);
            }

            // Text (nur wenn mitgeschickt) – Mixpost speichert ihn als <div>-Zeilen wie der Editor
            if (array_key_exists('text', $daten) && $daten['text'] !== null) {
                $body = collect(preg_split('/\r\n|\r|\n/', trim($daten['text'])))
                    ->map(fn ($zeile) => $zeile === '' ? '<div></div>' : '<div>'.e($zeile).'</div>')
                    ->implode('');

                $version = $post->versions()->where('is_original', true)->first() ?? $post->versions()->first();
                $content = $version->content;
                $content[0] = ['body' => $body, 'media' => $content[0]['media'] ?? []];
                $version->update(['content' => $content]);
            }

            // Labels: beim Anlegen Standard-Tag, beim Ändern nur wenn mitgeschickt
            if ($neu || $request->has('tags')) {
                $namen = $neu && ! $request->has('tags') ? [config('kv-teilen.ideen_tag')] : ($daten['tags'] ?? []);
                $ids = collect($namen)->map(fn ($n) => trim((string) $n))->filter()
                    ->map(fn ($n) => Tag::firstOrCreate(['name' => $n], ['hex_color' => 'b91c1c'])->id)->all();
                $post->tags()->sync($ids);
            }

            if ($request->has('profile')) {
                $handles = array_map(fn ($h) => ltrim(trim($h), '@'), $daten['profile'] ?? []);
                $gefunden = Profile::whereIn('handle', $handles)->get()->keyBy('handle');
                Profile::syncPost($post->id, collect($handles)->map(fn ($h) => $gefunden->get($h)?->id)->filter()->values()->all());
            }

            $status = Beitragsstatus::fuer($post->id);
            $meta = [];
            if ($neu || $request->has('art')) {
                $meta['art'] = $art;
            }
            if ($request->has('titel')) {
                $meta['titel'] = trim((string) $daten['titel']) ?: null;
            }
            if ($eventPfad) {
                $meta['kalender_pfad'] = $eventPfad;
            }
            if (! empty($daten['format'])) {
                $meta['format'] = Format::normal($daten['format'], $art !== 'normal');
                $meta['format_manuell'] = true;
            }
            if ($request->has('vorwarnung_minuten')) {
                $meta['vorwarnung_minuten'] = $daten['vorwarnung_minuten'];
            }
            if (! empty($daten['extern_id'])) {
                $meta['extern_id'] = $daten['extern_id'];
            }
            if ($meta) {
                $status->update($meta);
            }

            $notiz = trim($daten['notiz'] ?? '');
            if ($notiz !== '') {
                Kommentar::create([
                    'post_id' => $post->id,
                    'name' => trim($daten['name'] ?? '') ?: 'n8n',
                    'text' => $notiz,
                ]);
            }

            return $post;
        });

        return $this->antwort($post, $neu ? 201 : 200, $neu);
    }
}
