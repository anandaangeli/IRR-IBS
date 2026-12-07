<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    // Hanya ADMIN aktif yang boleh lewat; selain itu error 403
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'ADMIN' && $request->user()->is_active, 403);

        return $next($request);
    }
}
