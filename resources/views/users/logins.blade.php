@extends('layout')
@section('title', 'Login history')
@section('content')
<div class="card overflow-x-auto"><table class="tbl"><tr><th>User</th><th>Time</th><th>IP</th><th>Device</th></tr>
@foreach($rows as $r)<tr><td>{{ $r->user->name }}</td><td>{{ $r->created_at->timezone('Asia/Dhaka')->format('d M, h:i A') }}</td><td>{{ $r->ip }}</td><td class="text-xs">{{ \Illuminate\Support\Str::limit($r->agent, 80) }}</td></tr>@endforeach
</table></div>{{ $rows->links() }}
@endsection
