@extends('layout')
@section('title', 'Create company account')
@section('content')
<div class="min-h-screen bg-gradient-to-br from-indigo-600 to-slate-900 p-4 flex justify-center">
  <form method="post" action="/register" class="card p-6 w-full max-w-2xl space-y-4 my-6 h-fit">
    @csrf
    <div class="text-center">
      <div class="text-2xl font-bold text-indigo-700">10X TeleSAS</div>
      <div class="text-sm text-slate-500">Create your company account</div>
    </div>
    @if($errors->any())<div class="p-2 rounded bg-red-50 text-red-700 text-sm">{{ implode(' • ', $errors->all()) }}</div>@endif

    <div class="font-semibold border-b pb-1">1. Company & admin login</div>
    <div class="grid sm:grid-cols-2 gap-3">
      <div><label class="lbl">Company / business name</label><input class="inp" name="company_name" value="{{ old('company_name') }}" required></div>
      <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX"></div>
      <div><label class="lbl">Your name</label><input class="inp" name="admin_name" value="{{ old('admin_name') }}" required></div>
      <div><label class="lbl">Email (for login)</label><input class="inp" type="email" name="admin_email" value="{{ old('admin_email') }}" required></div>
      <div><label class="lbl">Password</label><input class="inp" type="password" name="password" required minlength="6"></div>
      <div><label class="lbl">Confirm password</label><input class="inp" type="password" name="password_confirmation" required minlength="6"></div>
      <div><label class="lbl">Referral code (optional)</label><input class="inp uppercase" name="referral_code" value="{{ old('referral_code', session('ref')) }}" placeholder="e.g. TXAB12CD"></div>
    </div>

    <div class="font-semibold border-b pb-1">2. Choose package</div>
    <div class="grid sm:grid-cols-2 gap-3">
      @forelse($plans as $p)
      <label class="card p-3 cursor-pointer flex gap-2 items-start has-[:checked]:ring-2 has-[:checked]:ring-indigo-500">
        <input type="radio" name="plan_id" value="{{ $p->id }}" data-price="{{ (float) $p->price }}" class="mt-1 planR" required @checked(old('plan_id', $loop->first ? $p->id : null) == $p->id)>
        <div><div class="font-bold">{{ $p->name }}</div>
          <div class="text-indigo-700 font-bold">৳{{ number_format($p->price) }} <span class="text-xs text-slate-500">/ {{ $p->duration_days }} days</span></div>
          <div class="text-xs">👥 {{ $p->max_agents ?: 'Unlimited' }} agents</div>
          <div class="text-xs mt-1">@foreach(\App\Models\Company::FEATURES as $k => $l) @if(($p->features ?? [])[$k] ?? false)<span class="badge mb-0.5">{{ $l }}</span> @endif @endforeach</div>
          @if($p->description)<div class="text-xs text-slate-500 mt-1">{{ $p->description }}</div>@endif
        </div>
      </label>
      @empty
      <div class="text-slate-500 text-sm">No packages available right now. Please contact us.</div>
      @endforelse
    </div>

    <div id="payBox" class="space-y-3">
      <div class="font-semibold border-b pb-1">3. Payment</div>
      <div class="p-3 rounded-lg bg-amber-50 text-sm">Pay <b>৳<span id="payAmt">0</span></b> with one of the methods below, then enter the number you paid from.</div>
      <div class="grid sm:grid-cols-2 gap-2">
        @forelse($methods as $m)
        <label class="card p-3 cursor-pointer flex gap-2 has-[:checked]:ring-2 has-[:checked]:ring-indigo-500">
          <input type="radio" name="payment_method" value="{{ $m['name'] }}" class="mt-1 payR" @checked(old('payment_method') === $m['name'])>
          <div><div class="font-bold">{{ $m['name'] }}</div><div class="text-xs whitespace-pre-line">{{ $m['info'] }}</div></div>
        </label>
        @empty
        <div class="text-slate-500 text-sm">Payment methods are not set yet. Please contact us.</div>
        @endforelse
      </div>
      <div class="sm:w-1/2"><label class="lbl">Sender number / account (the number you paid from)</label><input class="inp payI" name="sender_number" value="{{ old('sender_number') }}"></div>
    </div>

    <button class="btn w-full justify-center">Submit registration</button>
    <div class="text-center text-sm">Already have an account? <a href="/login" class="text-indigo-600 font-semibold">Login</a></div>
  </form>
</div>
<script>
function payUpd(){ const r=document.querySelector('.planR:checked'); const price=r?+r.dataset.price:0;
  document.getElementById('payAmt').textContent=price.toLocaleString();
  const need=price>0; document.getElementById('payBox').style.display=need?'':'none';
  document.querySelectorAll('.payI').forEach(i=>i.required=need); const p=document.querySelector('.payR'); if(p) p.required=need; }
document.querySelectorAll('.planR').forEach(r=>r.addEventListener('change',payUpd)); payUpd();
</script>
@endsection
