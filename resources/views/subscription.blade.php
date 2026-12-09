@extends('layout')
@section('title', 'Subscription & Renew')
@section('content')
@php $left = $company->daysLeft(); $pending = $requests->firstWhere('status', 'pending'); @endphp
<div class="grid lg:grid-cols-3 gap-4">
<div class="space-y-4">
  <div class="card p-4">
    <div class="text-sm text-slate-500">Current package</div>
    <div class="text-2xl font-bold text-indigo-700">{{ $company->plan ?: '—' }}</div>
    <div class="mt-1 text-sm">Expires: <b>{{ $company->expires_at?->format('d M Y') ?? 'No expiry' }}</b></div>
    @if(!is_null($left))<div class="mt-1"><span class="badge {{ $left < 0 ? 'bg-red-100 text-red-700' : ($left <= 7 ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-700') }}">{{ $left < 0 ? 'Expired' : $left . ' day(s) left' }}</span></div>@endif
    <div class="text-sm mt-1">👥 Agents: {{ $company->max_agents ?: 'Unlimited' }}</div>
  </div>
  <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">🧾 Payment history</div>
    <table class="tbl"><tr><th>Package</th><th>Amount</th><th>Period</th></tr>
    @forelse($company->subscriptions as $s)<tr><td>{{ $s->plan_name }}</td><td>৳{{ number_format($s->amount) }}</td><td class="text-xs">{{ $s->starts_at?->format('d M y') }} – {{ $s->ends_at?->format('d M y') }}</td></tr>
    @empty<tr><td colspan="3" class="text-slate-500">No payments yet</td></tr>@endforelse</table></div>
</div>

