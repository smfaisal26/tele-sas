<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    protected function q() { return Product::where('company_id', auth()->user()->company_id); }
    protected function own(Product $p) { abort_if((int) $p->company_id !== (int) auth()->user()->company_id, 404); }

    public function index() { return view('products.index', ['products' => $this->q()->latest()->get()]); }
    public function create() { return view('products.form', ['product' => new Product(['delivery_inside' => 60, 'delivery_outside' => 120, 'low_stock_alert' => 5])]); }
    public function edit(Product $product) { $this->own($product); return view('products.form', compact('product')); }
    public function store(Request $r) { return $this->save($r, new Product()); }
    public function update(Request $r, Product $product) { $this->own($product); return $this->save($r, $product); }

    protected function save(Request $r, Product $p)
    {
        $d = $r->validate([
            'name' => 'required', 'sku' => 'nullable', 'price' => 'required|numeric', 'offer_price' => 'nullable|numeric',
            'cost_price' => 'nullable|numeric', 'stock' => 'required|integer', 'low_stock_alert' => 'nullable|integer',
            'description' => 'nullable', 'call_script' => 'nullable',
            'instant_commission' => 'nullable|numeric', 'tl_commission' => 'nullable|numeric', 'agent_commission' => 'nullable|numeric',
            'delivery_inside' => 'nullable|numeric', 'delivery_outside' => 'nullable|numeric', 'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif',
        ]);
        foreach (['offer_price', 'cost_price', 'instant_commission', 'tl_commission', 'agent_commission', 'delivery_inside', 'delivery_outside', 'low_stock_alert'] as $k) $d[$k] = $d[$k] ?? 0;
        if ($r->hasFile('image')) {
            $name = uniqid() . '.' . $r->file('image')->extension();
            $r->file('image')->move(public_path('uploads/products'), $name);
            $d['image'] = 'uploads/products/' . $name;
        } else unset($d['image']);
        $d['company_id'] = auth()->user()->company_id;
        $d['active'] = $r->boolean('active');
        $p->fill($d)->save();
        return redirect('/products')->with('ok', 'Product saved');
    }

    public function destroy(Product $product)
    {
        $this->own($product);
        abort_unless(auth()->user()->hasPerm('delete'), 403);
        $product->delete();
        return back()->with('ok', 'Deleted');
    }

    public function stock(Request $r, Product $product)
    {
        $this->own($product);
        $qty = (int) $r->input('qty');
        if ($product->stock + $qty < 0) return back()->with('err', 'Stock cannot go below 0');
        $product->increment('stock', $qty);
        return back()->with('ok', 'Stock updated');
    }
}
