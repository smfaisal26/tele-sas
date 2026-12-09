<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** company admin: see package / expiry and request a renewal (super admin verifies payment) */
class SubscriptionController extends Controller
{
    protected function guard()
    {
        $u = auth()->user();
        abort_unless($u && $u->role === 'admin' && $u->company, 403);
        return $u;
    }

    public function show()
    {
        $u = $this->guard();
        $company = $u->company->load('subscriptions');
        return view('subscription', [
            'company' => $company, 'plans' => Plan::where('active', true)->orderBy('price')->get(),
            'methods' => PlatformSetting::paymentMethods(),
            'refCode' => $company->referralCode(),
            'refCfg' => PlatformSetting::get('referral', []),
            'referred' => \App\Models\Company::where('referred_by', $company->id)->latest()->get(['id', 'name', 'created_at']),
            'commissions' => \App\Models\ReferralCommission::where('company_id', $company->id)->latest()->limit(50)->get(),
            'requests' => Registration::where('company_id', $company->id)->where('type', 'renew')->with('plan')->latest()->limit(10)->get(),
        ]);
    }

    public function renew(Request $r)
    {
        $u = $this->guard();
        $c = $u->company;
        if (Registration::where('company_id', $c->id)->where('type', 'renew')->where('status', 'pending')->exists())
            return back()->with('err', 'You already have a renewal request waiting for approval.');
        $methods = collect(PlatformSetting::paymentMethods())->pluck('name')->all();
        $d = $r->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('active', true)],
            'payment_method' => ['required', Rule::in($methods)], 'sender_number' => 'required|max:30',
        ]);
        $plan = Plan::find($d['plan_id']);
        Registration::create(['type' => 'renew', 'company_id' => $c->id, 'company_name' => $c->name, 'phone' => $c->phone ?? '',
            'admin_name' => $u->name, 'admin_email' => $u->email, 'password' => '', 'plan_id' => $plan->id, 'amount' => $plan->price,
            'payment_method' => $d['payment_method'], 'sender_number' => $d['sender_number']]);
        return back()->with('ok', 'Renewal request sent. Your package will be extended after we verify the payment.');
    }
}
