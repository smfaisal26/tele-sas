<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit() { return view('profile'); }

    public function update(Request $r)
    {
        $r->validate(['current_password' => 'required', 'password' => 'required|min:8|confirmed']);
        $u = $r->user();
        if (!Hash::check($r->current_password, $u->password)) return back()->with('err', 'Current password is wrong');
        $u->update(['password' => $r->password]);
        return back()->with('ok', 'Password changed');
    }
}
