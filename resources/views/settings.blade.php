@extends('layout')
@section('title', 'Company settings')
@section('content')
<form method="post" action="/settings" class="card p-5 max-w-3xl space-y-4">@csrf
<div class="font-semibold">📞 Dialer & security</div>
<label class="flex items-center gap-2"><input type="checkbox" name="mask_phone" value="1" @checked($company->setting('mask_phone', true))> Mask customer number for agents (017XX-XXX333)</label>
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
@if($company->setting('webhook_token'))
<div class="text-xs bg-slate-100 p-2 rounded break-all">Webhook URL (Steadfast panel → API → Webhook): <b>{{ url('/webhook/steadfast/'.$company->id.'/'.$company->setting('webhook_token')) }}</b></div>
@endif
@else <div class="text-sm text-slate-500">Courier is not enabled for your plan.</div> @endif
<button class="btn">Save settings</button>
</form>
@if($company->hasFeature('courier'))<form method="post" action="/settings/test-courier" class="mt-3">@csrf<button class="btn btn-gray">Test Steadfast connection</button></form>@endif
@endsection
