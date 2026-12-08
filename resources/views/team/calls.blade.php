@extends('layout')
@section('title', 'Call logs & recordings')
@section('content')
<form class="flex flex-wrap gap-2 mb-3"><select class="inp !w-auto" name="agent"><option value="">All agents</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent')==$a->id)>{{ $a->name }}</option>@endforeach</select>
<input class="inp !w-auto" type="date" name="date" value="{{ request('date') }}"><label class="flex items-center gap-1 text-sm"><input type="checkbox" name="rec" value="1" @checked(request('rec'))> With recording</label><button class="btn btn-gray">Filter</button></form>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Time</th><th>Agent</th><th>Customer</th><th>Status</th><th>Dur.</th><th>Note</th><th>Recording / Feedback</th></tr>
@foreach($calls as $c)<tr><td class="text-xs">{{ $c->created_at->format('d M h:i A') }}</td><td>{{ $c->agent->name }}</td><td><a class="text-indigo-600" href="/leads/{{ $c->lead_id }}">{{ $c->lead->name ?? $c->lead->phone }}</a></td><td><span class="badge">{{ $c->status }}</span></td><td>{{ gmdate('i:s', $c->duration) }}</td><td class="text-xs">{{ $c->note }}</td>
<td>@if($c->recording)<audio controls preload="none" class="h-8" src="/team/calls/{{ $c->id }}/recording"></audio>@endif
<form method="post" action="/team/calls/{{ $c->id }}/feedback" class="flex gap-1 mt-1">@csrf<input class="inp !py-1 text-xs" name="feedback" value="{{ $c->feedback }}" placeholder="Feedback"><button class="btn btn-sm btn-gray">✓</button></form></td></tr>@endforeach
</table></div>{{ $calls->links() }}
@endsection
