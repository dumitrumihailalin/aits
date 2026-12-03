<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'members'; ?>
<?php $isEdit = $member !== null; ?>
<?php $breadcrumb = $isEdit ? 'Edit Member' : 'Add Member'; ?>

<?= $this->section('content') ?>

<div class="page-header">
  <div style="display:flex;align-items:center;gap:10px;">
    <a href="<?= base_url('admin/members') ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
    <div class="page-title"><?= $isEdit ? 'Edit Member' : 'Add Member' ?></div>
  </div>
</div>

<?= view('admin/partials/flash') ?>

<div class="row justify-content-center">
  <div class="col-lg-7">
    <div class="card border-0 shadow-sm rounded-3">
      <div class="card-body p-4">
        <form action="<?= base_url($isEdit ? 'admin/members/update/' . $member['id'] : 'admin/members/store') ?>" method="POST" autocomplete="off">
          <?= csrf_field() ?>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:14px;">Name</label>
              <input type="text" name="name" class="form-control" required value="<?= esc(old('name', $member['name'] ?? '')) ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:14px;">Phone <span class="text-muted fw-normal">(optional)</span></label>
              <input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $member['phone'] ?? '')) ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">Email (login)</label>
            <input type="email" name="email" class="form-control" required value="<?= esc(old('email', $member['email'] ?? '')) ?>">
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold" style="font-size:14px;">
              Password <?php if ($isEdit): ?><span class="text-muted fw-normal">(leave empty to keep the current one)</span><?php endif; ?>
            </label>
            <input type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
            <div class="form-text">At least 8 characters.</div>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-6">
              <label class="form-label fw-semibold" style="font-size:14px;">Role</label>
              <?php $role = old('role', $member['role'] ?? 'member'); ?>
              <select name="role" class="form-select">
                <option value="member" <?= $role === 'member' ? 'selected' : '' ?>>Member — products, features, invoices</option>
                <option value="admin"  <?= $role === 'admin' ? 'selected' : '' ?>>Admin — full access</option>
              </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
              <?php $active = old('is_active', $isEdit ? (string) ($member['is_active'] ?? 1) : '1'); ?>
              <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive" <?= $active ? 'checked' : '' ?>>
                <label class="form-check-label" for="isActive">Active (can log in)</label>
              </div>
            </div>
          </div>

          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= $isEdit ? 'Save' : 'Create Member' ?></button>
            <a href="<?= base_url('admin/members') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?= $this->endSection() ?>
