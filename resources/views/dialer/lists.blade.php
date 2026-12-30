@extends('layout')
@section('title', 'Lead List')
@section('content')
@php($bn = fn ($n) => strtr((string) (int) $n, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']))
<div class="card !rounded-3xl p-5 sm:p-6 max-w-2xl mx-auto">
  <h1 class="text-2xl font-bold">আমার গ্রুপ</h1>
  <p class="text-slate-500 mb-4">একটি গ্রুপ বেছে নিন। সেই গ্রুপের নম্বর একটার পর একটা আসবে, ফলাফল সেভ করলেই পরের নম্বর।</p>
  <div class="space-y-3">
    @forelse($groups as $g)
    @php($x = $rows[(int) $g->id])
    @php($on = $active === (int) $g->id)
    <a href="{{ $on ? '/dialer' : "/dialer/lists/{$g->id}/call" }}" class="flex items-center gap-4 p-4 rounded-3xl border {{ $on ? 'border-green-600 bg-green-50' : 'border-slate-200' }} hover:border-green-600 active:bg-green-50">
      <span class="shrink-0 w-14 h-14 rounded-full flex items-center justify-center text-white {{ $x->todo > 0 ? 'bg-green-600' : 'bg-slate-400' }}">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      </span>
      <span class="flex-1 min-w-0">
        <span class="block text-lg font-bold leading-tight break-words">{{ $g->name }}</span>
        <span class="block text-sm text-slate-500">কল বাকি {{ $bn($x->todo) }} · মোট {{ $bn($x->c) }}</span>
        @if($g->product)<span class="block text-xs text-slate-500">{{ $g->product->name }}</span>@endif
        @if($g->note)<span class="block text-xs text-slate-500">{{ $g->note }}</span>@endif
      </span>
      <svg class="shrink-0 w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </a>
    @empty
    <div class="text-center text-slate-500 p-6">এখনো আপনাকে কোনো গ্রুপ দেওয়া হয়নি।</div>
    @endforelse
  </div>
  @if($groups->count() > 1)<a href="/dialer/lists/0/call" class="btn btn-gray w-full justify-center mt-4">সব গ্রুপ একসাথে কল করুন</a>@endif
</div>
@endsection
