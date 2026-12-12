@extends('layout')
@section('title', 'Dialer')
@section('content')
@php($me = auth()->user())
<div class="card p-3 mb-4 flex flex-wrap items-center gap-3">
  <div class="text-sm">My status: <span class="badge {{ ['ready' => 'bg-green-100 text-green-700', 'break' => 'bg-amber-100 text-amber-800', 'on_call' => 'bg-indigo-100 text-indigo-700'][$me->live_status] ?? '' }}">{{ ['ready' => '🟢 Ready', 'break' => '☕ On break', 'on_call' => '📞 On call'][$me->live_status] ?? ucfirst((string) $me->live_status) }}</span></div>
  @if($me->live_status === 'break')
    <form method="post" action="/dialer/live">@csrf<input type="hidden" name="status" value="ready"><button class="btn btn-green btn-sm">▶ Resume (Ready)</button></form>
  @else
    <form method="post" action="/dialer/live">@csrf<input type="hidden" name="status" value="break"><button class="btn btn-amber btn-sm">☕ Take break</button></form>
  @endif
  <form method="post" action="/dialer/call-via" class="flex items-center gap-1 text-sm w-full sm:w-auto min-w-0">@csrf<span class="whitespace-nowrap">📲 Call via</span>
    <select name="call_via" class="inp !py-1 text-sm min-w-0 flex-1 sm:!w-auto" onchange="this.form.submit()">
      <option value="">Company default ({{ ['tel' => 'Phone', 'sip' => 'IP/SIP app', 'callto' => 'PC softphone'][$company->setting('call_via', 'tel')] ?? 'Phone' }})</option>
      <option value="tel" @selected($me->call_via === 'tel')>Phone dialer</option>
      <option value="sip" @selected($me->call_via === 'sip')>IP app (Zoiper / MizuDroid / MicroSIP / Brilliant)</option>
      <option value="callto" @selected($me->call_via === 'callto')>PC softphone (callto)</option>
    </select></form>
  @if($autoAllowed)
  <form method="post" action="/dialer/auto" class="ml-auto">@csrf
    <button class="btn btn-sm {{ $auto ? 'btn-green' : 'btn-gray' }}">⚡ Auto Dialer: {{ $auto ? 'ON' : 'OFF' }}</button>
  </form>
  @endif
</div>

@if($activeGroup)
<div class="card p-2 mb-4 flex flex-wrap items-center gap-2 text-sm bg-indigo-50">📋 Calling list: <b>{{ $activeGroup->name }}</b>@if($activeGroup->product)<span class="badge bg-amber-100 text-amber-800">{{ $activeGroup->product->name }}</span>@endif
  <a href="/dialer/lists" class="btn btn-sm btn-gray ml-auto">Change list</a><a href="/dialer/lists/0/call" class="btn btn-sm btn-gray">All lists</a></div>
@endif
@if(!$lead)
  <div class="card p-10 text-center text-slate-500">@if($activeGroup)🎉 This list is finished (or the rest are waiting for retry). <a class="text-indigo-600" href="/dialer/lists">Pick another list →</a>@else🎉 No leads in your queue right now. Ask your admin/team leader to assign more.@endif</div>
