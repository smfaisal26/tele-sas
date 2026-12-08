@extends('layout')
@section('title', 'Blacklist / DND')
@section('content')
<form method="post" action="/blacklist" class="card p-3 mb-4 flex flex-wrap gap-2 items-end">@csrf
  <div><label class="lbl">Phone</label><input class="inp" name="phone" required></div>
  <div><label class="lbl">Reason</label><input class="inp" name="reason" placeholder="Fraud / DND / abusive"></div>
  <button class="btn btn-red">Add to blacklist</button>
</form>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Phone</th><th>Reason</th><th>Added</th><th></th></tr>
@foreach($rows as $r)<tr><td>{{ $r->phone }}</td><td>{{ $r->reason }}</td><td>{{ $r->created_at->format('d M Y') }}</td><td><form method="post" action="/blacklist/{{ $r->id }}">@csrf @method('DELETE')<button class="btn btn-gray btn-sm">Remove</button></form></td></tr>@endforeach
</table></div>{{ $rows->links() }}
@endsection
