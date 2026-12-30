<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'type'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            $all = Cache::remember('app_settings_all', 300, function () {
                return static::all()->keyBy('key')->map(fn ($s) => static::castValue($s->value, $s->type))->toArray();
            });
            return $all[$key] ?? $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        $stored = is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        static::updateOrCreate(['key' => $key], [
            'group' => $group,
            'value' => $stored,
            'type' => $type,
        ]);
        Cache::forget('app_settings_all');
    }

    public static function castValue(?string $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => in_array(strtolower((string) $value), ['1', 'true', 'yes'], true),
            'integer' => (int) $value,
            'decimal' => (float) $value,
            'json' => json_decode((string) $value, true) ?? [],
            default => $value,
        };
    }

    public static function flushCache(): void
    {
        Cache::forget('app_settings_all');
    }
}
