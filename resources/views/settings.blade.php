@extends('layout')
@section('title', 'Company settings')
@section('content')
<form method="post" action="/settings" class="card p-5 max-w-3xl space-y-4">@csrf
<div class="font-semibold">📞 Dialer & security</div>
<label class="flex items-center gap-2"><input type="checkbox" name="mask_phone" value="1" @checked($company->setting('mask_phone', true))> Mask customer number for agents (017XX-XXX333)</label>
<div class="grid sm:grid-cols-2 gap-3 p-3 rounded-lg bg-slate-50">
  <div class="sm:col-span-2"><label class="lbl">📲 Call button opens (default for all agents)</label><select class="inp" name="call_via">@foreach(\App\Models\Company::CALL_VIA as $k => $l)<option value="{{ $k }}" @selected($company->setting('call_via', 'tel') === $k)>{{ $l }}</option>@endforeach</select></div>
  <div><label class="lbl">Number format sent to the app</label><select class="inp" name="call_format">
    <option value="local" @selected($company->setting('call_format', 'local') === 'local')>01XXXXXXXXX</option>
    <option value="880" @selected($company->setting('call_format') === '880')>8801XXXXXXXXX</option>
    <option value="plus880" @selected($company->setting('call_format') === 'plus880')>+8801XXXXXXXXX</option></select></div>
  <div><label class="lbl">Dial prefix (optional, e.g. 9 or 00)</label><input class="inp" name="call_prefix" value="{{ $company->setting('call_prefix') }}"></div>
  <div class="sm:col-span-2"><label class="lbl">SIP server / domain (optional – only if your app needs number@server)</label><input class="inp" name="sip_domain" value="{{ $company->setting('sip_domain') }}" placeholder="e.g. sip.yourprovider.com"></div>
  <div class="sm:col-span-2 text-xs text-slate-500">Each agent can also pick their own app on the Dialer page (e.g. MicroSIP on PC, Zoiper on mobile).</div>
</div>
@if($company->hasFeature('auto_dialer'))
<label class="flex items-center gap-2"><input type="checkbox" name="dialer_allowed" value="1" @checked($company->setting('dialer_allowed', true))> Allow agents to use Auto Dialer</label>
<div class="max-w-xs"><label class="lbl">Gap before next auto call (seconds)</label><input class="inp" type="number" name="dialer_gap" value="{{ $company->setting('dialer_gap', 5) }}" min="0" max="120"></div>
@else <div class="text-sm text-slate-500">Auto Dialer is not enabled for your plan.</div> @endif

<div class="font-semibold border-t pt-4">🚚 Courier – Steadfast</div>
@if($company->hasFeature('courier'))
<label class="flex items-center gap-2"><input type="checkbox" name="auto_send_courier" value="1" @checked($company->setting('auto_send_courier'))> Auto-send to courier when order is <b>Verified</b> (master switch)</label>
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">API Key</label><input class="inp" name="steadfast_key" value="{{ $company->setting('steadfast_key') }}"></div>
  <div><label class="lbl">Secret Key {{ $company->setting('steadfast_secret') ? '(saved — leave empty to keep)' : '' }}</label><input class="inp" type="password" name="steadfast_secret"></div>
</div>
<div class="p-3 rounded-lg bg-slate-50 space-y-2">
  <div class="text-sm font-semibold">📊 Customer parcel success % in Dialer (Steadfast merchant panel login)</div>
  <div class="text-xs text-slate-500">Steadfast gives this only inside the merchant panel, so we log in with your panel email & password to read a customer's delivered / cancelled count. Leave empty to turn off.</div>
  <div class="grid sm:grid-cols-2 gap-3">
    <div><label class="lbl">Panel login email</label><input class="inp" name="sf_panel_email" value="{{ $company->setting('sf_panel_email') }}" autocomplete="off"></div>
    <div><label class="lbl">Panel password {{ $company->setting('sf_panel_password') ? '(saved — leave empty to keep)' : '' }}</label><input class="inp" type="password" name="sf_panel_password" autocomplete="new-password"></div>
  </div>
</div>
@if($company->setting('webhook_token'))
<div class="text-xs bg-slate-100 p-2 rounded break-all">Webhook URL (Steadfast panel → API → Webhook): <b>{{ url('/webhook/steadfast/'.$company->id.'/'.$company->setting('webhook_token')) }}</b></div>
@endif
@else <div class="text-sm text-slate-500">Courier is not enabled for your plan.</div> @endif
<button class="btn">Save settings</button>
</form>
@if($company->hasFeature('courier'))<form method="post" action="/settings/test-courier" class="mt-3">@csrf<button class="btn btn-gray">Test Steadfast connection</button></form>@endif
@endsection
