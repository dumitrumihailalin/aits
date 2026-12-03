<?= $this->extend('layouts/admin') ?>

<?php $title     = 'Dashboard'; ?>
<?php $activeNav = 'dashboard'; ?>
<?php $breadcrumb = 'Dashboard'; ?>

<?= $this->section('content') ?>

<style>
  a.stat-link { color:inherit;text-decoration:none;cursor:pointer;transition:border-color .2s, transform .15s; }
  a.stat-link:hover { color:inherit;border-color:rgba(40,152,208,.6);transform:translateY(-2px); }
  .aits-table a.cell-link { color:inherit;text-decoration:none;border-bottom:1px dashed var(--text-muted); }
  .aits-table a.cell-link:hover { color:#2898D0;border-color:#2898D0; }
</style>

<div class="page-header">
  <div>
    <div class="page-title">Dashboard</div>
    <div class="page-subtitle">Welcome back, <?= esc(session()->get('admin_name') ?? 'Admin') ?></div>
  </div>
  <a href="<?= base_url('admin/products/create') ?>" class="btn-aits btn-aits-primary">
    <i class="bi bi-plus-lg"></i> New Product
  </a>
</div>

<!-- Stat cards -->
<div class="stat-grid">

  <a href="<?= base_url('admin/products') ?>" class="stat-card stat-link" title="View products">
    <div class="stat-icon blue"><i class="bi bi-box-seam-fill"></i></div>
    <div>
      <div class="stat-value"><?= $totalProducts ?></div>
      <div class="stat-label">Total Products</div>
      <?php if ($productsThisMonth > 0): ?>
        <div class="stat-delta up"><i class="bi bi-arrow-up-short"></i> <?= $productsThisMonth ?> this month</div>
      <?php else: ?>
        <div class="stat-delta" style="color:var(--text-muted);">No new this month</div>
      <?php endif; ?>
    </div>
  </a>

  <a href="<?= base_url('admin/customers') ?>" class="stat-card stat-link" title="View customers">
    <div class="stat-icon green"><i class="bi bi-people-fill"></i></div>
    <div>
      <div class="stat-value"><?= $totalCustomers ?></div>
      <div class="stat-label">Customers</div>
      <?php if ($customersThisMonth > 0): ?>
        <div class="stat-delta up"><i class="bi bi-arrow-up-short"></i> <?= $customersThisMonth ?> this month</div>
      <?php else: ?>
        <div class="stat-delta" style="color:var(--text-muted);">No new this month</div>
      <?php endif; ?>
    </div>
  </a>

  <a href="<?= base_url('admin/invoices?status=paid') ?>" class="stat-card stat-link" title="View paid invoices">
    <div class="stat-icon amber"><i class="bi bi-receipt-cutoff"></i></div>
    <div>
      <div class="stat-value">$<?= number_format($totalRevenue, 2) ?></div>
      <div class="stat-label">Total Revenue</div>
      <?php if ($revenueChange !== null): ?>
        <div class="stat-delta <?= $revenueChange >= 0 ? 'up' : 'down' ?>">
          <i class="bi bi-arrow-<?= $revenueChange >= 0 ? 'up' : 'down' ?>-short"></i>
          <?= abs($revenueChange) ?>% vs last month
        </div>
      <?php elseif ($revenueThisMonth > 0): ?>
        <div class="stat-delta up"><i class="bi bi-arrow-up-short"></i> $<?= number_format($revenueThisMonth, 2) ?> this month</div>
      <?php else: ?>
        <div class="stat-delta" style="color:var(--text-muted);">No revenue this month</div>
      <?php endif; ?>
    </div>
  </a>

  <a href="<?= base_url('admin/support') ?>" class="stat-card stat-link" title="View support tickets">
    <div class="stat-icon purple"><i class="bi bi-headset"></i></div>
    <div>
      <div class="stat-value"><?= $openTickets ?></div>
      <div class="stat-label">Open Tickets</div>
      <?php if ($openTickets > 0): ?>
        <div class="stat-delta down"><i class="bi bi-arrow-down-short"></i> needs attention</div>
      <?php else: ?>
        <div class="stat-delta up"><i class="bi bi-check-circle"></i> all clear</div>
      <?php endif; ?>
    </div>
  </a>

</div>

<!-- Visits -->
<?php if ($visitStats === null): ?>
<div class="aits-card" style="padding:16px;margin-bottom:24px;color:var(--text-muted);">
  <i class="bi bi-info-circle"></i> Visit counter not active yet: run <code>migrare_visits.sql</code> in phpMyAdmin.
</div>
<?php else: ?>
<div class="stat-grid">
  <a href="<?= base_url('admin/visits') ?>" class="stat-card stat-link" title="View all visits">
    <div class="stat-icon blue"><i class="bi bi-eye-fill"></i></div>
    <div><div class="stat-value"><?= number_format($visitStats['total']) ?></div><div class="stat-label">Total Visits</div></div>
  </a>
  <a href="<?= base_url('admin/visits?view=unique') ?>" class="stat-card stat-link" title="View unique visitors">
    <div class="stat-icon green"><i class="bi bi-person-check-fill"></i></div>
    <div><div class="stat-value"><?= number_format($visitStats['unici']) ?></div><div class="stat-label">Unique Visitors</div></div>
  </a>
  <a href="<?= base_url('admin/visits?period=today') ?>" class="stat-card stat-link" title="View today's visits">
    <div class="stat-icon amber"><i class="bi bi-calendar-day-fill"></i></div>
    <div><div class="stat-value"><?= number_format($visitStats['azi']) ?></div><div class="stat-label">Visits Today</div></div>
  </a>
  <a href="<?= base_url('admin/visits?view=unique&period=today') ?>" class="stat-card stat-link" title="View today's unique visitors">
    <div class="stat-icon purple"><i class="bi bi-person-fill"></i></div>
    <div><div class="stat-value"><?= number_format($visitStats['unici_azi']) ?></div><div class="stat-label">Unique Today</div></div>
  </a>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:24px;margin-bottom:24px;">
  <div class="aits-card" style="margin:0;">
    <div class="aits-card-header">
      <span class="aits-card-title">Traffic Sources <span style="font-weight:400;color:var(--text-muted);font-size:12px;">· last 30 days</span></span>
      <a href="<?= base_url('admin/visits?period=30d') ?>" class="btn-aits btn-aits-ghost" style="padding:5px 12px;font-size:12px;">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <table class="aits-table">
      <thead><tr><th>Source</th><th>Visits</th><th>Unique</th></tr></thead>
      <tbody>
        <?php if ($visitSources): foreach ($visitSources as $s): ?>
          <tr><td style="font-weight:500;"><a class="cell-link" href="<?= base_url('admin/visits?' . http_build_query(['source' => $s['source'], 'period' => '30d'])) ?>"><?= esc($s['source']) ?></a></td><td><?= (int) $s['vizite'] ?></td><td><?= (int) $s['unici'] ?></td></tr>
        <?php endforeach; else: ?>
          <tr><td colspan="3" style="text-align:center;color:var(--text-muted);padding:24px">No visits yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="aits-card" style="margin:0;">
    <div class="aits-card-header">
      <span class="aits-card-title">Top Pages</span>
      <a href="<?= base_url('admin/visits') ?>" class="btn-aits btn-aits-ghost" style="padding:5px 12px;font-size:12px;">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <table class="aits-table">
      <thead><tr><th>Page</th><th>Visits</th></tr></thead>
      <tbody>
        <?php if ($topPages): foreach ($topPages as $p): ?>
          <tr><td style="font-family:var(--font-mono);font-size:12px;word-break:break-all;"><a class="cell-link" href="<?= base_url('admin/visits?' . http_build_query(['page' => $p['page']])) ?>"><?= esc($p['page']) ?></a></td><td><?= (int) $p['vizite'] ?></td></tr>
        <?php endforeach; else: ?>
          <tr><td colspan="2" style="text-align:center;color:var(--text-muted);padding:24px">No visits yet</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="aits-card">
  <div class="aits-card-header">
    <span class="aits-card-title">Recent Visitors · where they came from</span>
    <a href="<?= base_url('admin/visits') ?>" class="btn-aits btn-aits-ghost" style="padding:5px 12px;font-size:12px;">View all <i class="bi bi-arrow-right"></i></a>
  </div>
  <table class="aits-table">
    <thead><tr><th>When</th><th>Visitor</th><th>Source</th><th>Landing page</th><th>Referrer</th></tr></thead>
    <tbody>
      <?php if ($recentVisits): foreach ($recentVisits as $v): ?>
        <tr>
          <td style="white-space:nowrap;color:var(--text-muted);"><?= esc(date('M d, H:i', strtotime($v['created_at']))) ?></td>
          <td><a class="cell-link" style="font-family:var(--font-mono);font-size:12px;" href="<?= base_url('admin/visits?visitor=' . $v['ip_hash']) ?>">#<?= esc(substr($v['ip_hash'], 0, 8)) ?></a></td>
          <td style="font-weight:500;"><a class="cell-link" href="<?= base_url('admin/visits?' . http_build_query(['source' => $v['source']])) ?>"><?= esc($v['source']) ?></a></td>
          <td style="font-family:var(--font-mono);font-size:12px;"><a class="cell-link" href="<?= base_url('admin/visits?' . http_build_query(['page' => $v['page']])) ?>"><?= esc($v['page']) ?></a></td>
          <td style="font-size:12px;color:var(--text-muted);word-break:break-all;"><?= $v['referrer'] ? esc(mb_strimwidth($v['referrer'], 0, 80, '…')) : '—' ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px">No visits yet</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<!-- Unpaid invoices -->
<div class="aits-card">
  <div class="aits-card-header">
    <span class="aits-card-title">
      Unpaid Invoices
      <?php if (!empty($recentInvoices)): ?>
        <span style="background:#fee2e2;color:#991b1b;border-radius:20px;padding:2px 10px;font-size:12px;font-weight:600;margin-left:8px;">
          <?= count($recentInvoices) ?>
        </span>
      <?php endif; ?>
    </span>
    <a href="<?= base_url('admin/invoices?status=unpaid') ?>" class="btn-aits btn-aits-ghost" style="padding:5px 12px;font-size:12px;">
      View all <i class="bi bi-arrow-right"></i>
    </a>
  </div>
  <table class="aits-table">
    <thead>
      <tr>
        <th>Invoice #</th>
        <th>Customer</th>
        <th>Amount</th>
        <th>Due Date</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($recentInvoices)): ?>
        <?php foreach ($recentInvoices as $inv): ?>
        <?php $overdue = $inv['due_date'] && strtotime($inv['due_date']) < time(); ?>
        <tr>
          <td style="font-family:var(--font-mono);font-weight:600;"><?= esc($inv['invoice_number']) ?></td>
          <td>
            <div style="font-weight:500;"><?= esc($inv['customer_name']) ?></div>
            <?php if ($inv['company_name']): ?>
              <div style="font-size:12px;color:var(--text-muted);"><?= esc($inv['company_name']) ?></div>
            <?php endif; ?>
          </td>
          <td style="font-weight:700;color:#2898D0;">$<?= number_format($inv['amount'], 2) ?></td>
          <td>
            <?php if ($inv['due_date']): ?>
              <span style="<?= $overdue ? 'color:#dc2626;font-weight:600;' : 'color:var(--text-muted);' ?>">
                <?= $overdue ? '⚠ ' : '' ?><?= date('M d, Y', strtotime($inv['due_date'])) ?>
              </span>
            <?php else: ?>
              <span style="color:var(--text-muted);">—</span>
            <?php endif; ?>
          </td>
          <td>
            <a href="<?= base_url('admin/invoices/' . $inv['id']) ?>" class="btn-aits btn-aits-ghost" style="padding:4px 10px;font-size:12px;">
              <i class="bi bi-eye"></i>
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr>
          <td colspan="5" style="text-align:center;color:var(--text-muted);padding:32px">
            <i class="bi bi-check-circle" style="font-size:24px;display:block;margin-bottom:8px;color:#10b981;"></i>
            All invoices are paid
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?= $this->endSection() ?>
