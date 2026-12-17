@extends('layout')
@section('title', 'Login')
@section('content')
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-indigo-600 to-slate-900 p-4">
  <form method="post" action="/login" class="card p-6 w-full max-w-sm space-y-4">
    @csrf
    <div class="text-center">
      <div class="text-2xl font-bold text-indigo-700">10X TeleSAS</div>
      <div class="text-sm text-slate-500">Telemarketing CRM & Auto Dialer</div>
    </div>
    @if(session('ok'))<div class="p-2 rounded bg-green-50 text-green-700 text-sm">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="p-2 rounded bg-red-50 text-red-700 text-sm">{{ $errors->first() }}</div>@endif
    <div><label class="lbl">Email</label><input class="inp" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
    <div><label class="lbl">Password</label><input class="inp" type="password" name="password" required></div>
    <label class="text-sm flex items-center gap-2"><input type="checkbox" name="remember" value="1"> Remember me</label>
    <button class="btn w-full justify-center">Login</button>
    <a href="/register" class="btn btn-gray w-full justify-center">🏢 Register your company</a>
    <a href="/app.apk" download="TeleSAS.apk" class="btn btn-green w-full justify-center">📱 Download Android App</a>
  </form>
</div>
@endsection
