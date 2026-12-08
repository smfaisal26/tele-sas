@extends('layout')
@section('title', 'Products & Inventory')
@section('content')
<div class="flex justify-end mb-3"><a class="btn" href="/products/create">+ Add product</a></div>
<div class="card overflow-x-auto"><table class="tbl">
<tr><th></th><th>Product</th><th>Price</th><th>Stock</th><th>Commission (Instant / Agent / TL)</th><th>Delivery (In/Out)</th><th></th></tr>
@foreach($products as $p)
<tr>
<td>@if($p->image)<img src="/{{ $p->image }}" class="w-12 h-12 object-cover rounded">@endif</td>
<td class="font-semibold">{{ $p->name }}<div class="text-xs text-slate-500">{{ $p->sku }}</div></td>
<td>@if($p->offer_price > 0)<s class="text-slate-400">৳{{ $p->price }}</s> ৳{{ $p->offer_price }}@else ৳{{ $p->price }}@endif</td>
<td class="{{ $p->stock <= $p->low_stock_alert ? 'text-red-600 font-bold' : '' }}">{{ $p->stock }}
  <form method="post" action="/products/{{ $p->id }}/stock" class="flex gap-1 mt-1">@csrf<input name="qty" type="number" class="inp !w-20 !py-1" placeholder="+/-"><button class="btn btn-sm btn-gray">OK</button></form></td>
<td>৳{{ $p->instant_commission }} / ৳{{ $p->agent_commission }} / ৳{{ $p->tl_commission }}</td>
<td>৳{{ $p->delivery_inside }} / ৳{{ $p->delivery_outside }}</td>
<td class="whitespace-nowrap"><a class="btn btn-gray btn-sm" href="/products/{{ $p->id }}/edit">Edit</a>
@if(auth()->user()->hasPerm('delete'))<form class="inline" method="post" action="/products/{{ $p->id }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-red btn-sm">Del</button></form>@endif</td>
</tr>
@endforeach
</table></div>
@endsection
