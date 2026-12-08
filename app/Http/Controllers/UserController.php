<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public static function middleware(): array
    {
        // admin; manager with "users" permission; team leader (own agents only)
        return [function ($request, $next) {
            $u = $request->user();
            abort_unless($u && ($u->isAdmin() || $u->isTL() || ($u->role === 'manager' && $u->hasPerm('users'))), 403);
            return $next($request);
        }];
    }

    protected function q()
    {
        $q = User::where('company_id', auth()->user()->company_id);
        if (auth()->user()->isTL()) $q->where('role', 'agent')->where('team_leader_id', auth()->id());
        return $q;
    }

    public function index()
    {
        $users = $this->q()->with('teamLeader')->orderBy('role')->get();
        $productNames = \App\Models\Product::where('company_id', auth()->user()->company_id)->pluck('name', 'id');
        return view('users.index', compact('users', 'productNames'));
    }

    public function create() { return $this->form(new User(['role' => 'agent', 'active' => true, 'team_leader_id' => auth()->user()->isTL() ? auth()->id() : null])); }
    public function edit(User $user) { $this->own($user); return $this->form($user); }

    protected function form(User $user)
    {
        $leaders = auth()->user()->isTL() ? collect([auth()->user()])
            : User::where('company_id', auth()->user()->company_id)->where('role', 'team_leader')->get();
        $roles = array_intersect_key(User::ROLES, array_flip($this->allowedRoles()));
        $products = \App\Models\Product::where('company_id', auth()->user()->company_id)->orderBy('name')->get(['id', 'name']);
        return view('users.form', compact('user', 'leaders', 'roles', 'products'));
    }

    protected function own(User $user)
    {
        abort_if((int) $user->company_id !== (int) auth()->user()->company_id, 404);
        // a team leader may only manage agents of his own team
        abort_if(auth()->user()->isTL() && ($user->role !== 'agent' || (int) $user->team_leader_id !== (int) auth()->id()), 403);
        // a manager may only manage team leaders and agents
        abort_if(!auth()->user()->isAdmin() && in_array($user->role, ['admin', 'manager']) && $user->id !== auth()->id(), 403);
    }

    protected function allowedRoles(): array
    {
        if (auth()->user()->isTL()) return ['agent'];
        return auth()->user()->isAdmin() ? array_keys(User::ROLES) : ['team_leader', 'agent'];
    }

    public function store(Request $r) { return $this->save($r, new User()); }
    public function update(Request $r, User $user) { $this->own($user); return $this->save($r, $user); }

    protected function save(Request $r, User $user)
    {
        if (auth()->user()->isTL()) $r->merge(['role' => 'agent', 'team_leader_id' => auth()->id()]);
        $d = $r->validate([
            'name' => 'required', 'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable', 'employee_id' => 'nullable', 'role' => ['required', Rule::in($this->allowedRoles())],
            'team_leader_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', auth()->user()->company_id)->where('role', 'team_leader')], 'password' => $user->exists ? 'nullable|min:6' : 'required|min:6',
        ]);
        if (empty($d['password'])) unset($d['password']);
        if (auth()->user()->isTL()) { $d['role'] = 'agent'; $d['team_leader_id'] = auth()->id(); }
        $company = auth()->user()->company;
        $becomesActiveAgent = $d['role'] === 'agent' && $r->boolean('active') && !($user->exists && $user->role === 'agent' && $user->active);
        if ($becomesActiveAgent && $company->agentLimit() > 0
            && User::where('company_id', $company->id)->where('role', 'agent')->where('active', true)->count() >= $company->agentLimit()) {
            return back()->withInput()->with('err', "Your package allows {$company->agentLimit()} active agents. Please upgrade the package.");
        }
        $d['company_id'] = auth()->user()->company_id;
        $d['permissions'] = auth()->user()->isAdmin() ? array_values(array_intersect($r->input('permissions', []), array_keys(User::PERMS))) : ($user->permissions ?? []);
        if ($d['role'] !== 'agent') $d['team_leader_id'] = null;
        $pids = \App\Models\Product::where('company_id', $d['company_id'])->whereIn('id', (array) $r->input('product_ids', []))->pluck('id')->all();
        $d['product_ids'] = $d['role'] === 'agent' && $pids ? array_values($pids) : null;
        $d['active'] = $r->boolean('active');
        $user->fill($d)->save();
        return redirect('/users')->with('ok', 'User saved');
    }

    public function toggle(User $user)
    {
        $this->own($user);
        abort_if($user->id === auth()->id(), 400);
        $company = auth()->user()->company;
        if (!$user->active && $user->role === 'agent' && $company->agentLimit() > 0
            && User::where('company_id', $company->id)->where('role', 'agent')->where('active', true)->count() >= $company->agentLimit()) {
            return back()->with('err', "Package limit: {$company->agentLimit()} active agents");
        }
        $user->update(['active' => !$user->active]);
        return back()->with('ok', $user->active ? 'Activated' : 'Blocked');
    }

    public function logins()
    {
        abort_unless(auth()->user()->hasPerm('users'), 403);
        $rows = LoginHistory::whereIn('user_id', $this->q()->pluck('id'))->with('user')->latest()->paginate(50);
        return view('users.logins', compact('rows'));
    }
}
