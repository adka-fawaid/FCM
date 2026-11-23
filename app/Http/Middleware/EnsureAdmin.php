<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureAdmin
{
    public function handle($request, Closure $next)
    {
        abort_unless(Auth::check() && Auth::user()->isAdmin(), 403);

        return $next($request);
    }
}
