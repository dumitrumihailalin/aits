<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'messages'; ?>
<?php
  $url = static function (array $o = []) use ($tab, $q): string {
      $params = array_filter(array_merge(['tab' => $tab, 'q' => $q], $o), static fn ($v) => $v !== '' && $v !== null && $v !== 'all' && $v !== 1);
      return base_url('admin/messages') . ($params ? '?' . http_build_query($params) : '');
  };
  $tabs = [
      'all'      => ['All', 'bi-inbox'],
      'unread'   => ['Unread / new', 'bi-envelope-exclamation'],
      'contact'  => ['Contact page', 'bi-envelope'],
      'requests' => ['ERP requests', 'bi-building'],
  ];
?>

<?= $this->section('content') ?>

<style>
  .status-tabs { display:flex;gap:4px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:12px;padding:6px;margin-bottom:16px;flex-wrap:wrap; }
  .status-tab { padding:8px 14px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text-muted);text-decoration:none;display:flex;align-items:center;gap:6px; }
  .status-tab:hover { background:rgba(0,0,0,.04);color:var(--text-primary); }
  .status-tab.active { background:var(--brand-accent);color:#fff; }
  .status-tab .count { background:rgba(0,0,0,.12);border-radius:20px;padding:1px 8px;font-size:11px; }
  .src-badge { font-size:11px;font-weight:700;padding:3px 9px;border-radius:20px;white-space:nowrap; }
  .src-contact { background:#e0f2fe;color:#075985; }
  .src-request { background:#ede9fe;color:#5b21b6; }
  .msg-badge { font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;text-transform:capitalize;background:#f3f4f6;color:#374151; }
  .msg-badge.st-new { background:#dbeafe;color:#1d4ed8; }
  .msg-badge.st-replied, .msg-badge.st-won { background:#d1fae5;color:#065f46; }
  .msg-badge.st-contacted { background:#fef3c7;color:#92400e; }
  .msg-badge.st-offer { background:#ede9fe;color:#5b21b6; }
  .unread-dot { width:8px;height:8px;background:var(--brand-accent);border-radius:50%;display:inline-block;margin-right:6px; }
  .msg-table td { vertical-align:middle; }
  .msg-table tr.unread td { font-weight:600; }
  .pager { display:flex;gap:8px;align-items:center;justify-content:flex-end;padding:14px 16px;font-size:13px;color:var(--text-muted); }
  @media (max-width: 768px) { .msg-table .hide-sm { display:none; } }
</style>

<div class="page-header">
  <div>
    <div class="page-title">Messages from visitors</div>
    <div class="page-subtitle">Everything sent from the website: contact page messages and ERP requests.</div>
  </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<div class="status-tabs">
  <?php foreach ($tabs as $key => [$label, $icon]): ?>
    <a href="<?= $url(['tab' => $key, 'p' => '']) ?>" class="status-tab <?= $tab === $key ? 'active' : '' ?>">
      <i class="bi <?= $icon ?>"></i> <?= $label ?> <span class="count"><?= $counts[$key] ?? 0 ?></span>
    </a>
  <?php endforeach; ?>
</div>

<form method="get" class="d-flex gap-2 mb-3" style="max-width:480px;">
  <?php if ($tab !== 'all'): ?><input type="hidden" name="tab" value="<?= esc($tab) ?>"><?php endif; ?>
  <input type="search" name="q" value="<?= esc($q) ?>" class="form-control form-control-sm" placeholder="Search name, email, subject, company, text…">
  <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
</form>

<div class="card border-0 shadow-sm rounded-3">
  <div class="card-body p-0">
    <?php if (empty($list)): ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-envelope-open" style="font-size:40px;"></i>
        <p class="mt-3 mb-0">Nothing here.</p>
      </div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-hover mb-0 msg-table">
      <thead style="background:#f8faff;font-size:12px;color:#6b7280;">
        <tr>
          <th class="ps-4 py-3">Type</th>
          <th>From</th>
          <th>Subject / company</th>
          <th>Status</th>
          <th class="hide-sm">Received</th>
          <th></th>
        </tr>
      </thead>
      <tbody style="font-size:14px;">
        <?php foreach ($list as $m):
          $isContact = $m['src'] === 'contact';
          $open = base_url(($isContact ? 'admin/messages/' : 'admin/leads/') . $m['id']);
          $del  = base_url(($isContact ? 'admin/messages/delete/' : 'admin/leads/delete/') . $m['id']);
        ?>
        <tr class="<?= $m['is_read'] ? '' : 'unread' ?>">
          <td class="ps-4">
            <span class="src-badge <?= $isContact ? 'src-contact' : 'src-request' ?>"><?= $isContact ? 'Contact #C-' : 'ERP #R-' ?><?= $m['id'] ?></span>
          </td>
          <td>
            <?php if (! $m['is_read']): ?><span class="unread-dot"></span><?php endif; ?>
            <?= esc($m['name']) ?>
            <div style="font-size:12px;color:var(--text-muted);font-weight:400;"><?= esc($m['email'] ?? '—') ?></div>
          </td>
          <td style="max-width:360px;">
            <a href="<?= $open ?>" class="text-decoration-none" style="color:inherit;"><div class="text-truncate"><?= esc($m['title']) ?></div></a>
            <div class="text-truncate" style="font-size:12px;color:var(--text-muted);font-weight:400;"><?= esc($m['message']) ?></div>
          </td>
          <td><span class="msg-badge st-<?= esc($m['status']) ?>"><?= esc($m['status']) ?></span></td>
          <td class="hide-sm" style="font-size:13px;color:var(--text-muted);white-space:nowrap;font-weight:400;"><?= date('d.m.Y H:i', strtotime($m['created_at'])) ?></td>
          <td class="pe-3" style="white-space:nowrap;">
            <a href="<?= $open ?>" class="btn btn-sm btn-outline-primary">Open</a>
            <button type="button" class="btn btn-sm btn-outline-danger js-delete" title="Delete"
                    data-action="<?= $del ?>"
                    data-label="<?= esc(($isContact ? 'message #C-' : 'request #R-') . $m['id'] . ' from ' . $m['name'], 'attr') ?>"><i class="bi bi-trash"></i></button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </div>
  <?php if ($pages > 1): ?>
    <div class="pager">
      <?php if ($p > 1): ?><a class="btn btn-sm btn-light" href="<?= $url(['p' => $p - 1]) ?>"><i class="bi bi-chevron-left"></i> Prev</a><?php endif; ?>
      <span>Page <?= $p ?> / <?= $pages ?> · <?= $total ?> items</span>
      <?php if ($p < $pages): ?><a class="btn btn-sm btn-light" href="<?= $url(['p' => $p + 1]) ?>">Next <i class="bi bi-chevron-right"></i></a><?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?= view('admin/partials/delete_confirm') ?>

<?= $this->endSection() ?>
