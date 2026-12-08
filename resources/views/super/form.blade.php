@extends('layout')
@section('title', $company->exists ? 'Edit Company' : 'New Company')
@section('content')
<form method="post" action="{{ $company->exists ? '/super/companies/'.$company->id : '/super/companies' }}" class="card p-5 max-w-3xl space-y-4">
  @csrf @if($company->exists) @method('PUT') @endif
  <div class="grid sm:grid-cols-2 gap-3">
    <div><label class="lbl">Company name</label><input class="inp" name="name" value="{{ old('name', $company->name) }}" required></div>
    <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ old('phone', $company->phone) }}"></div>
    <div><label class="lbl">Plan</label><select class="inp" name="plan">@foreach(['trial','basic','pro','enterprise'] as $p)<option @selected($company->plan==$p)>{{ $p }}</option>@endforeach</select></div>
    <div><label class="lbl">Subscription expires</label><input class="inp" type="date" name="expires_at" value="{{ old('expires_at', $company->expires_at?->format('Y-m-d')) }}"></div>
  </div>
  <div>
    <div class="lbl">Features (on/off)</div>
    <div class="grid sm:grid-cols-3 gap-2">
    @foreach(\App\Models\Company::FEATURES as $k => $l)
      <label class="flex items-center gap-2 p-2 border rounded-lg"><input type="checkbox" name="features[{{ $k }}]" value="1" @checked($company->hasFeature($k))> {{ $l }}</label>
    @endforeach
    </div>
  </div>
  @if($company->exists)
    <label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" @checked($company->active)> Company active</label>
  @else
    <div class="border-t pt-4"><div class="font-semibold mb-2">Company Admin login</div>
    <div class="grid sm:grid-cols-3 gap-3">
      <div><label class="lbl">Admin name</label><input class="inp" name="admin_name" value="{{ old('admin_name') }}" required></div>
      <div><label class="lbl">Admin email</label><input class="inp" type="email" name="admin_email" value="{{ old('admin_email') }}" required></div>
      <div><label class="lbl">Password</label><input class="inp" name="admin_password" required minlength="6"></div>
    </div></div>
  @endif
  <button class="btn">Save</button>
</form>
@endsection
