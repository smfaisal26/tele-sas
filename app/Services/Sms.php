<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\SmsLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Customer SMS. The gateway (URL with {to} and {msg}) is set by super admin; each company pays from its SMS balance.
 */
class Sms
{
    public const DEFAULT_TEXTS = [
        'confirm' => 'Dear {name}, your order #{order_id} of Tk {amount} is confirmed. Thank you - {company}',
        'courier' => 'Dear {name}, your order #{order_id} has been sent by courier. Tracking: {tracking}. Please keep Tk {amount} ready. - {company}',
        'delivered' => 'Dear {name}, your order #{order_id} has been delivered. Thank you for shopping with {company}!',
    ];

    public static function config(): array
    {
        return PlatformSetting::get('sms', []) + ['api_url' => '', 'method' => 'GET', 'success_text' => '', 'rate' => 0.5, 'number_format' => '880'];
    }

    public static function rate(Company $c): float
    {
        $own = $c->setting('sms_rate');
        return (float) ($own !== null && $own !== '' ? $own : self::config()['rate']);
    }

    /** SMS parts: Bangla/unicode 70 chars (67 when long), English 160 (153 when long) */
    public static function parts(string $text): int
    {
        $len = mb_strlen($text);
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $text);
        [$one, $multi] = $unicode ? [70, 67] : [160, 153];
        return $len <= $one ? 1 : (int) ceil($len / $multi);
    }

    /** order event -> SMS to the customer, if the company turned it on */
    public static function forOrder(Order $o, string $type): void
    {
        try {
            $c = $o->company;
            if (!$c || !$c->setting('sms_enabled') || !$c->setting('sms_on_' . $type)) return;
            $tpl = $c->setting('sms_text_' . $type) ?: self::DEFAULT_TEXTS[$type];
            $text = strtr($tpl, ['{name}' => $o->customer_name, '{order_id}' => $o->id, '{amount}' => number_format((float) $o->total),
                '{tracking}' => $o->tracking_code ?? '', '{company}' => $c->name, '{phone}' => $o->phone]);
            self::send($c, $o->phone, $text, $type, $o->id);
        } catch (\Throwable $e) {
            report($e); // an SMS problem must never break the order
        }
    }

    public static function send(Company $c, string $phone, string $text, string $type = 'manual', ?int $orderId = null): SmsLog
    {
        $cfg = self::config();
        $parts = self::parts($text);
        $cost = round($parts * self::rate($c), 2);
        $log = ['company_id' => $c->id, 'order_id' => $orderId, 'type' => $type, 'phone' => $phone, 'message' => $text, 'parts' => $parts, 'cost' => 0];
        if (!$cfg['api_url']) return SmsLog::create($log + ['status' => 'failed', 'response' => 'SMS gateway not set by super admin']);
        if ((float) $c->fresh()->sms_balance < $cost) return SmsLog::create($log + ['status' => 'no_balance', 'response' => 'Not enough SMS balance']);

        $digits = preg_replace('/\D/', '', $phone);
        $local = '0' . substr($digits, -10);
        $to = $cfg['number_format'] === 'local' ? $local : '88' . $local;
        try {
            if (strtoupper($cfg['method']) === 'POST') {
                $url = strtok($cfg['api_url'], '?');
                parse_str((string) parse_url($cfg['api_url'], PHP_URL_QUERY), $q);
                foreach ($q as $k => $v) $q[$k] = strtr((string) $v, ['{to}' => $to, '{msg}' => $text]);
                $res = Http::timeout(20)->asForm()->post($url, $q);
            } else {
                $url = strtr($cfg['api_url'], ['{to}' => urlencode($to), '{msg}' => urlencode($text)]);
                $res = Http::timeout(20)->get($url);
            }
            $body = substr((string) $res->body(), 0, 480);
            $ok = $res->successful() && ($cfg['success_text'] === '' || str_contains($body, $cfg['success_text']));
        } catch (\Throwable $e) {
            $ok = false; $body = 'Connection error';
        }
        if (!$ok) return SmsLog::create($log + ['status' => 'failed', 'response' => $body]);
        DB::transaction(function () use ($c, $cost) { Company::where('id', $c->id)->decrement('sms_balance', $cost); });
        return SmsLog::create(['cost' => $cost, 'status' => 'sent', 'response' => $body] + $log);
    }
}
