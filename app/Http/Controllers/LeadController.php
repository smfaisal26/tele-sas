<?php

namespace App\Http\Controllers;

use App\Models\Blacklist;
use App\Models\Lead;
use App\Models\LeadGroup;
use App\Models\Product;
use App\Models\User;
use App\Services\LeadImporter;
use Illuminate\Http\Request;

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
        $groups = LeadGroup::where('company_id', $this->cid())->withCount('leads')->with('product')->latest()->get();
        $agents = $this->agents();
        return view('leads.index', compact('leads', 'groups', 'agents'));
    }

    protected function agents()
    {
        $u = auth()->user();
        return $u->isTL() ? $u->agents()->where('active', true)->get()
            : User::where('company_id', $this->cid())->where('role', 'agent')->where('active', true)->get();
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
        return redirect('/leads?group=' . $group->id)->with('ok', "Added: $added, Duplicate skipped: $dup, Blacklist: $blocked, Invalid: $bad");
    }

    /** phones already in any list of this product (null product = lists without product) */
    protected function phonesForProduct(int $cid, ?int $productId)
    {
        $groupIds = LeadGroup::where('company_id', $cid)
            ->when($productId, fn ($q) => $q->where('product_id', $productId), fn ($q) => $q->whereNull('product_id'))->pluck('id');
        return Lead::whereIn('lead_group_id', $groupIds)->pluck('phone')->flip();
    }

    /** Use the same list for another product: copies numbers into a new list for that product */
    public function copyGroup(Request $r, LeadGroup $group)
    {
        abort_if((int) $group->company_id !== (int) $this->cid(), 404);
        $r->validate(['product_id' => 'required|exists:products,id', 'which' => 'nullable|in:all,no_order,interested,no_answer']);
        $cid = $this->cid();
        $product = \App\Models\Product::where('company_id', $cid)->findOrFail($r->product_id);
        if ((int) $product->id === (int) $group->product_id) return back()->with('err', 'This list is already for ' . $product->name);
        @set_time_limit(0);

        $new = LeadGroup::create(['company_id' => $cid, 'product_id' => $product->id,
            'name' => $r->name ?: $group->name . ' → ' . $product->name, 'note' => 'Copied from: ' . $group->name]);
        $existing = $this->phonesForProduct($cid, $product->id);
        $black = Blacklist::where('company_id', $cid)->pluck('phone')->flip();
        $q = $group->leads()->whereNotIn('status', ['wrong_number']);
        if ($r->which === 'no_order') $q->where('status', '!=', 'order_confirmed');
        if ($r->which === 'no_answer') $q->whereIn('status', Lead::RETRY); // no answer, busy, switched off, not reachable
        if ($r->which === 'interested') $q->whereIn('status', ['order_confirmed', 'interested', 'call_back']);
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
        if ($added === 0) {
            $new->delete();
            return back()->with('err', "No new numbers: all $skipped numbers are already in a {$product->name} list or blacklisted.");
        }
        return redirect('/leads?group=' . $new->id)->with('ok', "New list \"{$new->name}\" created for {$product->name}: $added numbers" . ($skipped ? " ($skipped skipped: already in this product / blacklisted)" : '') . '. Now assign them to agents.');
    }

    /** Bulk assign: selected lead ids OR all unassigned of a group, split equally between chosen agents */
    public function assign(Request $r)
    {
        $r->validate(['agents' => 'required|array|min:1']);
        $agents = $this->agents()->whereIn('id', $r->agents)->pluck('id')->values();
        abort_if($agents->isEmpty(), 422);
        $q = Lead::where('company_id', $this->cid());
        if ($r->ids) $q->whereIn('id', $r->ids);
        elseif ($r->group_id) $q->where('lead_group_id', $r->group_id)->whereNull('assigned_to');
        elseif ($r->from_agent) $q->where('assigned_to', $r->from_agent)->whereIn('status', ['new', 'call_back', 'interested', ...Lead::RETRY]);
        else return back()->with('err', 'Select leads, a group or an agent');
        if (auth()->user()->isTL()) $q->where(fn ($w) => $w->whereNull('assigned_to')->orWhereIn('assigned_to', auth()->user()->agents()->pluck('id')));
        $ids = $q->pluck('id');
        foreach ($ids->values() as $i => $id) Lead::where('id', $id)->update(['assigned_to' => $agents[$i % $agents->count()]]);
        return back()->with('ok', $ids->count() . ' leads assigned to ' . $agents->count() . ' agent(s)');
    }

    /** take numbers back from an agent (pending ones, or selected ones) -> they become unassigned again */
    public function unassign(Request $r)
    {
        $q = Lead::where('company_id', $this->cid())->whereNotNull('assigned_to');
        if ($r->ids) $q->whereIn('id', $r->ids);
        elseif ($r->from_agent) {
            $q->where('assigned_to', $r->from_agent)->whereIn('status', ['new', 'call_back', 'interested', ...Lead::RETRY]);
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
        return back()->with('ok', 'Group deleted');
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
