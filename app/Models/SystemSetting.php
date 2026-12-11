<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['setting_key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'encrypted'];
    }

    public static function read(string $key, mixed $default = null): mixed
    {
        return static::query()->where('setting_key', $key)->first()?->value ?? $default;
    }

    public static function write(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['setting_key' => $key], ['value' => (string) $value]);
    }
}
