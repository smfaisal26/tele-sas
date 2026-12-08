@extends('layout')
@section('title', 'Orders')
@section('content')
<div class="flex flex-wrap gap-1 mb-3">
  @foreach(['all' => 'All'] + \App\Models\Order::STATUSES as $k => $l)
    <a href="?status={{ $k }}" class="btn btn-sm {{ $status==$k ? '' : 'btn-gray' }}">{{ $l }} @if($k!=='all')<span class="opacity-70">({{ $counts[$k] ?? 0 }})</span>@endif</a>
  @endforeach
  <a href="/orders/create" class="btn btn-sm btn-green ml-auto">+ Manual order</a>
</div>
<form class="flex flex-wrap gap-2 mb-3"><input type="hidden" name="status" value="{{ $status }}">
  <input class="inp !w-48" name="q" value="{{ request('q') }}" placeholder="ID / phone / name">
  <select class="inp !w-auto" name="agent"><option value="">All agents</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent')==$a->id)>{{ $a->name }}</option>@endforeach</select>
  <input class="inp !w-auto" type="date" name="from" value="{{ request('from') }}"><input class="inp !w-auto" type="date" name="to" value="{{ request('to') }}">
  <button class="btn btn-gray">Search</button></form>

<form method="post" action="/orders/bulk" class="card overflow-x-auto">@csrf
<div class="p-2 border-b flex flex-wrap gap-2 items-center text-sm">With selected:
  <select name="action" class="inp !w-auto !py-1">
    <option value="courier">🚚 Send to Steadfast</option><option value="print">🖨 Print invoices</option>
    @foreach(\App\Models\Order::STATUSES as $k => $l)<option value="{{ $k }}">Mark: {{ $l }}</option>@endforeach
  </select><button class="btn btn-sm" formtarget="_self">Apply</button></div>
<table class="tbl"><tr><th><input type="checkbox" onclick="document.querySelectorAll('.oc').forEach(c=>c.checked=this.checked)"></th><th>#</th><th>Customer</th><th>Items</th><th>COD</th><th>Agent</th><th>Risk</th><th>Status</th><th>Courier</th><th>Date</th></tr>
@foreach($orders as $o)
@php($h = $history[$o->phone] ?? null)
<tr><td><input class="oc" type="checkbox" name="ids[]" value="{{ $o->id }}"></td>
<td><a class="text-indigo-600 font-semibold" href="/orders/{{ $o->id }}">#{{ $o->id }}</a></td>
<td>{{ $o->customer_name }}<div class="text-xs text-slate-500">{{ $o->phone }}<br>{{ \Illuminate\Support\Str::limit($o->address, 40) }}</div></td>
<td class="text-xs">@foreach($o->items as $i){{ $i->name }} ×{{ $i->qty }}<br>@endforeach</td>
<td class="font-semibold">৳{{ $o->total }}</td><td>{{ $o->agent->name ?? '—' }}</td>
<td class="text-xs">@if($h && $h->t > 1)✔{{ $h->d }} ✖{{ $h->r }} @if($h->r > 0 && $h->r >= $h->d)<span class="badge bg-red-100 text-red-700">High risk</span>@endif @else <span class="text-slate-400">new</span>@endif</td>
<td><span class="badge">{{ \App\Models\Order::STATUSES[$o->status] }}</span></td>
<td class="text-xs">{{ $o->tracking_code }}</td><td class="text-xs">{{ $o->created_at->format('d M h:i A') }}</td></tr>
@endforeach
</table></form>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
