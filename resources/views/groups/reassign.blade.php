@php
  $S = \App\Models\Lead::STATUSES;
  $kinds = ['new' => '🆕 Not called yet', 'no_answer' => '📵 No Answer', 'busy' => '⛔ Busy', 'switched_off' => '📴 Switched Off', 'not_reachable' => '📡 Not Reachable', 'follow_up' => $S['follow_up'], 'call_back' => $S['call_back'], 'interested' => $S['interested']];
  $on = old('statuses', ['new', ...\App\Models\Lead::RETRY]);
  $toOld = array_map('intval', old('agents', []));
  $grOld = array_map('intval', (array) old('groups', array_filter([request('group')])));
@endphp
<form method="post" action="/leads/reassign" id="ra" class="card p-4 mb-4 border-2 !border-indigo-200">@csrf
  <div class="font-semibold text-lg mb-3">🔄 Reassign numbers to another agent</div>
  <div class="mb-3"><div class="lbl">1. Which numbers?</div>
    <div class="text-xs text-slate-500 mb-1">Group <span id="ra-gsum" class="font-semibold text-indigo-700"></span>
      <button type="button" class="ml-2 text-indigo-600 underline" data-ra-groups="all">Select all</button>
      <button type="button" class="ml-2 text-indigo-600 underline" data-ra-groups="">Clear</button></div>
    <div class="flex flex-wrap gap-2 max-h-44 overflow-y-auto mb-3">@forelse($groups as $g)
      <label class="flex items-center gap-2 border rounded-lg px-3 py-2 text-sm cursor-pointer bg-white"><input type="checkbox" name="groups[]" value="{{ $g->id }}" @checked(in_array((int) $g->id, $grOld, true))> <span>{{ $g->name }}@if($g->product)<span class="text-xs text-slate-500"> · {{ $g->product->name }}</span>@endif</span> <b class="text-indigo-700" data-gcount="{{ $g->id }}"></b></label>
    @empty<span class="text-sm text-slate-500">No group yet</span>@endforelse</div>
    <div class="text-xs text-slate-500 mb-1">Call result
      <button type="button" class="ml-2 text-indigo-600 underline" data-ra-pick="{{ implode(',', array_keys($kinds)) }}">Select all</button>
      <button type="button" class="ml-2 text-indigo-600 underline" data-ra-pick="{{ implode(',', \App\Models\Lead::RETRY) }}">Didn't answer</button>
      <button type="button" class="ml-2 text-indigo-600 underline" data-ra-pick="new">Not called</button></div>
    <div class="flex flex-wrap gap-2">@foreach($kinds as $k => $l)
      <label class="flex items-center gap-2 border rounded-lg px-3 py-2 text-sm cursor-pointer bg-white"><input type="checkbox" name="statuses[]" value="{{ $k }}" @checked(in_array($k, $on))> {{ $l }} <b class="text-indigo-700" data-count="{{ $k }}"></b></label>
    @endforeach</div></div>
  <div class="mb-3 grid sm:grid-cols-2 gap-3">
    <div><label class="lbl" for="ra-from">2. From agent</label><select class="inp" name="from" id="ra-from"><option value="all">All agents</option><option value="none" @selected(old('from') === 'none')>Unassigned</option>@foreach($owners as $a)<option value="{{ $a->id }}" @selected(old('from') == $a->id)>{{ $a->name }}{{ $a->active ? '' : ' (inactive)' }}</option>@endforeach</select></div>
    <div><label class="lbl" for="ra-limit">How many? (empty = all)</label><input class="inp" type="number" min="1" name="limit" id="ra-limit" value="{{ old('limit') }}" placeholder="All"></div>
  </div>
  <div class="mb-3"><div class="lbl">3. Give to (more than one = split equally)</div>
    <div class="flex flex-wrap gap-2">@forelse($agents as $a)
      <label class="flex items-center gap-2 border rounded-lg px-3 py-2 text-sm cursor-pointer bg-white"><input type="checkbox" name="agents[]" value="{{ $a->id }}" @checked(in_array((int) $a->id, $toOld, true))> {{ $a->name }}</label>
    @empty<span class="text-sm text-slate-500">No active agent</span>@endforelse</div></div>
  <button class="btn" id="ra-go">Reassign</button>
  <div class="text-xs text-slate-500 mt-2">Status, note and call history stay. The new agent gets 3 fresh tries on every number.</div>
