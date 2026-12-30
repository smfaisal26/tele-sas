<?php

namespace App\Http\Controllers;

use App\Models\Blacklist;
use App\Models\Lead;
use App\Models\LeadGroup;
use App\Models\Product;
use App\Models\User;
use App\Services\LeadImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadController extends Controller
{
    protected function cid() { return auth()->user()->company_id; }

    public function index(Request $r)
    {
        $u = auth()->user();
        $q = Lead::where('company_id', $this->cid())->with('agent', 'group');
        if ($u->isTL()) $q->whereIn('assigned_to', $u->agents()->pluck('id'));
        if ($r->group) $q->where('lead_group_id', $r->group);
        if ($r->status === 'no_answer_all') $q->whereIn('status', Lead::RETRY);
        elseif ($r->status) $q->where('status', $r->status);
        if ($r->agent) $q->where('assigned_to', $r->agent === 'none' ? null : $r->agent);
        if ($r->phone) $q->where('phone', 'like', '%' . $r->phone . '%');
        $leads = $q->latest('id')->paginate(50)->withQueryString();
        $groups = LeadGroup::where('company_id', $this->cid())->latest()->get(['id', 'name']);
        $agents = $this->agents();
        $products = Product::where('company_id', $this->cid())->orderBy('name')->get(['id', 'name']);
        return view('leads.index', compact('leads', 'groups', 'agents', 'products'));
    }

    /** data for the "Reassign numbers" box and the agent-wise table (on the Call Lists page) */
    protected function reassignData(Request $r): array
    {
        $agents = $this->agents();
        // agent-wise summary: how many numbers each agent got and where they stand
        $retry = "'" . implode("','", Lead::RETRY) . "'"; $follow = "'" . implode("','", Lead::FOLLOW) . "'";
        $sq = Lead::where('company_id', $this->cid())->whereIn('assigned_to', $agents->pluck('id'));
        if ($r->group) $sq->where('lead_group_id', $r->group);
        $summary = $sq->selectRaw("assigned_to, count(*) c, sum(case when status='new' then 1 else 0 end) fresh, sum(case when status in ($retry) then 1 else 0 end) retry, sum(case when status in ($follow) then 1 else 0 end) follow, sum(case when status='order_confirmed' then 1 else 0 end) orders")
            ->groupBy('assigned_to')->get()->keyBy(fn ($x) => (int) $x->assigned_to);
        // reassign box: unfinished numbers per owner / list / status (0 = unassigned)
        $owners = $this->owners();
        $pending = Lead::where('company_id', $this->cid())->whereIn('status', Lead::PENDING)
            ->where(fn ($w) => $w->whereNull('assigned_to')->orWhereIn('assigned_to', $owners->pluck('id')))
            ->selectRaw('assigned_to, lead_group_id, status, count(*) c')->groupBy('assigned_to', 'lead_group_id', 'status')->get()
            ->map(fn ($x) => ['a' => (int) $x->assigned_to, 'g' => (int) $x->lead_group_id, 's' => $x->status, 'c' => (int) $x->c])->values();
        return compact('agents', 'summary', 'owners', 'pending');
    }

    protected function agents()
    {
        $u = auth()->user();
        return $u->isTL() ? $u->agents()->where('active', true)->get()
            : User::where('company_id', $this->cid())->where('role', 'agent')->where('active', true)->get();
    }

    /** agents whose numbers can be moved: also inactive ones (someone who left still holds numbers) */
    protected function owners()
    {
        $u = auth()->user();
        return ($u->isTL() ? $u->agents() : User::where('company_id', $this->cid())->where('role', 'agent'))
            ->orderByDesc('active')->orderBy('name')->get();
    }

    public function uploadForm()
    {
        $products = Product::where('company_id', $this->cid())->get();
        $groups = LeadGroup::where('company_id', $this->cid())->with('product')->withCount([
            'leads',
            'leads as unassigned_count' => fn ($q) => $q->whereNull('assigned_to'),
            'leads as pending_count' => fn ($q) => $q->whereIn('status', ['new', ...Lead::RETRY]),
            'leads as called_count' => fn ($q) => $q->where('attempts', '>', 0),
            'leads as confirmed_count' => fn ($q) => $q->where('status', 'order_confirmed'),
            'leads as no_answer_count' => fn ($q) => $q->whereIn('status', Lead::RETRY),
        ])->latest()->get();
        return view('leads.upload', compact('products', 'groups'));
    }

    public function upload(Request $r)
    {
        @set_time_limit(0); // big lead files can take a while
        @ini_set('memory_limit', '-1');
        $r->validate(['group_name' => 'required_without:group_id', 'file' => 'nullable|file', 'numbers' => 'nullable']);
        $cid = $this->cid();
        $fromGroups = $r->to === 'groups'; // sent from the Call Lists pages
        if ($fromGroups && !$r->hasFile('file') && trim((string) $r->numbers) === '') return back()->withInput()->with('err', 'Paste numbers or choose a file');
        $group = $r->group_id ? LeadGroup::where('company_id', $cid)->findOrFail($r->group_id)
            : LeadGroup::create(['company_id' => $cid, 'name' => $r->group_name, 'product_id' => $r->product_id ?: null, 'note' => $r->note]);

        $rows = [];
        if ($r->hasFile('file')) $rows = LeadImporter::read($r->file('file'));
        foreach (preg_split('/\r?\n/', (string) $r->numbers) as $line) {
            $parts = array_map('trim', preg_split('/[,;\t]/', $line));
            foreach ($parts as $i => $p) if (Lead::normalize($p)) {
                [$nm, $ad] = LeadImporter::split(array_diff_key($parts, [$i => 1]));
                $rows[] = [$nm, $p, $ad]; break;
            }
        }

        // a number may be used once per product (same number can be called for different products)
        $existing = $this->phonesForProduct($cid, $group->product_id);
        $black = Blacklist::where('company_id', $cid)->pluck('phone')->flip();
        $added = $dup = $bad = $blocked = 0;
        $batch = [];
        foreach ($rows as [$name, $phone, $addr]) {
            $p = Lead::normalize($phone);
            if (!$p) { $bad++; continue; }
            if (isset($black[$p])) { $blocked++; continue; }
            if (isset($existing[$p]) && !$r->boolean('allow_duplicate')) { $dup++; continue; }
            $existing[$p] = 1;
            $batch[] = ['company_id' => $cid, 'lead_group_id' => $group->id, 'name' => $name ? mb_substr($name, 0, 190) : null,
                'phone' => $p, 'address' => $addr ? mb_substr($addr, 0, 250) : null, 'status' => 'new',
                'created_at' => now(), 'updated_at' => now()];
            $added++;
        }
        foreach (array_chunk($batch, 500) as $chunk) Lead::insert($chunk);
        $msg = "Added: $added, Duplicate skipped: $dup, Blacklist: $blocked, Invalid: $bad";
        if ($fromGroups && !$added) {
            if (!$r->group_id) $group->delete(); // nothing usable: do not leave an empty group behind
            return back()->withInput()->with('err', 'No number was added. ' . $msg);
        }
        // same numbers also for other products (one list per product)
        if ($added && $r->extra_products) {
            $extras = Product::where('company_id', $cid)->whereIn('id', (array) $r->extra_products)
                ->when($group->product_id, fn ($q) => $q->where('id', '!=', $group->product_id))->get();
            foreach ($extras as $prod) {
                [$copy, $n] = $this->copyInto($group, $prod, null, $group->name . ' → ' . $prod->name);
                $msg .= " | {$prod->name}: $n";
            }
        }
        return redirect('/groups/' . $group->id)->with('ok', $msg);
    }

    /** phones already in any list of this product (null product = lists without product) */
    protected function phonesForProduct(int $cid, ?int $productId)
    {
        $groupIds = LeadGroup::where('company_id', $cid)
            ->when($productId, fn ($q) => $q->where('product_id', $productId), fn ($q) => $q->whereNull('product_id'))->pluck('id');
        return Lead::whereIn('lead_group_id', $groupIds)->pluck('phone')->flip();
    }

    /** copy numbers of a list into a new list for another product. returns [newGroup|null, added, skipped] */
    protected function copyInto(LeadGroup $group, Product $product, ?string $which = null, ?string $name = null, ?array $ids = null, bool $anyGroup = false): array
    {
        $cid = $group->company_id;
        $r = (object) ['which' => $which, 'name' => $name];
        $new = LeadGroup::create(['company_id' => $cid, 'product_id' => $product->id,
            'name' => $r->name ?: $group->name . ' → ' . $product->name, 'note' => 'Copied from: ' . $group->name,
            'source_id' => $anyGroup ? null : ($group->source_id ?: $group->id)]);
        $existing = $this->phonesForProduct($cid, $product->id);
        $black = Blacklist::where('company_id', $cid)->pluck('phone')->flip();
        $q = ($anyGroup ? Lead::where('company_id', $cid) : $group->leads())->whereNotIn('status', ['wrong_number']);
        if ($ids) $q->whereIn('id', $ids);
        if ($r->which === 'no_order') $q->where('status', '!=', 'order_confirmed');
        if ($r->which === 'no_answer') $q->whereIn('status', Lead::RETRY); // no answer, busy, switched off, not reachable
        if ($r->which === 'interested') $q->whereIn('status', ['order_confirmed', ...Lead::FOLLOW]);
        $added = $skipped = 0;
        $q->select('name', 'phone', 'address')->orderBy('id')->chunk(2000, function ($rows) use ($cid, $new, &$existing, $black, &$added, &$skipped) {
            $batch = [];
            foreach ($rows as $l) {
                if (isset($existing[$l->phone]) || isset($black[$l->phone])) { $skipped++; continue; }
                $existing[$l->phone] = 1;
                $batch[] = ['company_id' => $cid, 'lead_group_id' => $new->id, 'name' => $l->name, 'phone' => $l->phone,
                    'address' => $l->address, 'status' => 'new', 'created_at' => now(), 'updated_at' => now()];
            }
            foreach (array_chunk($batch, 500) as $c) Lead::insert($c);
            $added += count($batch);
        });
        if ($added === 0) { $new->delete(); $new = null; }
        return [$new, $added, $skipped];
    }

    /** which number is in which product(s) */
    public function numberProducts(Request $r)
    {
        $cid = $this->cid();
        $groups = LeadGroup::where('company_id', $cid)->with('product')->withCount('leads')->orderByDesc('id')->get();
        // numbers per list per agent
        $byAgent = Lead::where('company_id', $cid)->selectRaw('lead_group_id, assigned_to, count(*) c')
            ->groupBy('lead_group_id', 'assigned_to')->get()->groupBy('lead_group_id');
        $agents = User::where('company_id', $cid)->pluck('name', 'id');
        $families = $groups->groupBy(fn ($g) => $g->source_id ?: $g->id)
            ->map(fn ($fam, $root) => ['root' => $groups->firstWhere('id', (int) $root) ?? $fam->first(), 'lists' => $fam->sortBy('id')->values()]);
        if ($r->product) $families = $families->filter(fn ($f) => $f['lists']->contains(fn ($g) => (int) $g->product_id === (int) $r->product));
        if ($r->agent) $families = $families->filter(fn ($f) => $f['lists']->contains(fn ($g) => ($byAgent[$g->id] ?? collect())->contains(fn ($x) => (int) $x->assigned_to === (int) $r->agent)));
        $products = Product::where('company_id', $cid)->pluck('name', 'id');
        $agentList = User::where('company_id', $cid)->where('role', 'agent')->pluck('name', 'id');
        return view('leads.products', compact('families', 'byAgent', 'agents', 'products', 'agentList'));
    }

    /** Use the same list for another product: copies numbers into a new list for that product */
    public function copyGroup(Request $r, LeadGroup $group)
    {
        abort_if((int) $group->company_id !== (int) $this->cid(), 404);
        $r->validate(['which' => 'nullable|in:all,no_order,interested,no_answer']);
        $ids = array_filter((array) ($r->product_ids ?: [$r->product_id]));
        $products = Product::where('company_id', $this->cid())->whereIn('id', $ids)
            ->when($group->product_id, fn ($q) => $q->where('id', '!=', $group->product_id))->get();
        if ($products->isEmpty()) return back()->with('err', 'Select at least one other product');
        @set_time_limit(0);
        $msg = []; $last = null;
        foreach ($products as $product) {
            $name = $r->name ? ($products->count() > 1 ? $r->name . ' → ' . $product->name : $r->name) : null;
            [$new, $added, $skipped] = $this->copyInto($group, $product, $r->which, $name, $r->ids ? (array) $r->ids : null);
            $msg[] = "{$product->name}: $added" . ($skipped ? " ($skipped already there/blacklisted)" : '');
            if ($new) $last = $new;
        }
        if (!$last) return back()->with('err', 'No new numbers: ' . implode(', ', $msg));
        return redirect($products->count() > 1 ? '/leads/upload' : '/groups/' . $last->id)->with('ok', 'New list(s) created → ' . implode(' | ', $msg) . '. Now assign them to agents.');
    }

    /** selected numbers (from Leads table) -> new list(s) for chosen product(s) */
    public function copySelected(Request $r)
    {
        $r->validate(['ids' => 'required|array|min:1', 'product_ids' => 'required|array|min:1']);
        $cid = $this->cid();
        $first = Lead::where('company_id', $cid)->whereIn('id', $r->ids)->firstOrFail();
        $src = LeadGroup::where('company_id', $cid)->findOrFail($first->lead_group_id);
        $products = Product::where('company_id', $cid)->whereIn('id', $r->product_ids)->get();
        $msg = [];
        foreach ($products as $product) {
            [$new, $added, $skipped] = $this->copyInto($src, $product, null, 'Selected ' . now()->format('d M') . ' → ' . $product->name, (array) $r->ids, true);
            $msg[] = "{$product->name}: $added" . ($skipped ? " ($skipped already there)" : '');
        }
        return back()->with('ok', 'Added to product list(s) → ' . implode(' | ', $msg));
    }

    /** Bulk assign: selected lead ids OR all unassigned of a group, split equally between chosen agents */
    public function assign(Request $r)
    {
        $r->validate(['agents' => 'required|array|min:1']);
        $q = Lead::where('company_id', $this->cid());
        if ($r->ids) $q->whereIn('id', $r->ids);
        elseif ($r->group_id) $q->where('lead_group_id', $r->group_id)->whereNull('assigned_to');
        else return back()->with('err', 'Select leads or a group');
        return $this->transfer($q, $r->agents);
    }

    /** Move unfinished numbers by call result (not called, no answer, busy ...) from one/all agents to other agent(s) */
    public function reassign(Request $r)
    {
        $r->validate([
            'statuses' => 'required|array|min:1', 'statuses.*' => 'in:' . implode(',', Lead::PENDING),
            'agents' => 'required|array|min:1', 'from' => 'required', 'groups' => 'nullable|array', 'groups.*' => 'integer', 'group' => 'nullable|integer', 'limit' => 'nullable|integer|min:1',
        ], ['statuses.required' => 'Select which numbers to move', 'agents.required' => 'Select at least one agent to give the numbers to']);
        $q = Lead::where('company_id', $this->cid())->whereIn('status', $r->statuses);
        if ($r->from === 'none') $q->whereNull('assigned_to');
        elseif ($r->from === 'all') $q->whereNotNull('assigned_to');
        else $q->where('assigned_to', (int) $r->from);
        if ($groups = array_filter((array) ($r->groups ?: $r->group))) $q->whereIn('lead_group_id', $groups); // none ticked = all groups
        return $this->transfer($q, $r->agents, $r->limit ? (int) $r->limit : null);
    }

    /** give the leads of $q to the agents, split evenly within each product; history, status and note stay */
    protected function transfer($q, array $agentIds, ?int $limit = null, ?int $perAgent = null)
    {
        @set_time_limit(0);
        $agents = $this->agents()->whereIn('id', $agentIds)->values();
        abort_if($agents->isEmpty(), 422);
        if (auth()->user()->isTL()) $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhereIn('assigned_to', auth()->user()->agents()->pluck('id')));
        // numbers a chosen agent already has stay with that agent
        $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhereNotIn('assigned_to', $agents->pluck('id')));
        $productOf = LeadGroup::where('company_id', $this->cid())->pluck('product_id', 'id');
        $given = $total = $to = []; $moved = $noAgent = 0;
        foreach ($q->orderBy('id')->toBase()->get(['id', 'lead_group_id']) as $l) {
            if ($limit && $moved >= $limit) break;
            $pid = (int) ($productOf[$l->lead_group_id] ?? 0);
            if ($perAgent && $agents->every(fn ($a) => ($total[$a->id] ?? 0) >= $perAgent)) break;
            // an agent limited to some products would never see other products' numbers
            $pick = $agents->filter(fn ($a) => !($scope = $a->productScope()) || in_array($pid, $scope, true));
            if ($pick->isEmpty()) { $noAgent++; continue; }
            $pick = $pick->filter(fn ($a) => !$perAgent || ($total[$a->id] ?? 0) < $perAgent)
                ->sortBy(fn ($a) => [$given[$pid][$a->id] ?? 0, $total[$a->id] ?? 0])->first();
            if (!$pick) continue; // everyone allowed for this product is full
            $given[$pid][$pick->id] = ($given[$pid][$pick->id] ?? 0) + 1;
            $total[$pick->id] = ($total[$pick->id] ?? 0) + 1;
            $to[$pick->id][] = $l->id;
            $moved++;
        }
        DB::transaction(function () use ($to) {
            foreach ($to as $agentId => $ids) foreach (array_chunk($ids, 500) as $chunk)
                Lead::whereIn('id', $chunk)->update(['assigned_to' => $agentId, 'attempts_before' => DB::raw('attempts')]);
        });
        $skip = $noAgent ? " ($noAgent skipped: the chosen agent is not allowed for that product)" : '';
        if (!$moved) return back()->with('err', 'No numbers to move' . $skip);
        $split = $agents->filter(fn ($a) => isset($total[$a->id]))->map(fn ($a) => $a->name . ': ' . $total[$a->id])->implode(', ');
        return back()->with('ok', "$moved numbers assigned → $split$skip");
    }

    /** take numbers back from an agent (pending ones, or selected ones) -> they become unassigned again */
    public function unassign(Request $r)
    {
        $q = Lead::where('company_id', $this->cid())->whereNotNull('assigned_to');
        if ($r->ids) $q->whereIn('id', $r->ids);
        elseif ($r->from_agent) {
            $q->where('assigned_to', $r->from_agent)->whereIn('status', ['new', ...Lead::FOLLOW, ...Lead::RETRY]);
            if ($r->from_group) $q->where('lead_group_id', $r->from_group);
        } else return back()->with('err', 'Select leads or an agent');
        if (auth()->user()->isTL()) $q->whereIn('assigned_to', auth()->user()->agents()->pluck('id'));
        $n = $q->update(['assigned_to' => null, 'callback_at' => null]);
        return back()->with('ok', "$n numbers taken back (now unassigned)");
    }

    public function show(Lead $lead)
    {
        abort_if((int) $lead->company_id !== (int) $this->cid(), 404);
        if (auth()->user()->isTL()) abort_unless(auth()->user()->agents()->where('id', $lead->assigned_to)->exists(), 403);
        $lead->load('calls.agent', 'group.product');
        $orders = \App\Models\Order::where('company_id', $this->cid())->where('phone', $lead->phone)->latest()->get();
        return view('leads.show', compact('lead', 'orders'));
    }

    /** download all numbers of one list as CSV (opens in Excel) */
    public function downloadGroup(LeadGroup $group)
    {
        abort_if((int) $group->company_id !== (int) $this->cid() || !auth()->user()->hasPerm('export'), 403);
        $file = preg_replace('/[^A-Za-z0-9_-]+/', '-', $group->name) . '-' . now()->format('Ymd') . '.csv';
        return response()->streamDownload(function () use ($group) {
            @set_time_limit(0);
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel shows Bangla correctly
            fputcsv($out, ['Name', 'Phone', 'Address', 'Status', 'Agent', 'Calls', 'Last call', 'Follow-up', 'Note']);
            $agents = \App\Models\User::where('company_id', $group->company_id)->pluck('name', 'id');
            $group->leads()->orderBy('id')->chunk(2000, function ($rows) use ($out, $agents) {
                foreach ($rows as $l) {
                    fputcsv($out, [$l->name, '="' . $l->phone . '"',  $l->address, Lead::STATUSES[$l->status] ?? ucfirst($l->status),
                        $agents[$l->assigned_to] ?? '', $l->attempts, $l->last_called_at?->format('d M Y h:i A'),
                        $l->callback_at?->format('d M Y h:i A'), $l->note]);
                }
            });
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroyGroup(LeadGroup $group)
    {
        abort_if((int) $group->company_id !== (int) $this->cid() || !auth()->user()->hasPerm('delete'), 403);
        $group->leads()->where('status', 'new')->delete();
        $group->delete();
        return (request('to') === 'groups' ? redirect('/groups') : back())->with('ok', 'Group deleted');
    }

    public function blacklist()
    {
        return view('leads.blacklist', ['rows' => Blacklist::where('company_id', $this->cid())->latest()->paginate(50)]);
    }

    public function addBlacklist(Request $r)
    {
        $p = Lead::normalize((string) $r->phone);
        if (!$p) return back()->with('err', 'Invalid number');
        Blacklist::firstOrCreate(['company_id' => $this->cid(), 'phone' => $p], ['reason' => $r->reason]);
        Lead::where('company_id', $this->cid())->where('phone', $p)->where('status', 'new')->update(['status' => 'not_interested', 'note' => 'Blacklisted']);
        return back()->with('ok', 'Added to blacklist');
    }

    public function removeBlacklist(Blacklist $row)
    {
        abort_if((int) $row->company_id !== (int) $this->cid(), 404);
        $row->delete();
        return back()->with('ok', 'Removed');
    }
}
