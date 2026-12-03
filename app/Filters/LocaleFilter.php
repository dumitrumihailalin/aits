<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class LocaleFilter implements FilterInterface
{
    /**
     * Locale priority: URL prefix (/ro/...) > session > browser Accept-Language > default.
     * A locale coming from the URL is remembered in the session (and on the user
     * profile) so non-localized pages like /login or /dashboard keep the language.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $supported = config('App')->supportedLocales;
        $session   = session();
        $urlLocale = url_locale();

        if ($urlLocale !== null) {
            $locale = $urlLocale;

            if ($session->get('locale') !== $locale) {
                $session->set('locale', $locale);
                if ($session->get('isLoggedIn')) {
                    model(\App\Models\UserModel::class)->update($session->get('user_id'), ['preferred_language' => $locale]);
                }
            }
        } else {
            $locale = $session->get('locale') ?? $request->negotiate('language', $supported);
        }

        if (! in_array($locale, $supported, true)) {
            $locale = config('App')->defaultLocale;
        }

        $request->setLocale($locale);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
