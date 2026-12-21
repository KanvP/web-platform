<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class Setting extends Model
{
    public const CACHE_KEY = 'site.settings';

    /** @var array<string, string|null>|null */
    protected static ?array $memo = null;

    protected $fillable = ['group', 'key', 'value'];

    protected static function booted(): void
    {
        static::saved(fn () => self::flushCache());
        static::deleted(fn () => self::flushCache());
    }

    public static function flushCache(): void
    {
        self::$memo = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, string|null>
     */
    public static function allSettings(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }

        /** @var array<string, string|null> $cached */
        $cached = Cache::rememberForever(self::CACHE_KEY, function (): array {
            $result = [];
            foreach (static::query()->get(['key', 'value']) as $row) {
                $result[(string) $row->key] = is_string($row->value) ? $row->value : null;
            }

            return $result;
        });

        return self::$memo = $cached;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $settings = self::allSettings();

        return array_key_exists($key, $settings) && $settings[$key] !== null
            ? $settings[$key]
            : $default;
    }

    public static function put(string $key, mixed $value, string $group = 'general'): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group],
        );

        self::flushCache();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function putMany(array $values, string $group = 'general'): void
    {
        if ($values === []) {
            return;
        }

        $now = now();
        $rows = [];
        foreach ($values as $key => $value) {
            $rows[] = [
                'key' => (string) $key,
                'value' => $value === null ? null : (string) $value,
                'group' => $group,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        static::query()->upsert($rows, ['key'], ['value', 'group', 'updated_at']);

        self::flushCache();
    }

    /**
     * Retrieve a decrypted secret setting (gracefully falling back to legacy plain text).
     */
    public static function getSecret(string $key, string $default = ''): string
    {
        $raw = self::get($key);

        if (! is_string($raw) || $raw === '') {
            return $default;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            return $raw;
        }
    }

    /**
     * Encrypt and store a secret setting value.
     */
    public static function putSecret(string $key, ?string $value, string $group = 'general'): void
    {
        $stored = ($value !== null && $value !== '')
            ? Crypt::encryptString($value)
            : null;

        self::put($key, $stored, $group);
    }

    public static function getTranslated(string $key, ?string $locale = null, string $default = ''): string
    {
        $locale = $locale ?? app()->getLocale();
        if ($locale !== 'lo') {
            $localized = self::get("{$key}_{$locale}");
            if (is_string($localized) && trim($localized) !== '') {
                return $localized;
            }
        }

        $value = self::get($key, $default);

        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * Public settings that are safe to expose to the browser.
     *
     * @return array<string, mixed>
     */
    public static function publicData(): array
    {
        $logo = self::get('site_logo');
        $logoPath = is_string($logo) && trim($logo) !== '' ? $logo : null;
        $locale = app()->getLocale();

        return [
            'name' => self::getTranslated('site_name', $locale, (string) config('app.name', 'ຂ່າວສານລັດຖະບານ')),
            'tagline' => self::getTranslated('site_tagline', $locale, ''),
            'description' => self::getTranslated('site_description', $locale, ''),
            'primary_color' => self::get('site_primary_color', '#C8102E'),
            'accent_color' => self::get('site_accent_color', '#F2B705'),
            'logo_url' => $logoPath ? Storage::disk('public')->url($logoPath) : null,
            'footer_text' => self::getTranslated('site_footer_text', $locale, ''),
            'address' => self::getTranslated('contact_address', $locale, ''),
            'phone' => self::get('contact_phone', ''),
            'email' => self::get('contact_email', ''),
            'facebook' => self::get('social_facebook', ''),
            'youtube' => self::get('social_youtube', ''),
            'chat_enabled' => (bool) self::get('ai_enabled', false),
            'chat_title' => self::getTranslated('ai_chat_title', $locale, 'ຜູ້ຊ່ວຍ AI'),
        ];
    }
}
