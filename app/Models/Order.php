<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'new' => 'New Orders', 'pending' => 'Pending Verification', 'verified' => 'Verified', 'hold' => 'Hold',
        'cancelled' => 'Cancelled', 'ready' => 'Ready to Ship', 'sent' => 'Sent to Courier',
        'in_transit' => 'In Transit', 'delivered' => 'Delivered', 'returned' => 'Returned',
    ];

    public function items() { return $this->hasMany(OrderItem::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
    public function lead() { return $this->belongsTo(Lead::class); }
    public function logs() { return $this->hasMany(OrderLog::class)->latest(); }

    public function log(string $action): void
    {
        $this->logs()->create(['user_id' => auth()->id(), 'action' => $action]);
    }
}
