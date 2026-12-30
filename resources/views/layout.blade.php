<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'TeleSAS') · 10X TeleSAS</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Hind Siliguri',system-ui,sans-serif}
.btn{display:inline-flex;align-items:center;gap:.35rem;padding:.5rem .9rem;border-radius:.5rem;font-weight:600;font-size:.875rem;background:#4f46e5;color:#fff}
.btn:hover{filter:brightness(1.08)} .btn-sm{padding:.3rem .6rem;font-size:.78rem}
.btn-gray{background:#e5e7eb;color:#111827}.btn-red{background:#dc2626}.btn-green{background:#16a34a}.btn-amber{background:#d97706}
.inp{width:100%;border:1px solid #d1d5db;border-radius:.5rem;padding:.5rem .7rem;font-size:.9rem;background:#fff}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.2rem}
.card{background:#fff;border-radius:.8rem;box-shadow:0 1px 3px rgba(0,0,0,.06);border:1px solid #eef0f3}
.tbl{width:100%;font-size:.85rem}.tbl th{text-align:left;background:#f9fafb;padding:.55rem;font-weight:600;color:#4b5563;white-space:nowrap}
.tbl td{padding:.55rem;border-top:1px solid #f1f5f9;vertical-align:top}
.badge{display:inline-block;padding:.1rem .5rem;border-radius:999px;font-size:.72rem;font-weight:600;background:#eef2ff;color:#4338ca}
</style>
@stack('head')
</head>
<body class="bg-slate-50 text-slate-800">
@auth
@php($u = auth()->user())
<div class="md:flex min-h-screen">
  <aside id="side" class="hidden md:block md:w-60 bg-slate-900 text-slate-200 md:min-h-screen">
    <div class="p-4 border-b border-slate-700">
      <div class="font-bold text-lg text-white">10X TeleSAS</div>
      <div class="text-xs text-slate-400">{{ $u->company->name ?? 'Platform' }}</div>
    </div>
    <nav class="p-2 text-sm space-y-0.5">
      @php($links = [])
      @if($u->isSuper())
        @php($links = ['/super' => '🏢 Companies', '/super/companies/create' => '+ New Company', '/super/plans' => '📦 Packages', '/super/registrations' => '📝 Sign-ups / Renew' . (($n = \App\Models\Registration::where('status', 'pending')->count()) ? " ($n)" : ''), '/super/payments' => '💳 Payments', '/super/payment-methods' => '🏦 Payment Methods', '/super/referrals' => '🤝 Referrals', '/super/sms' => '✉️ SMS' . (($m = \App\Models\SmsRecharge::where('status', 'pending')->count()) ? " ($m)" : '')])
      @elseif($u->isAgent())
        @php($links = ['/dialer/dashboard' => '📊 Dashboard', '/dialer/lists' => '📋 Lead List', '/dialer/smm' => '💬 SMM', '/dialer' => '📞 Dialer', '/dialer/followups' => '⏰ Follow-ups', '/dialer/manual-order' => '➕ New Order', '/dialer/orders' => '📦 My Orders', '/wallet' => '💰 Wallet'])
      @else
        @php($links['/dashboard'] = '📊 Dashboard')
        @if($u->teamCan('monitor')) @php($links['/team/live'] = '🟢 Live Monitor') @endif
        @if($u->hasPerm('orders')) @php($links['/orders'] = '📦 Orders') @endif
        @if($u->teamCan('assign', 'leads')) @php($links['/groups'] = '📋 Call Lists (Groups)') @php($links['/leads'] = '👥 Leads') @php($links['/smm'] = '💬 SMM') @endif
        @if($u->hasPerm('leads')) @php($links['/leads/upload'] = '⬆️ Upload Leads') @php($links['/leads/products'] = '🔗 Lists → Products') @php($links['/blacklist'] = '🚫 Blacklist') @endif
        @if($u->hasPerm('products')) @php($links['/products'] = '🛍️ Products') @endif
        @if($u->teamCan('monitor')) @php($links['/team/calls'] = '🎧 Call History') @endif
        @if($u->hasPerm('reports')) @php($links['/reports'] = '📊 Business Reports') @endif
        @if($u->hasPerm('users')) @php($links['/users'] = '🧑‍💼 Users') @php($links['/wallets'] = '💰 Wallets') @endif
        @if($u->isTL()) @php($links['/users'] = '🧑‍💼 My Agents') @php($links['/wallet'] = '💰 My Wallet') @endif
        @if($u->hasPerm('settings')) @php($links['/settings'] = '⚙️ Settings') @endif
        @if($u->role === 'admin') @php($links['/sms'] = '✉️ SMS') @php($links['/subscription'] = '🔄 Subscription / Renew') @endif
      @endif
      @foreach($links as $href => $label)
        <a href="{{ $href }}" class="block px-3 py-2 rounded-lg {{ request()->is(ltrim($href,'/')) ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">{{ $label }}</a>
      @endforeach
      <form method="post" action="/logout" class="pt-2 mt-2 border-t border-slate-700">@csrf<input type="hidden" name="full" value="1"><button class="w-full text-left px-3 py-2 rounded-lg hover:bg-red-700 text-red-300">🚪 Logout</button></form>
    </nav>
  </aside>
  <div class="flex-1 min-w-0">
    <header class="bg-white border-b px-4 py-3 flex items-center justify-between sticky top-0 z-10">
      <button class="md:hidden btn btn-gray btn-sm" onclick="document.getElementById('side').classList.toggle('hidden')">☰</button>
      <div class="font-semibold">@yield('title')</div>
      <div class="flex items-center gap-3 text-sm">
        <a href="/profile" class="hidden sm:inline hover:underline">{{ $u->name }} <span class="badge">{{ $u->roleLabel() }}</span></a>
        <form method="post" action="/logout">@csrf<input type="hidden" name="full" value="1"><button class="btn btn-red btn-sm">🚪 Logout</button></form>
      </div>
    </header>
    <main class="p-4 @hasSection('wide') max-w-none @else max-w-7xl @endif mx-auto">
      @if(!$u->isSuper() && $u->company && in_array($u->role, ['admin','manager']) && !is_null($u->company->daysLeft()) && $u->company->daysLeft() <= 7)
        <div class="mb-3 p-3 rounded-lg bg-amber-50 text-amber-900 border border-amber-200">⏳ Your package ({{ $u->company->plan }}) expires on {{ $u->company->expires_at->format('d M Y') }} — {{ $u->company->daysLeft() }} day(s) left. <a href="/subscription" class="underline font-semibold">Renew now →</a></div>
      @endif
      @if(session('ok'))<div class="mb-3 p-3 rounded-lg bg-green-50 text-green-800 border border-green-200">{{ session('ok') }}</div>@endif
      @if(session('err'))<div class="mb-3 p-3 rounded-lg bg-red-50 text-red-800 border border-red-200">{{ session('err') }}</div>@endif
      @if($errors->any())<div class="mb-3 p-3 rounded-lg bg-red-50 text-red-800 border border-red-200">{{ implode(' • ', $errors->all()) }}</div>@endif
      @yield('content')
    </main>
  </div>
</div>
@else
  @yield('content')
@endauth
@stack('scripts')
</body>
</html>
