<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SuperController extends Controller
{
    public function index()
    {
        $companies = Company::withCount('users')->latest()->get();
        $stats = [
            'Companies' => $companies->count(),
            'Active' => $companies->where('active', true)->count(),
            'Users' => User::where('role', '!=', 'super_admin')->count(),
            'Orders (all)' => Order::count(),
        ];
        return view('super.index', compact('companies', 'stats'));
    }

    public function create() { return view('super.form', ['company' => new Company(['features' => array_fill_keys(array_keys(Company::FEATURES), true)])]); }
    public function edit(Company $company) { return view('super.form', compact('company')); }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required', 'phone' => 'nullable', 'plan' => 'nullable', 'expires_at' => 'nullable|date',
            'admin_name' => 'required', 'admin_email' => 'required|email|unique:users,email', 'admin_password' => 'required|min:6',
        ]);
        $c = Company::create([
            'name' => $d['name'], 'phone' => $d['phone'] ?? null, 'plan' => $d['plan'] ?? 'basic', 'expires_at' => $d['expires_at'] ?? null,
            'features' => $this->features($r), 'settings' => ['mask_phone' => true, 'dialer_gap' => 5, 'auto_send_courier' => false],
        ]);
        User::create(['company_id' => $c->id, 'name' => $d['admin_name'], 'email' => $d['admin_email'],
            'password' => $d['admin_password'], 'role' => 'admin']);
        return redirect('/super')->with('ok', 'Company created');
    }

    public function update(Request $r, Company $company)
    {
        $d = $r->validate(['name' => 'required', 'phone' => 'nullable', 'plan' => 'nullable', 'expires_at' => 'nullable|date']);
        $company->update($d + ['features' => $this->features($r), 'active' => $r->boolean('active')]);
        return redirect('/super')->with('ok', 'Company updated');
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
        $admin = $company->users()->where('role', 'admin')->first();
        if (!$admin) return back()->with('err', 'No admin user');
        $me = auth()->id();
        Auth::login($admin);
        request()->session()->regenerate();
        session(['impersonator' => $me]);
        return redirect('/dashboard');
    }
}
