<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $title ?> — AITS</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet" />
  <style>
    :root {
      --brand-accent: #2898D0;
      --body-bg:      #f0f2f5;
      --card-bg:      #ffffff;
      --card-border:  #2898D0;
      --text-primary: #111827;
      --text-muted:   #6b7280;
      --input-bg:     #f8faff;
      --input-border: #e5eaf5;
      --input-focus:  #e8f0fe;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body {
      font-family: 'DM Sans', sans-serif;
      background: var(--body-bg);
      color: var(--text-primary);
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      padding: 32px 16px;
    }
    .auth-card {
      background: var(--card-bg);
      border: 1px solid var(--card-border);
      border-radius: 14px;
      padding: 40px 36px;
      width: 100%; max-width: 420px;
      box-shadow: 0 8px 40px rgba(40,152,208,.25);
    }
    .brand-row { display: flex; align-items: center; gap: 10px; margin-bottom: 28px; }
    .brand-icon {
      width: 36px; height: 36px;
      background: rgba(255,255,255,.2);
      border-radius: 9px; display: flex; align-items: center;
      justify-content: center; font-size: 18px; color: #fff;
    }
    .brand-name { font-size: 18px; font-weight: 600; color: #fff; }
    .brand-sub  { font-size: 11px; color: rgba(255,255,255,.6); letter-spacing: .8px; text-transform: uppercase; }
    h1 { font-size: 20px; font-weight: 600; margin-bottom: 4px; color: #111827; }
    p.sub { font-size: 13px; color: #6b7280; margin-bottom: 24px; }
    label {
      display: block; font-size: 11px; font-weight: 600;
      text-transform: uppercase; letter-spacing: .5px;
      color: #6b7280; margin-bottom: 6px;
    }
    .field { margin-bottom: 16px; }
    .input-wrap { position: relative; }
    .input-wrap > i {
      position: absolute; left: 12px; top: 50%;
      transform: translateY(-50%);
      color: #9ca3af; font-size: 15px;
      pointer-events: none; z-index: 1;
    }
    input {
      width: 100%;
      background: var(--input-bg);
      border: 1px solid var(--input-border);
      border-radius: 8px;
      padding: 10px 13px 10px 38px;
      color: #111827;
      font-size: 14px; font-family: 'DM Sans', sans-serif;
      outline: none; transition: border-color .2s, background .2s;
    }
    input:focus {
      border-color: #2898D0;
      background: var(--input-focus);
    }
    input::placeholder { color: #9ca3af; }
    .btn-submit {
      width: 100%; background: #2898D0; color: #fff;
      border: none; border-radius: 8px; padding: 12px;
      font-size: 14px; font-weight: 700; font-family: 'DM Sans', sans-serif;
      cursor: pointer; margin-top: 8px; transition: background .2s;
      display: flex; align-items: center; justify-content: center; gap: 8px;
    }
    .btn-submit:hover { background: #1C6A92; }
    .alert-error {
      background: #dc2626; border: none;
      color: #fff; border-radius: 8px; padding: 10px 14px;
      font-size: 13px; margin-bottom: 16px;
      display: flex; align-items: center; gap: 8px;
    }
    .alert-error strong { color: #fff; }
    .alert-success {
      background: #2898D0; border: 1px solid rgba(255,255,255,.3);
      color: #000; border-radius: 8px; padding: 10px 14px;
      font-size: 13px; margin-bottom: 16px;
      display: flex; align-items: center; gap: 8px;
    }
    .back-link {
      display: flex; align-items: center; gap: 6px; justify-content: center;
      margin-top: 20px; font-size: 13px; color: #6b7280;
      text-decoration: none; transition: color .2s;
    }
    .back-link:hover { color: #2898D0; }
  </style>
</head>
<body>
<div class="auth-card">

  <div class="brand-row">
    <a href="<?= locale_url() ?>" style="display:block;text-decoration:none;">
      <img src="<?= base_url('/public/assets/images/logo.png') ?>" alt="alin it SERVICES" style="height:56px;width:auto;object-fit:contain;display:block;margin:0 auto;">
    </a>
  </div>

  <h1>Forgot Password</h1>
  <p class="sub">Enter your email and we'll send you a password reset link.</p>

  <?php if (session()->getFlashdata('error')): ?>
    <div class="alert-error">
      <i class="bi bi-exclamation-triangle-fill"></i>
      <?= esc(session()->getFlashdata('error')) ?>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('success')): ?>
    <div class="alert-success">
      <i class="bi bi-check-circle-fill"></i>
      <?= esc(session()->getFlashdata('success')) ?>
    </div>
  <?php endif; ?>

  <?php if (session()->getFlashdata('errors')): ?>
    <div class="alert-error">
      <i class="bi bi-exclamation-triangle-fill" style="flex-shrink:0"></i>
      <div>
        <?php foreach (session()->getFlashdata('errors') as $err): ?>
          <div><?= esc($err) ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <form action="<?= base_url('forgot-password') ?>" method="POST">
    <?= csrf_field() ?>

    <div class="field">
      <label for="email">Email Address</label>
      <div class="input-wrap">
        <i class="bi bi-envelope"></i>
        <input type="email" id="email" name="email"
               placeholder="contact@company.com"
               value="<?= old('email') ?>" required />
      </div>
    </div>

    <button type="submit" class="btn-submit">
      <i class="bi bi-send"></i> Send Reset Link
    </button>
  </form>

  <a href="<?= base_url('login') ?>" class="back-link">
    <i class="bi bi-arrow-left"></i> Back to login
  </a>

</div>
</body>
</html>
