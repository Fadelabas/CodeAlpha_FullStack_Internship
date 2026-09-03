<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value', 'type'];

    public static function values(): array
    {
        return Cache::remember('site.settings', 3600, fn () => self::pluck('value', 'key')->all());
    }

    public static function put(string $key, mixed $value, string $type = 'text'): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value, 'type' => $type]);
        Cache::forget('site.settings');
    }
}
