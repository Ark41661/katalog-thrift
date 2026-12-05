<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    public const CACHE_KEY = 'app_store_settings_v1';

    protected $fillable = ['key', 'value'];

    /** Keys allowed to override config('catalog.*') */
    public const CATALOG_KEYS = [
        'store_name',
        'store_tagline',
        'store_about',
        'whatsapp_number',
        'bank_name',
        'bank_account',
        'bank_holder',
        'store_city',
        'store_lat',
        'store_lng',
        'item_weight_grams',
    ];

    public static function allCached(): array
    {
        try {
            if (!Schema::hasTable('settings')) {
                return [];
            }

            return Cache::remember(self::CACHE_KEY, 3600, function () {
                return self::query()->pluck('value', 'key')->toArray();
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            self::updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value]
            );
        }

        Cache::forget(self::CACHE_KEY);
        self::applyToConfig();
    }

    public static function applyToConfig(): void
    {
        $stored = self::allCached();
        if (empty($stored)) {
            return;
        }

        foreach (self::CATALOG_KEYS as $key) {
            if (array_key_exists($key, $stored) && $stored[$key] !== null && $stored[$key] !== '') {
                $val = $key === 'item_weight_grams' ? (int) $stored[$key] : $stored[$key];
                config(["catalog.{$key}" => $val]);
            }
        }
    }
}
