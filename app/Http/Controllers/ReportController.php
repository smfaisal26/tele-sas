<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Profit;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $r)
    {
        $u = auth()->user();
        $cid = $u->company_id;
        abort_unless($u->isTL() || $u->hasPerm('reports'), 403);
        $from = $r->from ? Carbon::parse($r->from)->startOfDay() : now()->startOfMonth();
        $to = $r->to ? Carbon::parse($r->to)->endOfDay() : now()->endOfDay();
        if ($r->range === 'max') { // everything since the company started
            $from = Carbon::parse(auth()->user()->company->created_at)->startOfDay();
            $first = collect([Order::where('company_id', $cid)->min('created_at'), CallLog::where('company_id', $cid)->min('created_at')])->filter()->min();
            if ($first && Carbon::parse($first)->lt($from)) $from = Carbon::parse($first)->startOfDay();
            $to = now()->endOfDay();
        }
        $tab = $r->tab ?? 'products';
        if ($u->isTL()) $tab = 'agents'; // team leaders only see their team

        $data = match ($tab) {
            'monthly' => $this->monthly($cid, (int) ($r->year ?: now()->year)),
            'calls' => $this->calls($cid, $from, $to),
            'agents' => $this->agents($cid, $from, $to),
            default => $this->products($cid, $from, $to),
        };

        if ($r->export && auth()->user()->hasPerm('export')) return $this->csv($tab, $data);
        return view('reports.index', compact('tab', 'from', 'to', 'data'));
    }

    /** product wise: which product sells most */
    protected function products(int $cid, $from, $to): array
    {
        $items = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.company_id', $cid)->whereBetween('orders.created_at', [$from, $to])
            ->get(['order_items.product_id', 'order_items.name', 'order_items.qty', 'order_items.price', 'order_items.cost', 'orders.status', 'orders.discount', 'orders.subtotal']);
        $rows = $items->groupBy(fn ($i) => $i->product_id ?: $i->name)->map(function ($g) {
            $del = $g->where('status', 'delivered');
            $sales = $del->sum(fn ($i) => $i->price * $i->qty);
            $cost = $del->sum(fn ($i) => $i->cost * $i->qty);
            return [
                'Product' => $g->first()->name,
                'Ordered qty' => $g->whereNotIn('status', ['cancelled'])->sum('qty'),
                'Orders' => $g->whereNotIn('status', ['cancelled'])->count(),
                'Delivered qty' => $del->sum('qty'),
                'Returned qty' => $g->where('status', 'returned')->sum('qty'),
                'Sales (delivered)' => round($sales),
                'Product cost' => round($cost),
                'Gross profit' => round($sales - $cost),
            ];
        })->sortByDesc(fn ($r) => [$r['Delivered qty'], $r['Ordered qty']])->values()->all();
        return ['rows' => $rows];
    }

    /** month wise: orders, sales, profit for one year */
    protected function monthly(int $cid, int $year): array
    {
        $rows = [];
        for ($m = 1; $m <= 12; $m++) {
            $start = Carbon::create($year, $m, 1)->startOfMonth();
            if ($start->isFuture()) break;
            $end = $start->copy()->endOfMonth();
            $o = Order::where('company_id', $cid)->whereBetween('created_at', [$start, $end]);
            $p = Profit::calc($cid, $start, $end);
            $delivered = (clone $o)->where('status', 'delivered')->count();
            $returned = (clone $o)->where('status', 'returned')->count();
            $rows[] = [
                'Month' => $start->format('M Y'),
                'Total orders' => (clone $o)->count(),
                'Order amount' => round((clone $o)->where('status', '!=', 'cancelled')->sum('total')),
                'Delivered' => $delivered,
                'Returned' => $returned,
                'Return %' => ($delivered + $returned) ? round($returned * 100 / ($delivered + $returned), 1) : 0,
                'Sales (delivered)' => round($p['sales']),
                'Costs' => round($p['productCost'] + $p['deliveryCost'] + $p['returnCost'] + $p['commission']),
                'Profit' => round($p['profit']),
            ];
        }
        $total = ['Month' => 'TOTAL'];
        foreach (['Total orders', 'Order amount', 'Delivered', 'Returned', 'Sales (delivered)', 'Costs', 'Profit'] as $k) $total[$k] = array_sum(array_column($rows, $k));
        $total['Return %'] = ($total['Delivered'] + $total['Returned']) ? round($total['Returned'] * 100 / ($total['Delivered'] + $total['Returned']), 1) : 0;
        if ($rows) $rows[] = $total;
        return ['rows' => $rows, 'year' => $year];
    }

    /** agent performance ranking */
    protected function agents(int $cid, $from, $to): array
    {
        $u = auth()->user();
        $agents = $u->isTL() ? $u->agents()->get() : User::where('company_id', $cid)->where('role', 'agent')->get();
        $rows = $agents->map(function ($a) use ($from, $to) {
            $c = CallLog::where('agent_id', $a->id)->whereBetween('created_at', [$from, $to]);
            $o = Order::where('agent_id', $a->id)->whereBetween('created_at', [$from, $to]);
            $calls = (clone $c)->count();
            $orders = (clone $o)->where('status', '!=', 'cancelled')->count();
            $del = (clone $o)->where('status', 'delivered')->count();
            $ret = (clone $o)->where('status', 'returned')->count();
            return [
                'Agent' => $a->name . ($a->active ? '' : ' (blocked)'),
                'Calls' => $calls,
                'Talk (min)' => round((clone $c)->sum('duration') / 60),
                'Orders' => $orders,
                'Conversion %' => $calls ? round($orders * 100 / $calls, 1) : 0,
                'Delivered' => $del,
                'Returned' => $ret,
                'Return %' => ($del + $ret) ? round($ret * 100 / ($del + $ret), 1) : 0,
                'Sales (delivered)' => round((clone $o)->where('status', 'delivered')->sum('total')),
                'Commission earned' => round(\App\Models\WalletTransaction::where('user_id', $a->id)->whereIn('type', ['instant', 'agent', 'reversal', 'bonus'])->whereBetween('created_at', [$from, $to])->sum('amount')),
                'Wallet now' => round($a->wallet),
            ];
        })->sortByDesc(fn ($r) => [$r['Delivered'], $r['Orders']])->values()->all();
        return ['rows' => $rows];
    }

    /** call report: by status, by agent, by day */
    protected function calls(int $cid, $from, $to): array
    {
        $calls = CallLog::where('company_id', $cid)->whereBetween('created_at', [$from, $to])->get(['agent_id', 'status', 'duration', 'created_at']);
        $connected = ['order_confirmed', 'follow_up', 'interested', 'call_back', 'not_interested'];
        $byStatus = collect(Lead::STATUSES)->map(fn ($l, $k) => ['Status' => $l, 'Calls' => $calls->where('status', $k)->count(),
            '%' => $calls->count() ? round($calls->where('status', $k)->count() * 100 / $calls->count(), 1) : 0])->values()->all();
        $agents = User::where('company_id', $cid)->where('role', 'agent')->pluck('name', 'id');
        $byAgent = $calls->groupBy('agent_id')->map(function ($g, $aid) use ($agents, $connected, $from, $to) {
            $orders = Order::where('agent_id', $aid)->whereBetween('created_at', [$from, $to])->count();
            $conn = $g->whereIn('status', $connected)->count();
            return ['Agent' => $agents[$aid] ?? '#' . $aid, 'Calls' => $g->count(), 'Connected' => $conn,
                'Connect %' => $g->count() ? round($conn * 100 / $g->count(), 1) : 0,
                'Talk (min)' => round($g->sum('duration') / 60), 'Orders' => $orders,
                'Conversion %' => $g->count() ? round($orders * 100 / $g->count(), 1) : 0];
        })->sortByDesc('Orders')->values()->all();
        $byDay = $calls->groupBy(fn ($c) => $c->created_at->format('Y-m-d'))->map(fn ($g, $d) => [
            'Date' => Carbon::parse($d)->format('d M Y'), 'Calls' => $g->count(),
            'Connected' => $g->whereIn('status', $connected)->count(), 'Orders confirmed' => $g->where('status', 'order_confirmed')->count(),
            'Talk (min)' => round($g->sum('duration') / 60)])->sortKeysDesc()->values()->all();
        return ['rows' => $byAgent, 'byStatus' => $byStatus, 'byDay' => $byDay, 'total' => $calls->count()];
    }

    protected function csv(string $tab, array $data)
    {
        $rows = $data['rows'];
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($rows) fputcsv($out, array_keys($rows[0]));
            foreach ($rows as $row) fputcsv($out, $row);
            fclose($out);
        }, "report-$tab-" . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
