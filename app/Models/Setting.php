<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const KEY_PUBLIC_GALLERY_ENABLED = 'public_gallery_enabled';

    /**
     * Obtém uma configuração por chave com cache.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("setting.{$key}", 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->value('value');

            return $setting !== null ? $setting : $default;
        });
    }

    /**
     * Define uma configuração por chave.
     */
    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
        );
        Cache::forget("setting.{$key}");
    }

    /**
     * Verifica se a vitrine pública está habilitada.
     */
    public static function isPublicGalleryEnabled(): bool
    {
        return (string) self::get(self::KEY_PUBLIC_GALLERY_ENABLED, '1') === '1';
    }
}
