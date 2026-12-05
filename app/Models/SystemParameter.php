<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemParameter extends Model
{
    protected $fillable = ['key', 'value', 'type', 'label', 'description'];

    public const CACHE_KEY = 'mrp.system_parameters';

    /** Nilai parameter sebagai string (angka tetap string untuk bcmath). */
    public static function val(string $key, string $default = '0'): string
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());
        $v = $all[$key] ?? null;
        return ($v === null || $v === '') ? $default : (string) $v;
    }

    public static function int(string $key, int $default = 0): int
    {
        return (int) self::val($key, (string) $default);
    }

    public static function bool(string $key, bool $default = false): bool
    {
        return filter_var(self::val($key, $default ? 'true' : 'false'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::flush());
        static::deleted(fn () => self::flush());
    }

    public function histories()
    {
        return $this->hasMany(SystemParameterHistory::class);
    }
}