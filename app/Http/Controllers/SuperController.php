<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Registration;
use App\Models\ReferralCommission;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SuperController extends Controller
{
    public function index()
    {
        $companies = Company::withCount(['users', 'users as agents_count' => fn ($q) => $q->where('role', 'agent')])
            ->with('admin')->latest()->get();
        $stats = [
            'Companies' => $companies->count(),
            'Active' => $companies->where('active', true)->count(),
            'Expiring (7 days)' => $companies->filter(fn ($c) => $c->daysLeft() !== null && $c->daysLeft() >= 0 && $c->daysLeft() <= 7)->count(),
            'Expired' => $companies->filter(fn ($c) => $c->daysLeft() !== null && $c->daysLeft() < 0)->count(),
            'Users' => User::where('role', '!=', 'super_admin')->count(),
            'Orders (all)' => Order::count(),
            'Income this month' => '৳' . number_format(Subscription::where('created_at', '>=', now()->startOfMonth())->sum('amount')),
            'Total income' => '৳' . number_format(Subscription::sum('amount')),
        ];
        return view('super.index', compact('companies', 'stats'));
    }

    public function create()
    {
        return view('super.form', ['company' => new Company(['features' => array_fill_keys(array_keys(Company::FEATURES), true)]),
            'plans' => Plan::where('active', true)->get()]);
    }

    public function edit(Company $company)
    {
        $company->load('admin', 'subscriptions');
        return view('super.form', ['company' => $company, 'plans' => Plan::orderBy('price')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required', 'phone' => 'nullable', 'plan_id' => 'nullable|exists:plans,id', 'expires_at' => 'nullable|date',
            'max_agents' => 'nullable|integer|min:0', 'amount' => 'nullable|numeric|min:0', 'method' => 'nullable',
            'admin_name' => 'required', 'admin_email' => 'required|email|unique:users,email', 'admin_password' => 'required|min:6',
        ]);
        $c = Company::create([
            'name' => $d['name'], 'phone' => $d['phone'] ?? null, 'plan' => 'custom', 'expires_at' => $d['expires_at'] ?? null,
            'max_agents' => $d['max_agents'] ?? 0, 'features' => $this->features($r),
            'settings' => ['mask_phone' => true, 'dialer_gap' => 5, 'dialer_allowed' => true, 'auto_send_courier' => false],
        ]);
        if (!empty($d['plan_id'])) {
            $plan = Plan::find($d['plan_id']);
            $c->applyPlan($plan, (float) ($d['amount'] ?? $plan->price), $d['method'] ?? null, 'First subscription');
        }
        User::create(['company_id' => $c->id, 'name' => $d['admin_name'], 'email' => $d['admin_email'],
            'password' => $d['admin_password'], 'role' => 'admin']);
        return redirect('/super')->with('ok', 'Company created');
    }

    public function update(Request $r, Company $company)
    {
        $admin = $company->admin;
        $d = $r->validate([
            'name' => 'required', 'phone' => 'nullable', 'expires_at' => 'nullable|date', 'max_agents' => 'nullable|integer|min:0',
            'admin_name' => 'nullable', 'admin_email' => ['nullable', 'email', Rule::unique('users', 'email')->ignore($admin?->id)],
            'admin_password' => 'nullable|min:6',
        ]);
        $company->update([
            'name' => $d['name'], 'phone' => $d['phone'] ?? null, 'expires_at' => $d['expires_at'] ?? null,
            'max_agents' => $d['max_agents'] ?? 0, 'features' => $this->features($r), 'active' => $r->boolean('active'),
        ]);
        // company admin login (email / password)
        if ($admin) {
            $u = array_filter(['name' => $d['admin_name'] ?? null, 'email' => $d['admin_email'] ?? null]);
            if (!empty($d['admin_password'])) $u['password'] = $d['admin_password'];
            if ($u) $admin->update($u);
        } elseif (!empty($d['admin_email']) && !empty($d['admin_password'])) {
            User::create(['company_id' => $company->id, 'name' => $d['admin_name'] ?: 'Admin', 'email' => $d['admin_email'],
                'password' => $d['admin_password'], 'role' => 'admin']);
        }
        return redirect('/super')->with('ok', 'Company updated');
    }

    public function renew(Request $r, Company $company)
    {
        $d = $r->validate(['plan_id' => 'required|exists:plans,id', 'amount' => 'nullable|numeric|min:0', 'method' => 'nullable', 'note' => 'nullable']);
        $plan = Plan::find($d['plan_id']);
        $s = $company->applyPlan($plan, (float) ($d['amount'] ?? $plan->price), $d['method'] ?? null, $d['note'] ?? null);
        return back()->with('ok', "{$plan->name} activated till " . $s->ends_at->format('d M Y'));
    }

    protected function features(Request $r): array
    {
        $f = [];
        foreach (Company::FEATURES as $k => $l) $f[$k] = $r->boolean("features.$k");
        return $f;
    }

    public function toggle(Company $company)
    {
        $company->update(['active' => !$company->active]);
        return back()->with('ok', 'Status changed');
    }

    public function loginAs(Company $company)
    {
        $admin = $company->admin;
        if (!$admin) return back()->with('err', 'No admin user');
        $me = auth()->id();
        Auth::login($admin);
        request()->session()->regenerate();
        session(['impersonator' => $me]);
        return redirect('/dashboard');
    }

    // ---- subscription packages ----
    public function plans()
    {
        return view('super.plans', ['plans' => Plan::withCount('companies')->orderBy('price')->get(), 'plan' => new Plan(['duration_days' => 30, 'features' => array_fill_keys(array_keys(Company::FEATURES), true)])]);
    }

    public function editPlan(Plan $plan)
    {
        return view('super.plans', ['plans' => Plan::withCount('companies')->orderBy('price')->get(), 'plan' => $plan]);
    }

    public function savePlan(Request $r, ?Plan $plan = null)
    {
        $d = $r->validate(['name' => 'required', 'price' => 'required|numeric|min:0', 'duration_days' => 'required|integer|min:1',
            'max_agents' => 'nullable|integer|min:0', 'description' => 'nullable']);
        $d['max_agents'] = $d['max_agents'] ?? 0;
        $d['features'] = $this->features($r);
        $d['active'] = $r->boolean('active');
        $plan = $plan && $plan->exists ? tap($plan)->update($d) : Plan::create($d);
        return redirect('/super/plans')->with('ok', 'Package saved');
    }

    public function payments()
    {
        return view('super.payments', ['rows' => Subscription::with('company')->latest()->paginate(50)]);
    }

    // ---- self sign-ups from the login page ----
    public function registrations(Request $r)
    {
        $tab = $r->get('tab', 'pending');
        $rows = Registration::with('plan', 'company')->when($tab !== 'all', fn ($q) => $q->where('status', $tab))->latest()->paginate(30)->withQueryString();
        return view('super.registrations', ['rows' => $rows, 'tab' => $tab, 'plans' => Plan::orderBy('price')->get(),
            'methods' => PlatformSetting::paymentMethods(), 'pending' => Registration::where('status', 'pending')->count()]);
    }

    public function approveRegistration(Request $r, Registration $reg)
    {
        abort_unless($reg->status === 'pending', 422);
        $d = $r->validate(['plan_id' => 'required|exists:plans,id', 'amount' => 'nullable|numeric|min:0', 'max_agents' => 'nullable|integer|min:0']);
        $plan = Plan::find($d['plan_id']);
        if ($reg->type === 'renew') {
            $c = Company::find($reg->company_id);
            if (!$c) return back()->with('err', 'Company not found');
            $method = trim(($reg->payment_method ?? '') . ($reg->sender_number ? ' · from ' . $reg->sender_number : ''), ' ·');
            $s = $c->applyPlan($plan, $paid = (float) ($d['amount'] ?? $reg->amount), $method ?: null, 'Renewal request');
            ReferralCommission::award($c, $paid, 'renew');
            $c->update(['features' => $this->features($r), 'max_agents' => $d['max_agents'] ?? $plan->max_agents]);
            $reg->update(['status' => 'approved']);
            return back()->with('ok', "{$c->name} renewed till " . $s->ends_at->format('d M Y'));
        }
        if (User::where('email', $reg->admin_email)->exists()) return back()->with('err', "Email {$reg->admin_email} is already used by another user");
        $c = Company::create(['name' => $reg->company_name, 'phone' => $reg->phone, 'plan' => 'custom', 'features' => [],
            'settings' => ['mask_phone' => true, 'dialer_gap' => 5, 'dialer_allowed' => true, 'auto_send_courier' => false]]);
        $method = trim(($reg->payment_method ?? '') . ($reg->trx_id ? ' · TrxID ' . $reg->trx_id : '') . ($reg->sender_number ? ' · from ' . $reg->sender_number : ''), ' ·');
        if ($reg->referral_code) $c->update(['referred_by' => Company::where('referral_code', $reg->referral_code)->value('id')]);
        $c->applyPlan($plan, $paid = (float) ($d['amount'] ?? $reg->amount), $method ?: null, 'Online sign-up');
        ReferralCommission::award($c, $paid, 'signup');
        // super admin's own feature choice wins over the package defaults
        $c->update(['features' => $this->features($r), 'max_agents' => $d['max_agents'] ?? $plan->max_agents]);
        User::create(['company_id' => $c->id, 'name' => $reg->admin_name, 'email' => $reg->admin_email, 'password' => $reg->password, 'role' => 'admin']);
        $reg->update(['status' => 'approved', 'company_id' => $c->id]);
        return back()->with('ok', "{$reg->company_name} approved. They can log in now with {$reg->admin_email}.");
    }

    public function rejectRegistration(Request $r, Registration $reg)
    {
        abort_unless($reg->status === 'pending', 422);
        $reg->update(['status' => 'rejected', 'note' => $r->input('note')]);
        return back()->with('ok', 'Registration rejected');
    }

    public function paymentMethods()
    {
        return view('super.payment-methods', ['methods' => PlatformSetting::paymentMethods()]);
    }

    public function savePaymentMethods(Request $r)
    {
        $rows = [];
        foreach ((array) $r->input('methods', []) as $m) {
            $name = trim($m['name'] ?? '');
            if ($name !== '') $rows[] = ['name' => $name, 'info' => trim($m['info'] ?? '')];
        }
        PlatformSetting::put('payment_methods', $rows);
        return back()->with('ok', 'Payment methods saved');
    }

    // ---- referral commissions ----
    public function referrals(Request $r)
    {
        $cfg = PlatformSetting::get('referral', ['percent' => 0, 'on_renew' => false]);
        $rows = ReferralCommission::with('company')->when($r->status, fn ($q, $s) => $q->where('status', $s))->latest()->paginate(50)->withQueryString();
        $byCompany = ReferralCommission::selectRaw("company_id, sum(amount) total, sum(case when status='unpaid' then amount else 0 end) unpaid, count(*) n")
            ->groupBy('company_id')->with('company')->get();
        return view('super.referrals', compact('cfg', 'rows', 'byCompany'));
    }

    public function saveReferralSettings(Request $r)
    {
        $d = $r->validate(['percent' => 'required|numeric|min:0|max:100']);
        PlatformSetting::put('referral', ['percent' => (float) $d['percent'], 'on_renew' => $r->boolean('on_renew')]);
        return back()->with('ok', 'Referral settings saved');
    }

    public function payReferral(Request $r)
    {
        $q = ReferralCommission::where('status', 'unpaid');
        if ($r->id) $q->where('id', $r->id); elseif ($r->company_id) $q->where('company_id', $r->company_id); else return back();
        $n = $q->update(['status' => 'paid', 'paid_at' => now(), 'note' => $r->note]);
        return back()->with('ok', "$n commission(s) marked as paid");
    }

    // ---- SMS gateway, rates and recharges ----
    public function sms(Request $r)
    {
        return view('super.sms', ['cfg' => \App\Services\Sms::config(),
            'recharges' => \App\Models\SmsRecharge::with('company')->orderByRaw("status = 'pending' desc")->latest()->paginate(30),
            'companies' => Company::orderBy('name')->get(['id', 'name', 'sms_balance', 'settings']),
            'sentMonth' => \App\Models\SmsLog::where('status', 'sent')->where('created_at', '>=', now()->startOfMonth())->sum('parts')]);
    }

    public function saveSms(Request $r)
    {
        $d = $r->validate(['api_url' => 'nullable|max:1000', 'method' => 'required|in:GET,POST', 'success_text' => 'nullable|max:100',
            'rate' => 'required|numeric|min:0', 'number_format' => 'required|in:880,local']);
        $url = trim($d['api_url'] ?? '');
        if ($url !== '' && (!str_contains($url, '{to}') || !str_contains($url, '{msg}')))
            return back()->withInput()->with('err', 'API URL must have {to} where the phone number goes and {msg} where the text goes (e.g. msisdn={to}&smstext={msg}).');
        PlatformSetting::put('sms', ['api_url' => trim($d['api_url'] ?? ''), 'method' => $d['method'], 'success_text' => trim($d['success_text'] ?? ''),
            'rate' => (float) $d['rate'], 'number_format' => $d['number_format']]);
        return back()->with('ok', 'SMS gateway saved');
    }

    public function smsRecharge(Request $r, \App\Models\SmsRecharge $rc)
    {
        abort_unless($rc->status === 'pending', 422);
        if ($r->action === 'approve') {
            $amt = (float) $r->input('amount', $rc->amount);
            abort_if($amt <= 0, 422);
            \Illuminate\Support\Facades\DB::transaction(function () use ($rc, $amt) {
                Company::where('id', $rc->company_id)->increment('sms_balance', $amt);
                $rc->update(['status' => 'approved', 'amount' => $amt]);
            });
            return back()->with('ok', "৳$amt SMS balance added to " . ($rc->company->name ?? ''));
        }
        $rc->update(['status' => 'rejected', 'note' => $r->input('note')]);
        return back()->with('ok', 'Recharge rejected');
    }

    public function smsCompany(Request $r, Company $company)
    {
        $d = $r->validate(['sms_rate' => 'nullable|numeric|min:0', 'adjust' => 'nullable|numeric']);
        $s = $company->settings ?? [];
        $s['sms_rate'] = $d['sms_rate'] ?? null;
        $company->update(['settings' => $s]);
        if (!empty($d['adjust'])) $company->increment('sms_balance', (float) $d['adjust']);
        return back()->with('ok', "{$company->name}: SMS saved");
    }
}
