<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use KvEmsland\MixpostTeilen\Models\Hinweis;
use KvEmsland\MixpostTeilen\Support\Nutzer;

/** Pop-ups: Anzeige für alle, Verwaltung in der Admin-Konsole. */
class HinweiseController extends Controller
{
    public function gesehen(Request $request): JsonResponse
    {
        Nutzer::alleGesehen($request->user());

        return response()->json(['ok' => true]);
    }

    public function sprache(Request $request): RedirectResponse
    {
        $daten = $request->validate(['sprache' => ['required', 'in:'.implode(',', Nutzer::SPRACHEN)]]);
        Nutzer::setzeSprache($request->user(), $daten['sprache']);

        return redirect()->back(303);
    }

    protected function klasse(): string
    {
        return config('mixpost.user_model', \Inovector\Mixpost\Models\User::class);
    }

    public function index(): Response
    {
        $klasse = $this->klasse();
        $users = $klasse::query()->get(['id', 'name', 'created_at']);
        $gesehen = DB::table('kv_hinweis_gesehen')->get()->groupBy('hinweis_id');

        return Inertia::render('KvHinweise', [
            'popups' => Hinweis::query()->orderByDesc('created_at')->orderByDesc('id')->get()->map(function (Hinweis $h) use ($users, $gesehen) {
                // Wer kommt für dieses Pop-up überhaupt in Frage? Nur wer schon ein Konto hatte.
                $infrage = $users->filter(fn ($u) => ! $u->created_at || $u->created_at <= $h->created_at);
                $ids = collect($gesehen->get($h->id, []))->pluck('user_id')->map(fn ($i) => (int) $i);

                return [
                    'id' => $h->id,
                    'title' => $h->titel,
                    'text' => $h->text,
                    'source' => $h->quelle,
                    'active' => $h->aktiv,
                    'date' => $h->created_at?->toDateString(),
                    'seen' => $infrage->filter(fn ($u) => $ids->contains((int) $u->id))->pluck('name')->sort()->values(),
                    'not_seen' => $infrage->reject(fn ($u) => $ids->contains((int) $u->id))->pluck('name')->sort()->values(),
                ];
            })->values(),
        ]);
    }

    protected function daten(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'text' => ['required', 'string', 'max:3000'],
            'active' => ['boolean'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $d = $this->daten($request);

        Hinweis::create([
            'quelle' => 'admin',
            'titel' => $d['title'],
            'text' => $d['text'],
            'aktiv' => $d['active'] ?? true,
            'erstellt_von' => $request->user()->getAuthIdentifier(),
        ]);

        return redirect()->back(303);
    }

    public function update(Request $request, int $popup): RedirectResponse
    {
        $d = $this->daten($request);

        Hinweis::findOrFail($popup)->update(['titel' => $d['title'], 'text' => $d['text'], 'aktiv' => $d['active'] ?? true]);

        return redirect()->back(303);
    }

    public function destroy(int $popup): RedirectResponse
    {
        Hinweis::findOrFail($popup)->delete();
        DB::table('kv_hinweis_gesehen')->where('hinweis_id', $popup)->delete();

        return redirect()->back(303);
    }
}
