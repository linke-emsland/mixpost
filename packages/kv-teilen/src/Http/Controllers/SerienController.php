<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Models\Tag;
use KvEmsland\MixpostTeilen\Models\Beitragsstatus;
use KvEmsland\MixpostTeilen\Models\Serie;
use KvEmsland\MixpostTeilen\Support\SerienPlaner;

/** Seite „Recurring posts“. */
class SerienController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('KvSeries', [
            'series' => Serie::orderBy('name')->get()->map(fn (Serie $s) => [
                ...$s->only(['id', 'name', 'titel_vorlage', 'bereich', 'format', 'zeitraum', 'bezug', 'rhythmus',
                    'wochentag', 'monatstag', 'uhrzeit', 'vorwarnung_minuten', 'vorlauf_tage', 'aktiv']),
                'profile' => $s->profile ?? [],
                'tags' => $s->tags ?? [],
                'vorschau' => SerienPlaner::vorschau($s),
                'beitraege' => Beitragsstatus::where('serie_id', $s->id)->count(),
            ]),
            'tags' => Tag::orderBy('name')->get(['id', 'name', 'hex_color']),
            'bereiche' => config('kv-teilen.kalender_bereiche'),
            'standard_vorwarnung' => (int) config('kv-teilen.vorwarnung_minuten'),
        ]);
    }

    protected function daten(Request $request): array
    {
        $daten = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'titel_vorlage' => ['nullable', 'string', 'max:160'],
            'profile' => ['array'],
            'profile.*' => ['integer'],
            'tags' => ['array'],
            'tags.*' => ['integer'],
            'bereich' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/'],
            'format' => ['nullable', Rule::in(['feed', 'story'])],
            'zeitraum' => ['required', Rule::in(['monat', 'woche'])],
            'bezug' => ['required', Rule::in(['aktuell', 'naechster'])],
            'rhythmus' => ['required', Rule::in(['woechentlich', 'monatlich'])],
            'wochentag' => ['required', 'integer', 'between:1,7'],
            'monatstag' => ['required', 'integer', 'between:0,28'],
            'uhrzeit' => ['required', 'date_format:H:i'],
            'vorwarnung_minuten' => ['nullable', 'integer', 'min:0', 'max:20160'],
            'vorlauf_tage' => ['required', 'integer', 'between:1,120'],
            'aktiv' => ['boolean'],
        ]);

        $daten['profile'] = array_values(array_map('intval', $daten['profile'] ?? []));
        $daten['tags'] = array_values(array_map('intval', $daten['tags'] ?? []));

        return $daten;
    }

    public function store(Request $request): RedirectResponse
    {
        $serie = Serie::create($this->daten($request));
        SerienPlaner::planen($serie);

        return redirect()->back();
    }

    public function update(Request $request, Serie $serie): RedirectResponse
    {
        $serie->update($this->daten($request));
        SerienPlaner::neuPlanen($serie);

        return redirect()->back();
    }

    public function destroy(Serie $serie): RedirectResponse
    {
        SerienPlaner::loeschen($serie);

        return redirect()->back();
    }
}
