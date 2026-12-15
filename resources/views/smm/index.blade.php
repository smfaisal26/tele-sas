@extends('layout')
@section('title', 'SMM · WhatsApp')
@section('content')
<div class="card p-3 mb-4 flex flex-wrap items-end gap-3">
  <div><label class="lbl">Open WhatsApp on</label>
    <select id="waDev" class="inp !w-auto"><option value="mobile">📱 Mobile (WhatsApp app)</option><option value="app">💻 Desktop app</option><option value="web">🌐 WhatsApp Web</option></select></div>
  <div class="flex-1 min-w-[220px]"><label class="lbl">Message</label>
    <select id="waTpl" class="inp">@foreach($templates as $i => $t)<option value="{{ $i }}">{{ isset($media[$i]) ? ($media[$i]->type === 'video' ? '🎬 ' : '🖼 ') : '' }}{{ \Illuminate\Support\Str::limit($t ?: '(media only)', 90) }}</option>@endforeach</select></div>
  <a href="/smm/history" class="btn btn-gray">🕘 Click history</a>
  <div class="w-full flex flex-wrap items-center gap-2 border-t pt-2">
    <button type="button" id="autoBtn" class="btn btn-gray">⚡ Auto: OFF</button>
    <label class="text-sm">every <input id="autoGap" type="number" min="5" max="600" class="inp !w-20 !py-1 inline-block" value="20"> sec</label>
    <span id="autoInfo" class="text-sm text-slate-600"></span>
    <span class="text-xs text-slate-500 w-full">When ON, the next not-messaged number's chat opens by itself with the message. You only press Send in WhatsApp. On mobile: press Back to return here and the next one starts.</span>
  </div>
</div>

@if($staff)
<div class="grid lg:grid-cols-2 gap-4 mb-4">
  <div class="card p-3 overflow-x-auto">
    <div class="font-semibold mb-2">👥 SMM numbers per agent</div>
    <table class="tbl"><tr><th>Agent</th><th>Given</th><th>Messaged</th><th>Left</th><th></th></tr>
    @foreach($agents as $a)@php $x = $summary[(int) $a->id] ?? null; $c = (int) ($x->c ?? 0); $dn = (int) ($x->done ?? 0); @endphp
      <tr><td>{{ $a->name }}</td><td>{{ number_format($c) }}</td><td class="text-green-700">{{ number_format($dn) }}</td><td>{{ number_format($c - $dn) }}</td>
      <td class="whitespace-nowrap">@if($c)<a class="text-indigo-600 text-xs" href="/smm?agent={{ $a->id }}">See →</a>@endif
        @if($c - $dn > 0)<form method="post" action="/smm/unassign" class="inline">@csrf<input type="hidden" name="from_agent" value="{{ $a->id }}"><input type="hidden" name="group" value="{{ request('group') }}"><button class="btn btn-sm btn-amber ml-1" onclick="return confirm('Take back {{ addslashes($a->name) }}\'s not-messaged SMM numbers{{ request('group') ? ' of this list' : '' }}?')">↩ Take back</button></form>@endif</td></tr>
    @endforeach
    </table>
  </div>
  <div class="space-y-4">
    <form method="post" action="/smm/assign" class="card p-3 space-y-2">@csrf
      <div class="font-semibold">➕ Give a list to agents for SMM</div>
      <div class="grid sm:grid-cols-2 gap-2">
        <div><label class="lbl">List (uploaded numbers)</label><select name="group_id" class="inp" required>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}{{ $g->product ? ' — ' . $g->product->name : '' }}</option>@endforeach</select></div>
        <div><label class="lbl">Agent(s) — split evenly</label><select name="agents[]" class="inp" multiple size="3" required>@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
      </div>
      <label class="text-xs flex items-center gap-2"><input type="checkbox" name="include_assigned" value="1"> Also re-split numbers already given to someone</label>
      <button class="btn btn-sm">Assign</button>
      <div class="text-xs text-slate-500">This does not change the call (dialer) assignment.</div>
    </form>
    <details class="card p-3"><summary class="font-semibold cursor-pointer">✏️ WhatsApp messages ({{ count($templates) }})</summary>
      <form method="post" action="/smm/templates" enctype="multipart/form-data" class="space-y-3 mt-2">@csrf
        @foreach(array_merge($templates, ['']) as $i => $t)
        <div class="border rounded-lg p-2 space-y-1">
          <textarea class="inp text-sm" name="templates[{{ $i }}]" rows="2" placeholder="New message…">{{ $t }}</textarea>
          @if(isset($media[$i]))
            <div class="flex items-center gap-2 text-xs">
              @if($media[$i]->type === 'image')<img src="/{{ $media[$i]->path }}" class="h-12 rounded">@else<span class="badge">🎬 Video</span>@endif
              <a href="{{ $media[$i]->url() }}" target="_blank" class="text-indigo-600">view</a> · {{ $media[$i]->views }} views
              <label class="flex items-center gap-1 text-red-600"><input type="checkbox" name="remove_media[{{ $i }}]" value="1"> remove</label>
            </div>
            <label class="text-xs flex items-center gap-2"><input type="checkbox" name="media_link[{{ $i }}]" value="1" @checked($links[$i] ?? false)> Add the image/video link under the text (💬 WhatsApp button). Off = text only; use 📎 Send file to send the real file.</label>
          @endif
          @unless(isset($media[$i]))<input type="hidden" name="media_link[{{ $i }}]" value="0">@endunless
          <label class="text-xs flex items-center gap-2">📎 {{ isset($media[$i]) ? 'Replace' : 'Add' }} image / video <input type="file" name="media[{{ $i }}]" accept="image/*,video/*" class="text-xs"></label>
        </div>
        @endforeach
        <div class="text-xs text-slate-500">Use {name}, {product}, {company}, {phone}. Image/video max 16 MB. Empty a message (and no file) to remove it.</div>
        <button class="btn btn-sm">Save messages</button>
      </form></details>
  </div>
