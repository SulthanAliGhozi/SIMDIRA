<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class OrganizationSetting extends Model
{
    public const CACHE_KEY = 'org_settings_all_map';

    protected $fillable = ['key', 'value'];

    /**
     * Per-request static memoization to avoid repeated cache/DB hits.
     *
     * @var array<string, string|null>|null
     */
    protected static ?array $memoryCache = null;

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function clearCache(): void
    {
        static::$memoryCache = null;

        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable) {
            // Safe fallback when cache store/table is unavailable
        }
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = static::allMap();
        $val = $all[$key] ?? null;

        return ($val !== null && $val !== '') ? $val : $default;
    }

    /**
     * @return array<string, string|null>
     */
    public static function allMap(): array
    {
        if (static::$memoryCache !== null) {
            return static::$memoryCache;
        }

        try {
            $map = Cache::remember(
                self::CACHE_KEY,
                300,
                fn () => static::query()->pluck('value', 'key')->all()
            );

            static::$memoryCache = is_array($map) ? $map : [];

            return static::$memoryCache;
        } catch (\Throwable) {
            try {
                $map = static::query()->pluck('value', 'key')->all();
                static::$memoryCache = $map;

                return $map;
            } catch (\Throwable) {
                return [];
            }
        }
    }

    public static function mediaUrl(string $key, string $fallbackRelative): string
    {
        $path = static::getValue($key, $fallbackRelative) ?: $fallbackRelative;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return '/storage/' . ltrim($path, '/');
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);

        try {
            Cache::forget("org_setting_{$key}");
        } catch (\Throwable) {
            // ignore
        }

        static::clearCache();
    }
}