@else
@php($p = $lead->group?->product)
<div class="grid lg:grid-cols-3 gap-4">
  <div class="lg:col-span-2 space-y-4">
    <div class="card p-5">
      <div class="mb-3 -mt-1 p-2 rounded-lg bg-amber-50 border border-amber-200 flex flex-wrap items-center gap-2">
        <span class="text-sm text-amber-900">📦 Calling for product:</span>
        <span class="text-lg font-bold text-amber-900">{{ $p->name ?? 'No product set for this list' }}</span>
        @if($p)<span class="text-sm font-semibold text-indigo-700">৳{{ $p->salePrice() }}</span>@endif
        <span class="text-xs text-slate-500 ml-auto">List: {{ $lead->group->name ?? '—' }}</span>
      </div>
      <div class="flex justify-between items-start gap-3">
        <div>
          <div class="text-2xl font-bold">{{ $lead->name ?: 'Customer' }}</div>
          <div class="text-lg tracking-wider select-none" oncopy="return false">{{ $mask ? \App\Models\Lead::mask($lead->phone) : $lead->phone }}</div>
          <div class="text-sm text-slate-500">{{ $lead->address }}</div>
          <div id="parcelBox" class="mt-2 text-xs text-slate-500">📦 Checking parcel history…</div>
          <div class="mt-1 text-xs"><span class="badge">{{ $lead->group->name ?? '' }}</span> <span class="badge">Try #{{ $lead->attempts + 1 }}</span>
            @if($lead->callback_at)<span class="badge bg-amber-100 text-amber-800">Callback {{ $lead->callback_at->format('d M h:i A') }}</span>@endif
            @if($orders->count())<span class="badge bg-red-100 text-red-700">Previous orders: {{ $orders->count() }}</span>@endif
          </div>
        </div>
        <div class="flex flex-col gap-2">
          <a id="callBtn" href="/dialer/{{ $lead->id }}/call" class="btn btn-green text-lg justify-center">📞 Call</a>
          @if($company->hasFeature('whatsapp'))<a href="/dialer/{{ $lead->id }}/whatsapp" target="_blank" class="btn btn-sm justify-center" style="background:#25D366">WhatsApp</a>@endif
          <form method="post" action="/dialer/{{ $lead->id }}/skip">@csrf<button class="btn btn-gray btn-sm w-full justify-center">Skip ⏭</button></form>
        </div>
      </div>
      <div id="autoBox" class="hidden mt-3 p-2 rounded-lg bg-green-50 text-green-800 text-sm flex justify-between items-center">
        <span>Auto calling in <b id="cd">{{ $gap }}</b>s…</span><button type="button" onclick="stopAuto()" class="btn btn-sm btn-red">Pause</button>
      </div>
    </div>

    <form method="post" action="/dialer/{{ $lead->id }}/status" enctype="multipart/form-data" class="card p-5 space-y-3">
      @csrf
      <div class="font-semibold">Call result</div>
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
        @foreach(\App\Models\Lead::STATUSES as $k => $l)
          <label class="border rounded-lg p-2 text-sm cursor-pointer has-[:checked]:bg-indigo-600 has-[:checked]:text-white">
            <input type="radio" name="status" value="{{ $k }}" class="hidden" required onchange="showCb(this.value)"> {{ $l }}
          </label>
        @endforeach
      </div>
      <div id="cb" class="hidden p-3 rounded-lg bg-amber-50 space-y-2"><label class="lbl">📅 Follow-up date & time</label>
        <input class="inp" type="datetime-local" name="callback_at" id="cbAt">
        <div class="flex flex-wrap gap-1 text-xs">
          <button type="button" class="btn btn-gray btn-sm" onclick="setCb(1,0)">+1 hour</button>
          <button type="button" class="btn btn-gray btn-sm" onclick="setCb(0,18)">Today 6 PM</button>
          <button type="button" class="btn btn-gray btn-sm" onclick="setCb(24,10)">Tomorrow 10 AM</button>
          <button type="button" class="btn btn-gray btn-sm" onclick="setCb(72,10)">3 days</button>
          <button type="button" class="btn btn-gray btn-sm" onclick="setCb(168,10)">7 days</button>
        </div>
        <div class="text-xs text-slate-500">This number will appear in ⏰ Follow-ups on that date.</div>
      </div>
      <script>
        function showCb(v){ const on = @json(\App\Models\Lead::FOLLOW).includes(v); document.getElementById('cb').classList.toggle('hidden', !on); document.getElementById('cbAt').required = (v === 'follow_up'); }
        function setCb(h, at){ const d = new Date(); d.setTime(d.getTime() + h*3600e3); if (at) { d.setHours(at, 0, 0, 0); } const p = n => String(n).padStart(2,'0');
          document.getElementById('cbAt').value = d.getFullYear()+'-'+p(d.getMonth()+1)+'-'+p(d.getDate())+'T'+p(d.getHours())+':'+p(d.getMinutes()); }
      </script>
      <div><label class="lbl">Note</label><textarea class="inp" name="note" rows="2" placeholder="Customer objection, reason, interest…"></textarea></div>
      @if($company->hasFeature('recording'))<div><label class="lbl">Call recording (optional)</label><input class="inp" type="file" name="recording" accept="audio/*"></div>@endif
      <button class="btn w-full justify-center">Save & Next ➜</button>
      <p class="text-xs text-slate-500">“Order Confirmed” দিলে অর্ডার ফর্ম খুলবে।</p>
    </form>
  </div>

  <div class="space-y-4">
    @if($p)
    <div class="card p-4">
      @if($p->image)<img src="/{{ $p->image }}" class="w-full h-40 object-cover rounded-lg mb-2">@endif
      <div class="font-bold">{{ $p->name }}</div>
      <div class="text-indigo-700 font-bold">৳{{ $p->salePrice() }} @if($p->offer_price > 0)<s class="text-slate-400 text-sm">৳{{ $p->price }}</s>@endif</div>
      <div class="text-xs text-slate-500">Stock: {{ $p->stock }}</div>
      <div class="text-sm mt-2 whitespace-pre-line">{{ $p->description }}</div>
    </div>
    @if($p->call_script)<div class="card p-4 bg-amber-50"><div class="font-semibold mb-1">📜 Script</div><div class="text-sm whitespace-pre-line">{{ $p->call_script }}</div></div>@endif
    @endif
    <div class="card p-4"><div class="font-semibold mb-2">Previous calls</div>
      @forelse($lead->calls->take(5) as $c)<div class="text-xs border-b py-1">{{ $c->created_at->format('d M h:i A') }} · {{ $c->agent->name }} · <b>{{ $c->status }}</b><br>{{ $c->note }}</div>
      @empty <div class="text-xs text-slate-500">First call</div> @endforelse
    </div>
    @if($orders->count())<div class="card p-4"><div class="font-semibold mb-2">Previous orders</div>
      @foreach($orders as $o)<div class="text-xs border-b py-1">#{{ $o->id }} · ৳{{ $o->total }} · <b>{{ $o->status }}</b></div>@endforeach</div>@endif
  </div>
