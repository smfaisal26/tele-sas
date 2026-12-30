@extends('layout')
@section('title', 'Call history')
@section('content')
@php
  $dur = fn ($s) => $s <= 0 ? '—' : ($s >= 60 ? intdiv($s, 60) . 'm ' : '') . ($s % 60) . 's';
  $d = fn ($n) => now()->subDays($n)->toDateString();
  $quick = ['Today' => [$d(0), $d(0)], 'Yesterday' => [$d(1), $d(1)], '7 days' => [$d(6), $d(0)], '30 days' => [$d(29), $d(0)]];
  $now = [$from->toDateString(), $to->toDateString()];
  $keep = array_filter(request()->only('agent', 'status', 'phone', 'rec'));
  $S = \App\Models\Lead::STATUSES;
@endphp
<div class="card p-5 mb-4">
  <div class="flex flex-wrap justify-between gap-3 mb-3">
    <div class="flex flex-wrap gap-2">@foreach($quick as $l => $q)<a href="/team/calls?{{ http_build_query($keep + ['from' => $q[0], 'to' => $q[1]]) }}" class="rounded-full border px-3 py-1 text-sm font-semibold {{ $q === $now ? 'bg-slate-900 text-white border-slate-900' : 'bg-white hover:bg-slate-50' }}">{{ $l }}</a>@endforeach</div>
    @if(auth()->user()->hasPerm('export'))<a class="btn btn-green btn-sm" href="/team/calls?{{ http_build_query($keep + ['from' => $now[0], 'to' => $now[1], 'export' => 1]) }}">⬇ Download CSV</a>@endif
  </div>
  <form class="flex flex-wrap gap-2 items-center">
    <select class="inp !w-auto" name="agent" aria-label="Agent"><option value="">All agents</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent')==$a->id)>{{ $a->name }}</option>@endforeach</select>
    <select class="inp !w-auto" name="status" aria-label="Result"><option value="">All results</option>@foreach($S as $k => $l)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>@endforeach</select>
    <input class="inp !w-auto" type="date" name="from" value="{{ $now[0] }}" aria-label="From date"><input class="inp !w-auto" type="date" name="to" value="{{ $now[1] }}" aria-label="To date">
    <input class="inp !w-40" name="phone" value="{{ request('phone') }}" placeholder="Number" aria-label="Number">
    <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="rec" value="1" @checked(request('rec'))> With recording</label>
    <button class="btn">Filter</button></form>
</div>
<div class="card overflow-x-auto mb-4"><table class="tbl"><tr><th>Agent (this period)</th><th class="!text-right">Calls</th><th class="!text-right">Total talk</th><th class="!text-right">Average</th><th class="!text-right">Orders</th></tr>
@forelse($summary as $x)<tr><td class="font-semibold">{{ $x->name }}</td><td class="text-right">{{ number_format($x->calls) }}</td><td class="text-right">{{ $dur($x->talk) }}</td><td class="text-right">{{ $dur($x->avg) }}</td><td class="text-right font-bold text-green-700">{{ number_format($x->orders) }}</td></tr>
@empty<tr><td colspan="5" class="text-slate-500">No calls in this period</td></tr>@endforelse</table>
<p class="text-xs text-slate-500 p-3 border-t">Talk time is approximate: from tapping Call until the agent saves the result. Orders are all orders the agent made in this period, whichever result is filtered.</p></div>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Time</th><th>Agent</th><th>Number</th><th>Talk</th><th>Result</th><th>Note</th><th>Recording / Feedback</th></tr>
@foreach($calls as $c)<tr><td class="text-xs whitespace-nowrap">{{ $c->created_at->format('d M Y, h:i A') }}</td><td>{{ $c->agent->name }}</td><td><a class="text-indigo-600" href="/leads/{{ $c->lead_id }}">{{ $c->lead->phone }}</a>@if($c->lead->name)<span class="text-xs text-slate-500"> · {{ $c->lead->name }}</span>@endif</td><td class="whitespace-nowrap">{{ $dur($c->duration) }}</td>
<td><span class="badge {{ $c->status === 'order_confirmed' ? '!bg-green-100 !text-green-800' : (in_array($c->status, ['not_interested', 'wrong_number', 'switched_off']) ? '!bg-red-100 !text-red-700' : '') }}">{{ $S[$c->status] ?? $c->status }}</span></td><td class="text-xs">{{ $c->note }}</td>
<td>@if($c->recording)<audio controls preload="none" class="h-8" src="/team/calls/{{ $c->id }}/recording"></audio>@endif
<form method="post" action="/team/calls/{{ $c->id }}/feedback" class="flex gap-1">@csrf<input class="inp !py-1 text-xs" name="feedback" value="{{ $c->feedback }}" placeholder="Feedback" aria-label="Feedback"><button class="btn btn-sm btn-gray">✓</button></form></td></tr>@endforeach
</table></div><div class="mt-3">{{ $calls->links() }}</div>
@endsection
