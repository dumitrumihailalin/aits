<?php

namespace App\Controllers;

use App\Libraries\ProofOfWork;
use App\Models\ContactMessageModel;
use App\Models\ProductModel;

class Contact extends BaseController
{
    /** Options of the "Interested in" select on the contact form. */
    public const INTERESTS = [
        'erp'        => 'ERP',
        'crm'        => 'CRM',
        'custom_app' => 'Custom App',
        'custom_api' => 'Custom API',
        'other'      => 'Something else',
    ];

    public function index()
    {
        return view('contact', [
            'title'     => 'Contact Us — Alin IT Services',
            'metaDesc'  => 'Get in touch with the AITS team. We reply within one business day.',
            'activeNav' => 'contact',
        ]);
    }

    public function send()
    {
        $back = locale_url('contact');

        // Honeypot: real people never see this field. Pretend it worked.
        if (trim((string) $this->request->getPost('website')) !== '') {
            return redirect()->to($back)->with('success', 'Thanks! We received your message and will reply soon.');
        }

        $ip = $this->request->getIPAddress();
        if (service('throttler')->check('contact_' . md5($ip), 5, HOUR) === false) {
            return redirect()->to($back)->withInput()
                ->with('errors', ['rate' => lang('Landing.err_rate')]);
        }

        if (! (new ProofOfWork())->verify((string) $this->request->getPost('pow'))) {
            return redirect()->to($back)->withInput()
                ->with('errors', ['pow' => lang('Landing.err_bot')]);
        }

        $rules = [
            'name'    => 'required|min_length[2]|max_length[100]',
            'email'   => 'required|valid_email|max_length[190]',
            'subject' => 'required|min_length[3]|max_length[150]',
            'message' => 'required|min_length[10]|max_length[3000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->with('errors', $this->validator->getErrors())
                ->withInput();
        }

        $name      = trim((string) $this->request->getPost('name'));
        $email     = strtolower(trim((string) $this->request->getPost('email')));
        $subject   = trim((string) $this->request->getPost('subject'));
        $rawMsg    = trim((string) $this->request->getPost('message'));
        $message   = nl2br(esc($rawMsg));
        $interest  = self::INTERESTS[(string) $this->request->getPost('interest')] ?? null;


        // Save first, so the message is never lost even if email fails.
        $messageId = null;
        try {
            ContactMessageModel::ensureTable();
            $messageId = (new ContactMessageModel())->insert([
                'name'         => $name,
                'email'        => $email,
                'subject'      => $subject,
                'message'      => $rawMsg,
                'product_id'   => null,
                'product_name' => $interest,
                'locale'       => $this->request->getLocale(),
                'ip'           => $ip,
                'user_agent'   => mb_substr((string) $this->request->getUserAgent(), 0, 255),
                'status'       => 'new',
                'is_read'      => 0,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Contact message save failed: ' . $e->getMessage());
        }

        $productLine = $interest
            ? "\n<p><strong>Interested in:</strong> " . esc($interest) . "</p>"
            : '';
        $adminLink = $messageId
            ? '<p><a href="' . base_url('admin/messages/' . $messageId) . '">Reply from the admin panel</a></p>'
            : '';

        // Internal notification to support
        try {
            $svc = \Config\Services::email();
            $svc->setTo('support@alinitservices.com');
            $svc->setReplyTo($email, $name);
            $svc->setSubject('[Contact' . ($messageId ? ' #' . $messageId : '') . '] ' . $subject);
            $svc->setMessage("
                <p><strong>From:</strong> " . esc($name) . " &lt;" . esc($email) . "&gt;</p>
                <p><strong>Subject:</strong> " . esc($subject) . "</p>
                {$productLine}
                <hr>
                <p>{$message}</p>
                {$adminLink}
            ");
            $svc->send();
        } catch (\Exception $e) {
            log_message('error', 'Contact internal email failed: ' . $e->getMessage());
        }

        // Confirmation ("we received it, we'll get back to you") in the visitor's language
        try {
            $loc  = $this->request->getLocale();
            $html = view('emails/visitor_feedback', [
                'locale'       => $loc,
                'heading'      => lang('Landing.fb_contact_heading', [], $loc),
                'hello'        => lang('Landing.fb_hello', [$name], $loc),
                'intro'        => esc(lang('Landing.fb_contact_intro', [], $loc)),
                'ref'          => $messageId ? lang('Landing.fb_ref', [], $loc) . ': #C-' . $messageId : null,
                'summaryTitle' => lang('Landing.fb_summary', [], $loc),
                'rows'         => [
                    lang('Landing.fb_subject', [], $loc)  => $subject,
                    lang('Landing.fb_interest', [], $loc) => $interest,
                ],
                'message'      => $rawMsg,
                'stepsTitle'   => lang('Landing.fb_next_title', [], $loc),
                'steps'        => [lang('Landing.fb_next1', [], $loc), lang('Landing.fb_next2', [], $loc), lang('Landing.fb_next3', [], $loc)],
                'footer'       => lang('Landing.fb_footer', [], $loc),
            ]);

            $svc = \Config\Services::email();
            $svc->setTo($email, $name);
            $svc->setReplyTo('support@alinitservices.com', 'Alin IT Services');
            $svc->setSubject(lang('Landing.fb_contact_subject', [], $loc));
            $svc->setMessage($html);
            $svc->send();
        } catch (\Throwable $e) {
            log_message('error', 'Contact confirmation email failed: ' . $e->getMessage());
        }

        return redirect()->to($back)
            ->with('success', "Thanks, {$name}! We received your message and will reply soon.")
            ->with('contact_conv', 1);
    }
}
