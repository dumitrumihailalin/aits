<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'members'; ?>

<?= $this->section('content') ?>

<style>
  .badge-role-admin  { background:#ede9fe;color:#5b21b6; }
  .badge-role-member { background:#dbeafe;color:#1e40af; }
  .badge-active      { background:#d1fae5;color:#065f46; }
  .badge-inactive    { background:#fee2e2;color:#991b1b; }
</style>

<div class="page-header">
  <div>
    <div class="page-title">Members</div>
    <div style="font-size:13px;color:var(--text-muted);">Staff accounts that can work in the admin panel. Members can manage products, features and invoices.</div>
  </div>
  <a href="<?= base_url('admin/members/create') ?>" class="btn-aits btn-aits-primary">
    <i class="bi bi-person-plus"></i> Add Member
  </a>
</div>

<?= view('admin/partials/flash') ?>

<div class="card border-0 shadow-sm rounded-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead style="background:#f8faff;font-size:12px;color:#6b7280;">
        <tr>
          <th class="ps-4 py-3">Name</th>
          <th>Role</th>
          <th>Status</th>
          <th>Created</th>
          <th>Actions logged</th>
          <th>Last activity</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($members)): ?>
          <tr><td colspan="7" class="text-center text-muted py-5">No members yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($members as $m): $s = $stats[$m['id']] ?? []; ?>
        <tr>
          <td class="ps-4">
            <div style="font-weight:600;"><?= esc($m['name']) ?>
              <?php if ($m['id'] === session()->get('user_id')): ?><span class="text-muted fw-normal" style="font-size:12px;">(you)</span><?php endif; ?>
            </div>
            <div style="font-size:12px;color:var(--text-muted);"><?= esc($m['email']) ?></div>
          </td>
          <td><span class="badge badge-role-<?= esc($m['role']) ?> rounded-pill px-3"><?= ucfirst(esc($m['role'])) ?></span></td>
          <td>
            <?php $active = ! isset($m['is_active']) || (int) $m['is_active'] === 1; ?>
            <span class="badge <?= $active ? 'badge-active' : 'badge-inactive' ?> rounded-pill px-3"><?= $active ? 'Active' : 'Inactive' ?></span>
          </td>
          <td style="font-size:13px;color:var(--text-muted);"><?= $s['created'] ?? 0 ?> records</td>
          <td style="font-size:13px;color:var(--text-muted);"><?= $s['total'] ?? 0 ?></td>
          <td style="font-size:13px;color:var(--text-muted);"><?= ! empty($s['last_at']) ? date('M d, Y H:i', strtotime($s['last_at'])) : '—' ?></td>
          <td class="pe-3 text-end" style="white-space:nowrap;">
            <a href="<?= base_url('admin/members/edit/' . $m['id']) ?>" class="btn btn-sm btn-outline-primary">Edit</a>
            <?php if ($m['id'] !== session()->get('user_id')): ?>
              <button type="button" class="btn btn-sm btn-outline-danger js-delete" title="Delete"
                      data-action="<?= base_url('admin/members/delete/' . $m['id']) ?>"
                      data-label="<?= esc($m['name'] . ' (' . $m['email'] . ')', 'attr') ?>"><i class="bi bi-trash"></i></button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?= view('admin/partials/delete_confirm') ?>

<?= $this->endSection() ?>
