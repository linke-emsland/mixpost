<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Models\Tag;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Kommentar;
use KvEmsland\MixpostTeilen\Models\Profile;
use KvEmsland\MixpostTeilen\Support\Beitrag;
use Throwable;

/**
 * Für n8n: legt aus einer eingereichten Idee einen Entwurf in Mixpost an.
 *
 * POST /api/kv/ideen
 * Authorization: Bearer <KV_API_TOKEN>
 * {
 *   "text":   "Beitragstext oder Idee (Pflicht)",
 *   "titel":  "kurzer interner Titel" (optional),
 *   "termin": "2027-01-12 18:00"   (optional, Zeitzone aus den Mixpost-Einstellungen),
 *   "name":   "Wer die Idee hat"   (optional),
 *   "notiz":  "Hinweise, Quellen …" (optional, wird erster Kommentar),
 *   "tags":   ["Idee", "Lingen"]   (optional, Standard: KV_IDEEN_TAG),
 *   "profile": ["die.linke.lingen"] (optional, Instagram-Handles; erstes = Hauptprofil)
 * }
 */
class IdeenApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $daten = $request->validate([
            'text' => ['required', 'string', 'max:5000'],
            'titel' => ['nullable', 'string', 'max:160'],
            'termin' => ['nullable', 'string', 'max:40'],
            'name' => ['nullable', 'string', 'max:80'],
            'notiz' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:60'],
            'profile' => ['nullable', 'array', 'max:10'],
            'profile.*' => ['string', 'max:80'],
        ]);

        $termin = null;
        if (! empty($daten['termin'])) {
            try {
                $termin = Carbon::parse($daten['termin'], Beitrag::zeitzone())->utc();
            } catch (Throwable) {
                return response()->json(['ok' => false, 'fehler' => 'termin nicht lesbar, z. B. "2027-01-12 18:00"'], 422);
            }
        }

        $tagNamen = array_values(array_filter(array_map('trim', $daten['tags'] ?? [config('kv-teilen.ideen_tag')])));

        $post = DB::transaction(function () use ($daten, $termin, $tagNamen) {
            $post = Post::create([
                'status' => PostStatus::DRAFT,
                'scheduled_at' => $termin,
            ]);

            // Mixpost speichert den Text als <div>-Zeilen, so wie der Editor.
            $body = collect(preg_split('/\r\n|\r|\n/', trim($daten['text'])))
                ->map(fn ($zeile) => $zeile === '' ? '<div></div>' : '<div>'.e($zeile).'</div>')
                ->implode('');

            $post->versions()->create([
                'account_id' => 0,
                'is_original' => true,
                'content' => [['body' => $body, 'media' => []]],
            ]);

            $tagIds = collect($tagNamen)->map(fn ($n) => Tag::firstOrCreate(['name' => $n], ['hex_color' => 'b91c1c'])->id);
            $post->tags()->attach($tagIds->all());

            if (! empty($daten['profile'])) {
                $handles = array_map(fn ($h) => ltrim(trim($h), '@'), $daten['profile']);
                $gefunden = Profile::whereIn('handle', $handles)->get()->keyBy('handle');
                $ids = collect($handles)->map(fn ($h) => $gefunden->get($h)?->id)->filter()->values()->all();
                Profile::syncPost($post->id, $ids);
            }

            if (trim($daten['titel'] ?? '') !== '') {
                Beitragsstatus::fuer($post->id)->update(['titel' => trim($daten['titel'])]);
            }

            $notiz = trim($daten['notiz'] ?? '');
            if ($notiz !== '') {
                Kommentar::create([
                    'post_id' => $post->id,
                    'name' => trim($daten['name'] ?? '') ?: 'Formular',
                    'text' => $notiz,
                ]);
            }

            return $post;
        });

        $b = new Beitrag($post->fresh());

        return response()->json(['ok' => true] + $b->alsArray(), 201);
    }
}
