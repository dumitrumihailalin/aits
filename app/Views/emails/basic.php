<?php
/**
 * Simple branded email. Vars: heading, body (HTML, already escaped), link, button, note.
 */
$logoUrl = base_url('public/assets/images/logo.png');
?>
<!DOCTYPE html>
<html lang="<?= esc(service('request')->getLocale()) ?>">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f0f2f5;font-family:Helvetica,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f2f5;padding:40px 16px;">
<tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
  <tr><td style="background:#0f3d5c;border-radius:14px 14px 0 0;padding:24px 36px;text-align:center;">
    <img src="<?= $logoUrl ?>" alt="AITS — Alin IT Services" style="height:44px;width:auto;display:inline-block;background:#fff;padding:8px 16px;border-radius:10px;">
  </td></tr>
  <tr><td style="background:#fff;padding:36px;border-left:1px solid #e5eaf5;border-right:1px solid #e5eaf5;">
    <h1 style="margin:0 0 14px;font-size:21px;font-weight:700;color:#111827;"><?= esc($heading) ?></h1>
    <div style="margin:0 0 26px;font-size:14px;color:#374151;line-height:1.7;"><?= $body ?></div>
    <?php if (! empty($link)): ?>
    <div style="text-align:center;margin-bottom:26px;">
      <a href="<?= esc($link, 'attr') ?>" style="display:inline-block;background:#2898D0;color:#fff;text-decoration:none;padding:14px 34px;border-radius:8px;font-size:15px;font-weight:700;"><?= esc($button) ?></a>
    </div>
    <div style="background:#f8faff;border:1px solid #e5eaf5;border-radius:10px;padding:12px 16px;">
      <a href="<?= esc($link, 'attr') ?>" style="font-size:12px;color:#2898D0;word-break:break-all;"><?= esc($link) ?></a>
    </div>
    <?php endif; ?>
  </td></tr>
  <tr><td style="background:#f8faff;border:1px solid #e5eaf5;border-top:none;border-radius:0 0 14px 14px;padding:18px 36px;text-align:center;">
    <p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.6;"><?= $note ?? '' ?><br>
    &copy; <?= date('Y') ?> AITS — <a href="https://alinitservices.com" style="color:#2898D0;text-decoration:none;">alinitservices.com</a></p>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
