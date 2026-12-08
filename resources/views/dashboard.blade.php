@extends('layout')
@section('title', 'Dashboard')
@section('content')
@include('partials.stats')
@if($profit)
<div class="card overflow-x-auto mb-4">
  <div class="p-3 font-semibold border-b">💹 Profit breakdown <span class="text-xs font-normal text-slate-500">(Delivered sales − Product cost − Delivery cost − Commission − Return loss)</span></div>
  <table class="tbl"><tr><th></th><th>Delivered sales</th><th>Product cost</th><th>Delivery cost</th><th>Commission</th><th>Return loss</th><th>Profit</th></tr>
  @foreach($profit as $label => $p)
    <tr><td class="font-semibold">{{ $label }}</td><td>৳{{ number_format($p['sales']) }}</td><td>−৳{{ number_format($p['productCost']) }}</td><td>−৳{{ number_format($p['deliveryCost']) }}</td><td>−৳{{ number_format($p['commission']) }}</td><td>−৳{{ number_format($p['returnCost']) }}</td>
    <td class="font-bold {{ $p['profit'] < 0 ? 'text-red-600' : 'text-green-700' }}">৳{{ number_format($p['profit']) }}</td></tr>
  @endforeach
  </table>
</div>
@endif
<div class="grid lg:grid-cols-3 gap-4">
  <div class="card lg:col-span-2 overflow-x-auto">
    <div class="p-3 font-semibold border-b">🏆 Agent leaderboard (today)</div>
    <table class="tbl"><tr><th>#</th><th>Agent</th><th>Calls</th><th>Orders</th><th>Status</th></tr>
    @forelse($agents->values() as $i => $a)
      <tr><td>{{ $i+1 }}</td><td>{{ $a->name }}</td><td>{{ $a->calls_count }}</td><td class="font-bold">{{ $a->today_orders }}</td><td><span class="badge">{{ $a->live_status }}</span></td></tr>
    @empty <tr><td colspan="5" class="text-slate-500">No agents yet. <a class="text-indigo-600" href="/users/create">Add agent</a></td></tr>
    @endforelse
    </table>
  </div>
  <div class="card">
    <div class="p-3 font-semibold border-b">⚠️ Low stock</div>
    <div class="p-3 text-sm space-y-1">
      @forelse($lowStock as $p)<div class="flex justify-between"><span>{{ $p->name }}</span><span class="text-red-600 font-bold">{{ $p->stock }}</span></div>
      @empty <div class="text-slate-500">All good</div> @endforelse
    </div>
  </div>
</div>
@endsection
