@extends('layout')
@section('title', 'Business reports')
@section('content')
@php
$tabs = auth()->user()->isTL() ? ['agents' => '🏆 Agent performance']
    : ['products' => '🛍️ Product sales', 'monthly' => '📅 Monthly', 'calls' => '📞 Call report', 'agents' => '🏆 Agent performance'];
@endphp
<div class="flex flex-wrap gap-1 mb-3">@foreach($tabs as $k => $l)<a href="?tab={{ $k }}" class="btn btn-sm {{ $tab==$k ? '' : 'btn-gray' }}">{{ $l }}</a>@endforeach</div>

<form class="flex flex-wrap gap-2 mb-3 items-end"><input type="hidden" name="tab" value="{{ $tab }}">
  @if($tab === 'monthly')
    <div><label class="lbl">Year</label><select class="inp !w-auto" name="year">@for($y = now()->year; $y >= now()->year - 4; $y--)<option @selected(($data['year'] ?? 0)==$y)>{{ $y }}</option>@endfor</select></div>
  @else
    <div><label class="lbl">From</label><input class="inp !w-auto" type="date" name="from" value="{{ $from->format('Y-m-d') }}"></div>
    <div><label class="lbl">To</label><input class="inp !w-auto" type="date" name="to" value="{{ $to->format('Y-m-d') }}"></div>
    @php
      $d = fn ($c) => $c->format('Y-m-d');
      $ranges = [
        'Today' => [now(), now()],
        'Yesterday' => [now()->subDay(), now()->subDay()],
        '7 days' => [now()->subDays(6), now()],
        '30 days' => [now()->subDays(29), now()],
        'This month' => [now()->startOfMonth(), now()],
        'Last month' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
        'This year' => [now()->startOfYear(), now()],
        'Last year' => [now()->subYear()->startOfYear(), now()->subYear()->endOfYear()],
      ];
    @endphp
    <div class="flex flex-wrap gap-1">
      @foreach($ranges as $label => $rg)
        <a class="btn btn-sm {{ (!request('range') && $from->format('Y-m-d') === $d($rg[0]) && $to->format('Y-m-d') === $d($rg[1])) ? '' : 'btn-gray' }}" href="?tab={{ $tab }}&from={{ $d($rg[0]) }}&to={{ $d($rg[1]) }}">{{ $label }}</a>
      @endforeach
      <a class="btn btn-sm {{ request('range') === 'max' ? '' : 'btn-gray' }}" href="?tab={{ $tab }}&range=max">♾ Maximum</a>
    </div>
  @endif
  @if(request('range'))<input type="hidden" name="range" value="{{ request('range') }}">@endif
  <button class="btn btn-gray" onclick="this.form.range && this.form.range.remove()">Show</button>
  @if(auth()->user()->hasPerm('export'))<button name="export" value="1" class="btn btn-green">⬇ Download Excel (CSV)</button>@endif
</form>

@if($tab !== 'monthly')<div class="text-sm text-slate-500 mb-2">Showing: <b>{{ $from->format('d M Y') }}</b> → <b>{{ $to->format('d M Y') }}</b></div>@endif
@php
$rows = $data['rows'];
@endphp
@if($tab === 'calls')
  <div class="grid lg:grid-cols-3 gap-4 mb-4">
    <div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">Calls by result ({{ $data['total'] }} total)</div>
      <table class="tbl"><tr><th>Status</th><th>Calls</th><th>%</th></tr>@foreach($data['byStatus'] as $s)<tr><td>{{ $s['Status'] }}</td><td>{{ $s['Calls'] }}</td><td>
        <div class="flex items-center gap-2"><div class="h-2 bg-indigo-500 rounded" style="width: {{ max(2, $s['%']) }}px"></div>{{ $s['%'] }}%</div></td></tr>@endforeach</table></div>
    <div class="card overflow-x-auto lg:col-span-2"><div class="p-3 font-semibold border-b">Day by day</div>
      <table class="tbl">@if($data['byDay'])<tr>@foreach(array_keys($data['byDay'][0]) as $h)<th>{{ $h }}</th>@endforeach</tr>@endif
      @forelse($data['byDay'] as $row)<tr>@foreach($row as $v)<td>{{ $v }}</td>@endforeach</tr>@empty<tr><td class="text-slate-500">No calls in this period</td></tr>@endforelse</table></div>
  </div>
  <div class="font-semibold mb-2">Agent wise</div>
@endif

<div class="card overflow-x-auto">
  <table class="tbl">
    @if($rows)<tr>@if(in_array($tab, ['products','agents']))<th>#</th>@endif @foreach(array_keys($rows[0]) as $h)<th>{{ $h }}</th>@endforeach</tr>@endif
    @forelse($rows as $i => $row)
      <tr class="{{ ($row['Month'] ?? '') === 'TOTAL' ? 'font-bold bg-slate-50' : '' }}">
        @if(in_array($tab, ['products','agents']))<td>{{ $i === 0 && $tab === 'agents' ? '🥇' : ($i === 1 && $tab === 'agents' ? '🥈' : ($i === 2 && $tab === 'agents' ? '🥉' : $i + 1)) }}</td>@endif
        @foreach($row as $k => $v)
          <td class="{{ in_array($k, ['Profit','Gross profit']) ? ($v < 0 ? 'text-red-600 font-semibold' : 'text-green-700 font-semibold') : '' }}">{{ is_numeric($v) && in_array($k, ['Order amount','Sales (delivered)','Product cost','Gross profit','Costs','Profit','Commission earned','Wallet now']) ? '৳'.number_format($v) : $v }}</td>
        @endforeach
      </tr>
    @empty <tr><td class="text-slate-500 p-4">No data for this period</td></tr>
    @endforelse
  </table>
</div>
@if($tab==='products')<p class="text-xs text-slate-500 mt-2">Sales & profit count only delivered orders. Gross profit = sales − product cost (before delivery & commission).</p>@endif
@endsection
