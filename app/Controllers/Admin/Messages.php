<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ContactMessageModel;
use App\Models\ContactMessageReplyModel;
use App\Models\ContactRequestModel;

/**
 * Messages from the public contact page; the admin replies by email.
 */
class Messages extends BaseController
{
    private ContactMessageModel $messages;
    private ContactMessageReplyModel $replies;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        ContactMessageModel::ensureTable();
        $this->messages = new ContactMessageModel();
        $this->replies  = new ContactMessageReplyModel();
    }

    private const PER_PAGE = 25;

    /**
     * Inbox with everything visitors send: contact-page messages and
     * ERP requests from the landing page form, newest first.
     */
    public function index()
    {
        ContactRequestModel::ensureTable();

        $tab = (string) ($this->request->getGet('tab') ?? 'all');
        if (! in_array($tab, ['all', 'contact', 'requests', 'unread'], true)) {
            $tab = 'all';
        }
        $q = trim((string) $this->request->getGet('q'));
        $p = max(1, (int) $this->request->getGet('p'));

        $db = \Config\Database::connect();
        $contactSql = "SELECT 'contact' AS src, id, name, email, subject AS title, message, status,
                              is_read, created_at
                       FROM contact_messages";
        $requestSql = "SELECT 'request' AS src, id, contact_name AS name, email,
                              COALESCE(NULLIF(company_name, ''), contact_name) AS title, message, status,
                              CASE WHEN status = 'new' THEN 0 ELSE 1 END AS is_read, created_at
                       FROM contact_requests";

        $parts = match ($tab) {
            'contact'  => [$contactSql],
            'requests' => [$requestSql],
            default    => [$contactSql, $requestSql],
        };
        $union = '(' . implode(') UNION ALL (', $parts) . ')';

        $where = [];
        $binds = [];
        if ($tab === 'unread') {
            $where[] = 'is_read = 0';
        }
        if ($q !== '') {
            $where[] = '(name LIKE ? OR email LIKE ? OR title LIKE ? OR message LIKE ?)';
            $like    = '%' . $db->escapeLikeString($q) . '%';
            $binds   = [$like, $like, $like, $like];
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = (int) $db->query("SELECT COUNT(*) AS n FROM ({$union}) inbox{$whereSql}", $binds)->getRow()->n;
        $list  = $db->query(
            "SELECT * FROM ({$union}) inbox{$whereSql} ORDER BY created_at DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($p - 1) * self::PER_PAGE),
            $binds
        )->getResultArray();

        $counts = [
            'contact'  => $db->table('contact_messages')->countAllResults(),
            'requests' => $db->table('contact_requests')->countAllResults(),
            'unread'   => $db->table('contact_messages')->where('is_read', 0)->countAllResults()
                        + $db->table('contact_requests')->where('status', 'new')->countAllResults(),
        ];
        $counts['all'] = $counts['contact'] + $counts['requests'];

        return view('admin/messages/index', [
            'title'  => 'Messages',
            'list'   => $list,
            'tab'    => $tab,
            'q'      => $q,
            'p'      => $p,
            'pages'  => max(1, (int) ceil($total / self::PER_PAGE)),
            'total'  => $total,
            'counts' => $counts,
        ]);
    }

    public function show(int $id)
    {
        $msg = $this->messages->find($id);
        if (! $msg) {
            return redirect()->to(base_url('admin/messages'))->with('error', 'Message not found.');
        }

        if (! $msg['is_read']) {
            $this->messages->update($id, ['is_read' => 1]);
        }

        return view('admin/messages/show', [
            'title'   => 'Message #' . $id,
            'msg'     => $msg,
            'replies' => $this->replies->forMessage($id),
        ]);
    }

    public function reply(int $id)
    {
        $msg = $this->messages->find($id);
        if (! $msg) {
            return redirect()->to(base_url('admin/messages'));
        }

        if (! $this->validate(['reply' => 'required|min_length[2]|max_length[10000]'])) {
            return redirect()->back()->withInput()->with('error', 'Please write a reply.');
        }

        $text = trim((string) $this->request->getPost('reply'));
        $sent = $this->sendReplyEmail($msg, $text);

        $this->replies->insert([
            'contact_message_id' => $id,
            'admin_id'           => session()->get('admin_id'),
            'admin_name'         => session()->get('admin_name'),
            'message'            => $text,
            'email_sent'         => $sent ? 1 : 0,
        ]);
        $this->messages->update($id, ['status' => 'replied', 'is_read' => 1]);

        return redirect()->to(base_url('admin/messages/' . $id))->with(
            $sent ? 'success' : 'error',
            $sent ? 'Reply sent to ' . $msg['email'] . '.' : 'Reply saved, but the email could not be sent. Check the email settings.'
        );
    }

    public function status(int $id)
    {
        $status = (string) $this->request->getPost('status');
        if ($this->messages->find($id) && in_array($status, ContactMessageModel::STATUSES, true)) {
            $this->messages->update($id, ['status' => $status]);
        }

        return redirect()->to(base_url('admin/messages/' . $id))->with('success', 'Status updated.');
    }

    /** Deletes the message and all replies to it. */
    public function delete(int $id)
    {
        if ($this->messages->find($id)) {
            $this->replies->where('contact_message_id', $id)->delete();
            $this->messages->delete($id);
        }

        return redirect()->to(base_url('admin/messages'))->with('success', 'Message #' . $id . ' deleted.');
    }

    private function sendReplyEmail(array $msg, string $text): bool
    {
        try {
            // Written in the visitor's language (the one they used on the site)
            $loc = in_array($msg['locale'], config('App')->supportedLocales, true) ? $msg['locale'] : 'en';

            $svc = \Config\Services::email();
            $svc->setTo($msg['email'], $msg['name']);
            $svc->setReplyTo('support@alinitservices.com', 'Alin IT Services');
            $svc->setSubject('Re: ' . $msg['subject']);
            $svc->setMessage(view('emails/visitor_feedback', [
                'locale'       => $loc,
                'heading'      => lang('Landing.fb_reply_heading', [], $loc),
                'hello'        => lang('Landing.fb_hello', [$msg['name']], $loc),
                'intro'        => esc(lang('Landing.fb_reply_intro', [], $loc)),
                'reply'        => $text,
                'ref'          => lang('Landing.fb_ref', [], $loc) . ': #C-' . $msg['id'],
                'summaryTitle' => lang('Landing.fb_reply_your_msg', [], $loc) . ' · ' . date('d.m.Y H:i', strtotime($msg['created_at'])),
                'rows'         => [lang('Landing.fb_subject', [], $loc) => $msg['subject']],
                'message'      => $msg['message'],
                'hint'         => lang('Landing.fb_reply_hint', [], $loc),
                'footer'       => lang('Landing.fb_footer', [], $loc),
            ]));

            return (bool) $svc->send(false);
        } catch (\Throwable $e) {
            log_message('error', 'Contact reply email failed: ' . $e->getMessage());

            return false;
        }
    }
}
