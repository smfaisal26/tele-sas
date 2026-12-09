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

    /** this company's referral code (made on first use) */
    public function referralCode(): string
    {
        if (!$this->referral_code) {
            do { $code = 'TX' . strtoupper(\Illuminate\Support\Str::random(6)); } while (static::where('referral_code', $code)->exists());
            $this->forceFill(['referral_code' => $code])->save();
        }
        return $this->referral_code;
    }

    public function hasFeature(string $f): bool { return (bool) (($this->features ?? [])[$f] ?? false); }

    // how the Call button opens a calling app
    public const CALL_VIA = [
        'tel' => 'Mobile phone dialer (or the app set as default phone app)',
        'sip' => 'IP / SIP app – Zoiper, MizuDroid, MicroSIP, Brilliant, Linphone… (sip: link)',
        'callto' => 'PC softphone – MicroSIP / Skype style (callto: link)',
    ];

    /** link that starts a call for this number */
    public function callLink(string $phone, ?string $via = null): string
    {
        $via = array_key_exists((string) $via, self::CALL_VIA) ? $via : $this->setting('call_via', 'tel');
        $num = match ($this->setting('call_format', 'local')) {
            '880' => '88' . $phone, 'plus880' => '+88' . $phone, default => $phone,
        };
        $num = $this->setting('call_prefix', '') . $num;
        if ($via === 'sip') return 'sip:' . $num . (($d = $this->setting('sip_domain')) ? '@' . $d : '');
        if ($via === 'callto') return 'callto:' . $num;
        return 'tel:' . $num;
    }

    public function setting(string $k, $default = null) { return ($this->settings ?? [])[$k] ?? $default; }
}
