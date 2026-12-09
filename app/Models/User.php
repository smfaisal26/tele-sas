<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['permissions' => 'array', 'product_ids' => 'array', 'active' => 'boolean', 'last_seen_at' => 'datetime', 'password' => 'hashed'];

    /** agent limited to some products? returns product ids, or null = all products */
    public function productScope(): ?array
    {
        return $this->role === 'agent' && !empty($this->product_ids) ? array_map('intval', $this->product_ids) : null;
    }

    /** lead query limited to this agent's products */
    public function limitLeads($q)
    {
        if ($ids = $this->productScope()) {
            $q->whereIn('lead_group_id', \App\Models\LeadGroup::where('company_id', $this->company_id)->whereIn('product_id', $ids)->select('id'));
        }
        return $q;
    }

    public const ROLES = ['admin' => 'Admin', 'manager' => 'Manager', 'team_leader' => 'Team Leader', 'agent' => 'Agent'];

    // permissions an Admin/Manager can be given (checkbox based)
    public const PERMS = [
        'products' => 'Products', 'leads' => 'Leads upload & assign', 'orders' => 'Orders edit',
        'courier' => 'Send to courier', 'users' => 'User management', 'reports' => 'Reports',
        'export' => 'Export', 'settings' => 'Company settings', 'delete' => 'Delete records',
        'assign' => 'Leads view & assign', 'monitor' => 'Live monitor & call logs',
    ];

    // team leaders can never get these, even if ticked
    public const NOT_FOR_TL = ['products'];

    public function company() { return $this->belongsTo(Company::class); }
    public function teamLeader() { return $this->belongsTo(User::class, 'team_leader_id'); }
    public function agents() { return $this->hasMany(User::class, 'team_leader_id'); }
    public function calls() { return $this->hasMany(CallLog::class, 'agent_id'); }

    public function isSuper(): bool { return $this->role === 'super_admin'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isAgent(): bool { return $this->role === 'agent'; }
    public function isTL(): bool { return $this->role === 'team_leader'; }

    public function hasPerm(string $ability): bool
    {
        if ($this->role === 'admin') return true; // company owner admin: full
        // manager and team leader: only the ticked permissions
        if ($this->role === 'team_leader' && in_array($ability, self::NOT_FOR_TL)) return false; // admin-only for team leaders
        if (in_array($this->role, ['manager', 'team_leader'])) return in_array($ability, $this->permissions ?? []);
        return false;
    }

    /** team pages: team leader only with the ticked permission (any of $perms); admin & manager always */
    public function teamCan(string ...$perms): bool
    {
        if (!$this->isTL()) return true;
        foreach ($perms as $p) if ($this->hasPerm($p)) return true;
        return false;
    }

    public function roleLabel(): string { return $this->role === 'super_admin' ? 'Super Admin' : (self::ROLES[$this->role] ?? $this->role); }
}
