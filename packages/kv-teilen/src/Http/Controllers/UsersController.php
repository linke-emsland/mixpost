<?php

namespace KvEmsland\MixpostTeilen\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use KvEmsland\MixpostTeilen\Support\Admin;

/**
 * Admin Console → Users. Passwörter werden zufällig erzeugt und genau einmal angezeigt;
 * gespeichert wird nur der Hash, danach kann niemand sie mehr sehen.
 */
class UsersController extends Controller
{
    protected function klasse(): string
    {
        return config('mixpost.user_model', \Inovector\Mixpost\Models\User::class);
    }

    public function index(Request $request): Response
    {
        $klasse = $this->klasse();

        return Inertia::render('KvUsers', [
            'users' => $klasse::query()->orderBy('name')->get()->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'created_at' => $u->created_at?->toDateString(),
                'admin' => Admin::ist($u),
                'self' => $u->id === $request->user()->id,
            ])->values(),
        ]);
    }

    protected function passwort(): string
    {
        return Str::password(16, symbols: false);
    }

    public function store(Request $request): JsonResponse
    {
        $klasse = $this->klasse();

        $daten = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        ]);

        $passwort = $this->passwort();

        $user = $klasse::forceCreate([
            'name' => trim($daten['first_name']).' '.trim($daten['last_name']),
            'email' => mb_strtolower(trim($daten['email'])),
            'password' => Hash::make($passwort),
            'email_verified_at' => now(),
        ]);

        return response()->json(['name' => $user->name, 'email' => $user->email, 'password' => $passwort]);
    }

    public function passwortNeu(int $user): JsonResponse
    {
        $klasse = $this->klasse();
        $u = $klasse::findOrFail($user);

        $passwort = $this->passwort();
        $u->forceFill(['password' => Hash::make($passwort), 'remember_token' => null])->save();

        return response()->json(['name' => $u->name, 'email' => $u->email, 'password' => $passwort]);
    }

    public function destroy(Request $request, int $user): JsonResponse
    {
        $klasse = $this->klasse();
        $u = $klasse::findOrFail($user);

        abort_if($u->id === $request->user()->id || Admin::ist($u), 422, 'The admin cannot be deleted.');

        $u->delete();

        return response()->json(['ok' => true]);
    }
}
