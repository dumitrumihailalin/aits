<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Resend Verification — AITS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet"/>
  <style>
    :root { --brand-accent:#2898D0; --body-bg:#f0f2f5; --card-bg:#ffffff; --card-border:#2898D0; --text-primary:#111827; --text-muted:#6b7280; }
    body { font-family:'DM Sans',sans-serif; background:var(--body-bg); color:var(--text-primary); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:24px; }
    .auth-card { background:var(--card-bg); border:1px solid var(--card-border); border-radius:14px; padding:40px 36px; width:100%; max-width:400px; box-shadow:0 8px 40px rgba(40,152,208,.15); }
    .brand-row { display:flex; align-items:center; gap:10px; margin-bottom:28px; }
    h1 { font-size:20px; font-weight:600; margin-bottom:6px; color:#111827; }
    p.sub { font-size:13px; color:#6b7280; margin-bottom:24px; }
    label { display:block; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.5px; color:#6b7280; margin-bottom:6px; }
    .input-wrap { position:relative; margin-bottom:16px; }
    .input-wrap i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:15px; }
    input { width:100%; background:#f8faff; border:1px solid #e5eaf5; border-radius:8px; padding:10px 13px 10px 38px; color:#111827; font-size:14px; font-family:'DM Sans',sans-serif; outline:none; transition:border-color .2s; }
    input:focus { border-color:#2898D0; background:#e8f0fe; }
    input::placeholder { color:#9ca3af; }
    .btn-submit { width:100%; background:#2898D0; color:#fff; border:none; border-radius:8px; padding:11px; font-size:14px; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; margin-top:8px; transition:background .2s; display:flex; align-items:center; justify-content:center; gap:8px; }
    .btn-submit:hover { background:#1C6A92; }
    .alert-success { background:#e8f0fe; border:1px solid #2898D0; color:#1C6A92; border-radius:8px; padding:10px 14px; font-size:13px; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
    .back-link { display:flex; align-items:center; gap:6px; justify-content:center; margin-top:20px; font-size:13px; color:#6b7280; text-decoration:none; transition:color .2s; }
    .back-link:hover { color:#2898D0; }
  </style>
</head>
<body>
<div class="auth-card">
  <div class="brand-row">
    <a href="<?= locale_url() ?>" style="display:block;text-decoration:none;">
      <img src="<?= base_url('/public/assets/images/logo.png') ?>" alt="alin it SERVICES" style="height:56px;width:auto;object-fit:contain;display:block;margin:0 auto;">
    </a>
  </div>
  <h1>Resend Verification</h1>
  <p class="sub">Enter your email and we'll send a new verification link.</p>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert-success">
      <i class="bi bi-check-circle-fill"></i>
      <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <form action="<?= base_url('resend-verification') ?>" method="POST">
    <?= csrf_field() ?>
    <label>Email Address</label>
    <div class="input-wrap">
      <i class="bi bi-envelope"></i>
      <input type="email" name="email" placeholder="your@email.com" required/>
    </div>
    <button type="submit" class="btn-submit">
      <i class="bi bi-send"></i> Resend Link
    </button>
  </form>

  <a href="<?= base_url('login') ?>" class="back-link">
    <i class="bi bi-arrow-left"></i> Back to login
  </a>
</div>
</body>
</html>
