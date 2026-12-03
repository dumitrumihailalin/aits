<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\MemberSchema;
use App\Models\UserModel;
use Ramsey\Uuid\Uuid;

/**
 * Staff accounts that can use the admin panel.
 * role "admin"  → everything
 * role "member" → dashboard, products, features, invoices, own profile
 */
class Members extends BaseController
{
    private const ROLES = ['member', 'admin'];

    protected UserModel $userModel;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->userModel = new UserModel();
    }

    // ── List ─────────────────────────────────────────────
    public function index()
    {
        $members = $this->staffQuery()->orderBy('users.name', 'ASC')->get()->getResultArray();

        // Activity per member across products, invoices and tickets
        $stats = [];
        foreach (MemberSchema::PIVOTS as $subject => [$pivot]) {
            if (! $this->db->tableExists($pivot)) {
                continue;
            }
            $rows = $this->db->table($pivot)
                ->select("member_id, SUM(action = 'created') as created, COUNT(*) as total, MAX(created_at) as last_at")
                ->groupBy('member_id')->get()->getResultArray();
            foreach ($rows as $r) {
                $s = &$stats[$r['member_id']];
                $s['created'] = ($s['created'] ?? 0) + (int) $r['created'];
                $s['total']   = ($s['total'] ?? 0) + (int) $r['total'];
                $s['last_at'] = max($s['last_at'] ?? '', (string) $r['last_at']);
                unset($s);
            }
        }

        return view('admin/members/index', [
            'title'   => 'Members',
            'members' => $members,
            'stats'   => $stats,
        ]);
    }

    // ── Create ───────────────────────────────────────────
    public function create()
    {
        return view('admin/members/form', [
            'title'  => 'Add Member',
            'member' => null,
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'name'     => 'required|min_length[2]|max_length[150]',
            'email'    => 'required|valid_email|is_unique[users.email]',
            'password' => 'required|min_length[8]',
            'role'     => 'required|in_list[' . implode(',', self::ROLES) . ']',
        ], [
            'email' => ['is_unique' => 'An account with this email already exists.'],
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->withInput();
        }

        $userId = $this->userModel->insert([
            'name'              => trim($this->request->getPost('name')),
            'email'             => strtolower(trim($this->request->getPost('email'))),
            'password'          => password_hash($this->request->getPost('password'), PASSWORD_BCRYPT),
            'phone'             => $this->request->getPost('phone') ?: null,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ]);

        if (! $userId) {
            return redirect()->back()->with('error', 'Could not create the member.')->withInput();
        }

        $this->db->table('users')->where('id', $userId)
            ->update(['is_active' => $this->request->getPost('is_active') ? 1 : 0]);
        $this->setRole($userId, $this->request->getPost('role'));

        return redirect()->to(base_url('admin/members'))->with('success', 'Member created.');
    }

    // ── Edit ─────────────────────────────────────────────
    public function edit(string $id)
    {
        $member = $this->find($id);
        if (! $member) {
            return redirect()->to(base_url('admin/members'))->with('error', 'Member not found.');
        }

        return view('admin/members/form', [
            'title'  => 'Edit Member',
            'member' => $member,
        ]);
    }

    public function update(string $id)
    {
        $member = $this->find($id);
        if (! $member) {
            return redirect()->to(base_url('admin/members'))->with('error', 'Member not found.');
        }

        $rules = [
            'name'  => 'required|min_length[2]|max_length[150]',
            'email' => "required|valid_email|is_unique[users.email,id,{$id}]",
            'role'  => 'required|in_list[' . implode(',', self::ROLES) . ']',
        ];
        if ($this->request->getPost('password') !== '') {
            $rules['password'] = 'min_length[8]';
        }
        if (! $this->validate($rules, ['email' => ['is_unique' => 'An account with this email already exists.']])) {
            return redirect()->back()->with('errors', $this->validator->getErrors())->withInput();
        }

        $role     = $this->request->getPost('role');
        $isActive = $this->request->getPost('is_active') ? 1 : 0;
        $isSelf   = $id === session()->get('user_id');

        if ($isSelf && ($role !== $member['role'] || ! $isActive)) {
            return redirect()->back()->with('error', 'You cannot change your own role or deactivate yourself.')->withInput();
        }
        if ($member['role'] === 'admin' && ($role !== 'admin' || ! $isActive) && $this->activeAdmins() <= 1) {
            return redirect()->back()->with('error', 'There must be at least one active admin.')->withInput();
        }

        $data = [
            'name'  => trim($this->request->getPost('name')),
            'email' => strtolower(trim($this->request->getPost('email'))),
            'phone' => $this->request->getPost('phone') ?: null,
        ];
        if ($this->request->getPost('password') !== '') {
            $data['password'] = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
        }
        $this->userModel->update($id, $data);
        $this->db->table('users')->where('id', $id)->update(['is_active' => $isActive]);

        if ($role !== $member['role']) {
            $this->setRole($id, $role);
        }

        if ($isSelf) {
            session()->set(['name' => $data['name'], 'admin_name' => $data['name'], 'email' => $data['email']]);
        }

        return redirect()->to(base_url('admin/members'))->with('success', 'Member updated.');
    }

    // ── Delete ───────────────────────────────────────────
    public function delete(string $id)
    {
        $member = $this->find($id);
        if (! $member) {
            return redirect()->to(base_url('admin/members'))->with('error', 'Member not found.');
        }
        if ($id === session()->get('user_id')) {
            return redirect()->to(base_url('admin/members'))->with('error', 'You cannot delete your own account.');
        }
        if ($member['role'] === 'admin' && $this->activeAdmins() <= 1) {
            return redirect()->to(base_url('admin/members'))->with('error', 'There must be at least one active admin.');
        }

        // History keeps the name (member_name); member_id becomes NULL via the foreign keys.
        $this->db->transBegin();
        try {
            $this->db->table('role_user')->where('user_id', $id)->delete();
            if ($this->db->table('users')->where('id', $id)->delete() === false) {
                throw new \RuntimeException(json_encode($this->db->error()));
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('warning', 'Member delete fell back to deactivate: ' . $e->getMessage());
            $this->db->table('users')->where('id', $id)->update(['is_active' => 0]);

            return redirect()->to(base_url('admin/members'))
                ->with('success', 'The member has linked records, so the account was deactivated instead of deleted.');
        }

        return redirect()->to(base_url('admin/members'))->with('success', 'Member deleted.');
    }

    // ── Helpers ──────────────────────────────────────────
    private function staffQuery()
    {
        return $this->db->table('users')
            ->select('users.id, users.name, users.email, users.phone, users.is_active, users.created_at, roles.slug as role')
            ->join('role_user', 'role_user.user_id = users.id')
            ->join('roles', 'roles.id = role_user.role_id')
            ->whereIn('roles.slug', self::ROLES);
    }

    private function find(string $id): ?array
    {
        return $this->staffQuery()->where('users.id', $id)->get()->getRowArray() ?: null;
    }

    private function activeAdmins(): int
    {
        return $this->staffQuery()->where('roles.slug', 'admin')->where('users.is_active', 1)->countAllResults();
    }

    /** Replace the staff role (admin/member) of a user, keeping any other roles. */
    private function setRole(string $userId, string $slug): void
    {
        $roles = $this->db->table('roles')->whereIn('slug', self::ROLES)->get()->getResultArray();
        $ids   = array_column($roles, 'id', 'slug');
        if (! isset($ids[$slug])) {
            return;
        }

        $this->db->table('role_user')->where('user_id', $userId)->whereIn('role_id', array_values($ids))->delete();

        $fields = $this->db->getFieldNames('role_user');
        $row    = ['user_id' => $userId, 'role_id' => $ids[$slug]];
        if (in_array('id', $fields, true)) {
            $col = $this->db->query("SHOW COLUMNS FROM `role_user` WHERE Field = 'id'")->getRow();
            if ($col && preg_match('/char|text|binary/i', $col->Type)) {
                $row['id'] = Uuid::uuid4()->toString();
            }
        }
        foreach (['created_at', 'updated_at'] as $ts) {
            if (in_array($ts, $fields, true)) {
                $row[$ts] = date('Y-m-d H:i:s');
            }
        }
        $this->db->table('role_user')->insert($row);
    }
}
