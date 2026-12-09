<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/** public company sign-up (login page) -> pending until super admin verifies payment */
class RegisterController extends Controller
{
    public function show()
    {
        if (auth()->check()) return redirect('/dashboard');
        return view('auth.register', ['plans' => Plan::where('active', true)->orderBy('price')->get(),
            'methods' => PlatformSetting::paymentMethods()]);
    }

    public function store(Request $r)
    {
        $methods = collect(PlatformSetting::paymentMethods())->pluck('name')->all();
        $plan = Plan::where('active', true)->find($r->plan_id);
        $free = $plan && (float) $plan->price <= 0;
        $d = $r->validate([
            'company_name' => 'required|max:120', 'phone' => 'required|max:20', 'admin_name' => 'required|max:80',
            'admin_email' => ['required', 'email', 'max:120', 'unique:users,email',
                Rule::unique('registrations', 'admin_email')->where('status', 'pending')],
            'password' => 'required|min:6|confirmed',
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('active', true)],
            'payment_method' => [$free ? 'nullable' : 'required', Rule::in($methods)],
            'sender_number' => [$free ? 'nullable' : 'required', 'max:30'],
            'trx_id' => [$free ? 'nullable' : 'required', 'max:60'],
        ], ['admin_email.unique' => 'This email is already registered or waiting for approval.']);
        Registration::create([
            'company_name' => $d['company_name'], 'phone' => $d['phone'], 'admin_name' => $d['admin_name'],
            'admin_email' => strtolower($d['admin_email']), 'password' => Hash::make($d['password']),
            'plan_id' => $plan->id, 'amount' => $plan->price, 'payment_method' => $d['payment_method'] ?? null,
            'sender_number' => $d['sender_number'] ?? null, 'trx_id' => $d['trx_id'] ?? null,
        ]);
        return redirect('/login')->with('ok', 'Registration received! We will verify your payment and activate your account soon. You can log in after approval.');
    }
}
