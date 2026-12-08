@extends('layout')
@section('title', 'Follow-ups')
@section('content')
<div class="card overflow-x-auto"><table class="tbl"><tr><th>When</th><th>Customer</th><th>Status</th><th>Note</th><th></th></tr>
@foreach($leads as $l)
<tr class="{{ $l->callback_at && $l->callback_at->isPast() ? 'bg-red-50' : '' }}"><td>{{ $l->callback_at?->format('d M h:i A') }} @if($l->callback_at && $l->callback_at->isPast())<span class="badge bg-red-100 text-red-700">Overdue</span>@endif</td>
<td>{{ $l->name }}</td><td>{{ $l->status }}</td><td class="text-xs">{{ $l->note }}</td><td><a class="btn btn-sm" href="/dialer/{{ $l->id }}/open">Open</a></td></tr>
@endforeach
</table></div>{{ $leads->links() }}
@endsection
