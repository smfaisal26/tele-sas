<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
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

    /** call history: date range + filters, per-agent totals, call-by-call list, CSV */
    public function calls(Request $r)
    {
        $r->validate(['from' => 'nullable|date', 'to' => 'nullable|date', 'agent' => 'nullable|integer', 'status' => 'nullable|in:' . implode(',', array_keys(Lead::STATUSES))]);
        $from = $r->from ? Carbon::parse($r->from)->startOfDay() : now()->startOfDay();
        $to = $r->to ? Carbon::parse($r->to)->endOfDay() : now()->endOfDay();
        if ($from->gt($to)) [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        $agents = $this->agentsQ()->orderBy('name')->get();
        $ids = $agents->pluck('id');
        $phone = trim((string) $r->phone);
        $q = CallLog::whereIn('agent_id', $ids)->whereBetween('created_at', [$from, $to])
            ->when($r->agent, fn ($q) => $q->where('agent_id', $r->agent))
            ->when($r->status, fn ($q) => $q->where('status', $r->status))
            ->when($phone !== '', fn ($q) => $q->whereHas('lead', fn ($l) => $l->where('phone', 'like', "%$phone%")))
            ->when($r->rec, fn ($q) => $q->whereNotNull('recording'));
        if ($r->export) {
            abort_unless(auth()->user()->hasPerm('export'), 403);
            return $this->callsCsv($q, $agents->pluck('name', 'id'), $from, $to);
        }
        $orders = Order::whereIn('agent_id', $ids)->whereBetween('created_at', [$from, $to])
            ->when($r->agent, fn ($q) => $q->where('agent_id', $r->agent))
            ->when($phone !== '', fn ($q) => $q->where('phone', 'like', "%$phone%"))
            ->selectRaw('agent_id, count(*) c')->groupBy('agent_id')->pluck('c', 'agent_id');
        $sums = (clone $q)->selectRaw('agent_id, count(*) c, sum(duration) talk, sum(case when duration > 0 then 1 else 0 end) talked')
            ->groupBy('agent_id')->get()->keyBy(fn ($x) => (int) $x->agent_id);
        $summary = $agents->map(fn ($a) => (object) ['name' => $a->name, 'calls' => (int) ($sums[$a->id]->c ?? 0), 'talk' => (int) ($sums[$a->id]->talk ?? 0),
            // calls without any talk time do not pull the average down
            'avg' => (int) ($sums[$a->id]->talked ?? 0) ? (int) round($sums[$a->id]->talk / $sums[$a->id]->talked) : 0, 'orders' => (int) ($orders[$a->id] ?? 0)])
            ->filter(fn ($x) => $x->calls || $x->orders)->sortByDesc('calls')->values();
        $calls = $q->with('agent', 'lead')->latest()->latest('id')->paginate(50)->withQueryString();
        return view('team.calls', compact('calls', 'agents', 'summary', 'from', 'to'));
    }

    protected function callsCsv($q, $names, Carbon $from, Carbon $to)
    {
        // text typed by people must not run as a formula in Excel
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        return response()->streamDownload(function () use ($q, $names, $safe) {
            @set_time_limit(0);
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel shows Bangla correctly
            fputcsv($out, ['Date', 'Time', 'Agent', 'Phone', 'Customer', 'Talk (seconds)', 'Result', 'Note']);
            foreach ($q->with('lead:id,name,phone')->lazyByIdDesc(1000) as $c) {
                fputcsv($out, [$c->created_at->format('d M Y'), $c->created_at->format('h:i A'), $safe($names[$c->agent_id] ?? ''), '="' . ($c->lead->phone ?? '') . '"',
                    $safe($c->lead->name ?? ''), $c->duration, Lead::STATUSES[$c->status] ?? $c->status, $safe($c->note)]);
            }
            fclose($out);
        }, 'call-history-' . $from->format('Ymd') . '-' . $to->format('Ymd') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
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
