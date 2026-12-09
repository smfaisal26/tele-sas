@extends('layout')
@section('title', 'Referrals & commission')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 space-y-4">
  <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">🏢 Commission by referrer</div>
    <table class="tbl"><tr><th>Referrer company</th><th>Commissions</th><th>Total</th><th>Unpaid</th><th></th></tr>
    @forelse($byCompany as $b)
      <tr><td>{{ $b->company->name ?? '#'.$b->company_id }} <span class="text-xs font-mono text-slate-500">{{ $b->company->referral_code ?? '' }}</span></td><td>{{ $b->n }}</td><td>৳{{ number_format($b->total) }}</td><td class="font-semibold text-amber-700">৳{{ number_format($b->unpaid) }}</td>
      <td>@if($b->unpaid > 0)<form method="post" action="/super/referrals/pay" class="flex gap-1">@csrf<input type="hidden" name="company_id" value="{{ $b->company_id }}"><input class="inp !py-1 text-xs !w-32" name="note" placeholder="bKash 01… / note"><button class="btn btn-sm btn-green" onclick="return confirm('Mark all unpaid commission of this company as paid?')">Mark paid</button></form>@endif</td></tr>
    @empty<tr><td colspan="5" class="text-slate-500">No commissions yet.</td></tr>@endforelse
    </table></div>

  <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b flex gap-2 items-center">📜 All commissions
    @foreach(['' => 'All', 'unpaid' => 'Unpaid', 'paid' => 'Paid'] as $k => $l)<a href="?status={{ $k }}" class="btn btn-sm {{ request('status', '') === $k ? '' : 'btn-gray' }}">{{ $l }}</a>@endforeach</div>
    <table class="tbl"><tr><th>Date</th><th>Referrer</th><th>From company</th><th>Payment</th><th>Commission</th><th>Status</th></tr>
    @forelse($rows as $m)
      <tr><td class="text-xs">{{ $m->created_at->timezone('Asia/Dhaka')->format('d M y') }}</td><td>{{ $m->company->name ?? '' }}</td><td>{{ $m->from_name }} <span class="text-xs text-slate-500">({{ $m->type }})</span></td><td>৳{{ number_format($m->base_amount) }}</td><td>৳{{ number_format($m->amount) }} <span class="text-xs">({{ (float) $m->percent }}%)</span></td>
      <td>@if($m->status === 'paid')<span class="badge bg-green-100 text-green-700">Paid</span><div class="text-xs text-slate-500">{{ $m->paid_at?->timezone('Asia/Dhaka')->format('d M y') }} {{ $m->note }}</div>@else<form method="post" action="/super/referrals/pay">@csrf<input type="hidden" name="id" value="{{ $m->id }}"><button class="btn btn-sm btn-gray">Mark paid</button></form>@endif</td></tr>
    @empty<tr><td colspan="6" class="text-slate-500">Nothing here.</td></tr>@endforelse
    </table>{{ $rows->links() }}</div>
</div>

<form method="post" action="/super/referrals/settings" class="card p-4 space-y-3 h-fit">@csrf
  <div class="font-semibold">⚙️ Referral commission</div>
  <div><label class="lbl">Commission (%) of the referred company's payment</label><input class="inp" type="number" step="0.01" min="0" max="100" name="percent" value="{{ (float) ($cfg['percent'] ?? 0) }}"></div>
  <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="on_renew" value="1" @checked(!empty($cfg['on_renew']))> Also give commission on every renewal</label>
  <div class="text-xs text-slate-500">Every company gets its own referral code & link in its Subscription page. New companies enter the code in the sign-up form. Commission is created when you approve their payment. 0% = off.</div>
  <button class="btn w-full justify-center">Save</button>
</form>
</div>
@endsection
