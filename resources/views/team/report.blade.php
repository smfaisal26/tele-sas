@extends('layout')
@section('title', 'Agent performance report')
@section('content')
<form class="flex gap-2 mb-3"><input class="inp !w-auto" type="date" name="from" value="{{ $from->format('Y-m-d') }}"><input class="inp !w-auto" type="date" name="to" value="{{ $to->format('Y-m-d') }}"><button class="btn btn-gray">Show</button></form>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Rank</th><th>Agent</th><th>Calls</th><th>Talk (min)</th><th>Orders</th><th>Conversion</th><th>Delivered</th><th>Returned</th><th>Return %</th><th>Delivered sales</th><th>Wallet</th></tr>
@foreach($rows as $i => $a)<tr><td>{{ $i+1 }}</td><td class="font-semibold">{{ $a->name }}</td><td>{{ $a->r_calls }}</td><td>{{ $a->r_talk }}</td><td>{{ $a->r_orders }}</td><td>{{ $a->r_conv }}%</td><td>{{ $a->r_delivered }}</td><td>{{ $a->r_returned }}</td><td class="{{ $a->r_return > 25 ? 'text-red-600 font-bold' : '' }}">{{ $a->r_return }}%</td><td>৳{{ number_format($a->r_sales) }}</td><td>৳{{ number_format($a->wallet) }}</td></tr>@endforeach
</table></div>
@endsection
