<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    /**
     * Retrieve a setting value by key with caching.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $all = static::getAllCached();

        return $all[$key] ?? $default;
    }

    /**
     * Retrieve all settings as an associative key => value array.
     *
     * @return array<string, string|null>
     */
    public static function getAllCached(): array
    {
        return Cache::remember('shivams_site_settings', 300, function (): array {
            return static::query()->pluck('value', 'key')->toArray();
        });
    }

    /**
     * Set or update a setting value and clear cache.
     */
    public static function setValue(string $key, ?string $value, string $group = 'general'): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );

        Cache::forget('shivams_site_settings');
    }

    /**
     * Clear settings cache.
     */
    public static function clearCache(): void
    {
        Cache::forget('shivams_site_settings');
    }
}
