@extends('layout')
@section('title', 'Lead: '.$lead->phone)
@section('content')
<div class="grid md:grid-cols-2 gap-4">
<div class="card p-4 space-y-1"><div class="text-xl font-bold">{{ $lead->name ?: 'No name' }}</div><div>{{ $lead->phone }}</div><div class="text-sm text-slate-500">{{ $lead->address }}</div>
<div><span class="badge">{{ $lead->status }}</span> · Group: {{ $lead->group->name ?? '—' }}</div><div class="text-sm">Note: {{ $lead->note }}</div></div>
<div class="card p-4"><div class="font-semibold mb-2">Orders</div>@forelse($orders as $o)<div class="text-sm"><a class="text-indigo-600" href="/orders/{{ $o->id }}">#{{ $o->id }}</a> ৳{{ $o->total }} <span class="badge">{{ $o->status }}</span></div>@empty<div class="text-sm text-slate-500">None</div>@endforelse</div>
</div>
<div class="card mt-4 overflow-x-auto"><div class="p-3 font-semibold border-b">Call history</div><table class="tbl"><tr><th>Time</th><th>Agent</th><th>Status</th><th>Duration</th><th>Note</th></tr>
@foreach($lead->calls as $c)<tr><td>{{ $c->created_at->format('d M h:i A') }}</td><td>{{ $c->agent->name }}</td><td>{{ $c->status }}</td><td>{{ gmdate('i:s', $c->duration) }}</td><td>{{ $c->note }}</td></tr>@endforeach</table></div>
@endsection
