<?php

namespace KvEmsland\MixpostTeilen\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use KvEmsland\MixpostTeilen\Support\Nutzer;

/** Setzt die Sprache der Person (Standard Deutsch) und merkt sich, wann sie zuletzt da war. */
class Sprache
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = $request->user();
            $sprache = Nutzer::sprache($user);

            App::setLocale($sprache);
            Carbon::setLocale($sprache);

            if ($user && ! $request->is('view/*')) {
                Nutzer::warDa($user);
            }
        } catch (\Throwable $e) {
            // vor der Migration oder ohne Datenbank: einfach weiter
        }

        return $next($request);
    }
}
