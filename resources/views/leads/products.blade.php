@extends('layout')
@section('title', 'Lists → Products & Agents')
@section('content')
<form method="get" class="flex flex-wrap gap-2 mb-3 items-center">
  <select class="inp !w-auto" name="product"><option value="">Any product</option>@foreach($products as $id => $n)<option value="{{ $id }}" @selected(request('product')==$id)>{{ $n }}</option>@endforeach</select>
  <select class="inp !w-auto" name="agent"><option value="">Any agent</option>@foreach($agentList as $id => $n)<option value="{{ $id }}" @selected(request('agent')==$id)>{{ $n }}</option>@endforeach</select>
  <button class="btn btn-gray">Filter</button>
</form>
<div class="space-y-3">
@forelse($families as $f)
<div class="card overflow-x-auto">
  <div class="p-3 border-b flex flex-wrap gap-2 items-center"><span class="font-bold">📋 {{ $f['root']->name }}</span>
    <span class="badge">{{ $f['lists']->pluck('product_id')->filter()->unique()->count() }} product(s)</span>
    <span class="text-xs text-slate-500">Uploaded {{ $f['root']->created_at->format('d M Y') }}</span></div>
  <table class="tbl"><tr><th>Product</th><th>List</th><th>Numbers</th><th>Assigned to agents</th><th></th></tr>
  @foreach($f['lists'] as $g)
    @php $rows = $byAgent[$g->id] ?? collect(); $un = (int) optional($rows->firstWhere('assigned_to', null))->c; @endphp
    <tr><td class="font-semibold">{{ $g->product->name ?? '— No product' }}</td><td class="text-xs">{{ $g->name }}</td><td>{{ number_format($g->leads_count) }}</td>
    <td class="text-xs">
      @foreach($rows->whereNotNull('assigned_to')->sortByDesc('c') as $x)<span class="badge bg-indigo-100 text-indigo-700 mr-1 mb-1">{{ $agents[$x->assigned_to] ?? 'Agent #'.$x->assigned_to }}: {{ number_format($x->c) }}</span>@endforeach
      @if($un)<span class="badge bg-amber-100 text-amber-800">Unassigned: {{ number_format($un) }}</span>@endif
    </td>
    <td><a class="btn btn-gray btn-sm" href="/leads?group={{ $g->id }}">View / Assign</a></td></tr>
  @endforeach
  </table>
</div>
@empty
<div class="card p-6 text-center text-slate-500">No lists found.</div>
@endforelse
</div>
@endsection
