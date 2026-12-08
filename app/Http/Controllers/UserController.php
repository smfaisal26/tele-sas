<?php

namespace App\Http\Controllers;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    protected function q() { return User::where('company_id', auth()->user()->company_id); }

    public function index()
    {
        $users = $this->q()->with('teamLeader')->orderBy('role')->get();
        return view('users.index', compact('users'));
    }

    public function create() { return $this->form(new User(['role' => 'agent', 'active' => true])); }
    public function edit(User $user) { $this->own($user); return $this->form($user); }

    protected function form(User $user)
    {
        $leaders = $this->q()->where('role', 'team_leader')->get();
        $roles = array_intersect_key(User::ROLES, array_flip($this->allowedRoles()));
        return view('users.form', compact('user', 'leaders', 'roles'));
    }

    protected function own(User $user)
    {
        abort_if($user->company_id !== auth()->user()->company_id, 404);
        // a manager may only manage team leaders and agents
        abort_if(!auth()->user()->isAdmin() && in_array($user->role, ['admin', 'manager']) && $user->id !== auth()->id(), 403);
    }

    protected function allowedRoles(): array
    {
        return auth()->user()->isAdmin() ? array_keys(User::ROLES) : ['team_leader', 'agent'];
    }

    public function store(Request $r) { return $this->save($r, new User()); }
    public function update(Request $r, User $user) { $this->own($user); return $this->save($r, $user); }

    protected function save(Request $r, User $user)
    {
        $d = $r->validate([
            'name' => 'required', 'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable', 'employee_id' => 'nullable', 'role' => ['required', Rule::in($this->allowedRoles())],
            'team_leader_id' => ['nullable', Rule::exists('users', 'id')->where('company_id', auth()->user()->company_id)->where('role', 'team_leader')], 'password' => $user->exists ? 'nullable|min:6' : 'required|min:6',
        ]);
        if (empty($d['password'])) unset($d['password']);
        $d['company_id'] = auth()->user()->company_id;
        $d['permissions'] = auth()->user()->isAdmin() ? array_values(array_intersect($r->input('permissions', []), array_keys(User::PERMS))) : ($user->permissions ?? []);
        if ($d['role'] !== 'agent') $d['team_leader_id'] = null;
        $d['active'] = $r->boolean('active');
        $user->fill($d)->save();
        return redirect('/users')->with('ok', 'User saved');
    }

    public function toggle(User $user)
    {
        $this->own($user);
        abort_if($user->id === auth()->id(), 400);
        $user->update(['active' => !$user->active]);
        return back()->with('ok', $user->active ? 'Activated' : 'Blocked');
    }

    public function logins()
    {
        $rows = LoginHistory::whereIn('user_id', $this->q()->pluck('id'))->with('user')->latest()->paginate(50);
        return view('users.logins', compact('rows'));
    }
}
