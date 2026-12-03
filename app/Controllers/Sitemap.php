<?php

namespace App\Controllers;

/**
 * /sitemap.xml — every public page in every language, with hreflang
 * alternates so search engines link the translations together.
 */
class Sitemap extends BaseController
{
    private const PAGES = [
        ''        => ['priority' => '1.0', 'changefreq' => 'weekly'],
        'contact' => ['priority' => '0.8', 'changefreq' => 'monthly'],
        'why-us'  => ['priority' => '0.6', 'changefreq' => 'monthly'],
    ];

    public function index()
    {
        $locales = config('App')->supportedLocales;
        $today   = date('Y-m-d');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
             . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

        foreach (self::PAGES as $path => $meta) {
            foreach ($locales as $locale) {
                $xml .= "  <url>\n    <loc>" . esc(locale_url($path, $locale)) . "</loc>\n";
                foreach ($locales as $alt) {
                    $xml .= '    <xhtml:link rel="alternate" hreflang="' . $alt . '" href="' . esc(locale_url($path, $alt)) . '"/>' . "\n";
                }
                $xml .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . esc(locale_url($path, config('App')->defaultLocale)) . '"/>' . "\n";
                $xml .= "    <lastmod>{$today}</lastmod>\n    <changefreq>{$meta['changefreq']}</changefreq>\n    <priority>{$meta['priority']}</priority>\n  </url>\n";
            }
        }

        $xml .= "</urlset>\n";

        return $this->response
            ->setHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->setBody($xml);
    }
}
