<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Member
{
    public function handle(Request $request, Closure $next)
    {
        $member = auth()->guard('member')->user();

        if ($member && $member->status === 'active') {
            return $next($request);
        }

        if ($member) {
            auth()->guard('member')->logout();
        }

        if ($request->ajax() || $request->expectsJson()) {
            abort(403, 'Unauthorized.');
        }

        $redirect = redirect()->route('studio.login');

        return $member ? $redirect->with('error', trans('main.st_suspended')) : $redirect;
    }
}
