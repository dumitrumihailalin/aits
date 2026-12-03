<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'leads'; ?>

<?= $this->section('content') ?>

<style>
  .lead-dl { display:grid;grid-template-columns:160px 1fr;gap:10px 16px;font-size:14px;margin:0; }
  .lead-dl dt { color:var(--text-muted);font-weight:500; }
  .lead-dl dd { margin:0;word-break:break-word; }
  .lead-msg { white-space:pre-wrap;background:#f8faff;border:1px solid #e5eaf5;border-radius:10px;padding:16px;font-size:14px;line-height:1.7; }
  .mod-chip { display:inline-block;background:#e0f2fe;color:#075985;border-radius:20px;padding:3px 10px;font-size:12px;margin:0 4px 4px 0; }
  @media (max-width: 576px) { .lead-dl { grid-template-columns:1fr;gap:2px; } .lead-dl dd { margin-bottom:10px; } }
</style>

<div class="page-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
  <div>
    <a href="<?= base_url('admin/leads') ?>" class="text-decoration-none" style="font-size:13px;"><i class="bi bi-arrow-left"></i> All requests</a>
    <div class="page-title">Request #<?= $lead['id'] ?> — <?= esc($lead['company_name'] ?: $lead['contact_name']) ?></div>
  </div>
  <?php if ($lead['ticket_id']): ?>
    <a href="<?= base_url('admin/support/' . $lead['ticket_id']) ?>" class="btn btn-primary btn-sm">
      <i class="bi bi-chat-dots"></i> Open conversation (ticket #<?= $lead['ticket_id'] ?>)
    </a>
  <?php endif; ?>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm rounded-3 mb-4">
      <div class="card-body p-4">
        <h6 class="mb-3">What the client wants</h6>
        <div class="lead-msg"><?= esc($lead['message']) ?></div>
        <?php if ($modules): ?>
          <div class="mt-3">
            <?php foreach ($modules as $m): ?><span class="mod-chip"><?= esc(lang('Landing.mod_' . $m)) ?></span><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-3">
      <div class="card-body p-4">
        <h6 class="mb-3">Details</h6>
        <dl class="lead-dl">
          <dt>Type</dt><dd><?= $lead['type'] === 'company' ? 'Company' : 'Individual' ?></dd>
          <?php if ($lead['company_name']): ?><dt>Company</dt><dd><?= esc($lead['company_name']) ?><?= $lead['cui'] ? ' · CUI ' . esc($lead['cui']) : '' ?></dd><?php endif; ?>
          <dt>Contact person</dt><dd><?= esc($lead['contact_name']) ?></dd>
          <dt>Email</dt><dd><?= $lead['email'] ? '<a href="mailto:' . esc($lead['email'], 'attr') . '">' . esc($lead['email']) . '</a>' : '—' ?></dd>
          <dt>Phone</dt><dd><?= $lead['phone'] ? '<a href="tel:' . esc($lead['phone'], 'attr') . '">' . esc($lead['phone']) . '</a>' : '—' ?></dd>
          <dt>City</dt><dd><?= esc($lead['city']) ?><?= $lead['country'] ? ', ' . esc($lead['country']) : '' ?></dd>
          <dt>Users (approx.)</dt><dd><?= esc($lead['users_estimate'] ?? '—') ?></dd>
          <dt>Language</dt><dd><?= esc(strtoupper((string) $lead['locale'])) ?></dd>
          <dt>Account</dt><dd>
            <?php if ($lead['user_id']): ?>
              <a href="<?= base_url('admin/customers/' . $lead['user_id']) ?>"><?= $lead['account_created'] ? 'Created automatically' : 'Existing customer' ?></a>
            <?php else: ?>—<?php endif; ?>
          </dd>
          <dt>Received</dt><dd><?= date('d.m.Y H:i', strtotime($lead['created_at'])) ?></dd>
          <dt>IP</dt><dd style="font-size:12px;color:var(--text-muted);"><?= esc($lead['ip']) ?></dd>
        </dl>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm rounded-3">
      <div class="card-body p-4">
        <h6 class="mb-3">Follow-up</h6>
        <form method="post" action="<?= base_url('admin/leads/' . $lead['id']) ?>">
          <?= csrf_field() ?>
          <label class="form-label small">Status</label>
          <select name="status" class="form-select mb-3">
            <?php foreach (\App\Models\ContactRequestModel::STATUSES as $s): ?>
              <option value="<?= $s ?>" <?= $lead['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
          <label class="form-label small">Internal notes (only you see them)</label>
          <textarea name="admin_notes" rows="6" class="form-control mb-3"><?= esc($lead['admin_notes'] ?? '') ?></textarea>
          <button class="btn btn-primary w-100">Save</button>
        </form>
        <button type="button" class="btn btn-outline-danger w-100 mt-2 js-delete"
                data-action="<?= base_url('admin/leads/delete/' . $lead['id']) ?>"
                data-label="<?= esc('request #' . $lead['id'] . ' — ' . ($lead['company_name'] ?: $lead['contact_name']), 'attr') ?>"><i class="bi bi-trash"></i> Delete request</button>
      </div>
    </div>
  </div>
</div>

<?= view('admin/partials/delete_confirm') ?>

<?= $this->endSection() ?>
