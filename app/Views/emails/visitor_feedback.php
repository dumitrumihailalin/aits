<?php
/**
 * Branded email sent to visitors: confirmation ("we received it, we'll get
 * back to you") and admin replies. All texts are already translated by the
 * caller into the visitor's language.
 *
 * Vars:
 *   locale     string   language of the email (html lang)
 *   heading    string   big title
 *   hello      string   greeting line ("Hello, Ana!")
 *   intro      string   HTML paragraph (already escaped)
 *   reply      ?string  admin reply text (plain, shown highlighted) — optional
 *   ref        ?string  reference label + number, e.g. "Reference number: #12" — optional
 *   summaryTitle ?string, rows array<label => value>, message ?string — what the visitor sent (optional)
 *   stepsTitle ?string, steps string[] — "what happens next" (optional)
 *   button     ?array{url: string, text: string} — optional call to action
 *   hint       ?string  small line under the content (e.g. "reply to this email")
 *   footer     string   why they received this email
 */
$logoUrl = base_url('public/assets/images/logo.png');
$rows  ??= [];
$steps ??= [];
?>
<!DOCTYPE html>
<html lang="<?= esc($locale ?? 'en') ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($heading) ?></title>
</head>
<body style="margin:0;padding:0;background:#eef2f7;font-family:Helvetica,Arial,sans-serif;color:#111827;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f7;padding:32px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">

  <!-- Header -->
  <tr><td style="background:#0b2540;background-image:linear-gradient(160deg,#0b2540,#12365a);border-radius:16px 16px 0 0;padding:28px 32px;text-align:center;">
    <img src="<?= $logoUrl ?>" alt="Alin IT Services" style="height:40px;width:auto;display:inline-block;background:#fff;padding:8px 14px;border-radius:10px;">
    <div style="margin-top:14px;font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#7dd3fc;font-weight:700;">AitsAI · Alin IT Services</div>
  </td></tr>

  <!-- Body -->
  <tr><td style="background:#ffffff;padding:34px 32px 10px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <h1 style="margin:0 0 6px;font-size:23px;line-height:1.3;color:#111827;"><?= esc($heading) ?></h1>
    <?php if (! empty($hello)): ?><p style="margin:0 0 14px;font-size:15px;font-weight:700;color:#2898D0;"><?= esc($hello) ?></p><?php endif; ?>
    <div style="font-size:15px;line-height:1.7;color:#374151;"><?= $intro ?></div>

    <?php if (! empty($reply)): ?>
    <div style="margin:22px 0 0;background:#e8f4fb;border-left:4px solid #2898D0;border-radius:10px;padding:18px 20px;font-size:15px;line-height:1.7;color:#0b2540;white-space:pre-wrap;"><?= esc($reply) ?></div>
    <?php endif; ?>

    <?php if (! empty($ref)): ?>
    <p style="margin:22px 0 0;display:inline-block;background:#f5f7fb;border:1px solid #e3e8f2;border-radius:999px;padding:6px 14px;font-size:13px;color:#374151;"><?= esc($ref) ?></p>
    <?php endif; ?>
  </td></tr>

  <?php if (! empty($summaryTitle) && ($rows || ! empty($message))): ?>
  <tr><td style="background:#ffffff;padding:20px 32px 6px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <div style="background:#f8faff;border:1px solid #e3e8f2;border-radius:12px;padding:18px 20px;">
      <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:10px;"><?= esc($summaryTitle) ?></div>
      <?php if ($rows): ?>
      <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6;margin-bottom:<?= empty($message) ? '0' : '10px' ?>;">
        <?php foreach ($rows as $label => $value): if ($value === null || $value === '') continue; ?>
        <tr><td style="padding:2px 14px 2px 0;color:#6b7280;vertical-align:top;white-space:nowrap;"><?= esc($label) ?></td><td style="padding:2px 0;color:#111827;font-weight:600;"><?= esc($value) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <?php endif; ?>
      <?php if (! empty($message)): ?>
      <div style="font-size:14px;line-height:1.7;color:#374151;white-space:pre-wrap;border-top:1px dashed #d6deeb;padding-top:10px;"><?= esc($message) ?></div>
      <?php endif; ?>
    </div>
  </td></tr>
  <?php endif; ?>

  <?php if ($steps): ?>
  <tr><td style="background:#ffffff;padding:20px 32px 0;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#6b7280;font-weight:700;margin-bottom:10px;"><?= esc($stepsTitle ?? '') ?></div>
    <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6;">
      <?php foreach ($steps as $i => $step): ?>
      <tr>
        <td style="vertical-align:top;padding:0 12px 10px 0;"><span style="display:inline-block;width:24px;height:24px;line-height:24px;border-radius:50%;background:#2898D0;color:#fff;font-size:12px;font-weight:700;text-align:center;"><?= $i + 1 ?></span></td>
        <td style="vertical-align:top;padding:2px 0 10px;color:#374151;"><?= esc($step) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </td></tr>
  <?php endif; ?>

  <tr><td style="background:#ffffff;padding:22px 32px 30px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <?php if (! empty($button['url'])): ?>
    <div style="text-align:center;margin:4px 0 18px;">
      <a href="<?= esc($button['url'], 'attr') ?>" style="display:inline-block;background:#2898D0;color:#ffffff;text-decoration:none;padding:14px 34px;border-radius:10px;font-size:15px;font-weight:700;"><?= esc($button['text']) ?></a>
    </div>
    <p style="margin:0 0 14px;font-size:12px;color:#6b7280;word-break:break-all;text-align:center;"><a href="<?= esc($button['url'], 'attr') ?>" style="color:#2898D0;"><?= esc($button['url']) ?></a></p>
    <?php endif; ?>
    <?php if (! empty($hint)): ?>
    <p style="margin:0;font-size:13px;color:#6b7280;line-height:1.6;">↩︎ <?= esc($hint) ?></p>
    <?php endif; ?>
    <p style="margin:18px 0 0;font-size:14px;color:#374151;">— Alin IT Services · <a href="mailto:support@alinitservices.com" style="color:#2898D0;text-decoration:none;">support@alinitservices.com</a></p>
  </td></tr>

  <!-- Footer -->
  <tr><td style="background:#f5f7fb;border:1px solid #e3e8f2;border-top:none;border-radius:0 0 16px 16px;padding:18px 32px;text-align:center;">
    <p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.6;"><?= esc($footer) ?><br>
    &copy; <?= date('Y') ?> AITS — <a href="https://alinitservices.com" style="color:#2898D0;text-decoration:none;">alinitservices.com</a></p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
