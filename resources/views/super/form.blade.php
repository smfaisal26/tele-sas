@extends('layout')
@section('title', $company->exists ? 'Edit Company' : 'New Company')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
<form method="post" action="{{ $company->exists ? '/super/companies/'.$company->id : '/super/companies' }}" class="card p-5 lg:col-span-2 space-y-4">
  @csrf @if($company->exists) @method('PUT') @endif
  <div class="grid sm:grid-cols-2 gap-3">
    <div><label class="lbl">Company name</label><input class="inp" name="name" value="{{ old('name', $company->name) }}" required></div>
    <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ old('phone', $company->phone) }}"></div>
  </div>

  @unless($company->exists)
  <div class="p-3 rounded-lg bg-indigo-50 space-y-3">
    <div class="font-semibold">📦 Package</div>
    <div class="grid sm:grid-cols-3 gap-3">
      <div class="sm:col-span-3"><label class="lbl">Choose package</label>
        <select class="inp" name="plan_id" id="planSel" onchange="pickPlan()"><option value="">Custom (set below manually)</option>
        @foreach($plans as $p)<option value="{{ $p->id }}" @selected(old('plan_id')==$p->id)>{{ $p->name }} — ৳{{ number_format($p->price) }} / {{ $p->duration_days }} days · {{ $p->max_agents ?: 'Unlimited' }} agents</option>@endforeach</select></div>
      <div><label class="lbl">Amount received (৳)</label><input class="inp" type="number" name="amount" id="amt" value="{{ old('amount') }}"></div>
      <div><label class="lbl">Payment method</label><input class="inp" name="method" placeholder="bKash / Cash / Bank" value="{{ old('method') }}"></div>
    </div>
    <p class="text-xs text-slate-500">Package দিলে মেয়াদ, এজেন্ট লিমিট আর ফিচার প্যাকেজ থেকে বসে যাবে।</p>
  </div>
  @endunless

  <div class="grid sm:grid-cols-2 gap-3">
    <div><label class="lbl">Subscription expires</label><input class="inp" type="date" name="expires_at" value="{{ old('expires_at', $company->expires_at?->format('Y-m-d')) }}"></div>
    <div><label class="lbl">Max agents (0 = unlimited)</label><input class="inp" type="number" min="0" name="max_agents" id="maxAg" value="{{ old('max_agents', $company->max_agents ?? 0) }}"></div>
  </div>
  <div>
    <div class="lbl">Features (on/off)</div>
    <div class="grid sm:grid-cols-3 gap-2">
    @foreach(\App\Models\Company::FEATURES as $k => $l)
      <label class="flex items-center gap-2 p-2 border rounded-lg"><input type="checkbox" class="feat" data-k="{{ $k }}" name="features[{{ $k }}]" value="1" @checked($company->hasFeature($k))> {{ $l }}</label>
    @endforeach
    </div>
  </div>

  <div class="border-t pt-4"><div class="font-semibold mb-2">🔐 Company Admin login</div>
  <div class="grid sm:grid-cols-3 gap-3">
    <div><label class="lbl">Admin name</label><input class="inp" name="admin_name" value="{{ old('admin_name', $company->admin->name ?? '') }}" {{ $company->exists ? '' : 'required' }}></div>
    <div><label class="lbl">Admin email (login)</label><input class="inp" type="email" name="admin_email" value="{{ old('admin_email', $company->admin->email ?? '') }}" {{ $company->exists ? '' : 'required' }}></div>
    <div><label class="lbl">{{ $company->exists ? 'New password (leave empty to keep)' : 'Password' }}</label><input class="inp" type="password" autocomplete="new-password" name="admin_password" minlength="6" {{ $company->exists ? '' : 'required' }}></div>
  </div></div>

  @if($company->exists)
    <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" @checked($company->active)> Company active</label>
  @endif
  <button class="btn">Save</button>
</form>

@if($company->exists)
<div class="space-y-4">
  <div class="card p-4 space-y-1">
    <div class="font-semibold">Current package</div>
    <div class="text-lg font-bold text-indigo-700">{{ $company->plan ?: 'Custom' }}</div>
    <div class="text-sm">Expires: <b>{{ $company->expires_at?->format('d M Y') ?? 'Never' }}</b>
      @if(!is_null($company->daysLeft()))<span class="badge {{ $company->daysLeft() < 0 ? 'bg-red-100 text-red-700' : ($company->daysLeft() <= 7 ? 'bg-amber-100 text-amber-800' : '') }}">{{ $company->daysLeft() < 0 ? 'Expired' : $company->daysLeft().' days left' }}</span>@endif</div>
    <div class="text-sm">Agents: {{ $company->users()->where('role','agent')->count() }} / {{ $company->max_agents ?: '∞' }}</div>
  </div>
  <form method="post" action="/super/companies/{{ $company->id }}/renew" class="card p-4 space-y-2">@csrf
    <div class="font-semibold">🔄 Renew / change package</div>
    <select class="inp" name="plan_id" required>@foreach($plans as $p)<option value="{{ $p->id }}" @selected($company->plan_id==$p->id)>{{ $p->name }} — ৳{{ number_format($p->price) }} / {{ $p->duration_days }}d</option>@endforeach</select>
    <input class="inp" type="number" name="amount" placeholder="Amount received (default: package price)">
    <input class="inp" name="method" placeholder="bKash / Cash / Bank">
    <input class="inp" name="note" placeholder="Note">
    <button class="btn btn-green w-full justify-center">Renew</button>
    <p class="text-xs text-slate-500">মেয়াদ বাকি থাকলে তার পর থেকে নতুন মেয়াদ যোগ হবে।</p>
  </form>
  <div class="card p-4"><div class="font-semibold mb-2">Payment history</div>
    @forelse($company->subscriptions as $s)<div class="text-xs border-b py-1">{{ $s->created_at->format('d M Y') }} · {{ $s->plan_name }} · <b>৳{{ number_format($s->amount) }}</b> · {{ $s->starts_at->format('d M') }}–{{ $s->ends_at->format('d M Y') }} {{ $s->method }}</div>
    @empty<div class="text-xs text-slate-500">No payments yet</div>@endforelse
  </div>
</div>
@endif
</div>
@unless($company->exists)
@php
$planJson = [];
foreach ($plans as $p) { $planJson[$p->id] = ['price' => (float) $p->price, 'max' => $p->max_agents, 'days' => $p->duration_days, 'f' => $p->features ?? []]; }
@endphp
@push('scripts')
<script>
const PLANS = {!! json_encode($planJson, JSON_HEX_TAG) !!};
function pickPlan(){ const p = PLANS[document.getElementById('planSel').value]; if(!p) return;
  document.getElementById('amt').value = p.price; document.getElementById('maxAg').value = p.max;
  document.querySelectorAll('.feat').forEach(c => c.checked = !!p.f[c.dataset.k]); }
</script>
@endpush
@endunless
@endsection
