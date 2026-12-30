@extends('layout')
@section('title', 'All numbers')
@section('content')
<div class="flex flex-wrap items-center gap-2 mb-3"><a href="/groups" class="text-sm text-indigo-600">← Call Lists (Groups)</a><span class="text-sm text-slate-500">Search every group's numbers, assign the ticked ones or add them to a product.</span></div>

<form method="get" class="flex flex-wrap gap-2 mb-3">
  <select class="inp !w-auto" name="group"><option value="">All groups</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected(request('group')==$g->id)>{{ $g->name }}</option>@endforeach</select>
  <select class="inp !w-auto" name="status"><option value="">All status</option><option value="new" @selected(request('status')=='new')>New</option><option value="no_answer_all" @selected(request('status')=='no_answer_all')>Didn't answer (all)</option>@foreach(\App\Models\Lead::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $l }}</option>@endforeach</select>
  <select class="inp !w-auto" name="agent"><option value="">Any agent</option><option value="none" @selected(request('agent')=='none')>Unassigned</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent')==$a->id)>{{ $a->name }}</option>@endforeach</select>
  <input class="inp !w-40" name="phone" value="{{ request('phone') }}" placeholder="Phone">
  <button class="btn btn-gray">Filter</button>
</form>

<form method="post" action="/leads/assign" class="card overflow-x-auto">@csrf
  <div class="p-2 flex gap-2 items-center border-b text-sm">Selected → <select name="agents[]" class="inp !w-48 !py-1">@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select><button class="btn btn-sm">Assign selected</button>@if(auth()->user()->hasPerm('leads'))<details class="inline-block relative"><summary class="btn btn-sm btn-amber cursor-pointer list-none">➕ Add selected to product</summary>
<div class="absolute z-10 mt-1 w-64 card p-3 space-y-1 bg-white">@foreach($products ?? [] as $p)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="product_ids[]" value="{{ $p->id }}"> {{ $p->name }}</label>@endforeach
<button class="btn btn-sm w-full justify-center mt-2" formaction="/leads/copy-selected">Add</button></div></details>@endif</div>
  <table class="tbl"><tr><th><input type="checkbox" onclick="document.querySelectorAll('.lc').forEach(c=>c.checked=this.checked)"></th><th>Name</th><th>Phone</th><th>Address</th><th>Group</th><th>Agent</th><th>Status</th><th>Tries</th><th>Last call</th></tr>
  @foreach($leads as $l)
  <tr><td><input class="lc" type="checkbox" name="ids[]" value="{{ $l->id }}"></td><td><a class="text-indigo-600" href="/leads/{{ $l->id }}">{{ $l->name ?: '—' }}</a></td><td>{{ $l->phone }}</td><td class="text-xs text-gray-600 max-w-xs">{{ $l->address ?: '—' }}</td><td>{{ $l->group->name ?? '' }}</td><td>{{ $l->agent->name ?? '—' }}</td>
  <td><span class="badge">{{ \App\Models\Lead::STATUSES[$l->status] ?? $l->status }}</span></td><td>{{ $l->attempts }}</td><td>{{ $l->last_called_at?->diffForHumans() }}</td></tr>
  @endforeach
  </table>
</form>
<div class="mt-3">{{ $leads->links() }}</div>
@endsection
