<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        if ($u->isSuper()) return redirect('/super');
        if ($u->isAgent()) return redirect('/dialer/lists'); // agent picks a list first
        $cid = $u->company_id;
        $today = now()->startOfDay();

        $agentIds = $u->isTL() ? $u->agents()->pluck('id') : null;
        $orders = Order::where('company_id', $cid)->when($agentIds, fn ($q) => $q->whereIn('agent_id', $agentIds));
        $calls = CallLog::where('company_id', $cid)->when($agentIds, fn ($q) => $q->whereIn('agent_id', $agentIds));

        $byStatus = (clone $orders)->selectRaw('status, count(*) c, sum(total) t')->groupBy('status')->get()->keyBy('status');
        $delivered = $byStatus['delivered']->c ?? 0;
        $returned = $byStatus['returned']->c ?? 0;
        $stats = [
            'Today Calls' => (clone $calls)->where('created_at', '>=', $today)->count(),
            'Today Orders' => (clone $orders)->where('created_at', '>=', $today)->count(),
            'Today Order Amount' => '৳' . number_format((clone $orders)->where('created_at', '>=', $today)->whereNotIn('status', ['cancelled'])->sum('total')),
            'This Month Amount' => '৳' . number_format((clone $orders)->where('created_at', '>=', now()->startOfMonth())->whereNotIn('status', ['cancelled'])->sum('total')),
            'Total Orders' => (clone $orders)->count(),
            'Total Order Amount' => '৳' . number_format((clone $orders)->whereNotIn('status', ['cancelled'])->sum('total')),
            'New Orders' => $byStatus['new']->c ?? 0,
            'Ready to Ship' => $byStatus['ready']->c ?? 0,
            'Delivered' => $delivered,
            'Returned' => $returned,
            'Return Rate' => ($delivered + $returned) ? round($returned * 100 / ($delivered + $returned), 1) . '%' : '0%',
            'Delivered Sales' => '৳' . number_format($byStatus['delivered']->t ?? 0),
        ];
        $profit = null;
        if (!$u->isTL()) {
            $pToday = \App\Services\Profit::calc($cid, $today);
            $pMonth = \App\Services\Profit::calc($cid, now()->startOfMonth());
            $pAll = \App\Services\Profit::calc($cid);
            $stats['Today Profit'] = '৳' . number_format($pToday['profit']);
            $stats['This Month Profit'] = '৳' . number_format($pMonth['profit']);
            $stats['Total Profit'] = '৳' . number_format($pAll['profit']);
            $profit = ['This month' => $pMonth, 'All time' => $pAll];
            $stats['Stock Value'] = '৳' . number_format(Product::where('company_id', $cid)->selectRaw('sum(stock*cost_price) v')->value('v') ?? 0);
            $stats['Total Leads'] = number_format(Lead::where('company_id', $cid)->count());
            // same number given to several products counts once here
            $stats['Unique Numbers'] = number_format(Lead::where('company_id', $cid)->distinct()->count('phone'));
            $stats['Pending Leads'] = Lead::where('company_id', $cid)->whereIn('status', ['new', ...Lead::RETRY])->count();
        }
        $agents = User::where('company_id', $cid)->where('role', 'agent')
            ->when($agentIds, fn ($q) => $q->whereIn('id', $agentIds))
            ->withCount(['calls' => fn ($q) => $q->where('created_at', '>=', $today)])
            ->get()->map(function ($a) use ($today) {
                $a->today_orders = Order::where('agent_id', $a->id)->where('created_at', '>=', $today)->count();
                return $a;
            })->sortByDesc('today_orders');
        $lowStock = $u->isTL() ? collect() : Product::where('company_id', $cid)->whereColumn('stock', '<=', 'low_stock_alert')->get();
        return view('dashboard', compact('stats', 'agents', 'lowStock', 'profit'));
    }
}
