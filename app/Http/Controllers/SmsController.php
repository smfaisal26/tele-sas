<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\SmsLog;
use App\Models\SmsRecharge;
use App\Services\Sms;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** company admin: SMS on/off, texts, balance, recharge */
class SmsController extends Controller
{
    protected function company()
    {
        $u = auth()->user();
        abort_unless($u->role === 'admin', 403);
        return $u->company;
    }

    public function index()
    {
        $c = $this->company();
        return view('sms.index', ['company' => $c->fresh(), 'rate' => Sms::rate($c), 'methods' => PlatformSetting::paymentMethods(),
            'recharges' => SmsRecharge::where('company_id', $c->id)->latest()->limit(20)->get(),
            'logs' => SmsLog::where('company_id', $c->id)->latest()->limit(50)->get(),
            'sentMonth' => SmsLog::where('company_id', $c->id)->where('status', 'sent')->where('created_at', '>=', now()->startOfMonth())->sum('parts'),
            'gateway' => (bool) Sms::config()['api_url']]);
    }

    public function save(Request $r)
    {
        $c = $this->company();
        $d = $r->validate(['sms_text_confirm' => 'nullable|max:500', 'sms_text_courier' => 'nullable|max:500', 'sms_text_delivered' => 'nullable|max:500']);
        $s = $c->settings ?? [];
        $s['sms_enabled'] = $r->boolean('sms_enabled');
        $s['sms_on_confirm'] = $r->boolean('sms_on_confirm');
        $s['sms_on_courier'] = $r->boolean('sms_on_courier');
        $s['sms_text_confirm'] = $d['sms_text_confirm'] ?? '';
        $s['sms_text_courier'] = $d['sms_text_courier'] ?? '';
        $s['sms_on_delivered'] = $r->boolean('sms_on_delivered');
        $s['sms_text_delivered'] = $d['sms_text_delivered'] ?? '';
        $c->update(['settings' => $s]);
        return back()->with('ok', 'SMS settings saved');
    }

    public function recharge(Request $r)
    {
        $c = $this->company();
        $methods = collect(PlatformSetting::paymentMethods())->pluck('name')->all();
        $d = $r->validate(['amount' => 'required|numeric|min:10', 'payment_method' => ['required', Rule::in($methods)], 'sender_number' => 'required|max:30']);
        SmsRecharge::create(['company_id' => $c->id] + $d);
        return back()->with('ok', 'Recharge request sent. Balance will be added after the payment is verified.');
    }

    public function test(Request $r)
    {
        $c = $this->company();
        $r->validate(['phone' => 'required|max:20']);
        $log = Sms::send($c, $r->phone, 'Test SMS from ' . $c->name, 'test');
        return back()->with($log->status === 'sent' ? 'ok' : 'err', 'Test SMS: ' . $log->status . ($log->status === 'sent' ? '' : ' — ' . $log->response));
    }
}
