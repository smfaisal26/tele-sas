<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class Commission
{
    public static function credit(Order $order, ?User $user, string $type, float $amount, string $note): void
    {
        if (!$user || $amount == 0) return;
        DB::transaction(function () use ($order, $user, $type, $amount, $note) {
            WalletTransaction::create([
                'company_id' => $order->company_id, 'user_id' => $user->id, 'order_id' => $order->id,
                'type' => $type, 'amount' => $amount, 'note' => $note,
            ]);
            $user->increment('wallet', $amount);
        });
    }

    protected static function sum(Order $order, string $field): float
    {
        $order->loadMissing('items.product');
        return (float) $order->items->sum(fn ($i) => ($i->product->$field ?? 0) * $i->qty);
    }

    /** Called whenever order status changes. */
    public static function onStatus(Order $order, string $old, string $new): void
    {
        $company = $order->company_id ? \App\Models\Company::find($order->company_id) : null;
        if (!$company || !$company->hasFeature('commission')) return;
        $agent = $order->agent;

        // instant commission when order is verified/confirmed (once)
        if (in_array($new, ['verified', 'ready', 'sent', 'in_transit', 'delivered']) &&
            !WalletTransaction::where('order_id', $order->id)->where('type', 'instant')->exists()) {
            self::credit($order, $agent, 'instant', self::sum($order, 'instant_commission'), "Instant commission #{$order->id}");
        }

        if ($new === 'delivered' && !$order->commission_paid) {
            self::credit($order, $agent, 'agent', self::sum($order, 'agent_commission'), "Delivered commission #{$order->id}");
            self::credit($order, $agent?->teamLeader, 'tl', self::sum($order, 'tl_commission'), "Team commission #{$order->id}");
            $order->forceFill(['commission_paid' => true])->saveQuietly();
        }

        // return / cancel: reverse everything paid for this order
        if (in_array($new, ['returned', 'cancelled']) && $old !== $new) {
            $paid = WalletTransaction::where('order_id', $order->id)->whereIn('type', ['instant', 'agent', 'tl'])->get();
            $reversed = WalletTransaction::where('order_id', $order->id)->where('type', 'reversal')->exists();
            if ($paid->count() && !$reversed) {
                foreach ($paid->groupBy('user_id') as $uid => $rows) {
                    $u = User::find($uid);
                    self::credit($order, $u, 'reversal', -1 * $rows->sum('amount'), "Reversed ({$new}) #{$order->id}");
                }
            }
        }
    }
}
