@extends('layout')
@section('title', 'Live agent monitor')
@section('content')
<div class="text-xs text-slate-500 mb-2">Auto refresh every 15s</div>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
@foreach($agents as $a)
@php($col = ['on_call'=>'bg-green-500','ready'=>'bg-blue-500','break'=>'bg-amber-500','offline'=>'bg-slate-400'][$a->state] ?? 'bg-slate-400')
<div class="card p-4">
  <div class="flex items-center gap-2"><span class="w-3 h-3 rounded-full {{ $col }}"></span><b>{{ $a->name }}</b><span class="badge ml-auto">{{ str_replace('_',' ',$a->state) }}</span></div>
  <div class="grid grid-cols-2 gap-1 text-sm mt-2">
    <div>Calls: <b>{{ $a->calls_today }}</b></div><div>Orders: <b>{{ $a->orders_today }}</b></div>
    <div>Talk: <b>{{ round($a->talk_today/60) }}m</b></div><div>Pending: <b>{{ $a->pending }}</b></div>
  </div>
  <div class="text-xs text-slate-500 mt-1">Last seen {{ $a->last_seen_at?->diffForHumans() ?? 'never' }}</div>
</div>
@endforeach
</div>
@push('scripts')<script>setTimeout(()=>location.reload(), 15000)</script>@endpush
@endsection
