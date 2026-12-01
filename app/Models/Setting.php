<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Admin-editable key/value configuration (e.g. delay thresholds). Falls back to config/cargotrace.php. */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    public static function map(): array
    {
        return Cache::rememberForever('ct_settings', fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function read(string $key, mixed $default = null): mixed
    {
        return static::map()[$key] ?? $default;
    }

    public static function write(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('ct_settings');
    }
}
