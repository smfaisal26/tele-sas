@extends('layout')
@section('title', 'Manual order')
@section('content')
<form method="post" action="/orders" class="card p-5 max-w-3xl space-y-3">@csrf
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">Customer name</label><input class="inp" name="customer_name" value="{{ old('customer_name') }}" required></div>
  <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ old('phone') }}" required></div>
</div>
<div><label class="lbl">Address</label><textarea class="inp" name="address" rows="2" required>{{ old('address') }}</textarea></div>
@include('partials.order-items')
<div><label class="lbl">Note</label><input class="inp" name="note"></div>
<button class="btn btn-green">Create order</button>
</form>
@endsection
