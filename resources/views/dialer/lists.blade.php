@extends('layout')
@section('title', 'Lead List')
@section('content')
<div class="card overflow-x-auto">
  <div class="p-3 font-semibold border-b bg-amber-50 flex items-center gap-2">📋 My Lead Lists
    @if($active)<a href="/dialer/lists/0/call" class="btn btn-sm btn-gray ml-auto">Call all lists together</a>@endif</div>
  <table class="tbl">
    <tr><th class="text-center">SL No</th><th>Group Name</th><th>Product</th><th>Remarks</th><th class="text-center">Number Qty</th><th class="text-center">Knocked Qty</th><th class="text-center">Action</th></tr>
    @forelse($groups as $i => $g)
    @php $x = $rows[(int) $g->id]; @endphp
    <tr class="{{ $active === (int) $g->id ? 'bg-indigo-50' : '' }}">
      <td class="text-center">{{ $i + 1 }}</td>
      <td class="font-semibold">{{ $g->name }}</td>
      <td>{{ $g->product->name ?? '—' }}</td>
      <td class="text-xs text-slate-600">{{ $g->note ?: '—' }}</td>
      <td class="text-center">{{ number_format((int) $x->c) }}</td>
      <td class="text-center">{{ number_format((int) $x->knocked) }}</td>
      <td class="text-center">@if($active === (int) $g->id)<a href="/dialer" class="btn btn-sm btn-green">▶ Calling</a>@else<a href="/dialer/lists/{{ $g->id }}/call" class="btn btn-sm">📞 Call</a>@endif</td>
    </tr>
    @empty
    <tr><td colspan="7" class="text-center text-slate-500 p-6">No lists assigned to you yet.</td></tr>
    @endforelse
  </table>
</div>
@endsection
