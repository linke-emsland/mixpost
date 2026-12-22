<?php

namespace KvEmsland\MixpostTeilen\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use KvEmsland\MixpostTeilen\Support\Admin;

/** Admin Console und Benutzerverwaltung nur für den Admin (siehe Support\Admin). */
class NurAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(Admin::ist($request->user()), 403, 'Only the admin can open this page.');

        return $next($request);
    }
}
