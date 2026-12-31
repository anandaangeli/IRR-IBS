<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActive
{
    // Akun yang dinonaktifkan langsung dikeluarkan, walau sesinya masih terbuka
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->is_active === false) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect('/login');
        }

        return $next($request);
    }
}