<div class="lg:col-span-2 space-y-4">
  @if($pending)
    <div class="card p-4 bg-amber-50">⏳ Your renewal request (<b>{{ $pending->plan->name ?? '' }}</b>, ৳{{ number_format($pending->amount) }} via {{ $pending->payment_method }}) is waiting for approval.</div>
  @else
  <form method="post" action="/subscription/renew" class="card p-4 space-y-3">@csrf
    <div class="font-semibold text-lg">🔄 Renew / upgrade package</div>
    <div class="grid sm:grid-cols-2 gap-3">
      @forelse($plans as $p)
      <label class="card p-3 cursor-pointer flex gap-2 items-start has-[:checked]:ring-2 has-[:checked]:ring-indigo-500">
        <input type="radio" name="plan_id" value="{{ $p->id }}" data-price="{{ (float) $p->price }}" class="mt-1 planR" required @checked(old('plan_id', $company->plan_id ?: ($loop->first ? $p->id : null)) == $p->id)>
        <div><div class="font-bold">{{ $p->name }} @if($p->id == $company->plan_id)<span class="badge">current</span>@endif</div>
          <div class="text-indigo-700 font-bold">৳{{ number_format($p->price) }} <span class="text-xs text-slate-500">/ {{ $p->duration_days }} days</span></div>
          <div class="text-xs">👥 {{ $p->max_agents ?: 'Unlimited' }} agents</div>
          <div class="text-xs mt-1">@foreach(\App\Models\Company::FEATURES as $k => $l) @if(($p->features ?? [])[$k] ?? false)<span class="badge mb-0.5">{{ $l }}</span> @endif @endforeach</div></div>
      </label>
      @empty<div class="text-slate-500 text-sm">No packages available. Please contact support.</div>@endforelse
    </div>
    <div class="p-3 rounded-lg bg-amber-50 text-sm">Pay <b>৳<span id="payAmt">0</span></b> with one of the methods below, then enter the number you paid from.</div>
    <div class="grid sm:grid-cols-2 gap-2">
      @forelse($methods as $m)
      <label class="card p-3 cursor-pointer flex gap-2 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500">
        <input type="radio" name="payment_method" value="{{ $m['name'] }}" class="mt-1" required @checked(old('payment_method') === $m['name'])>
        <div><div class="font-bold">{{ $m['name'] }}</div><div class="text-xs whitespace-pre-line">{{ $m['info'] }}</div></div>
      </label>
      @empty<div class="text-slate-500 text-sm">Payment methods are not set yet. Please contact support.</div>@endforelse
    </div>
    <div class="sm:w-1/2"><label class="lbl">Sender number / account (the number you paid from)</label><input class="inp" name="sender_number" value="{{ old('sender_number') }}" required></div>
    <button class="btn">Send renewal request</button>
    <div class="text-xs text-slate-500">New days are added after your current expiry date, so you don't lose any remaining days.</div>
  </form>
  @endif
  <div class="card p-4 space-y-2">
    <div class="font-semibold text-lg">🤝 Refer & earn</div>
    @if(($refCfg['percent'] ?? 0) > 0)<div class="text-sm">Get <b>{{ (float) $refCfg['percent'] }}%</b> commission when a company you refer pays{{ !empty($refCfg['on_renew']) ? ' (sign-up and every renewal)' : ' (first payment)' }}.</div>@endif
    <div class="flex flex-wrap gap-2 items-center text-sm">Your code: <b class="font-mono text-lg text-indigo-700">{{ $refCode }}</b></div>
    <div class="flex gap-2"><input class="inp text-sm" id="refLink" readonly value="{{ url('/register?ref=' . $refCode) }}"><button type="button" class="btn btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value);this.textContent='Copied ✓'">Copy link</button></div>
    @php $earned = $commissions->sum('amount'); $unpaid = $commissions->where('status', 'unpaid')->sum('amount'); @endphp
    <div class="grid grid-cols-3 gap-2 text-center text-sm">
      <div class="p-2 rounded bg-slate-50"><div class="text-xs text-slate-500">Referred</div><b>{{ $referred->count() }}</b></div>
      <div class="p-2 rounded bg-slate-50"><div class="text-xs text-slate-500">Total earned</div><b>৳{{ number_format($earned) }}</b></div>
      <div class="p-2 rounded bg-amber-50"><div class="text-xs text-slate-500">Not paid yet</div><b>৳{{ number_format($unpaid) }}</b></div>
    </div>
    @if($commissions->count())
    <table class="tbl"><tr><th>Date</th><th>Company</th><th>Paid</th><th>Commission</th><th>Status</th></tr>
      @foreach($commissions as $m)<tr><td class="text-xs">{{ $m->created_at->timezone('Asia/Dhaka')->format('d M y') }}</td><td>{{ $m->from_name }} <span class="text-xs text-slate-500">({{ $m->type }})</span></td><td>৳{{ number_format($m->base_amount) }}</td><td>৳{{ number_format($m->amount) }} <span class="text-xs">({{ (float) $m->percent }}%)</span></td><td><span class="badge {{ $m->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($m->status) }}</span></td></tr>@endforeach
    </table>
    @endif
  </div>
  @if($requests->count())
  <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">Renewal requests</div>
    <table class="tbl"><tr><th>Date</th><th>Package</th><th>Amount</th><th>Method</th><th>Status</th></tr>
    @foreach($requests as $q)<tr><td>{{ $q->created_at->timezone('Asia/Dhaka')->format('d M y, h:i A') }}</td><td>{{ $q->plan->name ?? '' }}</td><td>৳{{ number_format($q->amount) }}</td><td>{{ $q->payment_method }} · {{ $q->sender_number }}</td>
      <td><span class="badge {{ ['pending' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-green-100 text-green-700', 'rejected' => 'bg-red-100 text-red-700'][$q->status] ?? '' }}">{{ ucfirst($q->status) }}</span>@if($q->note)<div class="text-xs text-red-700">{{ $q->note }}</div>@endif</td></tr>@endforeach
    </table></div>
  @endif
</div>
</div>
<script>
function payUpd(){ const r=document.querySelector('.planR:checked'); const e=document.getElementById('payAmt'); if(e) e.textContent=(r?+r.dataset.price:0).toLocaleString(); }
document.querySelectorAll('.planR').forEach(r=>r.addEventListener('change',payUpd)); payUpd();
</script>
@endsection
