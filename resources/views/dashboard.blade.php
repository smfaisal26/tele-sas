@extends('layout')
@section('title', 'Dashboard')
@section('content')
@include('partials.stats')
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
