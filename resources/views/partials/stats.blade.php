<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mb-4">
@foreach($stats as $k => $v)
  <div class="card p-3"><div class="text-xs text-slate-500">{{ $k }}</div><div class="text-xl font-bold">{{ $v }}</div></div>
@endforeach
</div>
