<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'products'; ?>

<?= $this->section('content') ?>

<style>
  .badge-active   { background:#d1fae5;color:#065f46; }
  .badge-inactive { background:#fee2e2;color:#991b1b; }
  .status-tabs { display:flex;gap:4px;background:var(--card-bg);border:1px solid var(--card-border);border-radius:12px;padding:6px;margin-bottom:16px; }
  .status-tab { padding:8px 16px;border-radius:8px;font-size:13px;font-weight:500;color:var(--text-muted);text-decoration:none;display:flex;align-items:center;gap:6px;transition:all .15s; }
  .status-tab:hover { background:rgba(255,255,255,.06);color:var(--text-primary); }
  .status-tab.active { background:var(--brand-accent);color:#fff; }
  .status-tab .count { background:rgba(0,0,0,.15);border-radius:20px;padding:1px 8px;font-size:11px; }
  .status-tab.active .count { background:rgba(255,255,255,.25); }
</style>

<div class="page-header">
  <div>
    <div class="page-title">Products</div>
  </div>
  <a href="<?= base_url('admin/products/create') ?>" class="btn-aits btn-aits-primary">
    <i class="bi bi-plus-circle"></i> Add Product
  </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-dismissible fade show d-flex align-items-center gap-3 mb-4"
       style="background:#2898D0;border:none;border-radius:10px;color:#fff;font-size:14px;padding:14px 20px;">
    <i class="bi bi-check-circle-fill" style="font-size:18px;"></i>
    <span><?= session()->getFlashdata('success') ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" style="filter:brightness(0) invert(1);"></button>
  </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-dismissible fade show d-flex align-items-center gap-3 mb-4"
       style="background:#dc2626;border:none;border-radius:10px;color:#fff;font-size:14px;padding:14px 20px;">
    <i class="bi bi-exclamation-circle-fill" style="font-size:18px;"></i>
    <span><?= session()->getFlashdata('error') ?></span>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" style="filter:brightness(0) invert(1);"></button>
  </div>
<?php endif; ?>

<?php
  $qs = $search ? '&search=' . urlencode($search) : '';
  $fq = $featured === 'featured' ? '&featured=featured' : '';
?>
<div class="status-tabs">
  <a href="<?= base_url('admin/products?' . ltrim($qs, '&')) ?>"            class="status-tab <?= ($status === 'all' && $featured !== 'featured') ? 'active' : '' ?>">All <span class="count"><?= $counts['all'] ?></span></a>
  <a href="<?= base_url('admin/products?status=active' . $qs . $fq) ?>"           class="status-tab <?= $status === 'active'   ? 'active' : '' ?>">Active <span class="count"><?= $counts['active'] ?></span></a>
  <a href="<?= base_url('admin/products?status=inactive' . $qs . $fq) ?>"         class="status-tab <?= $status === 'inactive' ? 'active' : '' ?>">Inactive <span class="count"><?= $counts['inactive'] ?></span></a>
  <a href="<?= base_url('admin/products?featured=featured' . ($status !== 'all' ? '&status=' . esc($status) : '') . $qs) ?>" class="status-tab <?= $featured === 'featured' ? 'active' : '' ?>">⭐ Featured <span class="count"><?= $counts['featured'] ?></span></a>
</div>

<div class="card border-0 shadow-sm rounded-3 mb-4">
  <div class="card-body p-3">
    <form method="GET" action="<?= base_url('admin/products') ?>">
      <?php if ($status !== 'all'): ?>
        <input type="hidden" name="status" value="<?= esc($status) ?>">
      <?php endif; ?>
      <?php if ($featured === 'featured'): ?>
        <input type="hidden" name="featured" value="featured">
      <?php endif; ?>
      <div class="input-group">
        <span class="input-group-text bg-white border-end-0">
          <i class="bi bi-search text-muted"></i>
        </span>
        <input type="text" name="search" class="form-control border-start-0"
               placeholder="Search by name or slug..."
               value="<?= esc($search) ?>">
        <?php if ($search || $status !== 'all' || $featured !== 'all'): ?>
          <a href="<?= base_url('admin/products') ?>" class="btn btn-outline-secondary">Clear</a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Search</button>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
  <div class="card-body p-0">
    <?php if (empty($products)): ?>
      <div class="text-center py-5 text-muted">
        <i class="bi bi-box-seam" style="font-size:40px;"></i>
        <p class="mt-3">No products yet. <a href="<?= base_url('admin/products/create') ?>">Add your first product</a>.</p>
      </div>
    <?php else: ?>
    <table class="table table-hover mb-0">
      <thead style="background:#f8faff;font-size:12px;color:#6b7280;">
        <tr>
          <th class="ps-4 py-3">Product</th>
          <th>Price</th>
          <th>Featured</th>
          <th>Status</th>
          <th>Sort</th>
          <th>Created by</th>
          <th></th>
        </tr>
      </thead>
      <tbody style="font-size:14px;">
        <?php foreach ($products as $product): ?>
        <tr>
          <td class="ps-4">
            <div style="display:flex;align-items:center;gap:12px;">
              <div style="width:38px;height:38px;background:<?= esc($product['color'] ?? '#2898D0') ?>;border-radius:9px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px;">
                <i class="bi <?= esc($product['icon'] ?? 'bi-box-seam') ?>"></i>
              </div>
              <div>
                <div style="font-weight:600;"><?= esc($product['name']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);"><?= esc($product['slug']) ?></div>
              </div>
            </div>
          </td>
          <td style="font-weight:700;color:#2898D0;">
            $<?= number_format($product['price'], 2) ?>
            <span style="font-size:12px;color:var(--text-muted);font-weight:400;">/ <?= esc($product['price_label'] ?? 'month') ?></span>
          </td>
          <td>
            <?php if ($product['is_featured']): ?>
              <span class="badge rounded-pill" style="background:#fef3c7;color:#92400e;">⭐ Featured</span>
            <?php else: ?>
              <span style="color:#9ca3af;font-size:13px;">—</span>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge badge-<?= $product['is_active'] ? 'active' : 'inactive' ?> rounded-pill px-3">
              <?= $product['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
          </td>
          <td style="color:var(--text-muted);"><?= $product['sort_order'] ?></td>
          <td style="font-size:13px;color:var(--text-muted);"><?= esc($product['member_name'] ?? '—') ?: '—' ?></td>
          <td>
            <div class="d-flex gap-2">
              <a href="<?= base_url('admin/products/edit/' . $product['id']) ?>" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-pencil"></i>
              </a>
              <button type="button" class="btn btn-sm btn-outline-danger btn-delete"
                      data-action="<?= base_url('admin/products/delete/' . $product['id']) ?>"
                      data-label="<?= esc($product['name']) ?>">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?= $this->include('admin/partials/delete_modal') ?>

<script>
  document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('deleteForm').action = btn.dataset.action;
      document.getElementById('deleteLabel').textContent = btn.dataset.label;
      new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
  });
</script>

<?= $this->endSection() ?>
