<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Setelan aplikasi yang bisa diubah Admin.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** Jeda minimal (detik) antara scan kanban child dan scan label stok di Delivery 7L, untuk cek part dengan ilustrasi. */
    public const DELIVERY_7L_MIN_CHECK_SECONDS = 'delivery_7l_min_check_seconds';

    public const DEFAULT_DELIVERY_7L_MIN_CHECK_SECONDS = 3;

    public static function deliveryMinCheckSeconds(): int
    {
        $value = self::query()->where('key', self::DELIVERY_7L_MIN_CHECK_SECONDS)->value('value');

        return $value === null ? self::DEFAULT_DELIVERY_7L_MIN_CHECK_SECONDS : (int) $value;
    }

    public static function setDeliveryMinCheckSeconds(int $seconds): void
    {
        self::query()->updateOrCreate(['key' => self::DELIVERY_7L_MIN_CHECK_SECONDS], ['value' => (string) $seconds]);
    }
}
