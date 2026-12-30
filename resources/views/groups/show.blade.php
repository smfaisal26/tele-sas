@extends('layout')
@section('title', $group->name)
@section('content')
@php($S = ['new' => 'New'] + \App\Models\Lead::STATUSES)
@php($keep = array_filter(request()->only('q', 'agent')))
@php($red = ['not_interested', 'wrong_number', 'switched_off'])
<div class="grid lg:grid-cols-3 gap-4 items-start">
<div class="card p-5 lg:col-span-2 min-w-0">
  <div class="flex flex-wrap justify-between items-start gap-3 mb-3">
    <div class="min-w-0"><a href="/groups" class="text-xs text-indigo-600">← All groups</a>
      <h2 class="text-xl font-bold break-words">{{ $group->name }}</h2>
      <p class="text-sm text-slate-500">{{ number_format($total) }} numbers · {{ number_format($free) }} not distributed{{ $group->product ? ' · ' . $group->product->name : '' }}</p></div>
    <div class="flex flex-wrap gap-2">
    <a class="btn btn-gray btn-sm" href="/groups?group={{ $group->id }}#ra">🔄 Reassign / take back</a>
    @if(auth()->user()->hasPerm('leads') && auth()->user()->hasPerm('export'))<a class="btn btn-green btn-sm" href="/lead-groups/{{ $group->id }}/download">⬇ Download</a>@endif
    @if(auth()->user()->hasPerm('leads') && auth()->user()->hasPerm('delete'))<form method="post" action="/lead-groups/{{ $group->id }}" onsubmit="return confirm('Delete this group and its uncalled numbers?')">@csrf @method('DELETE')<input type="hidden" name="to" value="groups"><button class="btn btn-red btn-sm">Delete group</button></form>@endif
    </div>
  </div>
  <div class="flex flex-wrap gap-2 mb-3">
    @foreach(['' => 'All'] + $S as $k => $l)@php($n = $k === '' ? $byStatus->sum() : ($byStatus[$k] ?? 0))
    @if($n || $k === '' || request('status') === $k)<a href="/groups/{{ $group->id }}?{{ http_build_query($keep + array_filter(['status' => $k])) }}" class="rounded-full border px-3 py-1 text-sm font-semibold {{ (string) request('status') === (string) $k ? 'bg-slate-900 text-white border-slate-900' : 'bg-white hover:bg-slate-50' }}">{{ $l }} {{ number_format($n) }}</a>@endif
    @endforeach
  </div>
  <form method="get" class="flex flex-wrap gap-2 mb-3">@if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
    <input class="inp !w-48" name="q" value="{{ request('q') }}" placeholder="Number or name" aria-label="Number or name">
    <select class="inp !w-auto" name="agent" aria-label="Agent"><option value="">All agents</option>@unless(auth()->user()->isTL())<option value="none" @selected(request('agent') === 'none')>Not distributed</option>@endunless @foreach($owners as $a)<option value="{{ $a->id }}" @selected(request('agent') == $a->id)>{{ $a->name }}{{ $a->active ? '' : ' (inactive)' }}</option>@endforeach</select>
    <button class="btn btn-gray">Search</button></form>
  <div class="overflow-x-auto"><table class="tbl"><tr><th>Number</th><th>Name</th><th>Agent</th><th>Status</th><th>Last call</th><th>Note</th></tr>
  @forelse($leads as $l)
    <tr><td class="whitespace-nowrap"><a class="font-semibold text-indigo-600" href="/leads/{{ $l->id }}">{{ $l->phone }}</a></td><td>{{ $l->name ?: '—' }}</td><td>{{ $l->agent->name ?? '—' }}</td>
      <td><span class="badge {{ $l->status === 'order_confirmed' ? '!bg-green-100 !text-green-800' : (in_array($l->status, $red) ? '!bg-red-100 !text-red-700' : '') }}">{{ $S[$l->status] ?? $l->status }}</span></td>
      <td class="text-xs whitespace-nowrap">{{ $l->last_called_at?->format('d M, h:i A') ?? '—' }}</td><td class="text-xs">{{ $l->note }}</td></tr>
  @empty<tr><td colspan="6" class="text-slate-500">No numbers here</td></tr>
  @endforelse</table></div>
  <div class="mt-3">{{ $leads->links() }}</div>
</div>
<div class="space-y-4">
  <form method="post" action="/groups/{{ $group->id }}/distribute" class="card p-5 space-y-3">@csrf
    <h2 class="font-bold">Distribute to agents</h2>
    <div class="space-y-2 max-h-72 overflow-y-auto">@forelse($agents as $a)
      <label class="flex items-center gap-2 rounded-lg bg-slate-50 border px-3 py-2 text-sm cursor-pointer"><input type="checkbox" name="agents[]" value="{{ $a->id }}" @checked(in_array($a->id, old('agents', [])))> {{ $a->name }}@if($a->teamLeader)<span class="text-xs text-slate-500">· Leader: {{ $a->teamLeader->name }}</span>@endif</label>
    @empty<p class="text-sm text-slate-500">No active agent</p>@endforelse</div>
    <div><label class="lbl" for="d-which">Which numbers</label><select class="inp" id="d-which" name="which">@foreach(\App\Http\Controllers\GroupController::WHICH as $k => $l)<option value="{{ $k }}" @selected(old('which') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div><label class="lbl" for="d-per">How many per agent (empty = split all equally)</label><input class="inp" id="d-per" type="number" min="1" name="per_agent" value="{{ old('per_agent') }}" placeholder="e.g. 50"></div>
    <button class="btn w-full justify-center">Distribute</button>
  </form>
  @if(auth()->user()->hasPerm('leads'))
  <form method="post" enctype="multipart/form-data" action="/leads/upload" class="card p-5 space-y-3">@csrf<input type="hidden" name="to" value="groups"><input type="hidden" name="group_id" value="{{ $group->id }}">
    <h2 class="font-bold">Add more numbers</h2>
    @include('groups.numbers')
    <button class="btn w-full justify-center">Add numbers</button>
  </form>
  @endif
</div>
</div>
@endsection