</div>
@endif
@endsection

@push('scripts')
@if($lead && $auto && $me->live_status !== 'break')
<script>
  // Auto dialer: one automatic call per lead, after the gap set by admin
  const key = 'dialed_{{ $lead->id }}';
  let left = {{ $gap }}, timer = null;
  function stopAuto(){ clearInterval(timer); document.getElementById('autoBox').classList.add('hidden'); }
  if (!sessionStorage.getItem(key)) {
    document.getElementById('autoBox').classList.remove('hidden');
    timer = setInterval(() => {
      left--; document.getElementById('cd').textContent = left;
      if (left <= 0) { stopAuto(); sessionStorage.setItem(key, 1); window.location.href = document.getElementById('callBtn').href; }
    }, 1000);
  }
</script>
@endif
@if($lead)
<script>
  // customer parcel success % (Steadfast panel + our own orders), loaded in background
  fetch('/dialer/{{ $lead->id }}/courier-check', {headers: {'Accept': 'application/json'}}).then(r => r.json()).then(d => {
    const box = document.getElementById('parcelBox'); if (!box) return;
    const parts = []; const sf = d.steadfast || {};
    if (sf.volume !== undefined) {
      const r = sf.ratio, cls = r >= 80 ? 'bg-green-100 text-green-700' : (r >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700');
      if (!sf.volume || sf.volume === '0') parts.push('<span class="badge">Steadfast: new customer (no parcels yet)</span>');
      else parts.push(`<span class="badge ${cls}">Steadfast success ${r}%</span> <span>Parcels: ${sf.volume} · ❌ cancel ${sf.cancel_ratio}%</span>` + (sf.reports ? ` <span class="badge bg-red-100 text-red-700">⚠ ${sf.reports} fraud report(s)</span>` : ''));
    } else if (sf.total !== undefined) {
      if (sf.total === 0) parts.push('<span class="badge">Steadfast: new customer (0 parcels)</span>');
      else {
        const r = sf.ratio, cls = r >= 80 ? 'bg-green-100 text-green-700' : (r >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-700');
        parts.push(`<span class="badge ${cls}">Steadfast success ${r}%</span> <span>${sf.total} parcels · ✅ ${sf.delivered} delivered · ❌ ${sf.cancelled} cancelled</span>`);
      }
    } else if (sf.error === 'login_failed') parts.push('<span class="text-red-600">Steadfast panel login failed (check Settings)</span>');
    else if (sf.error && sf.error !== 'not_configured') parts.push('<span>Steadfast check unavailable now</span>');
    const o = d.own || {};
    if (o.total) parts.push(`<span class="badge">Our orders: ${o.total} · delivered ${o.delivered} · returned/cancelled ${o.returned}</span>`);
    box.innerHTML = parts.length ? parts.join('<br>') : '';
  }).catch(() => { const b = document.getElementById('parcelBox'); if (b) b.textContent = ''; });
</script>
@endif
<script>document.getElementById('callBtn')?.addEventListener('click', () => sessionStorage.setItem('dialed_{{ $lead?->id }}', 1));</script>
@endpush
