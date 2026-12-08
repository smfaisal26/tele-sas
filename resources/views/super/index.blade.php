@extends('layout')
@section('title', 'Super Admin')
@section('content')
@include('partials.stats')
<div class="flex justify-between items-center mb-3"><h2 class="font-bold text-lg">Companies</h2><a class="btn" href="/super/companies/create">+ New Company</a></div>
<div class="card overflow-x-auto">
<table class="tbl">
<tr><th>#</th><th>Company</th><th>Plan</th><th>Expires</th><th>Users</th><th>Features</th><th>Status</th><th></th></tr>
@foreach($companies as $c)
<tr>
  <td>{{ $c->id }}</td><td class="font-semibold">{{ $c->name }}<div class="text-xs text-slate-500">{{ $c->phone }}</div></td>
  <td>{{ $c->plan }}</td><td>{{ $c->expires_at?->format('d M Y') ?? '—' }}</td><td>{{ $c->users_count }}</td>
  <td class="text-xs">@foreach(\App\Models\Company::FEATURES as $k => $l) @if($c->hasFeature($k))<span class="badge">{{ $l }}</span> @endif @endforeach</td>
  <td>{!! $c->active ? '<span class="badge bg-green-100 text-green-700">Active</span>' : '<span class="badge bg-red-100 text-red-700">Inactive</span>' !!}</td>
  <td class="whitespace-nowrap">
    <a class="btn btn-gray btn-sm" href="/super/companies/{{ $c->id }}/edit">Edit</a>
    <form class="inline" method="post" action="/super/companies/{{ $c->id }}/toggle">@csrf<button class="btn btn-sm {{ $c->active ? 'btn-red' : 'btn-green' }}">{{ $c->active ? 'Block' : 'Activate' }}</button></form>
    <form class="inline" method="post" action="/super/companies/{{ $c->id }}/login">@csrf<button class="btn btn-sm btn-amber">Login as admin</button></form>
  </td>
</tr>
@endforeach
</table>
</div>
@endsection
