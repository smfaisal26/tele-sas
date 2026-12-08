<!DOCTYPE html><html><head><meta charset="utf-8"><title>Invoices</title>
<style>body{font-family:system-ui,sans-serif;font-size:13px}.inv{border:1px dashed #999;padding:14px;margin:10px 0;page-break-inside:avoid}table{width:100%;border-collapse:collapse}td,th{border-bottom:1px solid #eee;padding:4px;text-align:left}@media print{button{display:none}}</style></head>
<body><button onclick="print()">Print</button>
@foreach($orders as $o)
<div class="inv"><div style="display:flex;justify-content:space-between"><b>{{ auth()->user()->company->name }}</b><span>Invoice #{{ $o->id }} · {{ $o->created_at->format('d M Y') }}</span></div>
<p><b>{{ $o->customer_name }}</b> · {{ $o->phone }}<br>{{ $o->address }}</p>
<table><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr>@foreach($o->items as $i)<tr><td>{{ $i->name }}</td><td>{{ $i->qty }}</td><td>{{ $i->price }}</td><td>{{ $i->price*$i->qty }}</td></tr>@endforeach</table>
<p style="text-align:right">Subtotal {{ $o->subtotal }} · Discount {{ $o->discount }} · Delivery {{ $o->delivery_charge }}<br><b style="font-size:16px">COD: ৳{{ $o->total }}</b>@if($o->tracking_code)<br>Tracking: {{ $o->tracking_code }}@endif</p></div>
@endforeach
</body></html>
