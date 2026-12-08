<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function mine()
    {
        $u = auth()->user();
        $tx = WalletTransaction::where('user_id', $u->id)->latest()->paginate(50);
        $withdraws = WithdrawRequest::where('user_id', $u->id)->latest()->limit(20)->get();
        $methods = $u->company?->setting('payment_methods', []) ?? [];
        return view('wallet.mine', compact('tx', 'withdraws', 'methods'));
    }

    public function requestWithdraw(Request $r)
    {
        $u = auth()->user();
        $methods = $u->company?->setting('payment_methods', []) ?? [];
        $r->validate(['amount' => 'required|numeric|min:1|max:' . $u->wallet,
            'method' => $methods ? ['required', \Illuminate\Validation\Rule::in($methods)] : 'required', 'account' => 'required|max:60']);
        WithdrawRequest::create(['company_id' => $u->company_id, 'user_id' => $u->id, 'amount' => $r->amount,
            'method' => mb_substr($r->method . ' — ' . $r->account, 0, 190)]);
        return back()->with('ok', 'Withdraw request sent');
    }

    public function admin()
    {
        $cid = auth()->user()->company_id;
        $users = User::where('company_id', $cid)->whereIn('role', ['agent', 'team_leader'])->orderByDesc('wallet')->get();
        $requests = WithdrawRequest::where('company_id', $cid)->with('user')->latest()->paginate(30);
        $methods = auth()->user()->company->setting('payment_methods', []);
        return view('wallet.admin', compact('users', 'requests', 'methods'));
    }

    /** admin: add / remove withdraw payment methods (bKash, Nagad, Bank…) */
    public function methods(Request $r)
    {
        $c = auth()->user()->company;
        $list = $c->setting('payment_methods', []);
        if ($r->remove !== null) $list = array_values(array_diff($list, [$r->remove]));
        else {
            $r->validate(['name' => 'required|max:60']);
            if (!in_array(trim($r->name), $list)) $list[] = trim($r->name);
        }
        $c->settings = array_merge($c->settings ?? [], ['payment_methods' => $list]);
        $c->save();
        return back()->with('ok', 'Payment methods updated');
    }

    public function decide(Request $r, WithdrawRequest $req)
    {
        abort_if((int) $req->company_id !== (int) auth()->user()->company_id || $req->status !== 'pending', 404);
        if ($r->decision === 'approve') {
            if ($req->user->wallet < $req->amount) return back()->with('err', 'Insufficient wallet balance');
            WalletTransaction::create(['company_id' => $req->company_id, 'user_id' => $req->user_id, 'type' => 'withdraw',
                'amount' => -$req->amount, 'note' => 'Withdraw paid (' . $req->method . ')']);
            $req->user->decrement('wallet', $req->amount);
            $req->update(['status' => 'paid']);
        } else $req->update(['status' => 'rejected']);
        return back()->with('ok', 'Done');
    }

    public function bonus(Request $r)
    {
        $r->validate(['user_id' => 'required', 'amount' => 'required|numeric']);
        $u = User::where('company_id', auth()->user()->company_id)->findOrFail($r->user_id);
        WalletTransaction::create(['company_id' => $u->company_id, 'user_id' => $u->id, 'type' => 'bonus', 'amount' => $r->amount, 'note' => $r->note ?: 'Bonus']);
        $u->increment('wallet', $r->amount);
        return back()->with('ok', 'Wallet adjusted');
    }
}
