<?php

namespace KvEmsland\MixpostTeilen\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) config('kv-teilen.api_token');

        if ($token === '') {
            return response()->json(['ok' => false, 'fehler' => 'API ist aus (KV_API_TOKEN fehlt).'], 503);
        }

        if (! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['ok' => false, 'fehler' => 'Token falsch.'], 401);
        }

        return $next($request);
    }
}
