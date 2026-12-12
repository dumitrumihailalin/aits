<?php

namespace App\Controllers;

/**
 * /sitemap.xml — every public page in every language, with hreflang
 * alternates so search engines link the translations together.
 *
 * <lastmod> is the newest modification time of the files that render the
 * page (view + texts), so it only changes when the page really changes —
 * Google ignores lastmod values that change on every request.
 */
class Sitemap extends BaseController
{
    private const PAGES = [
        ''        => ['priority' => '1.0', 'changefreq' => 'weekly',  'files' => ['Views/home.php', 'Language/{l}/Landing.php', 'Language/{l}/Pages.php']],
        'crm'             => ['priority' => '0.9', 'changefreq' => 'monthly', 'files' => ['Views/services/page.php', 'Language/{l}/Services.php']],
        'custom-software' => ['priority' => '0.9', 'changefreq' => 'monthly', 'files' => ['Views/services/page.php', 'Language/{l}/Services.php']],
        'why-us'  => ['priority' => '0.8', 'changefreq' => 'monthly', 'files' => ['Views/why_us.php', 'Language/{l}/Pages.php']],
        'contact' => ['priority' => '0.7', 'changefreq' => 'monthly', 'files' => ['Views/contact.php', 'Language/{l}/Pages.php']],
    ];

    public function index()
    {
        $locales = config('App')->supportedLocales;
        $default = config('App')->defaultLocale;

        // Default language first, then the rest.
        usort($locales, static fn ($a, $b) => ($b === $default) <=> ($a === $default));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        foreach (self::PAGES as $path => $meta) {
            foreach ($locales as $locale) {
                $xml .= "  <url>\n    <loc>" . esc(locale_url($path, $locale)) . "</loc>\n";
                foreach ($locales as $alt) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . esc(locale_url($path, $alt)) . '"/>' . "\n";
                }
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . esc(locale_url($path, $default)) . '"/>' . "\n";
                $xml .= '    <lastmod>' . $this->lastmod($meta['files'], $locale) . "</lastmod>\n"
                      . "    <changefreq>{$meta['changefreq']}</changefreq>\n    <priority>{$meta['priority']}</priority>\n  </url>\n";
            }
        }

        $xml .= "</urlset>\n";

        return $this->response
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setBody($xml);
    }

    private function lastmod(array $files, string $locale): string
    {
        $newest = 0;
        foreach ($files as $file) {
            $mtime = @filemtime(APPPATH . str_replace('{l}', $locale, $file));
            if ($mtime > $newest) {
                $newest = $mtime;
            }
        }

        return date('Y-m-d', $newest ?: time());
    }
}
