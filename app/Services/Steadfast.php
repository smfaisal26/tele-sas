<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Order;
use Illuminate\Support\Facades\Http;

class Steadfast
{
    const BASE = 'https://portal.packzy.com/api/v1';

    public function __construct(protected Company $company) {}

    protected function http()
    {
        return Http::withHeaders([
            'Api-Key' => $this->company->setting('steadfast_key'),
            'Secret-Key' => $this->company->setting('steadfast_secret'),
        ])->acceptJson()->timeout(30);
    }

    public function configured(): bool
    {
        return $this->company->setting('steadfast_key') && $this->company->setting('steadfast_secret');
    }

    /** @return array [ok(bool), message] */
    public function send(Order $order): array
    {
        if (!$this->configured()) return [false, 'Steadfast API key not set'];
        if ($order->consignment_id) return [false, 'Already sent (' . $order->tracking_code . ')'];
        if (!in_array($order->status, ['new', 'pending', 'verified', 'hold', 'ready'])) return [false, 'Order status "' . $order->status . '" cannot be sent'];
        try {
            $r = $this->http()->post(self::BASE . '/create_order', [
            'invoice' => 'INV-' . $order->id . '-' . $order->company_id,
            'recipient_name' => $order->customer_name,
            'recipient_phone' => $order->phone,
            'recipient_address' => $order->address,
            'cod_amount' => (float) $order->total,
            'note' => $order->note,
        ]);
        } catch (\Throwable $e) {
            return [false, 'Courier connection error'];
        }
        $c = $r->json('consignment');
        if ($r->successful() && $c) {
            $order->update(['courier' => 'steadfast', 'consignment_id' => $c['consignment_id'] ?? null,
                'tracking_code' => $c['tracking_code'] ?? null]);
            \App\Http\Controllers\OrderController::setStatus($order->load('items'), 'sent');
            $order->log('Sent to Steadfast: ' . ($c['tracking_code'] ?? ''));
            \App\Services\Sms::forOrder($order->fresh(), 'courier');
            return [true, 'Sent'];
        }
        return [false, $r->json('message') ?? $r->body()];
    }

    public function status(Order $order): ?string
    {
        if (!$order->consignment_id) return null;
        try { return $this->http()->get(self::BASE . '/status_by_cid/' . $order->consignment_id)->json('delivery_status'); }
        catch (\Throwable $e) { return null; }
    }

    public function balance()
    {
        return $this->http()->get(self::BASE . '/get_balance')->json('current_balance');
    }

    /** map steadfast delivery_status -> our status */
    public static function map(?string $s): ?string
    {
        return match ($s) {
            'delivered', 'delivered_approval_pending', 'partial_delivered', 'partial_delivered_approval_pending' => 'delivered',
            'cancelled', 'cancelled_approval_pending' => 'returned',
            'hold' => 'hold',
            'in_review', 'pending', 'unknown_approval_pending' => 'in_transit',
            default => null,
        };
    }
}
