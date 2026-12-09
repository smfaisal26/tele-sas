@extends('layout')
@section('title', 'Leads')
@section('content')
<div class="card p-3 mb-4 overflow-x-auto">
  <div class="font-semibold mb-2">👥 Agent-wise numbers @if(request('group'))<span class="text-xs text-slate-500">(selected group only)</span>@endif</div>
  <table class="tbl"><tr><th>Agent</th><th>Total given</th><th>Not called yet</th><th>Didn't answer</th><th>Follow up</th><th>Order confirmed</th><th>Done</th><th></th></tr>
  @foreach($agents as $a)@php $x = $summary[(int) $a->id] ?? null; $c = (int) ($x->c ?? 0); @endphp
  <tr><td>{{ $a->name }}</td><td class="font-semibold">{{ number_format($c) }}</td><td>{{ number_format((int) ($x->fresh ?? 0)) }}</td><td>{{ number_format((int) ($x->retry ?? 0)) }}</td><td>{{ number_format((int) ($x->follow ?? 0)) }}</td><td class="text-green-700">{{ number_format((int) ($x->orders ?? 0)) }}</td><td>{{ number_format(max(0, $c - (int) ($x->fresh ?? 0) - (int) ($x->retry ?? 0) - (int) ($x->follow ?? 0))) }}</td>
  <td class="whitespace-nowrap">@if($c)<a class="text-indigo-600 text-xs" href="/leads?agent={{ $a->id }}{{ request('group') ? '&group='.request('group') : '' }}">See list →</a>
    @if((int) ($x->fresh ?? 0) + (int) ($x->retry ?? 0) + (int) ($x->follow ?? 0) > 0)
    <form method="POST" class="inline" action="/leads/unassign">@csrf<input type="hidden" name="from_agent" value="{{ $a->id }}"><input type="hidden" name="from_group" value="{{ request('group') }}"><button class="btn btn-sm btn-amber ml-1" onclick="return confirm('{{ $a->name }}: take back all not-finished numbers{{ request('group') ? ' of this list' : '' }}? They become unassigned.')">↩ Take back</button></form>
    @if(auth()->user()->hasPerm('leads'))<form method="POST" class="inline" action="/leads/delete-numbers">@csrf<input type="hidden" name="from_agent" value="{{ $a->id }}"><input type="hidden" name="from_group" value="{{ request('group') }}"><button class="btn btn-sm btn-red ml-1" onclick="return confirm('{{ $a->name }}: DELETE all not-finished numbers{{ request('group') ? ' of this list' : '' }}? This cannot be undone.')">🗑 Delete</button></form>@endif
    @endif
  @endif</td></tr>
  @endforeach
  </table>
  <div class="text-xs text-slate-500 mt-1">Take back / Delete only touch not-finished numbers (not called, didn't answer, follow up). Pick a Group in the filter below to do it for one list only. Called/ordered numbers stay.</div>
</div>
<div class="card p-3 mb-4 overflow-x-auto">
  <div class="font-semibold mb-2">Groups</div>
  <table class="tbl"><tr><th>Group</th><th>Product</th><th>Leads</th><th>Assign unassigned leads to agents</th><th></th></tr>
  @foreach($groups as $g)
  <tr><td><a class="text-indigo-600 font-semibold" href="/leads?group={{ $g->id }}">{{ $g->name }}</a></td><td>{{ $g->product->name ?? '—' }}</td><td>{{ $g->leads_count }}</td>
  <td><form method="post" action="/leads/assign" class="flex flex-wrap gap-2 items-center">@csrf<input type="hidden" name="group_id" value="{{ $g->id }}">
    <select name="agents[]" multiple class="inp !w-56 !py-1 text-xs" size="2">@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <button class="btn btn-sm">Assign equally</button></form></td>
  <td class="whitespace-nowrap">@if(auth()->user()->hasPerm('export'))<a class="btn btn-green btn-sm" href="/lead-groups/{{ $g->id }}/download">⬇ Download</a>@endif
  @if(auth()->user()->hasPerm('delete'))<form class="inline" method="post" action="/lead-groups/{{ $g->id }}" onsubmit="return confirm('Delete group & its uncalled leads?')">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Del</button></form>@endif</td></tr>
  @endforeach
  </table>
</div>

<div class="card p-3 mb-4">
  <div class="font-semibold mb-2">🔁 Transfer pending leads from one agent to others</div>
  <form method="post" action="/leads/assign" class="flex flex-wrap gap-2 items-end">@csrf
    <div><label class="lbl">From agent</label><select class="inp" name="from_agent">@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
    <div><label class="lbl">To agent(s)</label><select class="inp" name="agents[]" multiple size="2">@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
    <div><label class="lbl">List (for take back)</label><select class="inp" name="from_group"><option value="">All lists</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></div>
    <button class="btn">Transfer</button>
    <button class="btn btn-red" formaction="/leads/unassign" onclick="return confirm('Take back this agent\'s pending numbers? They will become unassigned.')">↩ Take back (Unassign)</button>
  </form>
  <div class="text-xs text-slate-500 mt-1">Take back = the agent's not-finished numbers (new, call back, didn't answer) return to the list as unassigned. Called/ordered ones stay.</div>
</div>

<form method="get" class="flex flex-wrap gap-2 mb-3">
  <select class="inp !w-auto" name="group"><option value="">All groups</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected(request('group')==$g->id)>{{ $g->name }}</option>@endforeach</select>
  <select class="inp !w-auto" name="status"><option value="">All status</option><option value="new" @selected(request('status')=='new')>New</option><option value="no_answer_all" @selected(request('status')=='no_answer_all')>Didn't answer (all)</option>@foreach(\App\Models\Lead::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status')==$k)>{{ $l }}</option>@endforeach</select>
  <select class="inp !w-auto" name="agent"><option value="">Any agent</option><option value="none" @selected(request('agent')=='none')>Unassigned</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent')==$a->id)>{{ $a->name }}</option>@endforeach</select>
  <input class="inp !w-40" name="phone" value="{{ request('phone') }}" placeholder="Phone">
  <button class="btn btn-gray">Filter</button>
</form>

<form method="post" action="/leads/assign" class="card overflow-x-auto">@csrf
  <div class="p-2 flex gap-2 items-center border-b text-sm">Selected → <select name="agents[]" class="inp !w-48 !py-1">@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select><button class="btn btn-sm">Assign selected</button><button class="btn btn-sm btn-red" formaction="/leads/unassign">↩ Unassign selected</button>@if(auth()->user()->hasPerm('leads'))<button class="btn btn-sm btn-red" formaction="/leads/delete-numbers" onclick="return confirm('Delete the selected numbers? This cannot be undone.')">🗑 Delete selected</button>@endif @if(auth()->user()->hasPerm('leads'))<details class="inline-block relative"><summary class="btn btn-sm btn-amber cursor-pointer list-none">➕ Add selected to product</summary>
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
