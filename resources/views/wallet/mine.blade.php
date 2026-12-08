@extends('layout')
@section('title', 'My wallet')
@section('content')
<div class="grid md:grid-cols-3 gap-4 mb-4">
  <div class="card p-5"><div class="text-sm text-slate-500">Balance</div><div class="text-3xl font-bold text-green-700">৳{{ number_format(auth()->user()->wallet, 2) }}</div></div>
  <form method="post" action="/wallet/withdraw" class="card p-5 md:col-span-2 flex flex-wrap gap-2 items-end">@csrf
    <div><label class="lbl">Amount</label><input class="inp" type="number" name="amount" required></div>
    <div><label class="lbl">Payment method</label>@if($methods)<select class="inp" name="method" required><option value="">Select</option>@foreach($methods as $m)<option @selected(old('method')==$m)>{{ $m }}</option>@endforeach</select>@else<input class="inp" name="method" placeholder="bKash / Nagad" required>@endif</div>
    <div><label class="lbl">Account / number</label><input class="inp" name="account" value="{{ old('account') }}" placeholder="01XXXXXXXXX" required></div>
    <button class="btn">Request withdraw</button></form>
</div>
<div class="grid md:grid-cols-3 gap-4">
<div class="card md:col-span-2 overflow-x-auto"><div class="p-3 font-semibold border-b">Transactions</div><table class="tbl"><tr><th>Date</th><th>Type</th><th>Note</th><th>Amount</th></tr>
@foreach($tx as $t)<tr><td class="text-xs">{{ $t->created_at->format('d M h:i A') }}</td><td><span class="badge">{{ $t->type }}</span></td><td class="text-xs">{{ $t->note }}</td><td class="{{ $t->amount < 0 ? 'text-red-600' : 'text-green-700' }} font-semibold">৳{{ $t->amount }}</td></tr>@endforeach</table>{{ $tx->links() }}</div>
<div class="card p-3"><div class="font-semibold mb-2">Withdraw requests</div>@foreach($withdraws as $w)<div class="text-sm border-b py-1">৳{{ $w->amount }} · {{ $w->method }} · <span class="badge">{{ $w->status }}</span></div>@endforeach</div>
</div>
@endsection
