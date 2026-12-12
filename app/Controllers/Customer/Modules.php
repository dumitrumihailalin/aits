<?php
namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Libraries\Subscriptions;

/**
 * "Modules" (/modules): every module of the active products, as a monthly
 * subscription. Core modules (authentication) are always included.
 */
class Modules extends BaseController
{
    public function index()
    {
        $subs = new Subscriptions();

        return view('customer/modules/index', [
            'title'   => lang('Customer.page_modules'),
            'catalog' => $subs->catalog(),
            'owned'   => $subs->userModules((string) session()->get('user_id')),
        ]);
    }

    /** POST modules/subscribe */
    public function subscribe()
    {
        $ids = array_values(array_filter(array_map('strval', (array) $this->request->getPost('modules'))));

        // The customer must agree to place the order before an invoice is issued
        if (! $this->request->getPost('agree')) {
            return redirect()->to($this->backUrl())->with('error', lang('Customer.subs_agree_required'));
        }

        try {
            $invoice = (new Subscriptions())->subscribe((string) session()->get('user_id'), $ids, (int) $this->request->getPost('months'));
        } catch (\Throwable $e) {
            log_message('error', 'Module subscription failed: ' . $e->getMessage());

            return redirect()->to($this->backUrl())->with('error', lang('Customer.subs_failed'));
        }

        if ($invoice === null) {
            return redirect()->to($this->backUrl())->with('error', lang('Customer.subs_nothing'));
        }

        $message = lang('Customer.subs_done', [$invoice['number'], count($invoice['modules'])]);
        if ($to = $this->sendInvoiceEmail($invoice)) {
            $message .= ' ' . lang('Customer.subs_mail_sent', [$to]);
        }

        return redirect()->to(base_url('invoices/' . $invoice['id']))->with('success', $message);
    }

    /** Errors go back to the page the form was sent from (dashboard or Modules). */
    private function backUrl(): string
    {
        return base_url($this->request->getPost('back') === 'dashboard' ? 'dashboard' : 'modules');
    }

    /**
     * Emails the customer the invoice for the modules they agreed to order:
     * every module with its monthly price, the billing period and the total.
     * Returns the address it was sent to, or null.
     */
    private function sendInvoiceEmail(array $invoice): ?string
    {
        helper('mail');

        try {
            $user = db_connect()->table('users')->select('name, email')
                ->where('id', (string) session()->get('user_id'))->get()->getRowArray();
            if (! $user || empty($user['email'])) {
                return null;
            }

            $months = max(1, (int) $invoice['months']);
            $html   = view('emails/subscription_invoice', [
                'name'    => $user['name'] ?: $user['email'],
                'invoice' => $invoice,
                'issued'  => date('d.m.Y'),
                'due'     => date('d.m.Y', strtotime('+14 days')),
                'from'    => date('d.m.Y'),
                'to'      => date('d.m.Y', strtotime('+' . $months . ' month -1 day')),
                'link'    => base_url('invoices/' . $invoice['id']),
            ]);

            $svc = \Config\Services::email();
            $svc->setTo($user['email'], (string) $user['name']);
            $svc->setReplyTo('support@alinitservices.com', 'Alin IT Services');
            $svc->setSubject(lang('Customer.mail_inv_subject', [$invoice['number']]));
            $svc->setMessage($html);

            return send_mail($svc, 'subscription invoice ' . $invoice['number']) ? $user['email'] : null;
        } catch (\Throwable $e) {
            log_message('error', 'Subscription invoice email failed: ' . $e->getMessage());

            return null;
        }
    }
}
