<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'messages'; ?>

<?= $this->section('content') ?>

<style>
  .bubble { border-radius:12px;padding:16px 18px;font-size:14px;line-height:1.7;white-space:pre-wrap;word-break:break-word; }
  .bubble-in  { background:#f8faff;border:1px solid #e5eaf5; }
  .bubble-out { background:#e8f4fb;border:1px solid #bfe0f2; }
  .bubble-meta { font-size:12px;color:var(--text-muted);margin-bottom:6px; }
  .thread > div { margin-bottom:16px; }
  .thread .out { margin-left:min(10%, 60px); }
  .msg-dl { display:grid;grid-template-columns:110px 1fr;gap:8px 12px;font-size:14px;margin:0; }
  .msg-dl dt { color:var(--text-muted);font-weight:500; }
  .msg-dl dd { margin:0;word-break:break-word; }
</style>

<div class="page-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
  <div>
    <a href="<?= base_url('admin/messages') ?>" class="text-decoration-none" style="font-size:13px;"><i class="bi bi-arrow-left"></i> All messages</a>
    <div class="page-title"><?= esc($msg['subject']) ?></div>
  </div>
  <form method="post" action="<?= base_url('admin/messages/' . $msg['id'] . '/status') ?>" class="d-flex gap-2">
    <?= csrf_field() ?>
    <select name="status" class="form-select form-select-sm" style="width:auto;">
      <?php foreach (\App\Models\ContactMessageModel::STATUSES as $s): ?>
        <option value="<?= $s ?>" <?= $msg['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-outline-secondary">Set</button>
    <button type="button" class="btn btn-sm btn-outline-danger js-delete"
            data-action="<?= base_url('admin/messages/delete/' . $msg['id']) ?>"
            data-label="<?= esc('message #' . $msg['id'] . ' from ' . $msg['name'], 'attr') ?>"><i class="bi bi-trash"></i> Delete</button>
  </form>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card border-0 shadow-sm rounded-3">
      <div class="card-body p-4">
        <div class="thread">
          <div>
            <div class="bubble-meta"><strong><?= esc($msg['name']) ?></strong> · <?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?></div>
            <div class="bubble bubble-in"><?= esc($msg['message']) ?></div>
          </div>
          <?php foreach ($replies as $r): ?>
          <div class="out">
            <div class="bubble-meta">
              <strong><?= esc($r['admin_name'] ?: 'Admin') ?></strong> · <?= date('d.m.Y H:i', strtotime($r['created_at'])) ?>
              <?php if (! $r['email_sent']): ?><span class="badge bg-warning text-dark ms-1">email not sent</span><?php endif; ?>
            </div>
            <div class="bubble bubble-out"><?= esc($r['message']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>

        <form method="post" action="<?= base_url('admin/messages/' . $msg['id'] . '/reply') ?>" class="mt-4">
          <?= csrf_field() ?>
          <label class="form-label small fw-semibold" for="reply">Reply to <?= esc($msg['email']) ?></label>
          <textarea id="reply" name="reply" rows="7" class="form-control mb-3" required placeholder="Write your answer… It will be sent by email."><?= esc(old('reply') ?? '') ?></textarea>
          <button class="btn btn-primary"><i class="bi bi-send"></i> Send reply</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm rounded-3">
      <div class="card-body p-4">
        <h6 class="mb-3">Sender</h6>
        <dl class="msg-dl">
          <dt>Name</dt><dd><?= esc($msg['name']) ?></dd>
          <dt>Email</dt><dd><a href="mailto:<?= esc($msg['email'], 'attr') ?>"><?= esc($msg['email']) ?></a></dd>
          <?php if ($msg['product_name']): ?><dt>Interested in</dt><dd><?= esc($msg['product_name']) ?></dd><?php endif; ?>
          <dt>Language</dt><dd><?= esc(strtoupper((string) $msg['locale'])) ?></dd>
          <dt>Received</dt><dd><?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?></dd>
          <dt>IP</dt><dd style="font-size:12px;color:var(--text-muted);"><?= esc($msg['ip']) ?></dd>
        </dl>
      </div>
    </div>
  </div>
</div>

<?= view('admin/partials/delete_confirm') ?>

<?= $this->endSection() ?>
