<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['permissions' => 'array', 'active' => 'boolean', 'last_seen_at' => 'datetime', 'password' => 'hashed'];

    public const ROLES = ['admin' => 'Admin', 'manager' => 'Manager', 'team_leader' => 'Team Leader', 'agent' => 'Agent'];

    // permissions an Admin/Manager can be given (checkbox based)
    public const PERMS = [
        'products' => 'Products', 'leads' => 'Leads upload & assign', 'orders' => 'Orders edit',
        'courier' => 'Send to courier', 'users' => 'User management', 'reports' => 'Reports',
        'export' => 'Export', 'settings' => 'Company settings', 'delete' => 'Delete records',
    ];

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
        if ($this->role === 'manager') return in_array($ability, $this->permissions ?? []);
        return false;
    }

    public function roleLabel(): string { return $this->role === 'super_admin' ? 'Super Admin' : (self::ROLES[$this->role] ?? $this->role); }
}
