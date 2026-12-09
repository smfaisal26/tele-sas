<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Commission;
use App\Services\Steadfast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    protected function cid() { return auth()->user()->company_id; }
    /** team leader: only orders of his own agents (and his own) */
    protected function teamIds(): ?array
    {
        $u = auth()->user();
        return $u->isTL() ? [...$u->agents()->pluck('id')->map(fn ($i) => (int) $i)->all(), (int) $u->id] : null;
    }

    protected function base()
    {
        return Order::where('company_id', $this->cid())->when($this->teamIds(), fn ($q, $ids) => $q->whereIn('agent_id', $ids));
    }

    protected function own(Order $o)
    {
        abort_if((int) $o->company_id !== (int) $this->cid(), 404);
        if ($ids = $this->teamIds()) abort_unless(in_array((int) $o->agent_id, $ids, true), 403);
    }

    public function index(Request $r)
    {
        $status = $r->status ?? 'new';
        $q = $this->base()->with('items', 'agent');
        if ($status !== 'all') $q->where('status', $status);
        if ($r->q) $q->where(fn ($w) => $w->where('phone', 'like', "%{$r->q}%")->orWhere('customer_name', 'like', "%{$r->q}%")->orWhere('id', $r->q));
        if ($r->agent) $q->where('agent_id', $r->agent);
        if ($r->from) $q->whereDate('created_at', '>=', $r->from);
        if ($r->to) $q->whereDate('created_at', '<=', $r->to);
        $orders = $q->latest()->paginate(50)->withQueryString();
        $counts = $this->base()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        // risk: previous returns per phone
        $phones = $orders->pluck('phone')->unique();
        $history = Order::where('company_id', $this->cid())->whereIn('phone', $phones)
            ->selectRaw("phone, sum(status='delivered') d, sum(status='returned') r, count(*) t")->groupBy('phone')->get()->keyBy('phone');
        $agents = User::where('company_id', $this->cid())->where('role', 'agent')->when($this->teamIds(), fn ($q, $ids) => $q->whereIn('id', $ids))->get();
        return view('orders.index', compact('orders', 'counts', 'status', 'history', 'agents'));
    }

    public function show(Order $order)
    {
        $this->own($order);
        $order->load('items.product', 'agent', 'logs.user');
        $prev = Order::where('company_id', $this->cid())->where('phone', $order->phone)->where('id', '!=', $order->id)->latest()->get();
        $products = Product::where('company_id', $this->cid())->get();
        return view('orders.show', compact('order', 'prev', 'products'));
    }

    public function create()
    {
        return view('orders.create', ['products' => Product::where('company_id', $this->cid())->where('active', true)->get()]);
    }

    public function store(Request $r)
    {
        $o = DialerController::createOrder($r, $this->cid(), null);
        if ($o instanceof \Illuminate\Http\RedirectResponse) return $o;
        return redirect("/orders/{$o->id}")->with('ok', 'Order created');
    }

    public function update(Request $r, Order $order)
    {
        $this->own($order);
        abort_unless(auth()->user()->hasPerm('orders'), 403);
        abort_if(in_array($order->status, ['sent', 'in_transit', 'delivered', 'returned']), 422, 'Order already shipped');
        $d = $r->validate(['customer_name' => 'required', 'phone' => 'required', 'address' => 'required', 'area' => 'required',
            'discount' => 'nullable|numeric', 'delivery_charge' => 'nullable|numeric', 'delivery_cost' => 'nullable|numeric', 'note' => 'nullable', 'items' => 'array']);
        DB::transaction(function () use ($order, $d) {
            foreach ($d['items'] ?? [] as $id => $qty) {
                $item = $order->items()->find($id);
                if (!$item) continue;
                $qty = (int) $qty;
                if ($item->product_id) Product::where('id', $item->product_id)->increment('stock', $item->qty - $qty);
                $qty > 0 ? $item->update(['qty' => $qty]) : $item->delete();
            }
            $order->load('items');
            $sub = $order->items->sum(fn ($i) => $i->price * $i->qty);
            $order->update([
                'customer_name' => $d['customer_name'], 'phone' => \App\Models\Lead::normalize($d['phone']) ?? $d['phone'],
                'address' => $d['address'], 'area' => $d['area'], 'note' => $d['note'] ?? null,
                'subtotal' => $sub, 'discount' => $d['discount'] ?? 0, 'delivery_charge' => $d['delivery_charge'] ?? 0,
                'delivery_cost' => $d['delivery_cost'] ?? $order->delivery_cost,
                'total' => max(0, $sub - ($d['discount'] ?? 0) + ($d['delivery_charge'] ?? 0)),
            ]);
            $order->log('Invoice edited');
        });
        return back()->with('ok', 'Order updated');
    }

    public static function setStatus(Order $order, string $new): void
    {
        $old = $order->status;
        if ($old === $new) return;
        // put stock back when cancelled before shipping or returned
        if (in_array($new, ['cancelled', 'returned']) && !in_array($old, ['cancelled', 'returned'])) {
            foreach ($order->items as $i) if ($i->product_id) Product::where('id', $i->product_id)->increment('stock', $i->qty);
        }
        // reactivated after cancel/return: take stock out again
        if (in_array($old, ['cancelled', 'returned']) && !in_array($new, ['cancelled', 'returned'])) {
            foreach ($order->items as $i) if ($i->product_id) Product::where('id', $i->product_id)->decrement('stock', $i->qty);
        }
        $order->update(['status' => $new]);
        $order->log("Status: $old → $new");
        Commission::onStatus($order, $old, $new);
        if ($new === 'delivered') \App\Services\Sms::forOrder($order, 'delivered');
    }

    public function status(Request $r, Order $order)
    {
        $this->own($order);
        $r->validate(['status' => 'required|in:' . implode(',', array_keys(Order::STATUSES))]);
        self::setStatus($order, $r->status);
        if ($r->status === 'verified' && $order->company->setting('auto_send_courier') && $order->company->hasFeature('courier')) {
            [$ok, $msg] = (new Steadfast($order->company))->send($order);
            return back()->with($ok ? 'ok' : 'err', $ok ? 'Verified & auto-sent to courier' : "Verified, courier failed: $msg");
        }
        return back()->with('ok', 'Status updated');
    }

    public function bulk(Request $r)
    {
        $r->validate(['ids' => 'required|array', 'action' => 'required']);
        $orders = $this->base()->whereIn('id', $r->ids)->get();
        if ($r->action === 'courier') {
            abort_unless(auth()->user()->hasPerm('courier'), 403);
            $sf = new Steadfast(auth()->user()->company);
            $ok = 0; $err = [];
            foreach ($orders as $o) {
                if ($o->consignment_id) continue;
                [$s, $m] = $sf->send($o);
                $s ? $ok++ : $err[] = "#{$o->id}: $m";
            }
            return back()->with($err ? 'err' : 'ok', "Sent: $ok" . ($err ? '. Failed: ' . implode('; ', array_slice($err, 0, 5)) : ''));
        }
        if ($r->action === 'print') return view('orders.invoice', ['orders' => $orders->load('items')]);
        if (array_key_exists($r->action, Order::STATUSES)) {
            foreach ($orders as $o) self::setStatus($o, $r->action);
            return back()->with('ok', $orders->count() . ' orders updated');
        }
        return back();
    }

    public function courier(Order $order)
    {
        $this->own($order);
        abort_unless(auth()->user()->hasPerm('courier'), 403);
        [$ok, $msg] = (new Steadfast($order->company))->send($order);
        return back()->with($ok ? 'ok' : 'err', $ok ? 'Sent to Steadfast' : $msg);
    }

    public function sync(Order $order)
    {
        $this->own($order);
        $s = (new Steadfast($order->company))->status($order);
        $mapped = Steadfast::map($s);
        if ($mapped) self::setStatus($order->load('items'), $mapped);
        return back()->with('ok', 'Courier status: ' . ($s ?? 'unknown'));
    }

    public function invoice(Order $order)
    {
        $this->own($order);
        return view('orders.invoice', ['orders' => collect([$order->load('items')])]);
    }
}
