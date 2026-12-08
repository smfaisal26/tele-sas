@extends('layout')
@section('title', 'Users & Staff')
@section('content')
<div class="flex justify-between mb-3">@if(auth()->user()->hasPerm('users'))<a class="btn btn-gray" href="/login-history">Login history</a>@else<span class="text-sm text-slate-500">Agents in your team</span>@endif<a class="btn" href="/users/create">+ {{ auth()->user()->isTL() ? 'Add agent' : 'Add user' }}</a></div>
<div class="card overflow-x-auto"><table class="tbl">
<tr><th>Name</th><th>Email</th><th>Role</th><th>Team Leader</th><th>Wallet</th><th>Status</th><th></th></tr>
@foreach($users as $x)
<tr><td class="font-semibold">{{ $x->name }} <div class="text-xs text-slate-500">{{ $x->employee_id }} {{ $x->phone }}</div></td><td>{{ $x->email }}</td>
<td><span class="badge">{{ $x->roleLabel() }}</span>@if($x->productScope())<div class="text-xs text-indigo-700 mt-1">📦 {{ collect($x->productScope())->map(fn ($i) => $productNames[$i] ?? null)->filter()->join(', ') }}</div>@endif</td><td>{{ $x->teamLeader->name ?? '—' }}</td><td>৳{{ number_format($x->wallet) }}</td>
<td>{!! $x->active ? '<span class="text-green-600">Active</span>' : '<span class="text-red-600">Blocked</span>' !!}</td>
<td class="whitespace-nowrap"><a class="btn btn-gray btn-sm" href="/users/{{ $x->id }}/edit">Edit</a>
@if($x->id !== auth()->id())<form class="inline" method="post" action="/users/{{ $x->id }}/toggle">@csrf<button class="btn btn-sm {{ $x->active ? 'btn-red' : 'btn-green' }}">{{ $x->active ? 'Block' : 'Activate' }}</button></form>@endif</td></tr>
@endforeach
</table></div>
@endsection
