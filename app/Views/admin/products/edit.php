<?= $this->extend('layouts/admin') ?>

<?php $activeNav  = 'products'; ?>
<?php $breadcrumb = 'Edit Product'; ?>

<?= $this->section('content') ?>

<style>
  .icon-preview { width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;color:#fff; }
</style>

<div class="page-header">
  <div style="display:flex;align-items:center;gap:10px;">
    <a href="<?= base_url('admin/products') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <div class="page-title">Edit — <?= esc($product['name']) ?></div>
  </div>
</div>

<?php if (session()->getFlashdata('errors')): ?>
  <div class="alert alert-danger mb-4">
    <ul class="mb-0">
      <?php foreach (session()->getFlashdata('errors') as $e): ?>
        <li><?= esc($e) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<form action="<?= base_url('admin/products/update/' . $product['id']) ?>" method="POST">
  <?= csrf_field() ?>

  <div class="row g-4">

    <div class="col-lg-8">
      <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-4">
          <h5 style="font-weight:700;margin-bottom:20px;">Product Information</h5>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Product Name</label>
            <input type="text" name="name" class="form-control" value="<?= old('name', $product['name']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Short Description</label>
            <input type="text" name="short_description" class="form-control"
                   value="<?= old('short_description', $product['short_description'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Full Description</label>
            <textarea name="description" class="form-control" rows="5"><?= old('description', $product['description'] ?? '') ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">YouTube URL <span class="text-muted fw-normal">(optional)</span></label>
            <input type="url" name="youtube_url" class="form-control"
                   value="<?= old('youtube_url', $product['youtube_url'] ?? '') ?>">
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-4">
          <h5 style="font-weight:700;margin-bottom:20px;">Pricing</h5>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:14px;">Price</label>
              <div class="input-group">
                <span class="input-group-text">$</span>
                <input type="number" name="price" class="form-control" step="0.01" min="0"
                       value="<?= old('price', $product['price']) ?>" required>
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:14px;">Price Label</label>
              <select name="price_label" class="form-select">
                <option value="month" <?= old('price_label', $product['price_label']) === 'month' ? 'selected' : '' ?>>/ month</option>
                <option value="year"  <?= old('price_label', $product['price_label']) === 'year'  ? 'selected' : '' ?>>/ year</option>
                <option value="once"  <?= old('price_label', $product['price_label']) === 'once'  ? 'selected' : '' ?>>one time</option>
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">

      <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-4">
          <h5 style="font-weight:700;margin-bottom:20px;">Appearance</h5>
          <div class="d-flex align-items-center gap-3 mb-4">
            <div class="icon-preview" id="iconPreview" style="background:<?= esc($product['color'] ?? '#2898D0') ?>;">
              <i class="bi <?= esc($product['icon'] ?? 'bi-box-seam') ?>" id="iconEl"></i>
            </div>
            <div style="font-size:13px;color:var(--text-muted);">Live preview</div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Bootstrap Icon</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-grid"></i></span>
              <input type="text" name="icon" id="iconInput" class="form-control"
                     value="<?= old('icon', $product['icon'] ?? 'bi-box-seam') ?>">
            </div>
            <div class="form-text"><a href="https://icons.getbootstrap.com" target="_blank">Browse icons</a></div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Color</label>
            <div class="input-group">
              <input type="color" name="color" id="colorInput" class="form-control form-control-color"
                     value="<?= old('color', $product['color'] ?? '#2898D0') ?>">
              <input type="text" id="colorText" class="form-control"
                     value="<?= old('color', $product['color'] ?? '#2898D0') ?>" readonly>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-4">
          <h5 style="font-weight:700;margin-bottom:20px;">Settings</h5>
          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Sort Order</label>
            <input type="number" name="sort_order" class="form-control"
                   value="<?= old('sort_order', $product['sort_order'] ?? 0) ?>" min="0">
          </div>
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1"
                   <?= old('is_active', $product['is_active']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="isActive" style="font-size:14px;">Active</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_featured" id="isFeatured" value="1"
                   <?= old('is_featured', $product['is_featured']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="isFeatured" style="font-size:14px;">Featured</label>
          </div>
        </div>
      </div>

      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Update Product</button>
        <a href="<?= base_url('admin/products') ?>" class="btn btn-outline-secondary">Cancel</a>
        <hr class="my-1">
        <button type="button" class="btn btn-outline-danger btn-delete"
                data-action="<?= base_url('admin/products/delete/' . $product['id']) ?>"
                data-label="<?= esc($product['name']) ?>">
          <i class="bi bi-trash me-1"></i> Delete Product
        </button>
      </div>

    </div>
  </div>
</form>

<?= $this->include('admin/partials/delete_modal') ?>

<!-- ── Product Images ──────────────────────────────── -->
<div class="card border-0 shadow-sm rounded-3 mt-4">
  <div class="card-body p-4">
    <h5 style="font-weight:700;margin-bottom:20px;">Product Images</h5>

    <?php if (! empty($images)): ?>
    <div class="d-flex flex-wrap gap-3 mb-4">
      <?php foreach ($images as $img): ?>
      <div style="width:160px;">
        <div style="position:relative;border-radius:10px;overflow:hidden;aspect-ratio:1;background:#f1f5f9;">
          <img src="<?= base_url('uploads/products/' . $img['product_id'] . '/thumb/' . $img['filename']) ?>"
               style="width:100%;height:100%;object-fit:cover;"
               loading="lazy">
          <?php if ($img['is_primary']): ?>
          <div style="position:absolute;top:6px;left:6px;background:#2898D0;color:#fff;font-size:10px;padding:2px 8px;border-radius:20px;font-weight:600;">PRIMARY</div>
          <?php endif; ?>
        </div>
        <div class="d-flex gap-1 mt-2">
          <?php if (! $img['is_primary']): ?>
          <form action="<?= base_url('admin/products/images/primary/' . $img['id']) ?>" method="POST" class="flex-fill">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-primary w-100" style="font-size:11px;">Set Primary</button>
          </form>
          <?php else: ?>
          <span class="flex-fill"></span>
          <?php endif; ?>
          <form action="<?= base_url('admin/products/images/delete/' . $img['id']) ?>" method="POST">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-danger"
                    onclick="return confirm('Delete this image?')">
              <i class="bi bi-trash"></i>
            </button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p class="text-muted mb-4" style="font-size:14px;">No images yet. Upload the first one below.</p>
    <?php endif; ?>

    <form action="<?= base_url('admin/products/' . $product['id'] . '/images/upload') ?>"
          method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <label class="form-label fw-semibold" style="font-size:14px;">Upload Image</label>
      <div class="d-flex gap-2">
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="form-control" required>
        <button type="submit" class="btn btn-primary" style="white-space:nowrap;">
          <i class="bi bi-upload me-1"></i> Upload
        </button>
      </div>
      <div class="form-text">JPG, PNG, WebP — max 10 MB. Se generează automat thumb (300×300) și medium (800×800).</div>
    </form>
  </div>
</div>

<div class="mt-4">
  <?= view('admin/partials/history', ['history' => $history ?? [], 'creator' => $creator ?? null, 'createdAt' => $product['created_at'] ?? null]) ?>
</div>

<script>
  const iconInput  = document.getElementById('iconInput');
  const colorInput  = document.getElementById('colorInput');
  const colorText   = document.getElementById('colorText');
  const iconEl      = document.getElementById('iconEl');
  const iconPreview = document.getElementById('iconPreview');

  iconInput.addEventListener('input', () => { iconEl.className = 'bi ' + iconInput.value; });
  colorInput.addEventListener('input', () => {
    iconPreview.style.background = colorInput.value;
    colorText.value = colorInput.value;
  });

  document.querySelectorAll('.btn-delete').forEach(btn => {
    btn.addEventListener('click', () => {
      document.getElementById('deleteForm').action = btn.dataset.action;
      document.getElementById('deleteLabel').textContent = btn.dataset.label;
      new bootstrap.Modal(document.getElementById('deleteModal')).show();
    });
  });
</script>

<?= $this->endSection() ?>
