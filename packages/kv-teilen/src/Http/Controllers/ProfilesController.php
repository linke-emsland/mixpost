<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use KvEmsland\MixpostTeilen\Models\Profile;

/** Seite „Profiles“: Instagram-Profile und die Telegram-Gruppe, die für sie zuständig ist. */
class ProfilesController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('KvProfiles', [
            'profiles' => Profile::sortiert()->map(fn (Profile $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'handle' => $p->handle,
                'telegram_gruppe' => $p->telegram_gruppe,
                'vorwarnung_minuten' => $p->vorwarnung_minuten,
            ]),
            'standard_gruppe' => (string) config('kv-teilen.gruppe'),
            'standard_vorwarnung' => (int) config('kv-teilen.vorwarnung_minuten'),
        ]);
    }

    protected function regeln(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'handle' => ['required', 'string', 'max:80', 'regex:/^@?[A-Za-z0-9._]+$/'],
            'telegram_gruppe' => ['nullable', 'string', 'max:80'],
            'vorwarnung_minuten' => ['nullable', 'integer', 'min:0', 'max:20160'],
        ];
    }

    protected function aufbereiten(array $daten): array
    {
        $daten['handle'] = ltrim(trim($daten['handle']), '@');
        $daten['telegram_gruppe'] = trim((string) ($daten['telegram_gruppe'] ?? '')) ?: null;
        $daten['vorwarnung_minuten'] = isset($daten['vorwarnung_minuten']) ? (int) $daten['vorwarnung_minuten'] : null;

        return $daten;
    }

    public function store(Request $request): RedirectResponse
    {
        $daten = $this->aufbereiten($request->validate($this->regeln()));
        $daten['sort'] = (int) Profile::max('sort') + 1;

        Profile::create($daten);

        return redirect()->back();
    }

    public function update(Request $request, Profile $profile): RedirectResponse
    {
        $profile->update($this->aufbereiten($request->validate($this->regeln())));

        return redirect()->back();
    }

    public function destroy(Profile $profile): RedirectResponse
    {
        $profile->delete();

        return redirect()->back();
    }

    public function sort(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        foreach ($ids as $pos => $id) {
            Profile::where('id', $id)->update(['sort' => $pos]);
        }

        return redirect()->back();
    }
}
