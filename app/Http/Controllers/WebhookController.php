<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Order;
use App\Services\Steadfast;
use Illuminate\Http\Request;

/** Steadfast calls this URL when delivery status changes. URL: /webhook/steadfast/{company}/{token} */
class WebhookController extends Controller
{
    public function steadfast(Request $r, Company $company, string $token)
    {
        abort_unless($token && hash_equals((string) $company->setting('webhook_token'), $token), 403);
        $cid = $r->input('consignment_id');
        $order = Order::where('company_id', $company->id)->where('consignment_id', $cid)->first();
        if (!$order) return response()->json(['status' => 'error', 'message' => 'not found'], 404);
        if (is_numeric($r->input('delivery_charge'))) $order->update(['delivery_cost' => $r->input('delivery_charge')]);
        $mapped = Steadfast::map($r->input('status'));
        if ($mapped) OrderController::setStatus($order->load('items'), $mapped);
        if ($r->input('tracking_message')) $order->log('Courier: ' . substr($r->input('tracking_message'), 0, 200));
        return response()->json(['status' => 'success', 'message' => 'ok']);
    }
}
