@extends('layout')
@section('title', 'Subscription packages')
@section('content')
<div class="grid lg:grid-cols-3 gap-4">
<div class="lg:col-span-2 grid sm:grid-cols-2 gap-3 content-start">
@forelse($plans as $p)
  <div class="card p-4 {{ $p->active ? '' : 'opacity-60' }}">
    <div class="flex justify-between"><div class="font-bold text-lg">{{ $p->name }}</div>@unless($p->active)<span class="badge bg-red-100 text-red-700">Hidden</span>@endunless</div>
    <div class="text-2xl font-bold text-indigo-700">৳{{ number_format($p->price) }} <span class="text-sm text-slate-500">/ {{ $p->duration_days }} days</span></div>
    <div class="text-sm">👥 {{ $p->max_agents ?: 'Unlimited' }} agents · 🏢 {{ $p->companies_count }} companies</div>
    <div class="text-xs mt-1">@foreach(\App\Models\Company::FEATURES as $k => $l) @if(($p->features ?? [])[$k] ?? false)<span class="badge">{{ $l }}</span> @endif @endforeach</div>
    @if($p->description)<div class="text-xs text-slate-500 mt-1">{{ $p->description }}</div>@endif
    <a href="/super/plans/{{ $p->id }}/edit" class="btn btn-gray btn-sm mt-2">Edit</a>
  </div>
@empty <div class="text-slate-500">No packages yet. Create one →</div>
@endforelse
</div>
<form method="post" action="{{ $plan->exists ? '/super/plans/'.$plan->id : '/super/plans' }}" class="card p-4 space-y-3 h-fit">@csrf @if($plan->exists) @method('PUT') @endif
  <div class="font-semibold">{{ $plan->exists ? 'Edit package' : '+ New package' }}</div>
  <div><label class="lbl">Name</label><input class="inp" name="name" value="{{ old('name', $plan->name) }}" placeholder="Basic / Pro / Enterprise" required></div>
  <div class="grid grid-cols-2 gap-2">
    <div><label class="lbl">Price (৳)</label><input class="inp" type="number" name="price" value="{{ old('price', $plan->price) }}" required></div>
    <div><label class="lbl">Duration (days)</label><input class="inp" type="number" name="duration_days" value="{{ old('duration_days', $plan->duration_days) }}" required></div>
  </div>
  <div><label class="lbl">Max agents (0 = unlimited)</label><input class="inp" type="number" name="max_agents" value="{{ old('max_agents', $plan->max_agents ?? 0) }}"></div>
  <div><div class="lbl">Features</div>@foreach(\App\Models\Company::FEATURES as $k => $l)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="features[{{ $k }}]" value="1" @checked(($plan->features ?? [])[$k] ?? false)> {{ $l }}</label>@endforeach</div>
  <div><label class="lbl">Description</label><textarea class="inp" name="description" rows="2">{{ old('description', $plan->description) }}</textarea></div>
  <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" @checked($plan->active ?? true)> Active (show when creating company)</label>
  <button class="btn w-full justify-center">Save package</button>
  @if($plan->exists)<a href="/super/plans" class="text-sm text-indigo-600">+ New package instead</a>@endif
</form>
</div>
@endsection
