@extends('layout')
@section('title', 'My profile')
@section('content')
<form method="post" action="/profile" class="card p-5 max-w-md space-y-3">@csrf
  <div class="text-sm">{{ auth()->user()->name }} · {{ auth()->user()->email }}</div>
  <div><label class="lbl">Current password</label><input class="inp" type="password" name="current_password" required autocomplete="current-password"></div>
  <div><label class="lbl">New password (min 8)</label><input class="inp" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
  <div><label class="lbl">Confirm new password</label><input class="inp" type="password" name="password_confirmation" required autocomplete="new-password"></div>
  <button class="btn">Change password</button>
</form>
@endsection
