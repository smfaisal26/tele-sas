@extends('layout')
@section('title', $user->exists ? 'Edit user' : 'Add user')
@section('content')
<form method="post" action="{{ $user->exists ? '/users/'.$user->id : '/users' }}" class="card p-5 max-w-3xl space-y-4">
@csrf @if($user->exists) @method('PUT') @endif
<div class="grid sm:grid-cols-2 gap-3">
  <div><label class="lbl">Name</label><input class="inp" name="name" value="{{ old('name', $user->name) }}" required></div>
  <div><label class="lbl">Email (login)</label><input class="inp" type="email" name="email" value="{{ old('email', $user->email) }}" required></div>
  <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ old('phone', $user->phone) }}"></div>
  <div><label class="lbl">Employee ID</label><input class="inp" name="employee_id" value="{{ old('employee_id', $user->employee_id) }}"></div>
  <div><label class="lbl">Role</label><select class="inp" name="role">@foreach($roles as $k => $l)<option value="{{ $k }}" @selected(old('role', $user->role)==$k)>{{ $l }}</option>@endforeach</select></div>
  <div><label class="lbl">Team Leader (for agents)</label><select class="inp" name="team_leader_id"><option value="">—</option>@foreach($leaders as $l)<option value="{{ $l->id }}" @selected($user->team_leader_id==$l->id)>{{ $l->name }}</option>@endforeach</select></div>
  <div><label class="lbl">Password {{ $user->exists ? '(leave empty to keep)' : '' }}</label><input class="inp" type="password" autocomplete="new-password" name="password" {{ $user->exists ? '' : 'required' }} minlength="6"></div>
  <label class="flex items-center gap-2 mt-5"><input type="checkbox" name="active" value="1" @checked($user->active ?? true)> Active</label>
</div>
<div><div class="lbl">Products this agent will work on (agents only — none ticked = all products)</div>
<div class="grid sm:grid-cols-3 gap-2">@foreach($products as $p)<label class="flex items-center gap-2 p-2 border rounded-lg text-sm"><input type="checkbox" name="product_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, array_map('intval', $user->product_ids ?? [])))> {{ $p->name }}</label>@endforeach</div>
<div class="text-xs text-slate-500 mt-1">Agent will only get numbers from lists of these products, and can only order these products.</div></div>
@if(auth()->user()->isAdmin())<div><div class="lbl">Manager / Team Leader permissions (Admin has all)</div>
<div class="grid sm:grid-cols-3 gap-2">@foreach(\App\Models\User::PERMS as $k => $l)<label class="flex items-center gap-2 p-2 border rounded-lg text-sm"><input type="checkbox" name="permissions[]" value="{{ $k }}" @checked(in_array($k, $user->permissions ?? []))> {{ $l }}@if(in_array($k, \App\Models\User::NOT_FOR_TL))<span class="text-xs text-slate-400">(not for Team Leader)</span>@endif</label>@endforeach</div></div>@endif
<button class="btn">Save</button>
</form>
@endsection
