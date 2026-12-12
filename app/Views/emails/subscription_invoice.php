<?php
/**
 * Sent when the customer agrees to the order: the invoice for the chosen
 * modules and the total to pay.
 * Vars: name, invoice (Subscriptions::subscribe() result), issued, due, from, to, link.
 */
$logoUrl = base_url('public/assets/images/logo.png');
$money   = static fn ($v) => '$' . number_format((float) $v, 2);
$months  = (int) $invoice['months'];
$td      = 'padding:10px 8px;border-bottom:1px solid #eef1f7;font-size:13px;color:#374151;';
$th      = 'padding:8px;border-bottom:2px solid #e5eaf5;font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.4px;';
$unpriced = false;
?>
<!DOCTYPE html>
<html lang="<?= esc(service('request')->getLocale()) ?>">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f0f2f5;font-family:Helvetica,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f0f2f5;padding:40px 16px;">
<tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
  <tr><td style="background:#0f3d5c;border-radius:14px 14px 0 0;padding:24px 36px;text-align:center;">
    <img src="<?= $logoUrl ?>" alt="AITS — Alin IT Services" style="height:44px;width:auto;display:inline-block;background:#fff;padding:8px 16px;border-radius:10px;">
  </td></tr>
  <tr><td style="background:#fff;padding:32px 32px 28px;border-left:1px solid #e5eaf5;border-right:1px solid #e5eaf5;">
    <h1 style="margin:0 0 12px;font-size:21px;font-weight:700;color:#111827;"><?= lang('Customer.mail_inv_heading') ?></h1>
    <p style="margin:0 0 22px;font-size:14px;color:#374151;line-height:1.7;"><?= esc(lang('Customer.mail_inv_intro', [$name])) ?></p>

    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8faff;border:1px solid #e5eaf5;border-radius:10px;margin-bottom:22px;">
      <tr>
        <td style="padding:12px 16px;font-size:12px;color:#6b7280;"><?= lang('Customer.mail_inv_number') ?><br><strong style="font-size:15px;color:#111827;"><?= esc($invoice['number']) ?></strong></td>
        <td style="padding:12px 16px;font-size:12px;color:#6b7280;"><?= lang('Customer.mail_inv_issued') ?><br><strong style="font-size:14px;color:#111827;"><?= esc($issued) ?></strong></td>
        <td style="padding:12px 16px;font-size:12px;color:#6b7280;"><?= lang('Customer.mail_inv_due') ?><br><strong style="font-size:14px;color:#b45309;"><?= esc($due) ?></strong></td>
      </tr>
      <tr>
        <td colspan="3" style="padding:0 16px 12px;font-size:12px;color:#6b7280;"><?= lang('Customer.mail_inv_period') ?>: <strong style="color:#111827;"><?= esc($from) ?> – <?= esc($to) ?></strong>
          (<?= $months === 1 ? lang('Customer.subs_1month') : lang('Customer.subs_months', [$months]) ?>)</td>
      </tr>
    </table>

    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:8px;">
      <tr>
        <th align="left" style="<?= $th ?>"><?= lang('Customer.mail_inv_module') ?></th>
        <th align="right" style="<?= $th ?>"><?= lang('Customer.mail_inv_price') ?></th>
        <th align="center" style="<?= $th ?>"><?= lang('Customer.mail_inv_months') ?></th>
        <th align="right" style="<?= $th ?>"><?= lang('Customer.mail_inv_amount') ?></th>
      </tr>
      <?php foreach ($invoice['modules'] as $m): $priced = (float) $m['price'] > 0; $unpriced = $unpriced || ! $priced; ?>
      <tr>
        <td style="<?= $td ?>font-weight:600;color:#111827;"><?= esc($m['label'] ?? $m['name']) ?></td>
        <td align="right" style="<?= $td ?>"><?= $priced ? $money($m['price']) : '<span style="color:#9ca3af;">' . esc(lang('Customer.subs_price_soon')) . '</span>' ?></td>
        <td align="center" style="<?= $td ?>"><?= $months ?></td>
        <td align="right" style="<?= $td ?>font-weight:600;"><?= $priced ? $money((float) $m['price'] * $months) : '—' ?></td>
      </tr>
      <?php endforeach; ?>
      <tr>
        <td colspan="3" align="right" style="padding:14px 8px 4px;font-size:14px;font-weight:700;color:#111827;"><?= lang('Customer.mail_inv_total') ?></td>
        <td align="right" style="padding:14px 8px 4px;font-size:20px;font-weight:700;color:#2898D0;white-space:nowrap;"><?= $money($invoice['total']) ?></td>
      </tr>
    </table>

    <?php if ($unpriced): ?>
    <p style="margin:6px 0 0;font-size:12px;color:#92400e;background:#fef3c7;border-radius:8px;padding:8px 12px;"><?= esc(lang('Customer.subs_unpriced_note')) ?></p>
    <?php endif; ?>

    <div style="text-align:center;margin:26px 0 6px;">
      <a href="<?= esc($link, 'attr') ?>" style="display:inline-block;background:#2898D0;color:#fff;text-decoration:none;padding:13px 32px;border-radius:8px;font-size:15px;font-weight:700;"><?= lang('Customer.mail_inv_button') ?></a>
    </div>
  </td></tr>
  <tr><td style="background:#f8faff;border:1px solid #e5eaf5;border-top:none;border-radius:0 0 14px 14px;padding:18px 32px;text-align:center;">
    <p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.6;"><?= esc(lang('Customer.mail_inv_note')) ?><br>
    &copy; <?= date('Y') ?> AITS — <a href="https://alinitservices.com" style="color:#2898D0;text-decoration:none;">alinitservices.com</a></p>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
