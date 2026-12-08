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
}
