@extends('layout')
@section('title', 'Create order')
@section('content')
@if($prev->count())<div class="mb-3 p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm">⚠️ এই নাম্বারে আগে {{ $prev->count() }}টি অর্ডার আছে: @foreach($prev as $o) #{{ $o->id }} ({{ $o->status }}) @endforeach</div>@endif
<form method="post" action="/dialer/{{ $lead->id }}/order" class="card p-5 max-w-3xl space-y-3">
@csrf
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">Customer name</label><input class="inp" name="customer_name" value="{{ old('customer_name', $lead->name) }}" required></div>
  <div><label class="lbl">Phone</label><div class="inp bg-slate-100 select-none">{{ $lead->company->setting('mask_phone', true) ? \App\Models\Lead::mask($lead->phone) : $lead->phone }}</div></div>
</div>
<div><label class="lbl">Full address</label><textarea class="inp" name="address" rows="2" required>{{ old('address', $lead->address) }}</textarea></div>
@include('partials.order-items', ['defaultProduct' => $lead->group?->product_id])
<div><label class="lbl">Order note</label><input class="inp" name="note" value="{{ old('note') }}"></div>
<div class="flex gap-2"><button class="btn btn-green">✅ Submit order</button><a href="/dialer" class="btn btn-gray">Back</a></div>
</form>
@endsection
