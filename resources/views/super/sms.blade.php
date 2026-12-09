@extends('layout')
@section('title', 'SMS gateway & recharges')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 space-y-4">
  <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">💳 Recharge requests</div>
    <table class="tbl"><tr><th>Date</th><th>Company</th><th>Amount</th><th>Payment</th><th>Status / action</th></tr>
    @forelse($recharges as $q)
    <tr><td class="text-xs">{{ $q->created_at->timezone('Asia/Dhaka')->format('d M y, h:i A') }}</td><td>{{ $q->company->name ?? '' }}</td><td class="font-semibold">৳{{ number_format($q->amount) }}</td><td class="text-xs">{{ $q->payment_method }}<br>from {{ $q->sender_number }}</td>
      <td>@if($q->status === 'pending')
        <form method="post" action="/super/sms/recharges/{{ $q->id }}" class="flex flex-wrap gap-1 items-center">@csrf
          <input class="inp !py-1 !w-24 text-xs" type="number" step="0.01" name="amount" value="{{ (float) $q->amount }}" title="Amount received">
          <button class="btn btn-sm btn-green" name="action" value="approve" onclick="return confirm('Payment received? Add this balance?')">✅ Approve</button>
          <input class="inp !py-1 !w-32 text-xs" name="note" placeholder="Reject reason">
          <button class="btn btn-sm btn-red" name="action" value="reject">✖</button>
        </form>
      @else<span class="badge {{ $q->status === 'approved' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ ucfirst($q->status) }}</span> <span class="text-xs">{{ $q->note }}</span>@endif</td></tr>
    @empty<tr><td colspan="5" class="text-slate-500">No recharge requests.</td></tr>@endforelse
    </table>{{ $recharges->links() }}</div>

  <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">🏢 Company SMS balance & rate <span class="text-xs text-slate-500">(SMS sent this month, all: {{ number_format($sentMonth) }})</span></div>
    <table class="tbl"><tr><th>Company</th><th>Balance</th><th>SMS</th><th>Own rate / adjust balance</th></tr>
    @foreach($companies as $c)
    <tr><td>{{ $c->name }}</td><td>৳{{ number_format((float) $c->sms_balance, 2) }}</td><td>{{ ($c->settings['sms_enabled'] ?? false) ? 'ON' : 'off' }}</td>
      <td><form method="post" action="/super/sms/companies/{{ $c->id }}" class="flex gap-1">@csrf
        <input class="inp !py-1 !w-24 text-xs" type="number" step="0.01" name="sms_rate" value="{{ $c->settings['sms_rate'] ?? '' }}" placeholder="default {{ (float) $cfg['rate'] }}">
        <input class="inp !py-1 !w-24 text-xs" type="number" step="0.01" name="adjust" placeholder="+/- ৳">
        <button class="btn btn-sm btn-gray">Save</button></form></td></tr>
    @endforeach
    </table></div>
</div>

<form method="post" action="/super/sms" class="card p-4 space-y-3 h-fit">@csrf
  <div class="font-semibold">⚙️ SMS gateway (API)</div>
  <div><label class="lbl">API URL — use {to} for number and {msg} for text</label><textarea class="inp text-xs font-mono" name="api_url" rows="4" placeholder="http://bulksmsbd.net/api/smsapi?api_key=YOUR_KEY&type=text&number={to}&senderid=YOUR_SENDER_ID&message={msg}">{{ $cfg['api_url'] }}</textarea></div>
  <div class="grid grid-cols-2 gap-2">
    <div><label class="lbl">Method</label><select class="inp" name="method"><option @selected($cfg['method'] === 'GET')>GET</option><option @selected($cfg['method'] === 'POST')>POST</option></select></div>
    <div><label class="lbl">Number format</label><select class="inp" name="number_format"><option value="880" @selected($cfg['number_format'] === '880')>8801XXXXXXXXX</option><option value="local" @selected($cfg['number_format'] === 'local')>01XXXXXXXXX</option></select></div>
  </div>
  <div><label class="lbl">Success word in API reply (optional)</label><input class="inp" name="success_text" value="{{ $cfg['success_text'] }}" placeholder="e.g. 202 or SMS Submitted Successfully"></div>
  <div><label class="lbl">Default SMS rate (৳ per SMS)</label><input class="inp" type="number" step="0.01" min="0" name="rate" value="{{ (float) $cfg['rate'] }}"></div>
  <div class="text-xs text-slate-500">POST: the query part of the URL is sent as form fields. Companies' balance is cut only when the API accepts the SMS.</div>
  <button class="btn w-full justify-center">Save gateway</button>
</form>
</div>
@endsection
