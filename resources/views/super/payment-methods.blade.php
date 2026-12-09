@extends('layout')
@section('title', 'Payment methods')
@section('content')
<form method="post" action="/super/payment-methods" class="card p-4 space-y-3 max-w-xl">@csrf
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
@endsection
