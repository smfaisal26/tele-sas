<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** simple key/value settings for the whole platform (super admin) */
class PlatformSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];

    public static function get(string $key, $default = null)
    {
        $v = static::find($key)?->value;
        return $v === null ? $default : json_decode($v, true);
    }

    public static function put(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => json_encode($value)]);
    }

    /** payment methods shown on the sign-up page: [['name' => 'bKash', 'info' => 'Send Money to 01xxx']] */
    public static function paymentMethods(): array
    {
        return static::get('payment_methods', []);
    }
}
