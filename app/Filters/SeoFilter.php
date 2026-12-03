<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Search-engine hygiene that can't live in public/.htaccess (not reachable by FTP):
 *  - before: one canonical host — www.example.com/... → 301 → example.com/...
 *  - after:  every page outside the /{locale}/ public site (login, register,
 *            customer area, admin, helpers) gets "X-Robots-Tag: noindex".
 */
class SeoFilter implements FilterInterface
{
    /** Non-localized paths that must stay indexable. */
    private const INDEXABLE = ['sitemap.xml'];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! in_array($request->getMethod(), ['GET', 'HEAD', 'get', 'head'], true)) {
            return null;
        }

        $host      = strtolower((string) $request->getServer('HTTP_HOST'));
        $canonical = strtolower((string) parse_url(config('App')->baseURL, PHP_URL_HOST));
        $scheme    = (string) parse_url(config('App')->baseURL, PHP_URL_SCHEME) ?: 'https';
        $uri       = (string) ($request->getServer('REQUEST_URI') ?? '/');

        if ($canonical === '' || ENVIRONMENT !== 'production') {
            return null;
        }

        // www → bare host, http → https: one hop, permanent (Google consolidates signals on 301).
        $wrongHost   = $host === 'www.' . $canonical;
        $wrongScheme = $scheme === 'https' && ! $request->isSecure();

        if ($wrongHost || ($wrongScheme && $host === $canonical)) {
            return redirect()->to($scheme . '://' . $canonical . $uri, 301);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $path = trim($request->getPath(), '/');

        if ($path === '' || url_locale() !== null || in_array($path, self::INDEXABLE, true)) {
            return null;
        }

        $response->setHeader('X-Robots-Tag', 'noindex, follow');

        return $response;
    }
}
