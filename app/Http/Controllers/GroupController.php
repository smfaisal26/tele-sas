<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\LeadGroup;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

/** Call lists: groups at a glance, one group's numbers, sharing them out between agents */
class GroupController extends LeadController
{
    /** still to call = never called or did not answer (same meaning as "Pending" elsewhere) */
    protected const TODO = ['new', ...Lead::RETRY];

    /** distribute box: which numbers of the group */
    public const WHICH = ['unassigned' => 'Not given to anyone yet', 'new' => 'Not called yet (also from other agents)',
        'retry' => "Didn't answer (No answer / Busy / Switched off / Not reachable)", 'todo' => "Not called + didn't answer"];

    public function index(Request $r)
    {
        $cid = $this->cid();
        $todo = $this->in(self::TODO);
        $owners = $this->owners()->load('teamLeader');
        $counts = $this->visible(Lead::where('company_id', $cid))
            ->selectRaw("lead_group_id, count(*) c, count(assigned_to) given, sum(case when status in ($todo) then 1 else 0 end) todo, sum(case when status = 'order_confirmed' then 1 else 0 end) orders")
            ->groupBy('lead_group_id')->get()->keyBy(fn ($x) => (int) $x->lead_group_id);
        $groups = LeadGroup::where('company_id', $cid)->with('product')->latest()->latest('id')->get();

        $ids = $owners->pluck('id');
        $today = now()->startOfDay();
        $left = Lead::whereIn('assigned_to', $ids)->whereIn('status', self::TODO)->selectRaw('assigned_to, count(*) c')->groupBy('assigned_to')->pluck('c', 'assigned_to');
        $calls = CallLog::whereIn('agent_id', $ids)->where('created_at', '>=', $today)->selectRaw('agent_id, count(*) c')->groupBy('agent_id')->pluck('c', 'agent_id');
        $orders = Order::whereIn('agent_id', $ids)->where('created_at', '>=', $today)->selectRaw('agent_id, count(*) c')->groupBy('agent_id')->pluck('c', 'agent_id');
        $work = $owners->map(fn ($a) => (object) ['agent' => $a, 'left' => (int) ($left[$a->id] ?? 0), 'calls' => (int) ($calls[$a->id] ?? 0), 'orders' => (int) ($orders[$a->id] ?? 0)])
            ->filter(fn ($w) => $w->agent->active || $w->left || $w->calls)->values(); // someone who left shows only while numbers are stuck there
        $products = Product::where('company_id', $cid)->orderBy('name')->get(['id', 'name']);
        return view('groups.index', compact('groups', 'counts', 'work', 'products') + $this->reassignData($r));
    }

    /** one group: numbers by call result, search, distribute, add more */
    public function open(Request $r, LeadGroup $group)
    {
        abort_if((int) $group->company_id !== (int) $this->cid(), 404);
        $u = auth()->user();
        // a team leader sees own agents' numbers only (as on the Leads page)
        $mine = fn () => $u->isTL() ? $group->leads()->whereIn('assigned_to', $u->agents()->select('id')) : $group->leads();
        $byStatus = $mine()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->map(fn ($c) => (int) $c);
        $free = $group->leads()->whereNull('assigned_to')->count();
        $total = $byStatus->sum() + ($u->isTL() ? $free : 0);
        $s = trim((string) $r->q);
        $leads = $mine()->with('agent')
            ->when($r->status, fn ($q) => $q->where('status', $r->status))
            ->when($r->agent, fn ($q) => $r->agent === 'none' ? $q->whereNull('assigned_to') : $q->where('assigned_to', $r->agent))
            ->when($s !== '', fn ($q) => $q->where(fn ($w) => $w->where('phone', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->orderByRaw('last_called_at is null')->orderByDesc('last_called_at')->orderBy('id')->paginate(50)->withQueryString();
        $agents = $this->agents()->load('teamLeader');
        $owners = $this->owners();
        return view('groups.show', compact('group', 'leads', 'byStatus', 'free', 'total', 'agents', 'owners'));
    }

    public function distribute(Request $r, LeadGroup $group)
    {
        abort_if((int) $group->company_id !== (int) $this->cid(), 404);
        $r->validate(['agents' => 'required|array|min:1', 'which' => 'required|in:' . implode(',', array_keys(self::WHICH)), 'per_agent' => 'nullable|integer|min:1'],
            ['agents.required' => 'Select at least one agent']);
        $q = Lead::where('company_id', $this->cid())->where('lead_group_id', $group->id);
        if ($r->which === 'unassigned') $q->whereNull('assigned_to');
        else $q->whereIn('status', ['new' => ['new'], 'retry' => Lead::RETRY, 'todo' => self::TODO][$r->which]);
        return $this->transfer($q, $r->agents, null, $r->per_agent ? (int) $r->per_agent : null);
    }

    /** team leader: own agents' numbers + the ones nobody has yet */
    protected function visible($q)
    {
        $u = auth()->user();
        return $u->isTL() ? $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhereIn('assigned_to', $u->agents()->select('id'))) : $q;
    }

    protected function in(array $s): string { return "'" . implode("','", $s) . "'"; }
}
