<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $guarded = [];
    protected $casts = ['features' => 'array', 'settings' => 'array', 'active' => 'boolean', 'expires_at' => 'date'];

    public const FEATURES = [
        'auto_dialer' => 'Auto Dialer',
        'courier' => 'Courier (Steadfast)',
        'commission' => 'Commission & Wallet',
        'recording' => 'Call Recording',
        'whatsapp' => 'WhatsApp Share',
        'reports' => 'Reports',
    ];

    public function users() { return $this->hasMany(User::class); }
    public function planModel() { return $this->belongsTo(Plan::class, 'plan_id'); }
    public function subscriptions() { return $this->hasMany(Subscription::class)->latest(); }
    public function admin() { return $this->hasOne(User::class)->where('role', 'admin')->oldest('id'); }

    /** 0 = unlimited */
    public function agentLimit(): int { return (int) $this->max_agents; }

    public function daysLeft(): ?int { return $this->expires_at ? (int) now()->startOfDay()->diffInDays($this->expires_at, false) : null; }

    /** Apply a plan: features, limit and extend expiry. Records the payment. */
    public function applyPlan(Plan $plan, float $amount, ?string $method = null, ?string $note = null): Subscription
    {
        $start = $this->expires_at && $this->expires_at->isFuture() ? $this->expires_at->copy()->addDay() : now()->startOfDay();
        $end = $start->copy()->addDays(max(1, $plan->duration_days) - 1);
        $this->update(['plan_id' => $plan->id, 'plan' => $plan->name, 'max_agents' => $plan->max_agents,
            'features' => $plan->features ?? [], 'expires_at' => $end, 'active' => true]);
        return $this->subscriptions()->create(['plan_id' => $plan->id, 'plan_name' => $plan->name, 'amount' => $amount,
            'starts_at' => $start, 'ends_at' => $end, 'method' => $method, 'note' => $note]);
    }

    public function hasFeature(string $f): bool { return (bool) (($this->features ?? [])[$f] ?? false); }

    public function setting(string $k, $default = null) { return ($this->settings ?? [])[$k] ?? $default; }
}
