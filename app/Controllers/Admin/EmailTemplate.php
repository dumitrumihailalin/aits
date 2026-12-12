<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

/**
 * Client presentation email (AITS + every AitsAI module): preview it in any
 * site language and send it to one or a few addresses.
 */
class EmailTemplate extends BaseController
{
    private const MAX_RECIPIENTS = 20;

    private function locale(): string
    {
        $loc = (string) ($this->request->getGetPost('locale') ?? 'ro');

        return in_array($loc, config('App')->supportedLocales, true) ? $loc : 'ro';
    }

    public function index()
    {
        return view('admin/email_template/index', [
            'title'   => 'Email template',
            'locale'  => $this->locale(),
            'locales' => config('App')->supportedLocales,
        ]);
    }

    /** GET admin/email-template/preview?locale=ro&name=… — the raw email, for the preview frame or to copy. */
    public function preview()
    {
        $name = trim((string) $this->request->getGet('name'));

        return $this->response->setBody(view('emails/aits_modules', ['locale' => $this->locale(), 'name' => $name ?: null]));
    }

    public function send()
    {
        $locale = $this->locale();
        $name   = trim((string) $this->request->getPost('name'));
        $back   = redirect()->to(base_url('admin/email-template?locale=' . $locale))->withInput();

        $emails = array_values(array_unique(array_filter(array_map(
            static fn ($e) => strtolower(trim($e)),
            preg_split('/[\s,;]+/', (string) $this->request->getPost('recipients'))
        ))));
        $invalid = array_values(array_filter($emails, static fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL)));

        if ($emails === []) {
            return $back->with('error', 'Add at least one email address.');
        }
        if ($invalid !== []) {
            return $back->with('error', 'Invalid address: ' . esc(implode(', ', $invalid)));
        }
        if (count($emails) > self::MAX_RECIPIENTS) {
            return $back->with('error', 'At most ' . self::MAX_RECIPIENTS . ' addresses at a time.');
        }

        $html    = view('emails/aits_modules', ['locale' => $locale, 'name' => $name ?: null]);
        $subject = lang('Campaign.subject', [], $locale);
        $sent    = [];
        $failed  = [];

        foreach ($emails as $to) {
            $svc = \Config\Services::email();
            $svc->setTo($to);
            $svc->setReplyTo('support@alinitservices.com', 'Alin IT Services');
            $svc->setSubject($subject);
            $svc->setMessage($html);
            if (send_mail($svc, 'presentation')) {
                $sent[] = $to;
            } else {
                $failed[] = $to;
            }
        }

        $redirect = redirect()->to(base_url('admin/email-template?locale=' . $locale));
        if ($sent !== []) {
            $redirect->with('success', 'Sent to: ' . esc(implode(', ', $sent)));
        }
        if ($failed !== []) {
            $redirect->with('error', 'Not sent (see writable/logs): ' . esc(implode(', ', $failed)));
        }

        return $redirect;
    }
}
