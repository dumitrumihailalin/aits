<?php

namespace App\Commands;

use App\Controllers\IndexNow;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Pushes every public URL (all pages × all languages) to IndexNow,
 * which shares it with Bing, Yandex, Seznam, Naver and others.
 * Run after changing public pages:  php spark seo:indexnow
 */
class IndexNowSubmit extends BaseCommand
{
    protected $group       = 'SEO';
    protected $name        = 'seo:indexnow';
    protected $description = 'Submit all public URLs to IndexNow (Bing, Yandex, ...).';

    private const PAGES = ['', 'crm', 'custom-software', 'why-us', 'contact'];

    public function run(array $params)
    {
        helper('locale');

        $base = rtrim(config('App')->baseURL, '/');
        $host = (string) parse_url($base, PHP_URL_HOST);
        $urls = [];
        foreach (self::PAGES as $page) {
            foreach (config('App')->supportedLocales as $locale) {
                $urls[] = $base . '/' . $locale . ($page === '' ? '' : '/' . $page);
            }
        }

        $payload = [
            'host'        => $host,
            'key'         => IndexNow::KEY,
            'keyLocation' => $base . '/' . IndexNow::KEY . '.txt',
            'urlList'     => $urls,
        ];

        $response = service('curlrequest')->post('https://api.indexnow.org/indexnow', [
            'json'        => $payload,
            'http_errors' => false,
            'timeout'     => 20,
        ]);

        $code = $response->getStatusCode();
        CLI::write(count($urls) . ' URLs → IndexNow: HTTP ' . $code . ' ' . trim((string) $response->getBody()), $code < 300 ? 'green' : 'red');
    }
}
