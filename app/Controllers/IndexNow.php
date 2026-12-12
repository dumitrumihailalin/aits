<?php

namespace App\Controllers;

/**
 * IndexNow (Bing, Yandex, Seznam, Naver …): proves we own the site, so changed
 * URLs can be pushed to search engines without an account.
 * Key file: https://alinitservices.com/{KEY}.txt
 *
 * Submit URLs:  php spark seo:indexnow
 */
class IndexNow extends BaseController
{
    public const KEY = '595260fa09eb55fddf394dffaf6c4850';

    public function key()
    {
        return $this->response
            ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->setBody(self::KEY);
    }
}
