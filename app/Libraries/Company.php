<?php

namespace App\Libraries;

/**
 * Public company contact details — one place for the site, footers and JSON-LD,
 * so Google sees the same name / email / phones everywhere (and in Google Business).
 *
 * Phones are Romanian numbers: callable from any country only with +40.
 * Shown in local format (0752 900 552) on Romanian pages and in international
 * format (+40 752 900 552) everywhere else; tel: links always use +40.
 */
final class Company
{
    public const NAME   = 'Alin IT Services';
    public const EMAIL  = 'support@alinitservices.com';
    public const PHONES = ['+40752900552', '+40758389546'];

    /** Main phone (E.164), used as "telephone" in structured data. */
    public const PHONE_E164 = self::PHONES[0];

    /** Phone formatted for the visitor's language: 0752 900 552 (ro) or +40 752 900 552. */
    public static function phoneDisplay(string $e164, ?string $locale = null): string
    {
        $locale ??= service('request')->getLocale();
        $national = substr($e164, 3); // 752900552
        $grouped  = implode(' ', str_split($national, 3));

        return $locale === 'ro' ? '0' . $grouped : '+40 ' . $grouped;
    }

    /** <a href="tel:…"> links for every phone, joined with $separator. */
    public static function phoneLinks(string $separator = ' &nbsp;·&nbsp; ', string $icon = 'bi-telephone', string $class = ''): string
    {
        $links = [];
        foreach (self::PHONES as $e164) {
            $links[] = '<a href="tel:' . $e164 . '"' . ($class !== '' ? ' class="' . $class . '"' : '') . '>'
                . ($icon !== '' ? '<i class="bi ' . $icon . '"></i> ' : '')
                . self::phoneDisplay($e164) . '</a>';
        }

        return implode($separator, $links);
    }
}
