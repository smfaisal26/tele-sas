@extends('layout')
@section('title', 'Follow-ups')
@section('content')
<div class="flex flex-wrap gap-2 mb-3 items-center">
  <a href="?tab=today" class="btn btn-sm {{ $tab==='today' ? '' : 'btn-gray' }}">Today & overdue ({{ $counts['today'] }})</a>
  <a href="?tab=upcoming" class="btn btn-sm {{ $tab==='upcoming' ? '' : 'btn-gray' }}">Upcoming ({{ $counts['upcoming'] }})</a>
  <a href="?tab=all" class="btn btn-sm {{ $tab==='all' ? '' : 'btn-gray' }}">All ({{ $counts['all'] }})</a>
  <form method="get" class="flex gap-1 items-center"><input type="hidden" name="tab" value="date"><input class="inp !w-auto !py-1" type="date" name="date" value="{{ request('date') }}"><button class="btn btn-sm btn-gray">Show date</button></form>
</div>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Follow-up</th><th>Customer</th><th>Phone</th><th>List</th><th>Status</th><th>Note</th><th></th></tr>
@forelse($leads as $l)
@php $over = $l->callback_at && $l->callback_at->isPast(); @endphp
<tr class="{{ $over ? 'bg-red-50' : '' }}"><td class="whitespace-nowrap">{{ $l->callback_at?->format('d M, h:i A') }} @if($over)<span class="badge bg-red-100 text-red-700">Overdue</span>@elseif($l->callback_at?->isToday())<span class="badge bg-amber-100 text-amber-800">Today</span>@endif</td>
<td>{{ $l->name ?: '—' }}<div class="text-xs text-slate-500">{{ $l->address }}</div></td>
<td class="whitespace-nowrap">{{ $mask ? \App\Models\Lead::mask($l->phone) : $l->phone }}</td><td class="text-xs">{{ $l->group->name ?? '' }}</td>
<td><span class="badge">{{ \App\Models\Lead::STATUSES[$l->status] ?? $l->status }}</span></td><td class="text-xs">{{ $l->note }}</td>
<td><a class="btn btn-sm btn-green" href="/dialer/{{ $l->id }}/open">📞 Open</a></td></tr>
@empty
<tr><td colspan="7" class="text-center text-slate-500 p-6">No follow-ups here.</td></tr>
@endforelse
</table></div>{{ $leads->links() }}
@endsection
