<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'visits'; ?>
<?php
  // Builds a URL keeping current filters, overriding the given ones ('' / 'all' removes a filter).
  $url = static function (array $override = []) use ($filters): string {
      $q = array_filter(array_merge($filters, $override), static fn ($v) => $v !== '' && $v !== 'all' && $v !== null);
      return base_url('admin/visits') . ($q ? '?' . http_build_query($q) : '');
  };
?>

<?= $this->section('content') ?>

<style>
  .status-tabs { display:flex;gap:4px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:12px;padding:6px;margin-bottom:16px;flex-wrap:wrap; }
  .status-tab { padding:8px 16px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text-muted);text-decoration:none;display:flex;align-items:center;gap:6px;transition:all .15s; }
  .status-tab:hover { background:rgba(255,255,255,.06);color:var(--text-primary); }
  .status-tab.active { background:var(--brand-accent);color:#fff; }
  .filter-chip { display:inline-flex;align-items:center;gap:6px;background:rgba(40,152,208,.15);color:#2898D0;border-radius:20px;padding:4px 12px;font-size:12px;text-decoration:none;margin:0 6px 6px 0; }
  .filter-chip:hover { background:rgba(40,152,208,.25);color:#2898D0; }
  .visitor-link { font-family:var(--font-mono);font-size:12px;color:#2898D0;text-decoration:none; }
  .visitor-link:hover { text-decoration:underline; }
  .aits-table a.cell-link { color:inherit;text-decoration:none;border-bottom:1px dashed var(--text-muted); }
  .aits-table a.cell-link:hover { color:#2898D0;border-color:#2898D0; }
  .src-select { background:var(--card-bg);border:1px solid var(--card-border);color:var(--text-primary);border-radius:8px;padding:7px 10px;font-size:13px; }
  .pager { display:flex;gap:8px;align-items:center;justify-content:flex-end;padding:14px 16px;font-size:13px;color:var(--text-muted); }
</style>

<div class="page-header">
  <div>
    <div class="page-title">Visits</div>
    <div class="page-subtitle">
      <?= number_format($stats['total']) ?> total · <?= number_format($stats['unici']) ?> unique ·
      <?= number_format($stats['azi']) ?> today · <?= number_format($stats['unici_azi']) ?> unique today
    </div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <?php
      $delQuery = array_filter(array_intersect_key($filters, array_flip(['period', 'source', 'page', 'visitor'])));
      $delLabel = $delQuery ? number_format($total) . ' visits matching the current filters' : 'ALL ' . number_format($stats['total']) . ' visits';
    ?>
    <button type="button" class="btn btn-sm btn-outline-danger js-delete" style="border-radius:8px;"
            data-action="<?= base_url('admin/visits/delete-filtered') . ($delQuery ? '?' . http_build_query($delQuery) : '') ?>"
            data-label="<?= esc($delLabel, 'attr') ?>">
      <i class="bi bi-trash"></i> <?= $delQuery ? 'Delete filtered visits' : 'Delete all visits' ?>
    </button>
    <a href="<?= base_url('admin/dashboard') ?>" class="btn-aits btn-aits-ghost"><i class="bi bi-arrow-left"></i> Dashboard</a>
  </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<div class="status-tabs">
  <a href="<?= $url(['view' => 'all', 'p' => '']) ?>"    class="status-tab <?= $view === 'all' ? 'active' : '' ?>"><i class="bi bi-eye"></i> All visits</a>
  <a href="<?= $url(['view' => 'unique', 'p' => '']) ?>" class="status-tab <?= $view === 'unique' ? 'active' : '' ?>"><i class="bi bi-person-check"></i> Unique visitors</a>
  <span style="flex:1"></span>
  <?php foreach (['all' => 'All time', 'today' => 'Today', '7d' => '7 days', '30d' => '30 days'] as $k => $label): ?>
    <a href="<?= $url(['period' => $k, 'p' => '']) ?>" class="status-tab <?= $period === $k ? 'active' : '' ?>"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:16px;">
  <form method="get" action="<?= base_url('admin/visits') ?>" style="display:flex;gap:8px;align-items:center;">
    <?php foreach ($filters as $k => $v): if ($k === 'source') continue; ?>
      <input type="hidden" name="<?= esc($k, 'attr') ?>" value="<?= esc($v, 'attr') ?>">
    <?php endforeach; ?>
    <select name="source" class="src-select" onchange="this.form.submit()">
      <option value="">All sources</option>
      <?php foreach ($sources as $s): ?>
        <option value="<?= esc($s['source'], 'attr') ?>" <?= $source === $s['source'] ? 'selected' : '' ?>><?= esc($s['source']) ?> (<?= (int) $s['vizite'] ?>)</option>
      <?php endforeach; ?>
    </select>
  </form>
  <div>
    <?php if ($source !== ''): ?><a class="filter-chip" href="<?= $url(['source' => '', 'p' => '']) ?>">Source: <?= esc($source) ?> <i class="bi bi-x"></i></a><?php endif; ?>
    <?php if ($page !== ''): ?><a class="filter-chip" href="<?= $url(['page' => '', 'p' => '']) ?>">Page: <?= esc($page) ?> <i class="bi bi-x"></i></a><?php endif; ?>
    <?php if ($visitor !== ''): ?><a class="filter-chip" href="<?= $url(['visitor' => '', 'p' => '']) ?>">Visitor: #<?= esc(substr($visitor, 0, 8)) ?> <i class="bi bi-x"></i></a><?php endif; ?>
  </div>
</div>

<div class="aits-card">
  <div class="aits-card-header">
    <span class="aits-card-title"><?= $view === 'unique' ? 'Unique visitors' : 'Visits' ?> <span style="font-weight:400;color:var(--text-muted);font-size:12px;">· <?= number_format($total) ?> results</span></span>
  </div>
  <div style="overflow-x:auto;">
  <table class="aits-table">
    <?php if ($view === 'unique'): ?>
      <thead><tr><th>Visitor</th><th>Visits</th><th>Pages</th><th>First seen</th><th>Last seen</th><th>Device</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><a class="visitor-link" href="<?= $url(['visitor' => $r['ip_hash'], 'view' => 'all', 'p' => '']) ?>" title="See all visits of this visitor">#<?= esc(substr($r['ip_hash'], 0, 8)) ?></a></td>
            <td style="font-weight:600;"><?= (int) $r['vizite'] ?></td>
            <td><?= (int) $r['pagini'] ?></td>
            <td style="white-space:nowrap;color:var(--text-muted);"><?= esc(date('M d, Y H:i', strtotime($r['first_seen']))) ?></td>
            <td style="white-space:nowrap;"><?= esc(date('M d, Y H:i', strtotime($r['last_seen']))) ?></td>
            <td style="font-size:12px;color:var(--text-muted);"><?= esc($r['device']) ?></td>
            <td style="text-align:right;"><button type="button" class="btn btn-sm btn-outline-danger js-delete" title="Delete all visits of this visitor"
                    data-action="<?= base_url('admin/visits/delete-visitor/' . $r['ip_hash']) ?>"
                    data-label="<?= esc('all ' . (int) $r['vizite'] . ' visits of visitor #' . substr($r['ip_hash'], 0, 8), 'attr') ?>"><i class="bi bi-trash"></i></button></td>
          </tr>
        <?php endforeach; ?>
    <?php else: ?>
      <thead><tr><th>When</th><th>Visitor</th><th>Page</th><th>Source</th><th>Referrer</th><th>Device</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td style="white-space:nowrap;color:var(--text-muted);"><?= esc(date('M d, Y H:i:s', strtotime($r['created_at']))) ?></td>
            <td><a class="visitor-link" href="<?= $url(['visitor' => $r['ip_hash'], 'p' => '']) ?>" title="See all visits of this visitor">#<?= esc(substr($r['ip_hash'], 0, 8)) ?></a></td>
            <td style="font-family:var(--font-mono);font-size:12px;"><a class="cell-link" href="<?= $url(['page' => $r['page'], 'p' => '']) ?>"><?= esc($r['page']) ?></a></td>
            <td style="font-weight:500;">
              <?php if ($r['source'] === 'Internal'): ?>
                <span style="color:var(--text-muted);font-weight:400;">Internal</span>
              <?php else: ?>
                <a class="cell-link" href="<?= $url(['source' => $r['source'], 'p' => '']) ?>"><?= esc($r['source']) ?></a>
              <?php endif; ?>
            </td>
            <td style="font-size:12px;color:var(--text-muted);word-break:break-all;max-width:320px;">
              <?php if ($r['referrer'] && preg_match('#^https?://#i', $r['referrer'])): ?>
                <a href="<?= esc($r['referrer'], 'attr') ?>" target="_blank" rel="noopener noreferrer nofollow" style="color:inherit;"><?= esc(mb_strimwidth($r['referrer'], 0, 70, '…')) ?></a>
              <?php elseif ($r['referrer']): ?>
                <?= esc(mb_strimwidth($r['referrer'], 0, 70, '…')) ?>
              <?php else: ?>—<?php endif; ?>
            </td>
            <td style="font-size:12px;color:var(--text-muted);white-space:nowrap;"><?= esc($r['device']) ?></td>
            <td style="text-align:right;"><button type="button" class="btn btn-sm btn-outline-danger js-delete" title="Delete this visit"
                    data-action="<?= base_url('admin/visits/delete/' . $r['id']) ?>"
                    data-label="<?= esc('this visit to ' . $r['page'], 'attr') ?>"><i class="bi bi-trash"></i></button></td>
          </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (empty($rows)): ?>
      <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:32px">No visits found for these filters</td></tr>
    <?php endif; ?>
      </tbody>
  </table>
  </div>
  <?php if ($pages > 1): ?>
    <div class="pager">
      <?php if ($p > 1): ?><a class="btn-aits btn-aits-ghost" style="padding:5px 12px;font-size:12px;" href="<?= $url(['p' => $p - 1]) ?>"><i class="bi bi-chevron-left"></i> Prev</a><?php endif; ?>
      <span>Page <?= $p ?> / <?= $pages ?></span>
      <?php if ($p < $pages): ?><a class="btn-aits btn-aits-ghost" style="padding:5px 12px;font-size:12px;" href="<?= $url(['p' => $p + 1]) ?>">Next <i class="bi bi-chevron-right"></i></a><?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?= view('admin/partials/delete_confirm') ?>

<?= $this->endSection() ?>
