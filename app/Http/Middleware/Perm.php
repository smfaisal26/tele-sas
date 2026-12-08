<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Perm
{
    public function handle(Request $request, Closure $next, string $perm)
    {
        if (!$request->user()?->hasPerm($perm)) abort(403, 'No permission');
        return $next($request);
    }
}
