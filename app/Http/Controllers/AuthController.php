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
        LoginHistory::create(['user_id' => auth()->id(), 'ip' => $r->ip(), 'agent' => substr((string) $r->userAgent(), 0, 250)]);
        return redirect('/dashboard');
    }

    public function logout(Request $r)
    {
        auth()->user()?->forceFill(['live_status' => 'offline'])->save();
        $back = session('impersonator');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        if ($back) { Auth::loginUsingId($back); return redirect('/super'); }
        return redirect('/login');
    }
}
