<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Admin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $admin = auth()->guard('admin')->user();

        if (!$admin) {
            if ($request->ajax()) {
                abort(403, 'Unauthorized.');
            }

            return redirect()->route('signin');
        }

        $route = optional($request->route())->getName();

        // Team members open only the pages of their position
        if (!$admin->canRoute($route)) {
            if ($request->ajax() || $request->expectsJson()) {
                abort(403, 'Unauthorized.');
            }

            return redirect()->route($admin->homeRoute())->with('error', __('main.no_permission', [], session('locale', app()->getLocale())));
        }

        return $next($request);
    }
}
