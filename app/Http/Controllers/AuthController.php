<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show() { return auth()->check() ? redirect('/dashboard') : view('auth.login'); }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (!Auth::attempt($data, $r->boolean('remember'))) {
            return back()->withErrors(['email' => 'Wrong email or password'])->onlyInput('email');
        }
        $r->session()->regenerate();
        $r->session()->forget('impersonator'); // a fresh login never returns to a super admin
        LoginHistory::create(['user_id' => auth()->id(), 'ip' => $r->ip(), 'agent' => substr((string) $r->userAgent(), 0, 250)]);
        return redirect('/dashboard');
    }

    public function logout(Request $r)
    {
        auth()->user()?->forceFill(['live_status' => 'offline'])->save();
        $back = $r->boolean('full') ? null : session('impersonator'); // full=1 -> real logout even when entered from Super
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        if ($back && \App\Models\User::where('id', $back)->where('role', 'super_admin')->where('active', true)->exists()) {
            Auth::loginUsingId($back);
            $r->session()->regenerate();
            return redirect('/super');
        }
        return redirect('/login');
    }
}
