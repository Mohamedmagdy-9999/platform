<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StudioLocale
{
    public function handle(Request $request, Closure $next)
    {
        if (in_array(session('locale'), ['ar', 'en'], true)) {
            app()->setLocale(session('locale'));
        }

        return $next($request);
    }
}
