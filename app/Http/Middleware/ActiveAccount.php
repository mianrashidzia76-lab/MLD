<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->active, 403, 'This account is inactive.');

        abort_if(config('public_intake.enabled') && $request->user()->role === 'client', 403, 'Please use View Your Case on the ML Doctors website.');

        return $next($request);
    }
}

