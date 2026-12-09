@extends('layout')
@section('title', 'Company sign-ups')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 space-y-3">
  <div class="flex gap-2 text-sm">
    @foreach(['pending' => 'Pending' . ($pending ? " ($pending)" : ''), 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l)
      <a href="?tab={{ $k }}" class="btn btn-sm {{ $tab === $k ? '' : 'btn-gray' }}">{{ $l }}</a>
    @endforeach
  </div>
  @forelse($rows as $g)
  <div class="card p-4">
    <div class="flex flex-wrap justify-between gap-2">
      <div><div class="font-bold text-lg">{{ $g->company_name }}</div>
        <div class="text-sm">{{ $g->admin_name }} · {{ $g->admin_email }} · {{ $g->phone }}</div>
        <div class="text-xs text-slate-500">{{ $g->created_at->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}</div></div>
      <span class="badge h-fit {{ ['pending' => 'bg-amber-100 text-amber-800', 'approved' => 'bg-green-100 text-green-700', 'rejected' => 'bg-red-100 text-red-700'][$g->status] ?? '' }}">{{ ucfirst($g->status) }}</span>
    </div>
    <div class="mt-2 p-2 rounded bg-slate-50 text-sm grid sm:grid-cols-2 gap-1">
      <div>📦 Package: <b>{{ $g->plan->name ?? '—' }}</b> (৳{{ number_format($g->amount) }})</div>
      <div>💳 Method: <b>{{ $g->payment_method ?: '—' }}</b></div>
      <div>📱 Sender: <b>{{ $g->sender_number ?: '—' }}</b></div>
      <div>🧾 TrxID: <b class="font-mono">{{ $g->trx_id ?: '—' }}</b></div>
    </div>
    @if($g->note)<div class="text-xs text-red-700 mt-1">Note: {{ $g->note }}</div>@endif
    @if($g->company)<div class="text-sm mt-1">🏢 Company: <a class="text-indigo-600" href="/super/companies/{{ $g->company_id }}/edit">{{ $g->company->name }}</a></div>@endif
    @if($g->status === 'pending')
    <details class="mt-3"><summary class="btn btn-green btn-sm cursor-pointer list-none inline-flex">✅ Verify payment & approve</summary>
      <form method="post" action="/super/registrations/{{ $g->id }}/approve" class="mt-2 space-y-2 border rounded-lg p-3">@csrf
        <div class="text-xs text-slate-600">First check in your bKash/Nagad/bank that ৳{{ number_format($g->amount) }} came with TrxID <b>{{ $g->trx_id ?: '—' }}</b>.</div>
        <div class="grid sm:grid-cols-3 gap-2">
          <div><label class="lbl">Package</label><select name="plan_id" class="inp">@foreach($plans as $p)<option value="{{ $p->id }}" @selected($p->id == $g->plan_id)>{{ $p->name }} (৳{{ number_format($p->price) }} / {{ $p->duration_days }}d)</option>@endforeach</select></div>
          <div><label class="lbl">Amount received (৳)</label><input class="inp" type="number" step="0.01" name="amount" value="{{ (float) $g->amount }}"></div>
          <div><label class="lbl">Max agents (0 = unlimited)</label><input class="inp" type="number" name="max_agents" value="{{ $g->plan->max_agents ?? 0 }}"></div>
        </div>
        <div><div class="lbl">Features</div><div class="grid sm:grid-cols-3 gap-1">@foreach(\App\Models\Company::FEATURES as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="features[{{ $k }}]" value="1" @checked(($g->plan->features ?? [])[$k] ?? false)> {{ $l }}</label>@endforeach</div></div>
        <button class="btn btn-green btn-sm" onclick="return confirm('Approve {{ addslashes($g->company_name) }} and create the company?')">Approve & create company</button>
      </form>
    </details>
    <form method="post" action="/super/registrations/{{ $g->id }}/reject" class="mt-2 flex gap-2">@csrf
      <input class="inp !py-1 text-sm" name="note" placeholder="Reason (e.g. payment not found)">
      <button class="btn btn-red btn-sm" onclick="return confirm('Reject this registration?')">✖ Reject</button>
    </form>
    @endif
  </div>
  @empty
  <div class="card p-6 text-center text-slate-500">No {{ $tab === 'all' ? '' : $tab }} sign-ups.</div>
  @endforelse
  {{ $rows->links() }}
</div>

<form method="post" action="/super/registrations/methods" class="card p-4 space-y-3 h-fit">@csrf
  <div class="font-semibold">💳 Payment methods (shown on sign-up page)</div>
  <div class="text-xs text-slate-500">e.g. Name: bKash Personal · Details: Send Money to 01XXXXXXXXX</div>
  @foreach(array_merge($methods, [['name' => '', 'info' => ''], ['name' => '', 'info' => '']]) as $i => $m)
  <div class="border rounded-lg p-2 space-y-1">
    <input class="inp !py-1" name="methods[{{ $i }}][name]" value="{{ $m['name'] }}" placeholder="Method name (bKash / Nagad / Bank)">
    <textarea class="inp !py-1 text-sm" name="methods[{{ $i }}][info]" rows="2" placeholder="Number / account & instructions">{{ $m['info'] }}</textarea>
  </div>
  @endforeach
  <div class="text-xs text-slate-500">Empty the name to remove a method.</div>
  <button class="btn w-full justify-center">Save methods</button>
  <div class="text-xs">Sign-up link: <a class="text-indigo-600" href="/register" target="_blank">{{ url('/register') }}</a></div>
</form>
</div>
@endsection
