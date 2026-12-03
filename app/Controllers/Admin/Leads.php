<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ContactRequestModel;

/**
 * Requests sent from the landing page form.
 */
class Leads extends BaseController
{
    private ContactRequestModel $leads;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        ContactRequestModel::ensureTable();
        $this->leads = new ContactRequestModel();
    }

    public function index()
    {
        $status = (string) ($this->request->getGet('status') ?? 'all');
        $q      = trim((string) $this->request->getGet('q'));

        $builder = $this->filtered($status, $q);
        $leads   = $builder->orderBy('created_at', 'DESC')->paginate(25);

        $counts = ['all' => $this->leads->builder()->countAllResults()];
        foreach (ContactRequestModel::STATUSES as $s) {
            $counts[$s] = $this->leads->builder()->where('status', $s)->countAllResults();
        }

        return view('admin/leads/index', [
            'title'  => 'Requests',
            'leads'  => $leads,
            'pager'  => $this->leads->pager,
            'status' => $status,
            'q'      => $q,
            'counts' => $counts,
        ]);
    }

    public function show(int $id)
    {
        $lead = $this->leads->find($id);
        if (! $lead) {
            return redirect()->to(base_url('admin/leads'))->with('error', 'Request not found.');
        }

        return view('admin/leads/show', [
            'title'   => 'Request #' . $id,
            'lead'    => $lead,
            'modules' => $this->leads->modulesOf($lead),
        ]);
    }

    public function update(int $id)
    {
        $lead = $this->leads->find($id);
        if (! $lead) {
            return redirect()->to(base_url('admin/leads'));
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ContactRequestModel::STATUSES, true)) {
            $status = $lead['status'];
        }

        $this->leads->update($id, [
            'status'      => $status,
            'admin_notes' => trim((string) $this->request->getPost('admin_notes')) ?: null,
        ]);

        return redirect()->to(base_url('admin/leads/' . $id))->with('success', 'Request updated.');
    }

    /**
     * Deletes the request only. A customer account or support ticket created
     * from it stays (delete those from Customers / Support if needed).
     */
    public function delete(int $id)
    {
        if ($this->leads->find($id)) {
            $this->leads->delete($id);
        }

        return redirect()->to(base_url('admin/leads'))->with('success', 'Request #' . $id . ' deleted.');
    }

    public function export()
    {
        $rows = $this->filtered(
            (string) ($this->request->getGet('status') ?? 'all'),
            trim((string) $this->request->getGet('q'))
        )->orderBy('created_at', 'DESC')->findAll();

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows diacritics
        fputcsv($out, ['ID', 'Date', 'Status', 'Type', 'Company', 'CUI', 'Name', 'Email', 'Phone', 'City', 'Country', 'Modules', 'Users', 'Message', 'Language']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['created_at'], $r['status'], $r['type'], $r['company_name'], $r['cui'],
                $r['contact_name'], $r['email'], $r['phone'], $r['city'], $r['country'],
                implode(', ', $this->leads->modulesOf($r)), $r['users_estimate'], $r['message'], $r['locale'],
            ]);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="requests-' . date('Y-m-d') . '.csv"')
            ->setBody($csv);
    }

    private function filtered(string $status, string $q): ContactRequestModel
    {
        $model = $this->leads;
        if (in_array($status, ContactRequestModel::STATUSES, true)) {
            $model->where('status', $status);
        }
        if ($q !== '') {
            $model->groupStart()
                ->like('company_name', $q)
                ->orLike('contact_name', $q)
                ->orLike('email', $q)
                ->orLike('phone', $q)
                ->orLike('city', $q)
                ->orLike('message', $q)
                ->groupEnd();
        }

        return $model;
    }
}
