{{-- product rows with live bill calculation --}}
<div id="items" class="space-y-2"></div>
<button type="button" class="btn btn-gray btn-sm" onclick="addRow()">+ Add product</button>
<div class="grid sm:grid-cols-3 gap-3">
  <div><label class="lbl">Area</label><select class="inp" name="area" id="area" onchange="calc(true)"><option value="inside" @selected(old('area')=='inside')>Inside Dhaka</option><option value="outside" @selected(old('area')=='outside')>Outside Dhaka</option></select></div>
  <div><label class="lbl">Delivery charge</label><input class="inp" type="number" name="delivery_charge" id="dc" value="{{ old('delivery_charge') }}" oninput="calc()"></div>
  <div><label class="lbl">Discount</label><input class="inp" type="number" name="discount" id="disc" value="{{ old('discount', 0) }}" oninput="calc()"></div>
</div>
<div class="p-3 rounded-lg bg-slate-100 text-sm flex flex-wrap gap-4"><span>Subtotal: ৳<b id="sub">0</b></span><span>Total COD: ৳<b id="tot" class="text-lg text-indigo-700">0</b></span></div>
@php
$productJson = $products->map(function ($p) { return ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->salePrice(), 'stock' => $p->stock, 'in' => (float) $p->delivery_inside, 'out' => (float) $p->delivery_outside]; })->values();
@endphp
@push('scripts')
<script>
const P = {!! json_encode($productJson, JSON_HEX_TAG | JSON_HEX_AMP) !!};
let n = 0;
function addRow(pid, qty){
  const i = n++; const d = document.createElement('div'); d.className='flex gap-2 items-center';
  d.innerHTML = `<select class="inp" name="items[${i}][product_id]" onchange="calc(true)">${P.map(p=>`<option value="${p.id}" ${p.id==pid?'selected':''}>${p.name} — ৳${p.price} (stock ${p.stock})</option>`).join('')}</select>
  <input class="inp !w-20" type="number" min="1" name="items[${i}][qty]" value="${qty||1}" oninput="calc()"><button type="button" class="btn btn-red btn-sm" onclick="this.parentNode.remove();calc(true)">✕</button>`;
  document.getElementById('items').appendChild(d); calc(true);
}
function calc(resetDc){
  let sub=0, dc=0; const area=document.getElementById('area').value;
  document.querySelectorAll('#items > div').forEach(r=>{ const p=P.find(x=>x.id==r.querySelector('select').value); const q=+r.querySelector('input').value||0; if(p){sub+=p.price*q; dc=Math.max(dc, area=='inside'?p.in:p.out);} });
  const dcEl=document.getElementById('dc'); if(resetDc||dcEl.value==='') dcEl.value=dc;
  document.getElementById('sub').textContent=sub; document.getElementById('tot').textContent=Math.max(0, sub-(+document.getElementById('disc').value||0)+(+dcEl.value||0));
}
addRow({{ $defaultProduct ?? 'null' }});
</script>
@endpush
