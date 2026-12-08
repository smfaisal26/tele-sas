@extends('layout')
@section('title', $product->exists ? 'Edit product' : 'Add product')
@section('content')
<form method="post" enctype="multipart/form-data" action="{{ $product->exists ? '/products/'.$product->id : '/products' }}" class="card p-5 max-w-4xl space-y-4">
@csrf @if($product->exists) @method('PUT') @endif
<div class="grid sm:grid-cols-3 gap-3">
  <div class="sm:col-span-2"><label class="lbl">Product name</label><input class="inp" name="name" value="{{ old('name', $product->name) }}" required></div>
  <div><label class="lbl">SKU / Code</label><input class="inp" name="sku" value="{{ old('sku', $product->sku) }}"></div>
  <div><label class="lbl">Regular price</label><input class="inp" type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required></div>
  <div><label class="lbl">Offer price</label><input class="inp" type="number" step="0.01" name="offer_price" value="{{ old('offer_price', $product->offer_price) }}"></div>
  <div><label class="lbl">Cost price (for profit)</label><input class="inp" type="number" step="0.01" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}"></div>
  <div><label class="lbl">Stock</label><input class="inp" type="number" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required></div>
  <div><label class="lbl">Low stock alert at</label><input class="inp" type="number" name="low_stock_alert" value="{{ old('low_stock_alert', $product->low_stock_alert) }}"></div>
  <div><label class="lbl">Image</label><input class="inp" type="file" name="image" accept="image/*"></div>
  <div><label class="lbl">Delivery charge – Inside Dhaka</label><input class="inp" type="number" name="delivery_inside" value="{{ old('delivery_inside', $product->delivery_inside) }}"></div>
  <div><label class="lbl">Delivery charge – Outside Dhaka</label><input class="inp" type="number" name="delivery_outside" value="{{ old('delivery_outside', $product->delivery_outside) }}"></div>
</div>
<div class="grid sm:grid-cols-3 gap-3 p-3 bg-indigo-50 rounded-lg">
  <div><label class="lbl">Instant commission (on confirm)</label><input class="inp" type="number" step="0.01" name="instant_commission" value="{{ old('instant_commission', $product->instant_commission) }}"></div>
  <div><label class="lbl">Agent commission (on delivered)</label><input class="inp" type="number" step="0.01" name="agent_commission" value="{{ old('agent_commission', $product->agent_commission) }}"></div>
  <div><label class="lbl">Team Leader commission (on delivered)</label><input class="inp" type="number" step="0.01" name="tl_commission" value="{{ old('tl_commission', $product->tl_commission) }}"></div>
</div>
<div><label class="lbl">Description (WhatsApp-এ যাবে)</label><textarea class="inp" rows="3" name="description">{{ old('description', $product->description) }}</textarea></div>
<div><label class="lbl">Call script (এজেন্ট কলের সময় দেখবে)</label><textarea class="inp" rows="4" name="call_script">{{ old('call_script', $product->call_script) }}</textarea></div>
<label class="flex items-center gap-2"><input type="checkbox" name="active" value="1" @checked($product->active ?? true)> Active</label>
<button class="btn">Save product</button>
</form>
@endsection
