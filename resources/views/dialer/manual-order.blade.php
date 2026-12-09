@extends('layout')
@section('title', 'New order')
@section('content')
<form method="post" action="/dialer/manual-order" class="card p-5 max-w-3xl space-y-3">
@csrf
<div class="text-sm text-slate-500">For customers who called you, messaged on WhatsApp/Facebook, etc. The order goes to your account (commission included).</div>
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">Customer name</label><input class="inp" name="customer_name" value="{{ old('customer_name') }}" required></div>
  <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" inputmode="tel" required></div>
</div>
<div><label class="lbl">Full address</label><textarea class="inp" name="address" rows="2" required>{{ old('address') }}</textarea></div>
@include('partials.order-items', ['defaultProduct' => $products->first()?->id])
<div><label class="lbl">Order note</label><input class="inp" name="note" value="{{ old('note') }}"></div>
<div class="flex gap-2"><button class="btn btn-green">✅ Submit order</button><a href="/dialer/orders" class="btn btn-gray">Back</a></div>
</form>
@endsection
