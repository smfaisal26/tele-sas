<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    protected function agentsQ()
    {
        $u = auth()->user();
        return $u->isTL() ? $u->agents() : User::where('company_id', $u->company_id)->where('role', 'agent');
    }

    public function live()
    {
        $today = now()->startOfDay();
        $agents = $this->agentsQ()->get()->map(function ($a) use ($today) {
            $online = $a->last_seen_at && $a->last_seen_at->gt(now()->subMinutes(5));
            $a->state = !$online ? 'offline' : ($a->live_status === 'offline' ? 'ready' : $a->live_status);
            $a->calls_today = CallLog::where('agent_id', $a->id)->where('created_at', '>=', $today)->count();
            $a->talk_today = CallLog::where('agent_id', $a->id)->where('created_at', '>=', $today)->sum('duration');
            $a->orders_today = Order::where('agent_id', $a->id)->where('created_at', '>=', $today)->count();
            $a->pending = Lead::where('assigned_to', $a->id)->whereIn('status', ['new', ...Lead::RETRY])->count();
            return $a;
        });
        if (request()->ajax()) return response()->json($agents);
        return view('team.live', compact('agents'));
    }

    public function calls(Request $r)
    {
        $ids = $this->agentsQ()->pluck('id');
        $calls = CallLog::whereIn('agent_id', $ids)->with('agent', 'lead')
            ->when($r->agent, fn ($q) => $q->where('agent_id', $r->agent))
            ->when($r->date, fn ($q) => $q->whereDate('created_at', $r->date))
            ->when($r->rec, fn ($q) => $q->whereNotNull('recording'))
            ->latest()->paginate(50)->withQueryString();
        $agents = $this->agentsQ()->get();
        return view('team.calls', compact('calls', 'agents'));
    }

    public function recording(CallLog $call)
    {
        abort_unless($this->agentsQ()->pluck('id')->contains($call->agent_id) && $call->recording, 404);
        return response()->file(storage_path('app/recordings/' . $call->recording));
    }

    public function feedback(Request $r, CallLog $call)
    {
        abort_unless($this->agentsQ()->pluck('id')->contains($call->agent_id), 404);
        $call->update(['feedback' => $r->feedback]);
        return back()->with('ok', 'Feedback saved');
    }

    public function report(Request $r)
    {
        $from = $r->from ? \Carbon\Carbon::parse($r->from)->startOfDay() : now()->startOfMonth();
        $to = $r->to ? \Carbon\Carbon::parse($r->to)->endOfDay() : now()->endOfDay();
        $rows = $this->agentsQ()->get()->map(function ($a) use ($from, $to) {
            $c = CallLog::where('agent_id', $a->id)->whereBetween('created_at', [$from, $to]);
            $o = Order::where('agent_id', $a->id)->whereBetween('created_at', [$from, $to]);
            $a->r_calls = (clone $c)->count();
            $a->r_talk = round((clone $c)->sum('duration') / 60);
            $a->r_orders = (clone $o)->count();
            $a->r_delivered = (clone $o)->where('status', 'delivered')->count();
            $a->r_returned = (clone $o)->where('status', 'returned')->count();
            $a->r_sales = (clone $o)->where('status', 'delivered')->sum('total');
            $a->r_conv = $a->r_calls ? round($a->r_orders * 100 / $a->r_calls, 1) : 0;
            $a->r_return = ($a->r_delivered + $a->r_returned) ? round($a->r_returned * 100 / ($a->r_delivered + $a->r_returned), 1) : 0;
            return $a;
        })->sortByDesc('r_delivered')->values();
        return view('team.report', compact('rows', 'from', 'to'));
    }
}
