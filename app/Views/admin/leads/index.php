<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'leads'; ?>

<?= $this->section('content') ?>

<style>
  .status-tabs { display:flex;gap:4px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:12px;padding:6px;margin-bottom:16px;flex-wrap:wrap; }
  .status-tab { padding:8px 14px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text-muted);text-decoration:none;display:flex;align-items:center;gap:6px; }
  .status-tab:hover { background:rgba(0,0,0,.04);color:var(--text-primary); }
  .status-tab.active { background:var(--brand-accent);color:#fff; }
  .status-tab .count { background:rgba(0,0,0,.12);border-radius:20px;padding:1px 8px;font-size:11px; }
  .lead-badge { font-size:11px;font-weight:600;padding:4px 10px;border-radius:20px;text-transform:capitalize; }
  .lead-new       { background:#dbeafe;color:#1d4ed8; }
  .lead-contacted { background:#fef3c7;color:#92400e; }
  .lead-offer     { background:#ede9fe;color:#5b21b6; }
  .lead-won       { background:#d1fae5;color:#065f46; }
  .lead-lost      { background:#f3f4f6;color:#374151; }
  .leads-table td { vertical-align:middle; }
  @media (max-width: 768px) { .leads-table .hide-sm { display:none; } }
</style>

<div class="page-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
  <div class="page-title">Requests from the website</div>
  <a href="<?= base_url('admin/leads/export?' . http_build_query(['status' => $status, 'q' => $q])) ?>" class="btn btn-sm btn-outline-primary">
    <i class="bi bi-download"></i> Export CSV
  </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<div class="status-tabs">
  <?php foreach (array_merge(['all'], \App\Models\ContactRequestModel::STATUSES) as $s): ?>
    <a href="<?= base_url('admin/leads' . ($s === 'all' ? '' : '?status=' . $s)) ?>" class="status-tab <?= $status === $s ? 'active' : '' ?>">
      <?= ucfirst($s) ?> <span class="count"><?= $counts[$s] ?? 0 ?></span>
    </a>
  <?php endforeach; ?>
</div>

<form method="get" class="d-flex gap-2 mb-3" style="max-width:480px;">
  <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" placeholder="Search company, name, email, city…">
  <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
</form>

<div class="card border-0 shadow-sm rounded-3">
  <div class="card-body p-0">
    <?php if (empty($leads)): ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-inbox" style="font-size:40px;"></i>
        <p class="mt-3 mb-0">No requests yet.</p>
      </div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-hover mb-0 leads-table">
      <thead style="background:#f8faff;font-size:12px;color:#6b7280;">
        <tr>
          <th class="ps-4 py-3">#</th>
          <th>Client</th>
          <th class="hide-sm">City</th>
          <th class="hide-sm">Request</th>
          <th>Status</th>
          <th class="hide-sm">Date</th>
          <th></th>
        </tr>
      </thead>
      <tbody style="font-size:14px;">
        <?php foreach ($leads as $l): ?>
        <tr>
          <td class="ps-4 text-muted">#<?= $l['id'] ?></td>
          <td>
            <div style="font-weight:600;"><?= esc($l['company_name'] ?: $l['contact_name']) ?></div>
            <div style="font-size:12px;color:var(--text-muted);">
              <?= esc($l['company_name'] ? $l['contact_name'] : 'Persoană fizică') ?>
              <?php if ($l['email']): ?> · <?= esc($l['email']) ?><?php endif; ?>
              <?php if ($l['account_created']): ?> · <i class="bi bi-person-plus" title="Account created"></i><?php endif; ?>
            </div>
          </td>
          <td class="hide-sm"><?= esc($l['city']) ?></td>
          <td class="hide-sm" style="max-width:320px;"><div class="text-truncate"><?= esc($l['message']) ?></div></td>
          <td><span class="lead-badge lead-<?= esc($l['status']) ?>"><?= esc($l['status']) ?></span></td>
          <td class="hide-sm" style="font-size:13px;color:var(--text-muted);white-space:nowrap;"><?= date('d.m.Y H:i', strtotime($l['created_at'])) ?></td>
          <td class="pe-3" style="white-space:nowrap;"><a href="<?= base_url('admin/leads/' . $l['id']) ?>" class="btn btn-sm btn-outline-primary">View</a>
            <button type="button" class="btn btn-sm btn-outline-danger js-delete" title="Delete"
                    data-action="<?= base_url('admin/leads/delete/' . $l['id']) ?>"
                    data-label="<?= esc('request #' . $l['id'] . ' — ' . ($l['company_name'] ?: $l['contact_name']), 'attr') ?>"><i class="bi bi-trash"></i></button></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="mt-3"><?= $pager->links() ?></div>

<?= view('admin/partials/delete_confirm') ?>

<?= $this->endSection() ?>
