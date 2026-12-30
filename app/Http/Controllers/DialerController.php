<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\WalletTransaction;
use App\Services\Commission;
use App\Services\Steadfast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DialerController extends Controller
{
    protected function me() { return auth()->user(); }

    protected function myLead(Lead $lead): Lead
    {
        abort_if((int) $lead->assigned_to !== (int) $this->me()->id, 403);
        return $lead;
    }

    /** next lead in queue: due callbacks first, then new, then retry (1h gap, max 3 tries per agent) */
    protected function nextLead(): ?Lead
    {
        $me = $this->me();
        // agent may pick one lead list (group) from "Lead List" -> dialer only takes numbers from it
        $grp = session('dialer_group');
        $base = fn () => $me->limitLeads(Lead::where('assigned_to', $me->id))->when($grp, fn ($q) => $q->where('lead_group_id', $grp));
        if ($id = session('current_lead')) {
            $l = $base()->find($id);
            if ($l) return $l;
        }
        $lead = $base()->whereNotNull('callback_at')->where('callback_at', '<=', now())
                ->whereIn('status', Lead::FOLLOW)->orderBy('callback_at')->first()
            ?? $base()->where('status', 'new')->orderByRaw('last_called_at is not null, last_called_at')->orderBy('id')->first()
            ?? $base()->whereIn('status', Lead::RETRY)->whereRaw('attempts < attempts_before + 3')
                // reassigned and not yet tried by this agent -> no 1h wait
                ->where(fn ($q) => $q->where('last_called_at', '<', now()->subHour())->orWhere(fn ($w) => $w->where('attempts_before', '>', 0)->whereColumn('attempts', 'attempts_before')))
                ->orderBy('last_called_at')->first();
        if ($lead) session(['current_lead' => $lead->id]);
        return $lead;
    }

    public function index()
    {
        $me = $this->me();
        // opening the dialer = agent is working (offline only after logout); a call that was left open also ends here
        if (in_array($me->live_status, ['offline', null, 'on_call']) && !session('call_started')) $me->forceFill(['live_status' => 'ready'])->save();
        elseif (!$me->live_status || $me->live_status === 'offline') $me->forceFill(['live_status' => 'ready'])->save();
        $company = $me->company;
        $lead = $this->nextLead();
        $lead?->load('calls.agent', 'group.product');
        $orders = $lead ? Order::where('company_id', $me->company_id)->where('phone', $lead->phone)->with('items')->latest()->get() : collect();
        $autoAllowed = $company->hasFeature('auto_dialer') && $company->setting('dialer_allowed', true);
        $auto = $autoAllowed && session('auto_dial', false);
        $gap = (int) $company->setting('dialer_gap', 5);
        $mask = $company->setting('mask_phone', true);
        $products = Product::where('company_id', $me->company_id)->where('active', true)
            ->when($me->productScope(), fn ($q, $ids) => $q->whereIn('id', $ids))->get();
        $activeGroup = session('dialer_group') ? \App\Models\LeadGroup::with('product')->find(session('dialer_group')) : null;
        return view('dialer.index', compact('lead', 'orders', 'auto', 'autoAllowed', 'gap', 'mask', 'products', 'company', 'activeGroup'));
    }

    /** agent's lead lists (groups that have numbers assigned to this agent) */
    public function lists()
    {
        $me = $this->me();
        $rows = $me->limitLeads(Lead::where('assigned_to', $me->id))
            // left = numbers the dialer will still bring: new, retry (under 3 tries) and follow-ups that are due
            ->selectRaw('lead_group_id, count(*) c, sum(case when status = ? or (status in (?,?,?,?) and attempts < attempts_before + 3) or (status in (?,?,?) and callback_at <= ?) then 1 else 0 end) todo',
                ['new', ...Lead::RETRY, ...Lead::FOLLOW, now()])
            ->groupBy('lead_group_id')->get()->keyBy(fn ($x) => (int) $x->lead_group_id);
        // finished lists go to the bottom
        $groups = \App\Models\LeadGroup::whereIn('id', $rows->keys())->with('product')->latest('id')->get()
            ->sortByDesc(fn ($g) => (int) $rows[(int) $g->id]->todo > 0)->values();
        $active = (int) session('dialer_group');
        return view('dialer.lists', compact('groups', 'rows', 'active'));
    }

    /** start calling one list in the dialer (group 0 = all my lists) */
    public function useList(int $group)
    {
        $me = $this->me();
        if ($group) {
            abort_unless(Lead::where('assigned_to', $me->id)->where('lead_group_id', $group)->exists(), 404);
            session(['dialer_group' => $group]);
        } else session()->forget('dialer_group');
        session()->forget('current_lead');
        return redirect('/dialer');
    }

    /** agent's own dashboard */
    public function dashboard()
    {
        $me = $this->me();
        $today = now()->startOfDay(); $month = now()->startOfMonth();
        $leads = fn () => $me->limitLeads(Lead::where('assigned_to', $me->id));
        $orders = fn () => Order::where('agent_id', $me->id);
        $earn = fn ($from) => (float) \App\Models\WalletTransaction::where('user_id', $me->id)->where('type', '!=', 'withdraw')->where('created_at', '>=', $from)->sum('amount');
        $stats = [
            'Today Calls' => CallLog::where('agent_id', $me->id)->where('created_at', '>=', $today)->count(),
            'Today Orders' => $orders()->where('created_at', '>=', $today)->count(),
            'Today Sales' => '৳' . number_format($orders()->where('created_at', '>=', $today)->whereNotIn('status', ['cancelled'])->sum('total')),
            'Today Commission' => '৳' . number_format($earn($today)),
            'Pending Leads' => $leads()->whereIn('status', ['new', ...Lead::RETRY])->count(),
            'Follow-ups Due' => $leads()->whereIn('status', Lead::FOLLOW)->where('callback_at', '<=', now()->endOfDay())->count(),
            'This Month Calls' => CallLog::where('agent_id', $me->id)->where('created_at', '>=', $month)->count(),
            'This Month Orders' => $orders()->where('created_at', '>=', $month)->count(),
            'This Month Sales' => '৳' . number_format($orders()->where('created_at', '>=', $month)->whereNotIn('status', ['cancelled'])->sum('total')),
            'This Month Commission' => '৳' . number_format($earn($month)),
            'Total Orders' => $orders()->count(),
            'Delivered' => $orders()->where('status', 'delivered')->count(),
            'Returned / Cancelled' => $orders()->whereIn('status', ['returned', 'cancelled'])->count(),
            'Total Leads' => $leads()->count(),
            'Wallet' => '৳' . number_format($me->wallet, 0),
        ];
        $todayCalls = CallLog::where('agent_id', $me->id)->where('created_at', '>=', $today)
            ->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $talk = (int) CallLog::where('agent_id', $me->id)->where('created_at', '>=', $today)->sum('duration');
        $recent = $orders()->with('items')->latest()->take(5)->get();
        return view('dialer.dashboard', compact('stats', 'todayCalls', 'talk', 'recent'));
    }

    /** one-tap call: hides number in page, redirects phone to the dialer */
    public function call(Lead $lead)
    {
        $this->myLead($lead);
        session(['call_started' => now()->timestamp, 'current_lead' => $lead->id]);
        $this->me()->forceFill(['live_status' => 'on_call'])->save();
        return redirect()->away($this->me()->company->callLink($lead->phone, $this->me()->call_via));
    }

    public function whatsapp(Lead $lead)
    {
        $this->myLead($lead);
        $p = $lead->group?->product;
        $msg = $p ? "{$p->name}\nPrice: ৳" . $p->salePrice() . "\n" . strip_tags((string) $p->description) . ($p->image ? "\n" . asset($p->image) : '') : '';
        return redirect()->away('https://wa.me/88' . $lead->phone . '?text=' . rawurlencode($msg));
    }

    public function status(Request $r, Lead $lead)
    {
        $this->myLead($lead);
        $d = $r->validate([
            'status' => 'required|in:' . implode(',', array_keys(Lead::STATUSES)),
            'note' => 'nullable|max:1000', 'callback_at' => 'nullable|date|required_if:status,follow_up', 'recording' => 'nullable|file|mimes:mp3,m4a,amr,wav,ogg,aac,3gp,mp4,opus,webm',
        ]);
        $dur = session('call_started') ? max(0, now()->timestamp - session('call_started')) : 0;
        $rec = null;
        if ($r->hasFile('recording')) {
            $name = uniqid() . '.' . ($r->file('recording')->getClientOriginalExtension() ?: 'mp3');
            $r->file('recording')->move(storage_path('app/recordings'), $name);
            $rec = $name;
        }
        CallLog::create(['company_id' => $lead->company_id, 'lead_id' => $lead->id, 'agent_id' => $this->me()->id,
            'status' => $d['status'], 'note' => $d['note'] ?? null, 'duration' => min($dur, 7200), 'recording' => $rec]);
        $lead->update([
            'status' => $d['status'] === 'order_confirmed' ? 'interested' : $d['status'],
            'note' => $d['note'] ?? $lead->note, 'attempts' => $lead->attempts + 1, 'last_called_at' => now(),
            'callback_at' => $d['status'] === 'order_confirmed' ? now() : (in_array($d['status'], Lead::FOLLOW) ? ($d['callback_at'] ?? now()->addDay()) : null),
        ]);
        session()->forget('call_started');
        $this->me()->forceFill(['live_status' => 'ready'])->save();
        if ($d['status'] === 'order_confirmed') return redirect("/dialer/{$lead->id}/order");
        session()->forget('current_lead');
        return redirect('/dialer')->with('ok', 'Saved');
    }

    public function skip(Lead $lead)
    {
        $this->myLead($lead);
        $upd = ['last_called_at' => now()];
        // a due follow-up would come back first again -> move it 1 hour later
        if (in_array($lead->status, Lead::FOLLOW) && (!$lead->callback_at || $lead->callback_at->lte(now()))) $upd['callback_at'] = now()->addHour();
        $lead->update($upd);
        session()->forget(['current_lead', 'call_started']);
        $this->me()->forceFill(['live_status' => 'ready'])->save();
        return redirect('/dialer');
    }

    /** agent's own manual order (customer not from a lead list) */
    public function manualOrderForm()
    {
        $me = $this->me();
        $products = Product::where('company_id', $me->company_id)->where('active', true)
            ->when($me->productScope(), fn ($q, $ids) => $q->whereIn('id', $ids))->get();
        return view('dialer.manual-order', compact('products'));
    }

    public function manualOrderStore(Request $r)
    {
        $order = self::createOrder($r, $this->me()->company_id, null);
        if ($order instanceof \Illuminate\Http\RedirectResponse) return $order;
        return redirect('/dialer/orders')->with('ok', "Order #{$order->id} submitted (৳{$order->total})");
    }

    /** customer parcel success % from courier panel (loaded by the dialer page in background) */
    public function courierCheck(Lead $lead)
    {
        $this->myLead($lead);
        $c = $this->me()->company;
        $own = Order::where('company_id', $c->id)->where('phone', $lead->phone)
            ->selectRaw("sum(status='delivered') d, sum(status in ('returned','cancelled')) r, count(*) t")->first();
        return response()->json([
            'steadfast' => $c->hasFeature('courier') ? \App\Services\CourierCheck::steadfast($c, $lead->phone) : ['error' => 'not_configured'],
            'own' => ['delivered' => (int) $own->d, 'returned' => (int) $own->r, 'total' => (int) $own->t],
        ]);
    }

    /** agent picks own calling app (empty = company default) */
    public function callVia(Request $r)
    {
        $v = array_key_exists((string) $r->call_via, \App\Models\Company::CALL_VIA) ? $r->call_via : null;
        $this->me()->forceFill(['call_via' => $v])->save();
        return back()->with('ok', 'Calling app saved');
    }

    public function toggleAuto()
    {
        session(['auto_dial' => !session('auto_dial', false)]);
        return back();
    }

    public function liveStatus(Request $r)
    {
        $s = in_array($r->status, ['ready', 'break']) ? $r->status : 'ready';
        $this->me()->forceFill(['live_status' => $s])->save();
        if ($s === 'break') session(['auto_dial' => false]);
        return back();
    }

    public function orderForm(Lead $lead)
    {
        $this->myLead($lead);
        $products = Product::where('company_id', $lead->company_id)->where('active', true)
            ->when($this->me()->productScope(), fn ($q, $ids) => $q->whereIn('id', $ids))->get();
        $prev = Order::where('company_id', $lead->company_id)->where('phone', $lead->phone)->latest()->get();
        return view('dialer.order', compact('lead', 'products', 'prev'));
    }

    public function orderStore(Request $r, Lead $lead)
    {
        $this->myLead($lead);
        $r->merge(['phone' => $lead->phone]); // agent never types/sees the number
        $order = self::createOrder($r, $lead->company_id, $lead->id);
        if ($order instanceof \Illuminate\Http\RedirectResponse) return $order;
        $lead->update(['status' => 'order_confirmed', 'callback_at' => null]);
        session()->forget('current_lead');
        return redirect('/dialer')->with('ok', "Order #{$order->id} submitted (৳{$order->total})");
    }

    /** shared by agent order form and admin manual order */
    public static function createOrder(Request $r, int $cid, ?int $leadId)
    {
        $d = $r->validate([
            'customer_name' => 'required', 'phone' => 'required', 'address' => 'required', 'area' => 'required|in:inside,outside',
            'discount' => 'nullable|numeric|min:0', 'delivery_charge' => 'nullable|numeric|min:0', 'note' => 'nullable',
            'items' => 'required|array|min:1', 'items.*.product_id' => 'required', 'items.*.qty' => 'required|integer|min:1',
        ]);
        $phone = Lead::normalize($d['phone']);
        if (!$phone) return back()->withInput()->with('err', 'Invalid phone number');
        $products = Product::where('company_id', $cid)->whereIn('id', collect($d['items'])->pluck('product_id'))
            ->when(auth()->user()->productScope(), fn ($q, $ids) => $q->whereIn('id', $ids))->get()->keyBy('id');
        $merged = [];
        foreach ($d['items'] as $it) $merged[$it['product_id']] = ($merged[$it['product_id']] ?? 0) + (int) $it['qty'];
        $sub = 0; $delivery = 0; $items = [];
        foreach ($merged as $pid => $qty) {
            $it = ['product_id' => $pid, 'qty' => $qty];
            $p = $products[$it['product_id']] ?? null;
            if (!$p) continue;
            $price = $p->salePrice();
            $sub += $price * $it['qty'];
            $delivery = max($delivery, $d['area'] === 'inside' ? $p->delivery_inside : $p->delivery_outside);
            $items[] = ['product_id' => $p->id, 'name' => $p->name, 'qty' => $it['qty'], 'price' => $price, 'cost' => $p->cost_price];
        }
        if (!$items) return back()->withInput()->with('err', 'Select a product');
        if ($r->filled('delivery_charge')) $delivery = $d['delivery_charge'];
        $discount = $d['discount'] ?? 0;
        $order = DB::transaction(function () use ($cid, $leadId, $d, $phone, $sub, $discount, $delivery, $items) {
            $o = Order::create(['company_id' => $cid, 'lead_id' => $leadId, 'agent_id' => auth()->id(),
                'customer_name' => $d['customer_name'], 'phone' => $phone, 'address' => $d['address'], 'area' => $d['area'],
                'subtotal' => $sub, 'discount' => $discount, 'delivery_charge' => $delivery, 'delivery_cost' => $delivery,
                'total' => max(0, $sub - $discount + $delivery), 'note' => $d['note'] ?? null, 'status' => 'new']);
            foreach ($items as $i) { $o->items()->create($i); Product::where('id', $i['product_id'])->decrement('stock', $i['qty']); }
            $o->log('Order created');
            return $o;
        });
        \App\Services\Sms::forOrder($order, 'confirm');
        return $order;
    }

    public function myOrders(Request $r)
    {
        $orders = Order::where('agent_id', $this->me()->id)->when($r->status, fn ($q) => $q->where('status', $r->status))
            ->with('items')->latest()->paginate(30)->withQueryString();
        return view('dialer.orders', compact('orders'));
    }

    public function followups()
    {
        $me = $this->me();
        $base = fn () => $me->limitLeads(Lead::where('assigned_to', $me->id))->whereIn('status', Lead::FOLLOW);
        $tab = request('tab', 'today');
        $q = $base()->with('group');
        if ($tab === 'today') $q->where('callback_at', '<=', now()->endOfDay());
        elseif ($tab === 'upcoming') $q->where('callback_at', '>', now()->endOfDay());
        elseif ($tab === 'date' && request('date')) $q->whereDate('callback_at', request('date'));
        $leads = $q->orderBy('callback_at')->paginate(50)->withQueryString();
        $counts = ['today' => $base()->where('callback_at', '<=', now()->endOfDay())->count(),
            'upcoming' => $base()->where('callback_at', '>', now()->endOfDay())->count(), 'all' => $base()->count()];
        $mask = $me->company->setting('mask_phone', true);
        return view('dialer.followups', compact('leads', 'tab', 'counts', 'mask'));
    }

    public function callNow(Lead $lead)
    {
        $this->myLead($lead);
        session(['current_lead' => $lead->id]);
        return redirect('/dialer');
    }
}
