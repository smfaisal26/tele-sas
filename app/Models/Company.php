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

    public function hasFeature(string $f): bool { return (bool) (($this->features ?? [])[$f] ?? false); }

    public function setting(string $k, $default = null) { return ($this->settings ?? [])[$k] ?? $default; }
}
