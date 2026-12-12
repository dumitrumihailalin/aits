<?php

namespace App\Controllers;

use App\Libraries\ProofOfWork;
use App\Models\ContactRequestModel;
use App\Models\SupportTicketModel;
use App\Models\UserModel;

/**
 * Landing page request form: saves the request, creates (or reuses) a
 * customer account and opens a support ticket for the conversation.
 */
class Leads extends BaseController
{
    private const ADMIN_EMAIL = 'support@alinitservices.com';

    /** GET /pow-challenge — fresh anti-bot challenge for the form. */
    public function challenge()
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON((new ProofOfWork())->create());
    }

    /** POST /{locale}/request */
    public function store()
    {
        $back = locale_url() . '#request';

        // Honeypot: real people never see this field. Pretend it worked.
        if (trim((string) $this->request->getPost('website')) !== '') {
            return redirect()->to($back)->with('lead_success', lang('Landing.form_success_generic'));
        }

        $ip = $this->request->getIPAddress();
        if (service('throttler')->check('lead_' . md5($ip), 5, HOUR) === false) {
            return redirect()->to($back)->withInput()
                ->with('lead_errors', ['rate' => lang('Landing.err_rate')]);
        }

        if (! (new ProofOfWork())->verify((string) $this->request->getPost('pow'))) {
            return redirect()->to($back)->withInput()
                ->with('lead_errors', ['pow' => lang('Landing.err_bot')]);
        }

        // The form is for companies only (no "individual" option any more).
        $type = 'company';

        $rules = [
            'contact_name'   => ['label' => lang('Landing.f_name'),    'rules' => 'required|min_length[2]|max_length[100]'],
            'city'           => ['label' => lang('Landing.f_city'),    'rules' => 'required|min_length[2]|max_length[100]'],
            'country'        => ['label' => lang('Landing.f_country'), 'rules' => 'permit_empty|max_length[100]'],
            'email'          => ['label' => 'Email',                   'rules' => 'permit_empty|valid_email|max_length[190]'],
            'phone'          => ['label' => lang('Landing.f_phone'),   'rules' => 'permit_empty|regex_match[/^[0-9 +().\/-]{6,30}$/]'],
            'users_estimate' => ['label' => lang('Landing.f_users'),   'rules' => 'permit_empty|in_list[' . implode(',', ContactRequestModel::USERS_ESTIMATES) . ']'],
            'message'        => ['label' => lang('Landing.f_message'), 'rules' => 'required|min_length[10]|max_length[5000]'],
            'gdpr'           => ['label' => 'GDPR', 'rules' => 'required', 'errors' => ['required' => lang('Landing.err_gdpr')]],
        ];
        if ($type === 'company') {
            $rules['company_name'] = ['label' => lang('Landing.f_company'), 'rules' => 'required|min_length[2]|max_length[150]'];
            $rules['cui']          = ['label' => lang('Landing.f_cui'),     'rules' => 'permit_empty|max_length[30]'];
        }

        $valid  = $this->validate($rules);
        $errors = $valid ? [] : $this->validator->getErrors();

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $phone = trim((string) $this->request->getPost('phone'));
        if ($email === '' && $phone === '') {
            $errors['contact'] = lang('Landing.err_contact');
        }

        if ($errors !== []) {
            return redirect()->to($back)->withInput()->with('lead_errors', $errors);
        }

        $modules = array_values(array_intersect(
            (array) $this->request->getPost('modules'),
            array_keys(ContactRequestModel::MODULES)
        ));

        $data = [
            'type'           => $type,
            'company_name'   => $type === 'company' ? trim((string) $this->request->getPost('company_name')) : null,
            'cui'            => $type === 'company' ? (trim((string) $this->request->getPost('cui')) ?: null) : null,
            'contact_name'   => trim((string) $this->request->getPost('contact_name')),
            'email'          => $email ?: null,
            'phone'          => $phone ?: null,
            'city'           => trim((string) $this->request->getPost('city')),
            'country'        => trim((string) $this->request->getPost('country')) ?: null,
            'modules'        => json_encode($modules),
            'users_estimate' => $this->request->getPost('users_estimate') ?: null,
            'message'        => trim((string) $this->request->getPost('message')),
            'locale'         => $this->request->getLocale(),
            'ip'             => $ip,
            'user_agent'     => mb_substr((string) $this->request->getUserAgent(), 0, 255),
            'status'         => 'new',
        ];

        ContactRequestModel::ensureTable();
        $leadModel = new ContactRequestModel();
        $leadId    = $leadModel->insert($data);

        if (! $leadId) {
            log_message('error', 'Lead insert failed: ' . json_encode($leadModel->errors()));

            return redirect()->to($back)->withInput()
                ->with('lead_errors', ['save' => lang('Landing.err_save')]);
        }

        $account = ['user' => null, 'created' => false, 'token' => null];
        if ($data['email'] !== null) {
            try {
                $account = $this->resolveAccount($data);
            } catch (\Throwable $e) {
                log_message('error', 'Lead account creation failed: ' . $e->getMessage());
            }
        }

        $ticketId = null;
        if ($account['user'] !== null) {
            try {
                $ticketId = $this->openTicket($account['user']['id'], $data, $modules);
            } catch (\Throwable $e) {
                log_message('error', 'Lead ticket creation failed: ' . $e->getMessage());
            }
        }

        $leadModel->update($leadId, [
            'user_id'         => $account['user']['id'] ?? null,
            'ticket_id'       => $ticketId,
            'account_created' => $account['created'] ? 1 : 0,
        ]);

        $this->notifyAdmin($leadId, $data, $modules, $account['created']);
        if ($account['user'] !== null) {
            $this->notifyCustomer($data, $account, (int) $leadId, $modules);
        }

        $msg = $account['created']
            ? lang('Landing.form_success_account', [esc($data['email'])])
            : ($account['user'] !== null ? lang('Landing.form_success_existing') : lang('Landing.form_success_generic'));

        return redirect()->to($back)->with('lead_success', $msg)->with('lead_conv', 1);
    }

    /**
     * Finds the customer account for this email or creates one with a random
     * password nobody knows. The customer chooses a password through a link.
     *
     * @return array{user: ?array, created: bool, token: ?string}
     */
    private function resolveAccount(array $data): array
    {
        $users    = new UserModel();
        $existing = $users->findByEmailWithRole($data['email']);

        if ($existing) {
            // Never attach requests to staff/admin accounts.
            if (($existing['role'] ?? '') !== 'customer') {
                return ['user' => null, 'created' => false, 'token' => null];
            }

            return ['user' => $existing, 'created' => false, 'token' => null];
        }

        $token  = bin2hex(random_bytes(32));
        $userId = $users->insert([
            'name'               => $data['contact_name'],
            'email'              => $data['email'],
            'password'           => password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT),
            'company_name'       => $data['company_name'] ?? '',
            'phone'              => $data['phone'] ?? '',
            'address'            => '',
            'country'            => $data['country'] ?? '',
            'city'               => $data['city'],
            'preferred_language' => $data['locale'],
            'email_verified_at'  => null,
            'reset_token'        => $token,
            'reset_expires_at'   => date('Y-m-d H:i:s', time() + 48 * 3600),
        ]);

        if (! $userId) {
            throw new \RuntimeException('User insert failed: ' . json_encode($users->errors()));
        }

        $db   = \Config\Database::connect();
        $role = $db->table('roles')->where('slug', 'customer')->get()->getRow();
        if ($role) {
            \App\Libraries\RoleAssigner::assign($db, (string) $userId, (string) $role->id);
        }

        return ['user' => $users->find($userId), 'created' => true, 'token' => $token];
    }

    private function openTicket(string $userId, array $data, array $modules): ?int
    {
        $lines = [$data['message'], '', '---'];
        if ($data['company_name']) {
            $lines[] = lang('Landing.f_company') . ': ' . $data['company_name'] . ($data['cui'] ? ' (' . $data['cui'] . ')' : '');
        }
        $lines[] = lang('Landing.f_city') . ': ' . $data['city'] . ($data['country'] ? ', ' . $data['country'] : '');
        if ($modules !== []) {
            $lines[] = lang('Landing.f_modules') . ': ' . implode(', ', array_map(static fn ($m) => lang('Landing.mod_' . $m), $modules));
        }
        if ($data['users_estimate']) {
            $lines[] = lang('Landing.f_users') . ': ' . $data['users_estimate'];
        }

        $tickets = new SupportTicketModel();
        $id      = $tickets->insert([
            'user_id'     => $userId,
            'subject'     => lang('Landing.ticket_subject') . ($data['company_name'] ? ' — ' . $data['company_name'] : ''),
            'description' => implode("\n", $lines),
            'priority'    => 'medium',
            'status'      => 'open',
            'is_read'     => 0,
        ]);

        return $id ? (int) $id : null;
    }

    private function notifyAdmin(int $leadId, array $data, array $modules, bool $accountCreated): void
    {
        try {
            $rows = [
                'Type'     => $data['type'],
                'Company'  => trim(($data['company_name'] ?? '') . ' ' . ($data['cui'] ? '(' . $data['cui'] . ')' : '')),
                'Name'     => $data['contact_name'],
                'Email'    => $data['email'] ?? '—',
                'Phone'    => $data['phone'] ?? '—',
                'City'     => $data['city'] . ($data['country'] ? ', ' . $data['country'] : ''),
                'Modules'  => $modules ? implode(', ', $modules) : '—',
                'Users'    => $data['users_estimate'] ?? '—',
                'Language' => $data['locale'],
                'Account'  => $accountCreated ? 'created automatically' : ($data['email'] ? 'existing / none' : 'no email'),
            ];
            $table = '';
            foreach ($rows as $k => $v) {
                $table .= '<tr><td style="padding:4px 12px 4px 0;color:#6b7280;">' . $k . '</td><td style="padding:4px 0;"><strong>' . esc($v) . '</strong></td></tr>';
            }

            $svc = \Config\Services::email();
            $svc->setTo(self::ADMIN_EMAIL);
            if ($data['email']) {
                $svc->setReplyTo($data['email'], $data['contact_name']);
            }
            $svc->setSubject('[Cerere nouă #' . $leadId . '] ' . ($data['company_name'] ?: $data['contact_name']) . ' — ' . $data['city']);
            $svc->setMessage(view('emails/basic', [
                'heading' => 'Cerere nouă #' . $leadId,
                'body'    => '<table style="font-size:14px;">' . $table . '</table><p style="margin-top:16px;white-space:pre-wrap;">' . esc($data['message']) . '</p>',
                'link'    => base_url('admin/leads/' . $leadId),
                'button'  => 'Deschide în admin',
                'note'    => 'IP: ' . esc($data['ip']),
            ]));
            send_mail($svc, 'lead admin');
        } catch (\Throwable $e) {
            log_message('error', 'Lead admin email failed: ' . $e->getMessage());
        }
    }

    /**
     * Confirmation to the visitor in their language: what they sent, what
     * happens next and a button (set password for a new account, or open
     * the dashboard for an existing one).
     */
    private function notifyCustomer(array $data, array $account, int $leadId, array $modules): void
    {
        try {
            $loc = $data['locale'] ?: 'en';
            if ($account['created']) {
                $subject = lang('Landing.mail_new_subject', [], $loc);
                $intro   = lang('Landing.mail_new_body', [esc($data['contact_name'])], $loc);
                $button  = ['url' => base_url('reset-password/' . $account['token']), 'text' => lang('Landing.mail_new_button', [], $loc)];
                $hint    = lang('Landing.mail_new_note', [], $loc);
            } else {
                $subject = lang('Landing.mail_existing_subject', [], $loc);
                $intro   = lang('Landing.mail_existing_body', [esc($data['contact_name'])], $loc);
                $button  = ['url' => base_url('support'), 'text' => lang('Landing.mail_existing_button', [], $loc)];
                $hint    = lang('Landing.fb_next3', [], $loc);
            }

            $html = view('emails/visitor_feedback', [
                'locale'       => $loc,
                'heading'      => $subject,
                'hello'        => null,
                'intro'        => $intro,
                'ref'          => lang('Landing.fb_ref', [], $loc) . ': #R-' . $leadId,
                'summaryTitle' => lang('Landing.fb_request_summary', [], $loc),
                'rows'         => [
                    lang('Landing.fb_company', [], $loc) => trim(($data['company_name'] ?? '') . ($data['cui'] ? ' (' . $data['cui'] . ')' : '')),
                    lang('Landing.fb_city', [], $loc)    => $data['city'] . ($data['country'] ? ', ' . $data['country'] : ''),
                    lang('Landing.f_modules', [], $loc)  => implode(', ', array_map(static fn ($m) => lang('Landing.mod_' . $m, [], $loc), $modules)),
                    lang('Landing.f_users', [], $loc)    => $data['users_estimate'],
                ],
                'message'      => $data['message'],
                'stepsTitle'   => lang('Landing.fb_next_title', [], $loc),
                'steps'        => [lang('Landing.fb_next1', [], $loc), lang('Landing.fb_next2', [], $loc), lang('Landing.form_side3', [], $loc)],
                'button'       => $button,
                'hint'         => $hint,
                'footer'       => lang('Landing.fb_footer', [], $loc),
            ]);

            $svc = \Config\Services::email();
            $svc->setTo($data['email'], $data['contact_name']);
            $svc->setReplyTo('support@alinitservices.com', 'Alin IT Services');
            $svc->setSubject($subject);
            $svc->setMessage($html);
            send_mail($svc, 'lead customer');
        } catch (\Throwable $e) {
            log_message('error', 'Lead customer email failed: ' . $e->getMessage());
        }
    }
}
