<?php

/**
 * Locale-in-URL helpers for the public site.
 *
 * Public pages live under a language prefix: /en, /ro/products, /de/contact ...
 * Everything else (auth, customer area, admin) has no prefix and uses the
 * locale remembered in the session (see App\Filters\LocaleFilter).
 */

if (! function_exists('url_locale')) {
    /**
     * Returns the locale from the first URI segment, or null if the
     * current page is not a localized one.
     */
    function url_locale(): ?string
    {
        $first = explode('/', trim(service('request')->getPath(), '/'))[0];

        return in_array($first, config('App')->supportedLocales, true) ? $first : null;
    }
}

if (! function_exists('locale_url')) {
    /**
     * URL of a public page in the given (or current) language.
     * locale_url('products') -> http://site/ro/products
     */
    function locale_url(string $path = '', ?string $locale = null): string
    {
        $locale ??= service('request')->getLocale();
        $path     = trim($path, '/');

        return base_url($path === '' ? $locale : $locale . '/' . $path);
    }
}

if (! function_exists('locale_switch_url')) {
    /**
     * URL of the current page in another language. On localized pages the
     * prefix is swapped; on other pages we go through /lang/{locale}, which
     * stores the choice in the session and comes back.
     */
    function locale_switch_url(string $locale): string
    {
        $request = service('request');
        $path    = trim($request->getPath(), '/');
        $query   = $request->getUri()->getQuery();

        if (url_locale() !== null) {
            $rest = substr($path, strlen(url_locale()) + 1);

            return locale_url($rest, $locale) . ($query !== '' ? '?' . $query : '');
        }

        return base_url('lang/' . $locale) . '?to=' . rawurlencode('/' . $path . ($query !== '' ? '?' . $query : ''));
    }
}

if (! function_exists('hreflang_tags')) {
    /**
     * <link rel="alternate" hreflang="..."> tags for the current localized page.
     */
    function hreflang_tags(): string
    {
        $current = url_locale();
        if ($current === null) {
            return '';
        }

        $rest = substr(trim(service('request')->getPath(), '/'), strlen($current) + 1);
        $tags = [];

        foreach (config('App')->supportedLocales as $locale) {
            $tags[] = '<link rel="alternate" hreflang="' . $locale . '" href="' . esc(locale_url($rest, $locale)) . '">';
        }
        $tags[] = '<link rel="alternate" hreflang="x-default" href="' . esc(locale_url($rest, config('App')->defaultLocale)) . '">';

        return implode("\n  ", $tags);
    }
}
