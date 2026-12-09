<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;

/**
 * Customer parcel history from the Steadfast merchant panel (delivered / cancelled for a phone).
 * Steadfast has no official API for this, so it logs into the panel with the merchant
 * email + password saved in Settings, and keeps the session cookie for next checks.
 */
class CourierCheck
{
    public static function steadfast(Company $c, string $phone): array
    {
        $email = $c->setting('sf_panel_email');
        $pass = $c->setting('sf_panel_password');
        if (!$email || !$pass) return ['error' => 'not_configured'];

        $key = "sfcheck:{$c->id}:{$phone}";
        if ($hit = Cache::get($key)) return $hit;
        $res = (function () use ($c, $email, $pass, $phone) {
            $jar = storage_path("app/sf-cookie-{$c->id}.txt");
            $data = self::fetch($jar, $phone);
            if ($data === null) { // not logged in (or session expired) -> login once and retry
                if (!self::login($jar, $email, $pass)) return ['error' => 'login_failed'];
                $data = self::fetch($jar, $phone);
            }
            if ($data === null) return ['error' => 'fetch_failed'];
            // new panel format: delivery_ratio / cancellation_ratio / volume_range / fraud_reports
            if (isset($data['delivery_ratio'])) {
                return ['ratio' => (int) round($data['delivery_ratio']), 'cancel_ratio' => (int) round($data['cancellation_ratio'] ?? 0),
                    'volume' => (string) ($data['volume_range'] ?? ''), 'reports' => (int) ($data['fraud_reports'] ?? 0),
                    'checked_at' => now()->format('d M h:i A')];
            }
            // old format: total_delivered / total_cancelled
            $ok = (int) ($data['total_delivered'] ?? 0);
            $cancel = (int) ($data['total_cancelled'] ?? 0);
            $total = $ok + $cancel;
            return ['delivered' => $ok, 'cancelled' => $cancel, 'total' => $total,
                'ratio' => $total ? (int) round($ok * 100 / $total) : null, 'checked_at' => now()->format('d M h:i A')];
        })();
        if (!isset($res['error'])) Cache::put($key, $res, now()->addHours(12)); // only good results are cached
        return $res;
    }

    protected static function curl(string $jar, string $url, ?array $post = null): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124 Safari/537.36',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/json'],
        ]);
        if ($post !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
        $body = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $to = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        return [$code, $body, $to];
    }

    protected static function fetch(string $jar, string $phone): ?array
    {
        if (!is_file($jar)) return null;
        [$code, $body] = self::curl($jar, 'https://steadfast.com.bd/user/frauds/check/' . $phone);
        if ($code !== 200) return null;
        $j = json_decode($body, true);
        return is_array($j) && (isset($j['delivery_ratio']) || isset($j['total_delivered']) || isset($j['total_cancelled'])) ? $j : null;
    }

    protected static function login(string $jar, string $email, string $pass): bool
    {
        @unlink($jar);
        [, $html] = self::curl($jar, 'https://steadfast.com.bd/login');
        if (!preg_match('/name="_token"\s+value="([^"]+)"/', $html, $m)) return false;
        [$code, , $to] = self::curl($jar, 'https://steadfast.com.bd/login', ['_token' => $m[1], 'email' => $email, 'password' => $pass]);
        // wrong password sends you back to /login
        return $code === 302 && !str_contains($to, '/login');
    }
}
