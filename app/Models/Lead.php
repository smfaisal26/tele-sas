<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $guarded = [];
    protected $casts = ['last_called_at' => 'datetime', 'callback_at' => 'datetime', 'wa_last_at' => 'datetime'];

    public const STATUSES = [
        'order_confirmed' => 'Order Confirmed', 'follow_up' => 'Follow Up', 'interested' => 'Interested', 'call_back' => 'Call Back',
        'no_answer' => 'No Answer', 'busy' => 'Busy', 'switched_off' => 'Switched Off',
        'wrong_number' => 'Wrong Number', 'not_interested' => 'Not Interested', 'not_reachable' => 'Number Not Reachable',
    ];
    // statuses that need a follow-up date (shown in Follow-ups list)
    public const FOLLOW = ['follow_up', 'call_back', 'interested'];
    // statuses that put the lead back into the calling queue
    public const RETRY = ['no_answer', 'busy', 'switched_off', 'not_reachable'];

    // not finished = may be moved to another agent
    public const PENDING = ['new', ...self::RETRY, ...self::FOLLOW];

    public function company() { return $this->belongsTo(Company::class); }
    public function group() { return $this->belongsTo(LeadGroup::class, 'lead_group_id'); }
    public function agent() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function calls() { return $this->hasMany(CallLog::class)->latest(); }

    public function smmAgent() { return $this->belongsTo(User::class, 'smm_agent_id'); }

    public static function normalize(string $p): ?string
    {
        $d = preg_replace('/\D/', '', $p);
        if (str_starts_with($d, '880')) $d = substr($d, 2);
        if (strlen($d) === 10 && $d[0] === '1') $d = '0' . $d;
        return preg_match('/^01[3-9]\d{8}$/', $d) ? $d : null;
    }

    public static function mask(string $p): string { return substr($p, 0, 3) . 'XX-XXX' . substr($p, -3); }
}
