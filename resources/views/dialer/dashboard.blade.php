@extends('layout')
@section('title', 'My Dashboard')
@section('content')
@include('partials.stats')
<div class="grid lg:grid-cols-2 gap-4">
  <div class="card p-4">
    <div class="font-semibold mb-2">📞 Today's calls by result <span class="text-xs text-slate-500">(talk time {{ intdiv($talk, 60) }} min)</span></div>
    @forelse($todayCalls as $st => $c)
      <div class="flex justify-between text-sm border-b py-1"><span>{{ \App\Models\Lead::STATUSES[$st] ?? ucfirst($st) }}</span><b>{{ $c }}</b></div>
    @empty <div class="text-sm text-slate-500">No calls yet today.</div> @endforelse
    <a href="/dialer" class="btn btn-green w-full justify-center mt-3">📞 Start calling</a>
  </div>
  <div class="card p-4">
    <div class="font-semibold mb-2">📦 My latest orders</div>
    @forelse($recent as $o)
      <div class="flex justify-between text-sm border-b py-1"><span>#{{ $o->id }} · {{ $o->customer_name }} <span class="text-xs text-slate-500">{{ $o->items->pluck('name')->join(', ') }}</span></span><span>৳{{ number_format($o->total) }} <span class="badge">{{ \App\Models\Order::STATUSES[$o->status] ?? $o->status }}</span></span></div>
    @empty <div class="text-sm text-slate-500">No orders yet.</div> @endforelse
    <a href="/dialer/orders" class="btn btn-gray w-full justify-center mt-3">All my orders</a>
  </div>
</div>
@endsection
