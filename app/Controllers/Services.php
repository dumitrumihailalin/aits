<?php

namespace App\Controllers;

/**
 * Service landing pages: /{locale}/crm and /{locale}/custom-software.
 * Texts: app/Language/{locale}/Services.php — view: services/page.
 */
class Services extends BaseController
{
    public function crm()
    {
        return $this->page('crm', 'crm', 'crm', 'CRM software', [
            1 => 'bi-person-lines-fill', 2 => 'bi-funnel', 3 => 'bi-file-earmark-text',
            4 => 'bi-bell', 5 => 'bi-bar-chart-line', 6 => 'bi-shield-lock',
        ]);
    }

    public function customSoftware()
    {
        return $this->page('cs', 'custom-software', 'custom_app', 'Custom software development', [
            1 => 'bi-window', 2 => 'bi-pc-display', 3 => 'bi-plug',
            4 => 'bi-shop', 5 => 'bi-robot', 6 => 'bi-tools',
        ]);
    }

    private function page(string $p, string $path, string $interest, string $serviceType, array $icons)
    {
        return view('services/page', [
            'title'       => lang('Services.' . $p . '_meta_title'),
            'metaDesc'    => lang('Services.' . $p . '_meta_desc'),
            'activeNav'   => $path,
            'p'           => $p,
            'path'        => $path,
            'interest'    => $interest,
            'serviceType' => $serviceType,
            'icons'       => $icons,
        ]);
    }
}
