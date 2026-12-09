<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralCommission extends Model
{
    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];

    public function company() { return $this->belongsTo(Company::class); }

    /** give the referrer of $c a commission for a payment (super admin sets % and whether renewals count) */
    public static function award(Company $c, float $paid, string $type): ?self
    {
        if (!$c->referred_by || $paid <= 0) return null;
        $cfg = PlatformSetting::get('referral', []);
        $pct = (float) ($cfg['percent'] ?? 0);
        if ($pct <= 0 || ($type === 'renew' && empty($cfg['on_renew']))) return null;
        if (!Company::where('id', $c->referred_by)->exists()) return null;
        return static::create(['company_id' => $c->referred_by, 'from_company_id' => $c->id, 'from_name' => $c->name, 'type' => $type,
            'base_amount' => $paid, 'percent' => $pct, 'amount' => round($paid * $pct / 100, 2)]);
    }
}
