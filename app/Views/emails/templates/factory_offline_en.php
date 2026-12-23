<?php
/**
 * Outreach — manufacturing companies, first email (EN).
 *
 * Every template in this folder sets $subject and prints the HTML body.
 * Vars (filled in by `php spark outreach:send`): $firstName, $company,
 * $senderName, $senderTitle, $senderPhone, $siteUrl, $contactUrl, $unsubscribeUrl.
 *
 * Deliberately plain: it should look like a personal email, no images or
 * banners, ~100 words — that is what gets replies and stays out of spam.
 */
$subject = 'ERP that keeps running offline';

$p = 'margin:0 0 14px;';
$a = 'color:#1a73e8;';
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:16px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.6;color:#222;">
<div style="max-width:600px;">
  <p style="<?= $p ?>">Hi <?= esc($firstName) ?>,</p>

  <p style="<?= $p ?>">When the internet drops at <?= esc($company) ?>, does your production and stock data stop with it?</p>

  <p style="<?= $p ?>">We build <a href="<?= esc($siteUrl) ?>" style="<?= $a ?>"><strong>AitsAI</strong></a>, an ERP for invoicing, sales, stock, accounting and HR that installs on any PC and <strong>works fully offline</strong>. When the connection is back, it syncs automatically with your central company database. Your data stays on your own servers, not in someone else's cloud.</p>

  <p style="<?= $p ?>">We adapt it to the way you already work, for a monthly subscription, with no large upfront licence.</p>

  <p style="<?= $p ?>">Would a 15-minute call next week be worth it, to see if it fits <?= esc($company) ?>? Just reply to this email, or <a href="<?= esc($contactUrl) ?>" style="<?= $a ?>">pick a time here</a>.</p>

  <p style="margin:0 0 24px;">
    Best regards,<br>
    <strong><?= esc($senderName) ?></strong><br>
    <?= esc($senderTitle) ?>, Alin IT Services<br>
    <?= esc($senderPhone) ?> · <a href="<?= esc($siteUrl) ?>" style="<?= $a ?>">alinitservices.com</a>
  </p>

  <p style="margin:0;font-size:12px;color:#888;">
    Alin IT Services, Romania. You received this because <?= esc($company) ?> works in manufacturing.
    Not relevant? Reply "no" or <a href="<?= esc($unsubscribeUrl) ?>" style="color:#888;">unsubscribe</a> and I won't write again.
  </p>
</div>
</body>
</html>
