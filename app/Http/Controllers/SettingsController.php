<?php

namespace App\Http\Controllers;

use App\Services\Steadfast;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        $company = auth()->user()->company;
        return view('settings', compact('company'));
    }

    public function update(Request $r)
    {
        $c = auth()->user()->company;
        $s = $c->settings ?? [];
        $s['mask_phone'] = $r->boolean('mask_phone');
        $s['call_via'] = array_key_exists((string) $r->call_via, \App\Models\Company::CALL_VIA) ? $r->call_via : 'tel';
        $s['call_format'] = in_array($r->call_format, ['local', '880', 'plus880']) ? $r->call_format : 'local';
        $s['call_prefix'] = preg_replace('/[^0-9*#+]/', '', (string) $r->call_prefix);
        $s['sip_domain'] = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) $r->sip_domain);
        if ($c->hasFeature('auto_dialer')) {
            $s['dialer_allowed'] = $r->boolean('dialer_allowed');
            $s['dialer_gap'] = max(0, min(120, (int) $r->dialer_gap));
        }
        if ($c->hasFeature('courier')) {
            $s['auto_send_courier'] = $r->boolean('auto_send_courier');
            $s['steadfast_key'] = trim((string) $r->steadfast_key) ?: ($s['steadfast_key'] ?? null);
            if ($r->steadfast_secret) $s['steadfast_secret'] = trim($r->steadfast_secret);
            // merchant panel login, only for customer parcel history (success %)
            $s['sf_panel_email'] = trim((string) $r->sf_panel_email) ?: null;
            if ($r->sf_panel_password) { $s['sf_panel_password'] = $r->sf_panel_password; @unlink(storage_path("app/sf-cookie-{$c->id}.txt")); }
            if (!$s['sf_panel_email']) unset($s['sf_panel_password']);
        }
        $s['webhook_token'] = $s['webhook_token'] ?? \Illuminate\Support\Str::random(32);
        $s['wa_template'] = $r->wa_template;
        $c->update(['settings' => $s]);
        return back()->with('ok', 'Settings saved');
    }

    public function testCourier()
    {
        $c = auth()->user()->company;
        try { $b = (new Steadfast($c))->balance(); } catch (\Throwable $e) { $b = null; }
        return back()->with($b !== null ? 'ok' : 'err', $b !== null ? "Steadfast connected. Balance: ৳$b" : 'Steadfast connection failed. Check keys.');
    }
}