</form>
@push('scripts')
<script>
(function () {
  const rows = @json($pending), f = document.getElementById('ra'), go = document.getElementById('ra-go');
  const from = f.elements['from'], limit = f.elements['limit'];
  const picked = n => [...f.querySelectorAll('input[name="' + n + '"]:checked')].map(i => i.value);
  function update() {
    f.querySelectorAll('input[name="agents[]"]').forEach(i => { i.disabled = i.value === from.value; if (i.disabled) i.checked = false; });
    const to = picked('agents[]').map(Number), st = picked('statuses[]'), gr = picked('groups[]').map(Number), count = {}, gcount = {};
    rows.forEach(r => {
      if (from.value === 'all' ? !r.a : r.a !== (from.value === 'none' ? 0 : Number(from.value))) return;
      if (to.includes(r.a)) return; // already with a chosen agent
      if (st.includes(r.s)) gcount[r.g] = (gcount[r.g] || 0) + r.c;
      if (gr.length && !gr.includes(r.g)) return; // no group ticked = all groups
      count[r.s] = (count[r.s] || 0) + r.c;
    });
    f.querySelectorAll('[data-count]').forEach(b => b.textContent = count[b.dataset.count] || 0);
    f.querySelectorAll('[data-gcount]').forEach(b => b.textContent = gcount[b.dataset.gcount] || 0);
    document.getElementById('ra-gsum').textContent = gr.length ? '(' + gr.length + ' selected)' : '(all groups)';
    let n = st.reduce((t, s) => t + (count[s] || 0), 0);
    if (Number(limit.value) > 0) n = Math.min(n, Number(limit.value));
    go.textContent = !to.length ? 'Select agent(s) to give to' : 'Reassign ' + n + ' numbers' + (to.length > 1 ? ' to ' + to.length + ' agents' : '');
    go.disabled = !n || !to.length; go.style.opacity = go.disabled ? .5 : 1;
  }
  f.addEventListener('input', update);
  f.addEventListener('submit', () => { go.disabled = true; });
  const tick = (name, want) => { f.querySelectorAll('input[name="' + name + '"]').forEach(i => i.checked = want === 'all' || want.split(',').includes(i.value)); update(); };
  f.querySelectorAll('[data-ra-groups]').forEach(b => b.addEventListener('click', () => tick('groups[]', b.dataset.raGroups)));
  f.querySelectorAll('[data-ra-pick]').forEach(b => b.addEventListener('click', () => tick('statuses[]', b.dataset.raPick)));
  // counts in the agent table open this box already filled in
  document.querySelectorAll('[data-ra-from]').forEach(b => b.addEventListener('click', () => {
    from.value = b.dataset.raFrom;
    tick('groups[]', '{{ (int) request('group') ?: '' }}'); // table counts are for the filtered group, or all
    tick('statuses[]', b.dataset.raStatus); f.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }));
  window.addEventListener('pageshow', update);
  update();
})();
</script>
@endpush
<div class="card p-3 mb-4 overflow-x-auto">
  <div class="font-semibold mb-2">👥 Agent-wise numbers @if(request('group'))<span class="text-xs text-slate-500">(selected group only · <a class="underline text-indigo-600" href="/groups#ra">show all</a>)</span>@endif</div>
  <table class="tbl"><tr><th>Agent</th><th>Total given</th><th>Not called yet</th><th>Didn't answer</th><th>Follow up</th><th>Order confirmed</th><th>Done</th><th></th></tr>
  @foreach($agents as $a)@php $x = $summary[(int) $a->id] ?? null; $c = (int) ($x->c ?? 0); @endphp
  <tr><td>{{ $a->name }}</td><td class="font-semibold">{{ number_format($c) }}</td><td>@if((int) ($x->fresh ?? 0))<button type="button" class="text-indigo-600 underline" title="Reassign these" data-ra-from="{{ $a->id }}" data-ra-status="new">{{ number_format((int) $x->fresh) }}</button>@else 0 @endif</td><td>@if((int) ($x->retry ?? 0))<button type="button" class="text-indigo-600 underline" title="Reassign these" data-ra-from="{{ $a->id }}" data-ra-status="{{ implode(',', \App\Models\Lead::RETRY) }}">{{ number_format((int) $x->retry) }}</button>@else 0 @endif</td><td>@if((int) ($x->follow ?? 0))<button type="button" class="text-indigo-600 underline" title="Reassign these" data-ra-from="{{ $a->id }}" data-ra-status="{{ implode(',', \App\Models\Lead::FOLLOW) }}">{{ number_format((int) $x->follow) }}</button>@else 0 @endif</td><td class="text-green-700">{{ number_format((int) ($x->orders ?? 0)) }}</td><td>{{ number_format(max(0, $c - (int) ($x->fresh ?? 0) - (int) ($x->retry ?? 0) - (int) ($x->follow ?? 0))) }}</td>
  <td class="whitespace-nowrap">@if($c)<a class="text-indigo-600 text-xs" href="/leads?agent={{ $a->id }}{{ request('group') ? '&group='.request('group') : '' }}">See list →</a>
    @if((int) ($x->fresh ?? 0) + (int) ($x->retry ?? 0) + (int) ($x->follow ?? 0) > 0)
    <form method="POST" class="inline" action="/leads/unassign">@csrf<input type="hidden" name="from_agent" value="{{ $a->id }}"><input type="hidden" name="from_group" value="{{ request('group') }}"><button class="btn btn-sm btn-amber ml-1" onclick="return confirm('{{ $a->name }}: take back all not-finished numbers{{ request('group') ? ' of this list' : '' }}? They become unassigned.')">↩ Take back</button></form>
    @endif
  @endif</td></tr>
  @endforeach
  </table>
  <div class="text-xs text-slate-500 mt-1">Tap a blue count to reassign those numbers. Take back only touches not-finished numbers (not called, didn't answer, follow up). To take back one group only, open the group and tap Reassign / take back. Called/ordered numbers stay.</div>
</div>
