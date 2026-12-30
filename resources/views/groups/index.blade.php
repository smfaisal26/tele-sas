@extends('layout')
@section('title', 'Call Lists (Groups)')
@section('content')
@php($canAdd = auth()->user()->hasPerm('leads'))
<div class="grid lg:grid-cols-3 gap-4 items-start">
<div class="{{ $canAdd ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4 min-w-0">
  <div class="card p-5">
    <div class="flex flex-wrap justify-between gap-2"><h2 class="text-xl font-bold">Call Lists (Groups)</h2><span class="flex flex-wrap gap-2"><a class="btn btn-gray btn-sm" href="#ra">🔄 Reassign numbers</a><a class="btn btn-gray btn-sm" href="/leads">🔍 Search all numbers</a></span></div>
    <p class="text-sm text-slate-500 mb-4">Make a group of numbers, then open it to share them out between agents.</p>
    <div class="space-y-3">
    @forelse($groups as $g)@php($x = $counts[(int) $g->id] ?? null)
      <a href="/groups/{{ $g->id }}" class="flex flex-wrap items-center gap-x-6 gap-y-2 rounded-xl border bg-slate-50 px-4 py-3 hover:border-indigo-300 hover:bg-indigo-50">
        <div class="flex-1 min-w-[10rem]"><div class="font-bold break-words">{{ $g->name }}</div>
          <div class="text-xs text-slate-500">{{ $g->created_at->format('d M Y') }}@if($g->product) · {{ $g->product->name }}@endif @if($g->note) · {{ $g->note }}@endif</div></div>
        <div class="grid grid-cols-4 gap-4 text-center w-full sm:w-auto">
        @foreach([['Total', $x->c ?? 0, ''], ['Distributed', $x->given ?? 0, ''], ['Remaining', $x->todo ?? 0, ''], ['Orders', $x->orders ?? 0, 'text-green-700']] as [$l, $n, $cls])
          <div class="sm:min-w-[4.5rem]"><div class="font-bold text-lg leading-tight {{ $cls }}">{{ number_format((int) $n) }}</div><div class="text-xs text-slate-500">{{ $l }}</div></div>
        @endforeach</div>
      </a>
    @empty<p class="text-sm text-slate-500">No group yet.{{ $canAdd ? ' Make the first one with the New group form.' : '' }}</p>
    @endforelse</div>
    <p class="text-xs text-slate-500 mt-3">Remaining = not called yet or didn't answer.</p>
  </div>
  <div class="card p-5 overflow-x-auto">
    <h2 class="font-bold mb-3">Agents' work today</h2>
    <table class="tbl"><tr><th>Agent</th><th>Team leader</th><th class="!text-right">Remaining numbers</th><th class="!text-right">Calls today</th><th class="!text-right">Orders today</th></tr>
    @forelse($work as $w)
      <tr><td class="font-semibold">{{ $w->agent->name }}{{ $w->agent->active ? '' : ' (inactive)' }}</td><td class="text-slate-500">{{ $w->agent->teamLeader->name ?? '—' }}</td>
        <td class="text-right">{{ number_format($w->left) }}</td><td class="text-right">{{ number_format($w->calls) }}</td><td class="text-right font-bold text-green-700">{{ number_format($w->orders) }}</td></tr>
    @empty<tr><td colspan="5" class="text-slate-500">No agent yet</td></tr>
    @endforelse</table>
  </div>
</div>
@if($canAdd)
<form method="post" enctype="multipart/form-data" action="/leads/upload" class="card p-5 space-y-3">@csrf<input type="hidden" name="to" value="groups">
  <h2 class="font-bold">New group</h2>
  <div><label class="lbl" for="g-name">Group name</label><input class="inp" id="g-name" name="group_name" value="{{ old('group_name') }}" required maxlength="190" placeholder="e.g. Banasree area - December"></div>
  <div><label class="lbl" for="g-product">Product (optional)</label><select class="inp" id="g-product" name="product_id"><option value="">—</option>@foreach($products as $p)<option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
  <div><label class="lbl" for="g-note">Note (optional)</label><input class="inp" id="g-note" name="note" value="{{ old('note') }}"></div>
  @include('groups.numbers')
  <button class="btn w-full justify-center">Create group</button>
</form>
@endif
</div>
<div class="mt-4">@include('groups.reassign')</div>
@endsection
