<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Registration;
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
            $s = $c->applyPlan($plan, (float) ($d['amount'] ?? $reg->amount), $method ?: null, 'Renewal request');
            $c->update(['features' => $this->features($r), 'max_agents' => $d['max_agents'] ?? $plan->max_agents]);
            $reg->update(['status' => 'approved']);
            return back()->with('ok', "{$c->name} renewed till " . $s->ends_at->format('d M Y'));
        }
        if (User::where('email', $reg->admin_email)->exists()) return back()->with('err', "Email {$reg->admin_email} is already used by another user");
        $c = Company::create(['name' => $reg->company_name, 'phone' => $reg->phone, 'plan' => 'custom', 'features' => [],
            'settings' => ['mask_phone' => true, 'dialer_gap' => 5, 'dialer_allowed' => true, 'auto_send_courier' => false]]);
        $method = trim(($reg->payment_method ?? '') . ($reg->trx_id ? ' · TrxID ' . $reg->trx_id : '') . ($reg->sender_number ? ' · from ' . $reg->sender_number : ''), ' ·');
        $c->applyPlan($plan, (float) ($d['amount'] ?? $reg->amount), $method ?: null, 'Online sign-up');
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
}
