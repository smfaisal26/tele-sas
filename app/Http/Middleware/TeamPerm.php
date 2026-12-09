<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Team leaders need the ticked permission; admin and manager pass (as before). Several perms = any of them. */
class TeamPerm
{
    public function handle(Request $request, Closure $next, string ...$perms)
    {
        if (!$request->user()?->teamCan(...$perms)) abort(403, 'No permission');
        return $next($request);
    }
}
