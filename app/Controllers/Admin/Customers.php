<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\InvoiceModel;
use App\Models\SupportTicketModel;

class Customers extends BaseController
{
    protected UserModel          $userModel;
    protected InvoiceModel       $invoiceModel;
    protected SupportTicketModel $ticketModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->userModel    = new UserModel();
        $this->invoiceModel = new InvoiceModel();
        $this->ticketModel  = new SupportTicketModel();
    }

    // ── List all customers ────────────────────────────────
    public function index()
    {
        $search   = $this->request->getGet('search') ?? '';
        $verified = $this->request->getGet('verified') ?? 'all';

        $builder = $this->db->table('users')
            ->select('users.*, roles.slug as role')
            ->join('role_user', 'role_user.user_id = users.id', 'left')
            ->join('roles', 'roles.id = role_user.role_id', 'left')
            ->where('roles.slug', 'customer')
            ->orderBy('users.created_at', 'DESC');

        if ($search) {
            $builder->groupStart()
                ->like('users.name', $search)
                ->orLike('users.email', $search)
                ->orLike('users.company_name', $search)
                ->groupEnd();
        }

        if ($verified === 'verified') {
            $builder->where('users.email_verified_at IS NOT NULL', null, false);
        } elseif ($verified === 'pending') {
            $builder->where('users.email_verified_at IS NULL', null, false);
        }

        $customers = $builder->get()->getResultArray();

        $counts = [
            'all'      => $this->db->table('users')->join('role_user', 'role_user.user_id = users.id')->join('roles', 'roles.id = role_user.role_id')->where('roles.slug', 'customer')->countAllResults(),
            'verified' => $this->db->table('users')->join('role_user', 'role_user.user_id = users.id')->join('roles', 'roles.id = role_user.role_id')->where('roles.slug', 'customer')->where('users.email_verified_at IS NOT NULL', null, false)->countAllResults(),
            'pending'  => $this->db->table('users')->join('role_user', 'role_user.user_id = users.id')->join('roles', 'roles.id = role_user.role_id')->where('roles.slug', 'customer')->where('users.email_verified_at IS NULL', null, false)->countAllResults(),
        ];

        return view('admin/customers/index', [
            'title'     => 'Customers',
            'customers' => $customers,
            'search'    => $search,
            'verified'  => $verified,
            'counts'    => $counts,
        ]);
    }

    // ── View single customer ──────────────────────────────
    public function show(string $id)
    {
        $customer = $this->userModel->findWithRole($id);

        if (! $customer || $customer['role'] !== 'customer') {
            return redirect()->to(base_url('admin/customers'))->with('error', 'Customer not found.');
        }

        $invoices = $this->db->table('invoices')
            ->where('user_id', $id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        $tickets = $this->db->table('support_tickets')
            ->where('user_id', $id)
            ->where('deleted_at', null)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        return view('admin/customers/show', [
            'title'    => esc($customer['name']),
            'customer' => $customer,
            'invoices' => $invoices,
            'tickets'  => $tickets,
        ]);
    }

    // ── Delete customer ───────────────────────────────────
    /**
     * Removes the customer and everything that belongs only to them
     * (invoices, orders, tickets, cart, sessions). Rows are deleted
     * explicitly, not left to the foreign keys, so the result is the same
     * on servers whose tables lack the cascades. Requests from the landing
     * page form stay in Leads, just unlinked from the account.
     */
    public function delete(string $id)
    {
        $back     = redirect()->to(base_url('admin/customers'));
        $customer = $this->userModel->findWithRole($id);

        if (! $customer || ($customer['role'] ?? '') !== 'customer') {
            return $back->with('error', 'Customer not found.');
        }

        $db = $this->db;

        // products.user_id cascades on delete: never take catalogue products with the account.
        if ($db->tableExists('products') && $db->fieldExists('user_id', 'products')
            && $db->table('products')->where('user_id', $id)->countAllResults() > 0) {
            return $back->with('error', 'This account owns products in the catalogue; reassign them before deleting it.');
        }

        $has = static fn (string $table, string $field = 'user_id'): bool => $db->tableExists($table) && $db->fieldExists($field, $table);

        $db->transStart();

        $ticketIds  = $has('support_tickets') ? array_column($db->table('support_tickets')->select('id')->where('user_id', $id)->get()->getResultArray(), 'id') : [];
        $invoiceIds = $has('invoices') ? array_column($db->table('invoices')->select('id')->where('user_id', $id)->get()->getResultArray(), 'id') : [];
        $orderIds   = [];
        if ($has('orders')) {
            // Invoice lines live in orders/order_items, matched by order_number = invoice_number.
            $numbers = $invoiceIds !== [] ? array_column($db->table('invoices')->select('invoice_number')->whereIn('id', $invoiceIds)->get()->getResultArray(), 'invoice_number') : [];
            $orders  = $db->table('orders')->select('id')->where('user_id', $id);
            if ($numbers !== []) {
                $orders->orWhereIn('order_number', $numbers);
            }
            $orderIds = array_column($orders->get()->getResultArray(), 'id');
        }

        if ($has('contact_requests')) {
            $db->table('contact_requests')->where('user_id', $id)->update(['user_id' => null, 'ticket_id' => null]);
        }
        if ($ticketIds !== [] && $has('ticket_replies', 'support_ticket_id')) {
            $db->table('ticket_replies')->whereIn('support_ticket_id', $ticketIds)->delete();
        }
        if ($orderIds !== []) {
            if ($has('order_items', 'order_id')) {
                $db->table('order_items')->whereIn('order_id', $orderIds)->delete();
            }
            $db->table('orders')->whereIn('id', $orderIds)->delete();
        }
        foreach (['ticket_replies', 'support_tickets', 'invoices', 'orders', 'product_user', 'user_product_features',
                  'reviews', 'chat_messages', 'user_login_sessions', 'role_user'] as $table) {
            if ($has($table)) {
                $db->table($table)->where('user_id', $id)->delete();
            }
        }
        $db->table('users')->where('id', $id)->delete();

        $db->transComplete();

        if (! $db->transStatus()) {
            log_message('error', 'Customer delete failed for ' . $id . ': ' . json_encode($db->error()));

            return $back->with('error', 'Could not delete the customer. Nothing was changed.');
        }

        log_message('notice', 'Customer ' . $customer['email'] . ' (' . $id . ') deleted by ' . (session()->get('admin_name') ?: session()->get('name') ?: 'admin'));

        return $back->with('success', 'Customer ' . esc($customer['name']) . ' (' . esc($customer['email']) . ') deleted, with '
            . count($invoiceIds) . ' invoice(s) and ' . count($ticketIds) . ' ticket(s).');
    }
}