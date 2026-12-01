<?php

namespace App\Support;

use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Cache;

final class Settings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever('setting:'.$key, function () use ($key, $default): mixed {
            $setting = WebsiteSetting::query()->where('key', $key)->first();

            return optional($setting)->value ?? $default;
        });
    }

    public static function set(string $key, mixed $value, string $group = 'general', string $type = 'text'): void
    {
        WebsiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'type' => $type],
        );

        Cache::forget('setting:'.$key);
    }

    public static function flush(): void
    {
        WebsiteSetting::query()->select('id', 'key')->eachById(
            fn (WebsiteSetting $setting) => Cache::forget('setting:'.$setting->key),
        );
    }
}
