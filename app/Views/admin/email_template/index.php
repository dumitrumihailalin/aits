<?= $this->extend('layouts/admin') ?>

<?php $activeNav = 'email_template'; ?>

<?= $this->section('content') ?>

<div class="page-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
  <div>
    <div class="page-title">Email template</div>
    <div style="font-size:13px;color:var(--text-muted);">AITS presentation with every AitsAI module, in the client's language.</div>
  </div>
  <a href="<?= base_url('admin/email-template/preview?locale=' . $locale) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i> Open HTML</a>
</div>

<?php if (session()->getFlashdata('success')): ?>
  <div class="alert alert-success mb-3" style="border-radius:10px;font-size:14px;"><i class="bi bi-check-circle-fill me-2"></i><?= session()->getFlashdata('success') ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="alert alert-danger mb-3" style="border-radius:10px;font-size:14px;"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= session()->getFlashdata('error') ?></div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm rounded-3">
      <div class="card-body p-4">
        <form method="POST" action="<?= base_url('admin/email-template/send') ?>" id="sendForm">
          <?= csrf_field() ?>
          <label class="form-label" style="font-size:13px;font-weight:600;">Language</label>
          <select name="locale" id="localeSelect" class="form-select mb-3">
            <?php foreach ($locales as $l): ?>
              <option value="<?= $l ?>" <?= $l === $locale ? 'selected' : '' ?>><?= strtoupper($l) ?></option>
            <?php endforeach; ?>
          </select>

          <label class="form-label" style="font-size:13px;font-weight:600;">Recipient name <span class="text-muted fw-normal">(optional)</span></label>
          <input type="text" name="name" id="nameInput" class="form-control mb-3" maxlength="100" value="<?= esc(old('name') ?? '', 'attr') ?>" placeholder="Maria">

          <label class="form-label" style="font-size:13px;font-weight:600;">Send to</label>
          <textarea name="recipients" class="form-control mb-1" rows="4" placeholder="client@firma.ro, alt@firma.it"><?= esc(old('recipients') ?? '') ?></textarea>
          <div class="form-text mb-3">Up to 20 addresses, separated by comma or new line. Each one gets its own email.</div>

          <button type="submit" class="btn btn-primary w-100" onclick="return confirm('Send the presentation email now?');"><i class="bi bi-send"></i> Send</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
      <iframe id="preview" src="<?= base_url('admin/email-template/preview?locale=' . $locale) ?>" style="width:100%;height:1100px;border:0;background:#eef2f7;" title="Email preview"></iframe>
    </div>
  </div>
</div>

<script>
  (function () {
    var base = <?= json_encode(base_url('admin/email-template/preview')) ?>;
    var sel = document.getElementById('localeSelect'), nm = document.getElementById('nameInput'), fr = document.getElementById('preview'), t;
    function refresh() { fr.src = base + '?locale=' + encodeURIComponent(sel.value) + '&name=' + encodeURIComponent(nm.value); }
    sel.addEventListener('change', refresh);
    nm.addEventListener('input', function () { clearTimeout(t); t = setTimeout(refresh, 500); });
  })();
</script>

<?= $this->endSection() ?>
