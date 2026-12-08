@extends('layout')
@section('title', 'Wallets & withdraws')
@section('content')
<div class="grid lg:grid-cols-2 gap-4">
<div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">Balances</div><table class="tbl"><tr><th>Name</th><th>Role</th><th>Balance</th></tr>
@foreach($users as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->roleLabel() }}</td><td>৳{{ number_format($u->wallet, 2) }}</td></tr>@endforeach</table>
<form method="post" action="/wallets/bonus" class="p-3 flex flex-wrap gap-2 border-t">@csrf<select class="inp !w-auto" name="user_id">@foreach($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select><input class="inp !w-28" type="number" name="amount" placeholder="± amount" required><input class="inp !w-40" name="note" placeholder="Bonus / fine"><button class="btn btn-sm">Add</button></form></div>
<div class="card overflow-x-auto"><div class="p-3 font-semibold border-b">Withdraw requests</div><table class="tbl"><tr><th>User</th><th>Amount</th><th>Method</th><th>Status</th><th></th></tr>
@foreach($requests as $r)<tr><td>{{ $r->user->name }}</td><td>৳{{ $r->amount }}</td><td>{{ $r->method }}</td><td><span class="badge">{{ $r->status }}</span></td>
<td>@if($r->status=='pending')<form method="post" action="/withdraws/{{ $r->id }}" class="flex gap-1">@csrf<button name="decision" value="approve" class="btn btn-green btn-sm">Paid</button><button name="decision" value="reject" class="btn btn-red btn-sm">Reject</button></form>@endif</td></tr>@endforeach</table></div>
</div>
@endsection
