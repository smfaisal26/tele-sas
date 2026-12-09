@extends('layout')
@section('title', 'SMS')
@section('content')
@php $st = fn ($s) => ['sent' => 'bg-green-100 text-green-700', 'failed' => 'bg-red-100 text-red-700', 'no_balance' => 'bg-amber-100 text-amber-800', 'pending' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-green-100 text-green-700', 'rejected' => 'bg-red-100 text-red-700'][$s] ?? ''; @endphp
<div class="grid sm:grid-cols-3 gap-3 mb-4">
  <div class="card p-4"><div class="text-xs text-slate-500">SMS balance</div><div class="text-2xl font-bold text-indigo-700">৳{{ number_format((float) $company->sms_balance, 2) }}</div><div class="text-xs">≈ {{ $rate > 0 ? number_format(floor($company->sms_balance / $rate)) : '∞' }} SMS</div></div>
  <div class="card p-4"><div class="text-xs text-slate-500">SMS rate</div><div class="text-2xl font-bold">৳{{ rtrim(rtrim(number_format($rate, 2), '0'), '.') }}</div><div class="text-xs">per SMS (Bangla: 70 letters, English: 160 letters = 1 SMS)</div></div>
  <div class="card p-4"><div class="text-xs text-slate-500">Sent this month</div><div class="text-2xl font-bold">{{ number_format($sentMonth) }}</div><div class="text-xs">SMS</div></div>
</div>
@unless($gateway)<div class="mb-3 p-3 rounded-lg bg-amber-50 text-amber-900 text-sm">SMS service is not active yet. Please contact support.</div>@endunless

<div class="grid lg:grid-cols-2 gap-4">
<form method="post" action="/sms" class="card p-4 space-y-3">@csrf
  <div class="font-semibold text-lg">⚙️ Customer SMS</div>
  <label class="flex items-center gap-2 font-semibold"><input type="checkbox" name="sms_enabled" value="1" @checked($company->setting('sms_enabled'))> SMS ON</label>
  <div class="border rounded-lg p-3 space-y-2">
    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="sms_on_confirm" value="1" @checked($company->setting('sms_on_confirm'))> ✅ When an order is confirmed</label>
    <textarea class="inp text-sm" name="sms_text_confirm" rows="3" oninput="cnt(this)">{{ $company->setting('sms_text_confirm') ?: \App\Services\Sms::DEFAULT_TEXTS['confirm'] }}</textarea><div class="text-xs text-slate-500 cnt"></div>
  </div>
  <div class="border rounded-lg p-3 space-y-2">
    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="sms_on_courier" value="1" @checked($company->setting('sms_on_courier'))> 🚚 When sent to courier</label>
    <textarea class="inp text-sm" name="sms_text_courier" rows="3" oninput="cnt(this)">{{ $company->setting('sms_text_courier') ?: \App\Services\Sms::DEFAULT_TEXTS['courier'] }}</textarea><div class="text-xs text-slate-500 cnt"></div>
  </div>
  <div class="border rounded-lg p-3 space-y-2">
    <label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="sms_on_delivered" value="1" @checked($company->setting('sms_on_delivered'))> 🎉 When delivered</label>
    <textarea class="inp text-sm" name="sms_text_delivered" rows="3" oninput="cnt(this)">{{ $company->setting('sms_text_delivered') ?: \App\Services\Sms::DEFAULT_TEXTS['delivered'] }}</textarea><div class="text-xs text-slate-500 cnt"></div>
  </div>
  <div class="text-xs text-slate-500">You can use: <code>{name}</code> customer name, <code>{order_id}</code>, <code>{amount}</code> order total, <code>{tracking}</code> courier tracking code, <code>{company}</code> your company name, <code>{phone}</code>. Bangla text is fine.</div>
  <button class="btn">Save</button>
</form>

<div class="space-y-4">
  <form method="post" action="/sms/recharge" class="card p-4 space-y-3">@csrf
    <div class="font-semibold text-lg">💳 Recharge SMS balance</div>
    <div class="grid sm:grid-cols-2 gap-2">
      @forelse($methods as $m)
      <label class="card p-3 cursor-pointer flex gap-2 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500">
        <input type="radio" name="payment_method" value="{{ $m['name'] }}" class="mt-1" required>
        <div><div class="font-bold">{{ $m['name'] }}</div><div class="text-xs whitespace-pre-line">{{ $m['info'] }}</div></div>
      </label>
      @empty<div class="text-slate-500 text-sm">Payment methods are not set yet.</div>@endforelse
    </div>
    <div class="grid sm:grid-cols-2 gap-2">
      <div><label class="lbl">Amount paid (৳)</label><input class="inp" type="number" name="amount" min="10" step="1" required></div>
      <div><label class="lbl">Sender number (paid from)</label><input class="inp" name="sender_number" required></div>
    </div>
    <button class="btn">Submit recharge</button>
    @if($recharges->count())
    <table class="tbl"><tr><th>Date</th><th>Amount</th><th>Method</th><th>Status</th></tr>
      @foreach($recharges as $q)<tr><td class="text-xs">{{ $q->created_at->timezone('Asia/Dhaka')->format('d M y, h:i A') }}</td><td>৳{{ number_format($q->amount) }}</td><td class="text-xs">{{ $q->payment_method }} · {{ $q->sender_number }}</td><td><span class="badge {{ $st($q->status) }}">{{ ucfirst($q->status) }}</span>@if($q->note)<div class="text-xs text-red-700">{{ $q->note }}</div>@endif</td></tr>@endforeach
    </table>
    @endif
  </form>
  <form method="post" action="/sms/test" class="card p-4 flex gap-2 items-end">@csrf
    <div class="flex-1"><label class="lbl">Send a test SMS to</label><input class="inp" name="phone" placeholder="01XXXXXXXXX" required></div><button class="btn btn-gray">Send test</button>
  </form>
</div>
</div>

<div class="card overflow-x-auto mt-4"><div class="p-3 font-semibold border-b">📜 SMS history (last 50)</div>
  <table class="tbl"><tr><th>Time</th><th>Phone</th><th>Type</th><th>Message</th><th>SMS</th><th>Cost</th><th>Status</th></tr>
  @forelse($logs as $l)<tr><td class="text-xs whitespace-nowrap">{{ $l->created_at->timezone('Asia/Dhaka')->format('d M, h:i A') }}</td><td>{{ $l->phone }}</td><td class="text-xs">{{ $l->type }}@if($l->order_id) #{{ $l->order_id }}@endif</td><td class="text-xs max-w-md">{{ $l->message }}</td><td>{{ $l->parts }}</td><td>৳{{ (float) $l->cost }}</td><td><span class="badge {{ $st($l->status) }}">{{ $l->status }}</span></td></tr>
  @empty<tr><td colspan="7" class="text-slate-500">No SMS yet.</td></tr>@endforelse
  </table></div>
<script>
function cnt(t){ const s=t.value, u=/[^\x00-\x7F]/.test(s), one=u?70:160, multi=u?67:153, n=s.length<=one?1:Math.ceil(s.length/multi);
  t.nextElementSibling.textContent=s.length+' letters · '+n+' SMS'+(u?' (Bangla)':''); }
document.querySelectorAll('textarea[oninput]').forEach(cnt);
</script>
@endsection
