@extends('layout')
@section('title', 'Order #'.$order->id)
@section('content')
@php($locked = in_array($order->status, ['sent','in_transit','delivered','returned']))
@if($prev->count())<div class="mb-3 p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm">⚠️ Same customer — previous orders: @foreach($prev as $p)<a class="text-indigo-600" href="/orders/{{ $p->id }}">#{{ $p->id }}</a> ({{ $p->status }}) @endforeach · Delivered {{ $prev->where('status','delivered')->count() }}, Returned {{ $prev->where('status','returned')->count() }}</div>@endif
<div class="grid lg:grid-cols-3 gap-4">
<form method="post" action="/orders/{{ $order->id }}" class="card p-5 lg:col-span-2 space-y-3">@csrf @method('PUT')
  <div class="grid sm:grid-cols-2 gap-3">
    <div><label class="lbl">Customer</label><input class="inp" name="customer_name" value="{{ $order->customer_name }}" @disabled($locked)></div>
    <div><label class="lbl">Phone</label><input class="inp" name="phone" value="{{ $order->phone }}" @disabled($locked)></div>
  </div>
  <div><label class="lbl">Address</label><textarea class="inp" name="address" rows="2" @disabled($locked)>{{ $order->address }}</textarea></div>
  <table class="tbl"><tr><th>Product</th><th>Price</th><th>Qty</th><th>Line</th></tr>
  @foreach($order->items as $i)<tr><td>{{ $i->name }}</td><td>৳{{ $i->price }}</td><td><input class="inp !w-20 !py-1" type="number" min="0" name="items[{{ $i->id }}]" value="{{ $i->qty }}" @disabled($locked)></td><td>৳{{ $i->price * $i->qty }}</td></tr>@endforeach
  </table>
  <div class="grid sm:grid-cols-3 gap-3">
    <div><label class="lbl">Area</label><select class="inp" name="area" @disabled($locked)><option value="inside" @selected($order->area=='inside')>Inside Dhaka</option><option value="outside" @selected($order->area=='outside')>Outside Dhaka</option></select></div>
    <div><label class="lbl">Delivery charge</label><input class="inp" type="number" name="delivery_charge" value="{{ $order->delivery_charge }}" @disabled($locked)></div>
    <div><label class="lbl">Discount</label><input class="inp" type="number" name="discount" value="{{ $order->discount }}" @disabled($locked)></div>
  </div>
  <div class="max-w-xs"><label class="lbl">Courier cost to us (for profit)</label><input class="inp" type="number" name="delivery_cost" value="{{ $order->delivery_cost }}" @disabled($locked)></div>
  <div><label class="lbl">Note</label><input class="inp" name="note" value="{{ $order->note }}" @disabled($locked)></div>
  <div class="text-lg">Subtotal ৳{{ $order->subtotal }} − Discount ৳{{ $order->discount }} + Delivery ৳{{ $order->delivery_charge }} = <b class="text-indigo-700">COD ৳{{ $order->total }}</b></div>
  @unless($locked)<button class="btn">Save invoice</button>@endunless
</form>
<div class="space-y-4">
  <div class="card p-4 space-y-2">
    <div>Status: <span class="badge">{{ \App\Models\Order::STATUSES[$order->status] }}</span></div>
    <div class="text-sm">Agent: {{ $order->agent->name ?? '—' }}</div>
    <form method="post" action="/orders/{{ $order->id }}/status" class="flex gap-2">@csrf
      <select class="inp" name="status">@foreach(\App\Models\Order::STATUSES as $k => $l)<option value="{{ $k }}" @selected($order->status==$k)>{{ $l }}</option>@endforeach</select><button class="btn btn-sm">Update</button></form>
    @if(!$order->consignment_id)
      <form method="post" action="/orders/{{ $order->id }}/courier">@csrf<button class="btn btn-green w-full justify-center">🚚 Send to Steadfast</button></form>
    @else
      <div class="text-sm">Steadfast: <b>{{ $order->tracking_code }}</b> (CID {{ $order->consignment_id }})</div>
      <a target="_blank" class="text-indigo-600 text-sm" href="https://steadfast.com.bd/t/{{ $order->tracking_code }}">Track parcel ↗</a>
      <form method="post" action="/orders/{{ $order->id }}/sync">@csrf<button class="btn btn-gray btn-sm">↻ Sync courier status</button></form>
    @endif
    <a href="/orders/{{ $order->id }}/invoice" target="_blank" class="btn btn-gray btn-sm">🖨 Print invoice</a>
  </div>
  <div class="card p-4"><div class="font-semibold mb-2">Change log</div>
    @foreach($order->logs as $l)<div class="text-xs border-b py-1">{{ $l->created_at->format('d M h:i A') }} · {{ $l->user->name ?? 'System' }} · {{ $l->action }}</div>@endforeach</div>
</div>
</div>
@endsection
