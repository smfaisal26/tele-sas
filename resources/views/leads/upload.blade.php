@extends('layout')
@section('title', 'Upload leads')
@section('content')
<form method="post" enctype="multipart/form-data" action="/leads/upload" class="card p-5 max-w-3xl space-y-4">
@csrf
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">New group name</label><input class="inp" name="group_name" placeholder="e.g. FB Leads – Hair Oil – Dec"></div>
  <div><label class="lbl">…or add to existing group</label><select class="inp" name="group_id"><option value="">—</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></div>
  <div><label class="lbl">Product for this group</label><select class="inp" name="product_id"><option value="">—</option>@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
  <div><label class="lbl">File (Excel .xlsx / .csv / .txt)</label><input class="inp" type="file" name="file" accept=".xlsx,.csv,.txt"></div>
</div>
<div><label class="lbl">…or paste numbers (one per line: <code>name, phone, address</code> or only phone)</label><textarea class="inp font-mono" rows="6" name="numbers"></textarea></div>
<div><label class="lbl">Note</label><input class="inp" name="note"></div>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="allow_duplicate" value="1"> Allow duplicate numbers (default: duplicates are skipped)</label>
<p class="text-xs text-slate-500">Phone column is detected automatically. Blacklisted & invalid numbers are skipped. Numbers like +8801…, 8801…, 1… are auto-fixed to 01….</p>
<button class="btn">Upload</button>
</form>
@endsection
