<?php

namespace App\Models\Concerns;

use App\Support\HtmlSanitizer;

trait HasTranslations
{
    public function translated(string $field, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();
        if ($locale !== 'lo') {
            $value = data_get($this->translations, "{$locale}.{$field}");
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        $fallback = $this->getAttribute($field);

        return is_string($fallback) ? $fallback : null;
    }

    /**
     * Normalize incoming translation arrays for supported non-default locales.
     *
     * @param  array<string, mixed>  $raw
     * @param  array<int, string>  $fields
     * @param  array<int, string>  $htmlFields
     * @return array<string, array<string, string|null>>
     */
    public static function normalizeTranslations(array $raw, array $fields, array $htmlFields = []): array
    {
        $result = [];

        foreach (['en', 'zh', 'vi'] as $lang) {
            $entry = [];
            foreach ($fields as $field) {
                $value = data_get($raw, "{$lang}.{$field}");
                $entry[$field] = in_array($field, $htmlFields, true)
                    ? HtmlSanitizer::clean(is_string($value) ? $value : null)
                    : trim((string) ($value ?? ''));
            }
            $result[$lang] = $entry;
        }

        return $result;
    }
}
