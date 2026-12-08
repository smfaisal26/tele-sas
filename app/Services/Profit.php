<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\WalletTransaction;

/**
 * Profit = delivered sales − product cost − courier delivery cost − commission
 *          − courier cost of returned orders (money lost on returns).
 * Dates follow the order's created date.
 */
class Profit
{
    public static function calc(int $companyId, $from = null, $to = null): array
    {
        $q = fn () => Order::where('company_id', $companyId)
            ->when($from, fn ($w) => $w->where('created_at', '>=', $from))
            ->when($to, fn ($w) => $w->where('created_at', '<=', $to));

        $deliveredIds = $q()->where('status', 'delivered')->pluck('id');
        $sales = (float) $q()->where('status', 'delivered')->sum('total');
        $productCost = (float) OrderItem::whereIn('order_id', $deliveredIds)->selectRaw('sum(cost * qty) c')->value('c');
        $deliveryCost = (float) $q()->where('status', 'delivered')->sum('delivery_cost');
        $returnCost = (float) $q()->where('status', 'returned')->sum('delivery_cost');
        $orderIds = $q()->pluck('id');
        $commission = (float) WalletTransaction::whereIn('order_id', $orderIds)->sum('amount'); // net, reversals included

        $profit = $sales - $productCost - $deliveryCost - $returnCost - $commission;
        return compact('sales', 'productCost', 'deliveryCost', 'returnCost', 'commission', 'profit');
    }
}
