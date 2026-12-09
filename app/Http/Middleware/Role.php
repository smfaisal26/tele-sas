<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        if (!$u) return redirect()->route('login');
        if (!$u->active) { auth()->logout(); return redirect()->route('login')->withErrors(['email' => 'Account blocked']); }
        if (!$u->isSuper()) {
            $c = $u->company;
            $expired = $c && $c->active && $c->expires_at && $c->expires_at->copy()->endOfDay()->isPast();
            if ($expired && $u->role === 'admin') {
                return redirect('/subscription')->with('err', 'Your subscription has expired. Please renew to continue.');
            }
            if (!$c || !$c->active || $expired) {
                auth()->logout();
                return redirect()->route('login')->withErrors(['email' => 'Company inactive or subscription expired']);
            }
        }
        if ($roles && !in_array($u->role, $roles)) abort(403);
        if (!$u->last_seen_at || $u->last_seen_at->lt(now()->subMinute())) $u->forceFill(['last_seen_at' => now()])->saveQuietly();
        return $next($request);
    }
}
