<?php

namespace App\Controllers;

class WhyUs extends BaseController
{
    public function index()
    {
        return view('why_us', [
            'title'     => lang('Pages.why_meta_title'),
            'metaDesc'  => lang('Pages.why_meta_desc'),
            'activeNav' => 'why-us',
        ]);
    }
}
