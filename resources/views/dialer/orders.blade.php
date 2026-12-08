@extends('layout')
@section('title', 'My orders')
@section('content')
<div class="flex flex-wrap gap-1 mb-3"><a href="/dialer/orders" class="btn btn-sm btn-gray">All</a>@foreach(\App\Models\Order::STATUSES as $k => $l)<a href="?status={{ $k }}" class="btn btn-sm {{ request('status')==$k ? '' : 'btn-gray' }}">{{ $l }}</a>@endforeach</div>
<div class="card overflow-x-auto"><table class="tbl"><tr><th>#</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Date</th></tr>
@foreach($orders as $o)<tr><td>{{ $o->id }}</td><td>{{ $o->customer_name }}</td><td class="text-xs">@foreach($o->items as $i){{ $i->name }} ×{{ $i->qty }}<br>@endforeach</td><td>৳{{ $o->total }}</td><td><span class="badge">{{ \App\Models\Order::STATUSES[$o->status] }}</span></td><td>{{ $o->created_at->format('d M') }}</td></tr>@endforeach
</table></div>{{ $orders->links() }}
@endsection
