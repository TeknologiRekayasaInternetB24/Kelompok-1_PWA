<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'settings.all';

    /** Memo per proses agar cache store tidak dibaca berulang dalam satu request. */
    private static ?array $memo = null;

    /** Semua pengaturan dalam satu query, di-cache sampai ada perubahan. */
    public static function allCached(): array
    {
        return static::$memo ??= Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::allCached()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    protected static function booted(): void
    {
        $flush = function () {
            static::$memo = null;
            Cache::forget(self::CACHE_KEY);
        };
        static::saved($flush);
        static::deleted($flush);
    }
}
