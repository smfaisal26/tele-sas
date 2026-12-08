@extends('layout')
@section('title', 'Upload leads')
@section('wide', '1')
@section('content')
<form method="post" enctype="multipart/form-data" action="/leads/upload" class="card p-5 max-w-3xl space-y-4">
@csrf
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">New group name</label><input class="inp" name="group_name" placeholder="e.g. FB Leads – Hair Oil – Dec"></div>
  <div><label class="lbl">…or add to existing group</label><select class="inp" name="group_id"><option value="">—</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }} ({{ $g->leads_count }})</option>@endforeach</select></div>
  <div><label class="lbl">Product for this group</label><select class="inp" name="product_id"><option value="">—</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
  <div><label class="lbl">File (Excel .xlsx / .csv / .txt)</label><input class="inp" type="file" name="file" accept=".xlsx,.csv,.txt"></div>
</div>
<div><div class="lbl">Also use the same numbers for other products (optional)</div>
  <div class="grid sm:grid-cols-3 gap-2">@foreach($products as $p)<label class="flex items-center gap-2 p-2 border rounded-lg text-sm"><input type="checkbox" name="extra_products[]" value="{{ $p->id }}"> {{ $p->name }}</label>@endforeach</div>
  <div class="text-xs text-slate-500 mt-1">A separate list is made for each ticked product (name → product), so each one can go to different agents.</div></div>
<div><label class="lbl">…or paste numbers (one per line: <code>name, phone, address</code> or only phone)</label><textarea class="inp font-mono" rows="6" name="numbers"></textarea></div>
<div><label class="lbl">Note</label><input class="inp" name="note"></div>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_duplicate" value="1"> Allow duplicate numbers (default: a number already uploaded for the same product is skipped)</label>
<p class="text-xs text-slate-500">Phone column is detected automatically. Blacklisted & invalid numbers are skipped. Numbers like +8801…, 8801…, 1… are auto-fixed to 01….</p>
<button class="btn">Upload</button>
</form>

<div class="card mt-5 overflow-x-auto w-full">
  <div class="p-3 border-b flex justify-between items-center">
    <div class="font-semibold">📋 Uploaded lists ({{ $groups->count() }})</div>
    <div class="text-sm text-slate-500">Total numbers: <b>{{ number_format($groups->sum('leads_count')) }}</b></div>
  </div>
  <table class="tbl">
    <tr><th>#</th><th>Name</th><th>Quantity</th><th>Product</th><th>Not assigned</th><th>Called</th><th>Didn't answer</th><th>Pending</th><th>Orders</th><th>Uploaded</th><th class="w-64"></th></tr>
    @forelse($groups as $i => $g)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td class="font-semibold">{{ $g->name }}@if($g->note)<div class="text-xs text-slate-500 font-normal">{{ $g->note }}</div>@endif</td>
      <td class="font-bold text-indigo-700">{{ number_format($g->leads_count) }}</td>
      <td>{{ $g->product->name ?? '—' }}</td>
      <td>{{ number_format($g->unassigned_count) }}</td>
      <td>{{ number_format($g->called_count) }}</td>
      <td><a class="text-indigo-600" href="/leads?group={{ $g->id }}&status=no_answer_all">{{ number_format($g->no_answer_count) }}</a></td>
      <td>{{ number_format($g->pending_count) }}</td>
      <td>{{ number_format($g->confirmed_count) }}</td>
      <td class="text-xs whitespace-nowrap">{{ $g->created_at->format('d M Y, h:i A') }}</td>
      <td class="whitespace-nowrap"><a class="btn btn-gray btn-sm" href="/leads?group={{ $g->id }}">View / Assign</a>
        <details class="inline-block align-top"><summary class="btn btn-sm btn-amber cursor-pointer list-none">➕ Assign to product(s)</summary>
          <form method="post" action="/lead-groups/{{ $g->id }}/copy" class="mt-1 w-72 card p-3 space-y-2 text-left whitespace-normal">@csrf
            <div class="text-xs text-slate-500">Tick one or more products. Same numbers will be copied into a new list for each product. Then assign them to agents.</div>
            <div class="max-h-40 overflow-y-auto space-y-1">@foreach($products as $p)@if((int) $p->id !== (int) $g->product_id)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="product_ids[]" value="{{ $p->id }}"> {{ $p->name }}</label>@endif @endforeach</div>
            <select class="inp" name="which"><option value="all">All numbers</option><option value="no_order">Only numbers without an order</option><option value="interested">Only ordered / interested customers</option><option value="no_answer">Only numbers that did not answer (No answer / Busy / Switched off / Not reachable)</option></select>
            <input class="inp" name="name" placeholder="New list name (optional)">
            <button class="btn btn-sm w-full justify-center">Create list(s)</button>
          </form></details>
        @if(auth()->user()->hasPerm('export'))<a class="btn btn-green btn-sm" href="/lead-groups/{{ $g->id }}/download">⬇ Download</a>@endif
        @if(auth()->user()->hasPerm('delete'))<form class="inline" method="post" action="/lead-groups/{{ $g->id }}" onsubmit="return confirm('Delete this list and its uncalled numbers?')">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Del</button></form>@endif</td>
    </tr>
    @empty <tr><td colspan="11" class="text-slate-500 p-4">No lists uploaded yet</td></tr>
    @endforelse
  </table>
</div>
@endsection
