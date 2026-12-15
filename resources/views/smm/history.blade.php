@extends('layout')
@section('title', 'SMM click history')
@section('content')
<div class="card p-3 mb-4">
  <div class="font-semibold mb-2">📊 Today's WhatsApp clicks</div>
  <div class="flex flex-wrap gap-2">@forelse($today as $t)<span class="badge">{{ $t->user->name ?? '#'.$t->user_id }}: {{ $t->c }}</span>@empty<span class="text-sm text-slate-500">No clicks today</span>@endforelse</div>
</div>
<form method="get" class="card p-3 mb-3 flex flex-wrap gap-2 items-end">
  @if($agents->count())<select class="inp !w-auto" name="user"><option value="">Everyone</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('user') == $a->id)>{{ $a->name }}</option>@endforeach</select>@endif
  <input type="date" class="inp !w-auto" name="date" value="{{ request('date') }}">
  <button class="btn btn-gray">Filter</button> <a href="/{{ auth()->user()->isAgent() ? 'dialer/smm' : 'smm' }}" class="btn btn-sm">← Back to SMM</a>
</form>
<div class="card overflow-x-auto"><table class="tbl">
  <tr><th>Time</th><th>By</th><th>Customer</th><th>Phone</th><th>List</th><th>Opened on</th><th>Message</th></tr>
  @forelse($rows as $r)
  <tr><td class="text-xs whitespace-nowrap">{{ $r->created_at->timezone('Asia/Dhaka')->format('d M y, h:i A') }}</td><td>{{ $r->user->name ?? '' }}</td><td>{{ $r->lead->name ?? '—' }}</td><td>{{ auth()->user()->isAgent() && auth()->user()->company->setting('mask_phone', true) ? \App\Models\Lead::mask($r->phone) : $r->phone }}</td><td class="text-xs">{{ $r->lead->group->name ?? '' }}</td>
    <td class="text-xs">{{ ['mobile' => '📱 Mobile', 'app' => '💻 Desktop app', 'web' => '🌐 Web'][$r->device] ?? $r->device }}</td><td class="text-xs max-w-sm">{{ $r->message }}</td></tr>
  @empty<tr><td colspan="7" class="text-center text-slate-500 p-6">No clicks yet.</td></tr>@endforelse
</table></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
