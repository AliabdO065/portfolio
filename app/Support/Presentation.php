<?php

namespace App\Support;

class Presentation
{
    private ?array $settings = null;

    public function __construct(public ContentRepository $repo) {}

    public function setting(string $key, string $fallback = ''): string
    {
        $this->settings ??= $this->repo->settings();

        return $this->settings[$key] ?? $fallback;
    }

    public function text(string $key, string $fallback = ''): string
    {
        $value = $this->setting($key, $fallback);
        if (app()->getLocale() === 'en') {
            return $this->setting($key.'_en') ?: __(str_replace("\r\n", "\n", $value));
        }

        return $value;
    }

    public static function localized(array $p): array
    {
        if (app()->getLocale() !== 'en') {
            return $p;
        }
        $translations = $p['translations'] ?? [];
        if (is_string($translations)) {
            $translations = json_decode($translations, true) ?: [];
        }
        foreach (['title', 'excerpt', 'body', 'client', 'location', 'image_alt', 'seo_title', 'seo_description'] as $key) {
            if (! empty($translations['en'][$key])) {
                $p[$key] = $translations['en'][$key];
            }
        }
        if (! empty($p['category_en'])) {
            $p['category'] = $p['category_en'];
        } elseif (isset($p['category'])) {
            $p['category'] = __($p['category'] ?? '');
        }

        return $p;
    }

    public function categoryName(array $category): string
    {
        return app()->getLocale() === 'en' ? ($category['name_en'] ?: __($category['name'])) : $category['name'];
    }

    public function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function csrf(): string
    {
        return csrf_field()->toHtml();
    }

    public function url(string $path = '/'): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public function image(array $p): string
    {
        return '/'.($p['image'] ?: 'assets/project-cover.svg');
    }

    public function moneylessTags(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    public static function json(array $v): string
    {
        return json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public static function slug(string $value): string
    {
        $s = mb_strtolower(trim($value));
        $s = preg_replace('/[^\pL\pN\s-]+/u', '', $s);

        return trim(preg_replace('/[\s-]+/u', '-', $s), '-');
    }

    public static function validUrl(string $value): bool
    {
        return $value === '' || (filter_var($value, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true) && ! parse_url($value, PHP_URL_USER) && ! parse_url($value, PHP_URL_PASS));
    }
}
