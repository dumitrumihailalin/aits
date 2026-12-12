<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\Activity;
use App\Models\InvoiceModel;
use App\Models\InvoiceItemModel;
use App\Models\UserModel;

class Invoices extends BaseController
{
    protected InvoiceModel     $invoiceModel;
    protected InvoiceItemModel $itemModel;
    protected UserModel        $userModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->invoiceModel = new InvoiceModel();
        $this->itemModel    = new InvoiceItemModel();
        $this->userModel    = new UserModel();
    }

    // ── List all invoices ─────────────────────────────────
    public function index()
    {
        $status = $this->request->getGet('status') ?? 'all';
        $search = $this->request->getGet('search') ?? '';

        $builder = $this->db->table('invoices')
            ->select('invoices.*, users.name as user_name, users.email as user_email, users.company_name, m.name as member_name')
            ->join('users', 'users.id = invoices.user_id')
            ->join('users m', 'm.id = invoices.member_id', 'left')
            ->where('invoices.deleted_at', null)
            ->orderBy('invoices.created_at', 'DESC');

        if ($status !== 'all') {
            $builder->where('invoices.status', $status);
        }

        if ($search) {
            $builder->groupStart()
                ->like('invoices.invoice_number', $search)
                ->orLike('users.name', $search)
                ->orLike('users.email', $search)
                ->orLike('users.company_name', $search)
                ->groupEnd();
        }

        $invoices = $builder->get()->getResultArray();

        $counts = [
            'all'    => $this->db->table('invoices')->where('deleted_at', null)->countAllResults(),
            'unpaid' => $this->db->table('invoices')->where('deleted_at', null)->where('status', 'unpaid')->countAllResults(),
            'paid'   => $this->db->table('invoices')->where('deleted_at', null)->where('status', 'paid')->countAllResults(),
        ];

        return view('admin/invoices/index', [
            'title'    => 'Invoices',
            'invoices' => $invoices,
            'status'   => $status,
            'search'   => $search,
            'counts'   => $counts,
        ]);
    }

    // ── View single invoice ───────────────────────────────
    public function show(string $id)
    {
        $invoice = $this->db->table('invoices')
            ->select('invoices.*, users.name as user_name, users.email as user_email, users.company_name, users.phone, users.address, users.city, users.country, users.created_at as customer_since')
            ->join('users', 'users.id = invoices.user_id')
            ->where('invoices.id', $id)
            ->get()
            ->getRowArray();

        if (! $invoice) {
            return redirect()->to(base_url('admin/invoices'))->with('error', 'Invoice not found.');
        }

        $items   = $this->itemModel->getByInvoice($id);
        $history = Activity::history('invoice', $id);

        return view('admin/invoices/show', [
            'title'   => 'Invoice ' . $invoice['invoice_number'],
            'invoice' => $invoice,
            'items'   => $items,
            'history' => $history,
            'creator' => Activity::creatorName($history, $invoice['member_id'] ?? null),
        ]);
    }

    // ── Create form ───────────────────────────────────────
    public function create()
    {
        return view('admin/invoices/create', [
            'title'     => 'Create Invoice',
            'customers' => $this->customers(),
            'invoice'   => null,
        ]);
    }

    // ── Store invoice ─────────────────────────────────────
    public function store()
    {
        if (! $this->validate($this->rules())) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->withInput();
        }

        // Generate invoice number
        $count  = $this->db->table('invoices')->countAllResults() + 1;
        $number = 'INV-' . date('Ymd') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
        $id     = \Ramsey\Uuid\Uuid::uuid4()->toString();

        $this->invoiceModel->insert([
            'id'             => $id,
            'member_id'      => Activity::currentMemberId(),
            'user_id'        => $this->request->getPost('user_id'),
            'invoice_number' => $number,
            'amount'         => $this->request->getPost('amount'),
            'total_amount'   => $this->request->getPost('amount'),
            'description'    => $this->request->getPost('description'),
            'notes'          => $this->request->getPost('notes'),
            'due_date'       => $this->request->getPost('due_date'),
            'issue_date'     => date('Y-m-d'),
            'status'         => 'unpaid',
        ]);

        Activity::log('invoice', $id, 'created', [
            'invoice_number' => [null, $number],
            'amount'         => [null, $this->request->getPost('amount')],
        ]);

        return redirect()->to(base_url('admin/invoices/' . $id))->with('success', 'Invoice created successfully.');
    }

    // ── Edit form ─────────────────────────────────────────
    public function edit(string $id)
    {
        $invoice = $this->findInvoice($id);
        if (! $invoice) {
            return redirect()->to(base_url('admin/invoices'))->with('error', 'Invoice not found.');
        }

        return view('admin/invoices/create', [
            'title'     => 'Edit Invoice',
            'customers' => $this->customers(),
            'invoice'   => $invoice,
        ]);
    }

    // ── Update invoice ────────────────────────────────────
    public function update(string $id)
    {
        $invoice = $this->findInvoice($id);
        if (! $invoice) {
            return redirect()->to(base_url('admin/invoices'))->with('error', 'Invoice not found.');
        }

        if (! $this->validate($this->rules())) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->withInput();
        }

        $data = [
            'user_id'     => $this->request->getPost('user_id'),
            'amount'      => $this->request->getPost('amount'),
            'description' => $this->request->getPost('description'),
            'notes'       => $this->request->getPost('notes'),
            'due_date'    => $this->request->getPost('due_date'),
        ];
        // total_amount follows amount when the invoice has no separate total
        if ((float) $invoice['total_amount'] === (float) $invoice['amount']) {
            $data['total_amount'] = $data['amount'];
        }

        $changes = Activity::diff($invoice, $data);
        unset($changes['total_amount']);

        $this->invoiceModel->update($id, $data);

        if ($changes) {
            if (isset($changes['user_id'])) {
                $changes['customer'] = [$this->userName($changes['user_id'][0]), $this->userName($changes['user_id'][1])];
                unset($changes['user_id']);
            }
            Activity::log('invoice', $id, 'updated', $changes);
        }

        return redirect()->to(base_url('admin/invoices/' . $id))->with('success', 'Invoice updated.');
    }

    // ── Mark as paid ──────────────────────────────────────
    public function markPaid(string $id)
    {
        $this->invoiceModel->update($id, [
            'status'    => 'paid',
            'paid_date' => date('Y-m-d'),
        ]);
        Activity::log('invoice', $id, 'paid');
        (new \App\Libraries\Subscriptions())->activateInvoice($id);

        return redirect()->to(base_url('admin/invoices/' . $id))->with('success', 'Invoice marked as paid.');
    }

    // ── Mark as unpaid ────────────────────────────────────
    public function markUnpaid(string $id)
    {
        $this->invoiceModel->update($id, [
            'status'    => 'unpaid',
            'paid_date' => null,
        ]);
        Activity::log('invoice', $id, 'unpaid');
        (new \App\Libraries\Subscriptions())->suspendInvoice($id);

        return redirect()->to(base_url('admin/invoices/' . $id))->with('success', 'Invoice marked as unpaid.');
    }

    // ── Delete invoice ────────────────────────────────────
    public function delete(string $id)
    {
        $this->invoiceModel->update($id, ['deleted_at' => date('Y-m-d H:i:s')]);
        Activity::log('invoice', $id, 'deleted');
        (new \App\Libraries\Subscriptions())->cancelInvoice($id);

        return redirect()->to(base_url('admin/invoices'))->with('success', 'Invoice deleted.');
    }

    // ── Helpers ───────────────────────────────────────────
    private function rules(): array
    {
        return [
            'user_id'     => 'required|max_length[36]',
            'amount'      => 'required|decimal',
            'due_date'    => 'required|valid_date',
            'description' => 'required|min_length[3]',
        ];
    }

    private function findInvoice(string $id): ?array
    {
        return $this->invoiceModel->where('id', $id)->where('deleted_at', null)->first();
    }

    private function customers(): array
    {
        return $this->db->table('users')
            ->select('users.id, users.name, users.email, users.company_name')
            ->join('role_user', 'role_user.user_id = users.id')
            ->join('roles', 'roles.id = role_user.role_id')
            ->where('roles.slug', 'customer')
            ->orderBy('users.name', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function userName(?string $id): ?string
    {
        if (! $id) {
            return null;
        }
        $row = $this->db->table('users')->select('name')->where('id', $id)->get()->getRow();

        return $row->name ?? $id;
    }
}
