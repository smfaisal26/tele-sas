@extends('layout')
@section('title', 'Subscription payments')
@section('content')
<div class="card overflow-x-auto"><table class="tbl"><tr><th>Date</th><th>Company</th><th>Package</th><th>Period</th><th>Amount</th><th>Method</th><th>Note</th></tr>
@foreach($rows as $s)<tr><td>{{ $s->created_at->format('d M Y') }}</td><td><a class="text-indigo-600" href="/super/companies/{{ $s->company_id }}/edit">{{ $s->company->name ?? '—' }}</a></td><td>{{ $s->plan_name }}</td><td>{{ $s->starts_at->format('d M') }} – {{ $s->ends_at->format('d M Y') }}</td><td class="font-semibold">৳{{ number_format($s->amount) }}</td><td>{{ $s->method }}</td><td class="text-xs">{{ $s->note }}</td></tr>@endforeach
</table></div>{{ $rows->links() }}
@endsection
