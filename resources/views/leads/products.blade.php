@extends('layout')
@section('title', 'Number → Products')
@section('content')
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
  <div class="card p-4"><div class="text-xs text-slate-500">Total numbers</div><div class="text-2xl font-bold">{{ number_format($stats['numbers']) }}</div></div>
  <div class="card p-4"><div class="text-xs text-slate-500">In 2+ products</div><div class="text-2xl font-bold text-indigo-700">{{ number_format($stats['multi']) }}</div></div>
</div>
<form method="get" class="flex flex-wrap gap-2 mb-3 items-center">
  <input class="inp !w-44" name="phone" value="{{ request('phone') }}" placeholder="Search phone">
  <select class="inp !w-auto" name="product"><option value="">Any product</option>@foreach($products as $id => $n)<option value="{{ $id }}" @selected(request('product')==$id)>{{ $n }}</option>@endforeach</select>
  <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="multi" value="1" @checked(request('multi'))> Only numbers in 2+ products</label>
  <button class="btn btn-gray">Filter</button>
</form>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Phone</th><th>Name</th><th>Products</th><th>Product → agent / status</th></tr>
@forelse($rows as $row)
<tr><td class="whitespace-nowrap font-mono">{{ $row->phone }}</td><td>{{ $row->name ?: '—' }}</td><td><span class="badge {{ $row->pc > 1 ? 'bg-indigo-100 text-indigo-700' : '' }}">{{ $row->pc }}</span></td>
<td class="text-xs">@foreach(($detail[$row->phone] ?? collect()) as $l)
  <div><b>{{ $products[$groups[$l->lead_group_id] ?? 0] ?? 'No product' }}</b> → {{ $l->agent->name ?? 'Unassigned' }} · {{ \App\Models\Lead::STATUSES[$l->status] ?? ucfirst($l->status) }}</div>
@endforeach</td></tr>
@empty
<tr><td colspan="4" class="text-center text-slate-500 p-6">No numbers found.</td></tr>
@endforelse
</table></div>{{ $rows->links() }}
@endsection