</div>
@endif

<form method="get" class="card p-3 mb-3 flex flex-wrap gap-2 items-end">
  <select class="inp !w-auto" name="group"><option value="">All lists</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected(request('group') == $g->id)>{{ $g->name }}{{ $g->product ? ' — ' . $g->product->name : '' }}</option>@endforeach</select>
  @if($staff)<select class="inp !w-auto" name="agent"><option value="">Any SMM agent</option><option value="none" @selected(request('agent') === 'none')>Not given</option>@foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent') == $a->id)>{{ $a->name }}</option>@endforeach</select>@endif
  <select class="inp !w-auto" name="done"><option value="no" @selected(request('done', 'no') === 'no')>Not messaged</option><option value="yes" @selected(request('done') === 'yes')>Messaged</option><option value="all" @selected(request('done') === 'all')>All</option></select>
  <input class="inp !w-44" name="phone" value="{{ request('phone') }}" placeholder="Name / phone">
  <button class="btn btn-gray">Filter</button>
</form>

<form method="post" action="/smm/assign" class="card overflow-x-auto">@csrf
  @if($staff)
  <div class="p-2 flex flex-wrap gap-2 items-center border-b text-sm">Selected →
    <select name="agents[]" class="inp !w-48 !py-1">@foreach($agents as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
    <button class="btn btn-sm">Give to agent</button><button class="btn btn-sm btn-amber" formaction="/smm/unassign">↩ Take back</button>
  </div>
  @endif
  <div class="text-xs text-slate-500 px-3 pt-2">Contact list ({{ number_format($leads->total()) }}) — tap 💬 to open the chat directly. Each tap is saved in history.</div>
  <table class="tbl">
    <tr>@if($staff)<th><input type="checkbox" onclick="document.querySelectorAll('.lc').forEach(c=>c.checked=this.checked)"></th>@endif<th>Name</th><th>Phone</th><th>Product</th><th>List</th>@if($staff)<th>SMM agent</th>@endif<th>Messaged</th><th>WhatsApp</th></tr>
    @forelse($leads as $l)
    <tr>@if($staff)<td><input class="lc" type="checkbox" name="ids[]" value="{{ $l->id }}"></td>@endif
      <td>{{ $l->name ?: '—' }}</td><td class="whitespace-nowrap select-none" oncopy="return false">{{ !$staff && ($mask ?? false) ? \App\Models\Lead::mask($l->phone) : $l->phone }}</td>
      <td>{{ $l->group->product->name ?? '—' }}</td><td class="text-xs">{{ $l->group->name ?? '' }}</td>
      @if($staff)<td>{{ $l->smmAgent->name ?? '—' }}</td>@endif
      <td class="text-xs" id="wc{{ $l->id }}">@if($l->wa_clicks)<span class="badge bg-green-100 text-green-700">✓ {{ $l->wa_clicks }}×</span> {{ $l->wa_last_at?->timezone('Asia/Dhaka')->format('d M, h:i A') }}@else — @endif</td>
      <td class="whitespace-nowrap"> <a href="/smm/go/{{ $l->id }}" data-id="{{ $l->id }}" data-sent="{{ $l->wa_clicks ? 1 : 0 }}" target="_blank" rel="noopener" class="wa btn btn-sm" style="background:#25D366">💬 WhatsApp</a>
        <button type="button" data-id="{{ $l->id }}" data-phone="{{ !$staff && ($mask ?? false) ? '' : $l->phone }}" class="shareBtn btn btn-sm btn-gray hidden" title="Send the real photo/video from this phone">📎 Send file</button></td></tr>
    @empty
    <tr><td colspan="8" class="text-center text-slate-500 p-6">No numbers{{ $staff ? '' : ' given to you for SMM yet' }}.</td></tr>
    @endforelse
  </table>
</form>
<div class="mt-3">{{ $leads->links() }}</div>
<script>
const MEDIA=@json(collect($media)->map(fn ($m) => ['url' => '/' . $m->path, 'type' => $m->type]));
const canFiles=!!(navigator.canShare && navigator.share);
function shareVis(){ const has=!!MEDIA[tpl.value]; document.querySelectorAll('.shareBtn').forEach(b=>b.classList.toggle('hidden',!(has&&canFiles))); }
const dev=document.getElementById('waDev'), tpl=document.getElementById('waTpl');
dev.value=localStorage.getItem('waDev') || (/Android|iPhone|iPad|Mobile/i.test(navigator.userAgent)?'mobile':'web');
tpl.value=localStorage.getItem('waTpl') || '0'; if(!tpl.value) tpl.value='0';
dev.onchange=()=>localStorage.setItem('waDev',dev.value); tpl.onchange=()=>{localStorage.setItem('waTpl',tpl.value); shareVis();}; shareVis();
document.querySelectorAll('.shareBtn').forEach(b=>b.addEventListener('click',async()=>{
  const m=MEDIA[tpl.value]; if(!m) return; b.textContent='⏳…';
  try{
    const j=await fetch('/smm/go/'+b.dataset.id+'?d=share&t='+tpl.value).then(r=>r.json());
    const blob=await fetch(m.url).then(r=>r.blob());
    const file=new File([blob], m.url.split('/').pop(), {type: blob.type});
    if(navigator.clipboard && b.dataset.phone) try{ await navigator.clipboard.writeText(b.dataset.phone); }catch(e){}
    await navigator.share({files:[file], text:j.text});
    b.textContent='✓ Sent';
  }catch(e){ b.textContent='📎 Send file'; }
}));
function goUrl(id){ return '/smm/go/'+id+'?d='+dev.value+'&t='+tpl.value; }
function markSent(id){ const a=document.querySelector('a.wa[data-id="'+id+'"]'); if(!a) return; a.dataset.sent='1';
  const c=document.getElementById('wc'+id); if(c) c.innerHTML='<span class="badge bg-green-100 text-green-700">✓ just now</span>';
  if('{{ request('done', 'no') }}'==='no'){ const tr=a.closest('tr'); tr.style.opacity='.4'; setTimeout(()=>tr.remove(),1500); } } // messaged number leaves the list
document.querySelectorAll('a.wa').forEach(a=>a.addEventListener('click',()=>{
  a.href=goUrl(a.dataset.id);
  if(dev.value==='app') a.target='_self';
  markSent(a.dataset.id);
}));

// ---- semi-auto: open the next not-messaged chat every N seconds (agent presses Send) ----
const autoBtn=document.getElementById('autoBtn'), gapI=document.getElementById('autoGap'), info=document.getElementById('autoInfo');
gapI.value=localStorage.getItem('waGap')||'20'; gapI.onchange=()=>localStorage.setItem('waGap',Math.max(5,+gapI.value||20));
let auto=localStorage.getItem('waAuto')==='1', left=0, timer=null, win=null;
const mobile=()=>dev.value==='mobile' && /Android|iPhone|iPad|Mobile/i.test(navigator.userAgent);
function nextLink(){ return [...document.querySelectorAll('a.wa')].find(a=>a.dataset.sent!=='1'); }
function paint(){ autoBtn.textContent='⚡ Auto: '+(auto?'ON':'OFF'); autoBtn.className='btn '+(auto?'btn-green':'btn-gray'); }
function stop(msg){ auto=false; localStorage.setItem('waAuto','0'); clearInterval(timer); timer=null; paint(); info.textContent=msg||''; }
function openNext(){
  const a=nextLink(); if(!a){ stop('✅ All numbers on this page are done.'+(document.querySelector('a[rel=next]')?' Open the next page and turn Auto ON again.':'')); return; }
  const url=goUrl(a.dataset.id); markSent(a.dataset.id);
  if(mobile() || dev.value==='app'){ location.href=url; return; }      // phone: WhatsApp app opens; Back returns here
  if(!win || win.closed) win=window.open(url,'waWin'); else win.location.href=url; // desktop: same side tab every time
  if(!win) stop('⚠️ Browser blocked the pop-up. Allow pop-ups for this site and turn Auto ON again.');
}
function tick(){ if(document.hidden) return; left--; const a=nextLink();
  info.textContent=a?('Next chat in '+left+'s → '+(a.closest('tr').children[{{ $staff ? 1 : 0 }}].textContent.trim()||'customer')):'';
  if(left<=0){ left=Math.max(5,+gapI.value||20); openNext(); } }
function start(firstNow){ clearInterval(timer); left=firstNow?1:Math.max(5,+gapI.value||20); timer=setInterval(tick,1000); paint(); }
autoBtn.onclick=()=>{ if(auto){ stop('Auto stopped.'); return; }
  auto=true; localStorage.setItem('waAuto','1');
  if(!mobile() && dev.value!=='app'){ win=window.open('about:blank','waWin'); } // opened by your click, so the browser allows it
  start(true); };
if(auto){ start(false); }
paint();
</script>
@endsection
