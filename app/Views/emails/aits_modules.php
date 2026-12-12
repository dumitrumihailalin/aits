<?php
/**
 * Client presentation email: who AITS is, why AitsAI, every module of the
 * package and a button to request an offer. Texts come from
 * Language/{locale}/Campaign.php and Landing.php, so it exists in every
 * site language.
 *
 * Vars: locale string, name ?string (recipient's name, optional)
 */
use App\Models\ContactRequestModel;

$loc     = $locale ?? 'en';
$L       = static fn (string $key, array $args = []) => lang($key, $args, $loc);
$logoUrl = base_url('public/assets/images/logo.png');
$ctaUrl  = base_url($loc . '?utm_source=email&utm_medium=email&utm_campaign=presentation#request');
$modules = array_keys(ContactRequestModel::MODULES);
$points  = [$L('Landing.hero_point1'), $L('Landing.hero_point2'), $L('Landing.hero_point3')];
?>
<!DOCTYPE html>
<html lang="<?= esc($loc) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($L('Campaign.subject')) ?></title>
</head>
<body style="margin:0;padding:0;background:#eef2f7;font-family:Helvetica,Arial,sans-serif;color:#111827;">
<div style="display:none;max-height:0;overflow:hidden;"><?= esc($L('Landing.mod_subtitle')) ?></div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef2f7;padding:32px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;">

  <!-- Header -->
  <tr><td style="background:#0b2540;background-image:linear-gradient(160deg,#0b2540,#12365a);border-radius:16px 16px 0 0;padding:34px 32px 30px;text-align:center;">
    <img src="<?= $logoUrl ?>" alt="Alin IT Services" style="height:42px;width:auto;display:inline-block;background:#fff;padding:8px 14px;border-radius:10px;">
    <div style="margin-top:16px;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;color:#7dd3fc;font-weight:700;"><?= esc($L('Landing.mod_tag')) ?></div>
    <h1 style="margin:10px 0 0;font-size:25px;line-height:1.3;color:#ffffff;"><?= esc($L('Landing.hero_title')) ?> <span style="color:#7dd3fc;"><?= esc($L('Landing.hero_title_accent')) ?></span></h1>
  </td></tr>

  <!-- Intro -->
  <tr><td style="background:#ffffff;padding:32px 32px 8px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <p style="margin:0 0 12px;font-size:16px;font-weight:700;color:#2898D0;"><?= esc(! empty($name) ? $L('Campaign.hello_name', [$name]) : $L('Campaign.hello')) ?></p>
    <p style="margin:0;font-size:15px;line-height:1.7;color:#374151;"><?= esc($L('Campaign.intro')) ?></p>
  </td></tr>

  <!-- Why -->
  <tr><td style="background:#ffffff;padding:22px 32px 6px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <div style="background:#e8f4fb;border-radius:12px;padding:16px 20px;">
      <div style="font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#0b2540;font-weight:700;margin-bottom:8px;"><?= esc($L('Campaign.why_title')) ?></div>
      <?php foreach ($points as $p): ?>
      <div style="font-size:14px;line-height:1.8;color:#0b2540;"><span style="color:#2898D0;font-weight:700;">✓</span>&nbsp; <?= esc($p) ?></div>
      <?php endforeach; ?>
    </div>
  </td></tr>

  <!-- Modules -->
  <tr><td style="background:#ffffff;padding:24px 32px 4px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;">
    <h2 style="margin:0 0 6px;font-size:19px;line-height:1.35;color:#111827;"><?= esc($L('Landing.mod_title')) ?></h2>
    <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#6b7280;"><?= esc($L('Campaign.modules_intro')) ?></p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
      <?php foreach (array_chunk($modules, 2) as $pair): ?>
      <tr>
        <?php foreach ($pair as $i => $m): ?>
        <td width="50%" valign="top" style="padding:0 <?= $i === 0 ? '6px' : '0' ?> 12px <?= $i === 1 ? '6px' : '0' ?>;">
          <div style="border:1px solid #e3e8f2;border-radius:12px;padding:14px 16px;background:#f8faff;">
            <div style="font-size:14px;font-weight:700;color:#111827;margin-bottom:4px;"><span style="color:#2898D0;">●</span> <?= esc($L('Landing.mod_' . $m)) ?></div>
            <div style="font-size:12.5px;line-height:1.55;color:#6b7280;"><?= esc($L('Landing.mod_' . $m . '_d')) ?></div>
          </div>
        </td>
        <?php endforeach; ?>
        <?php if (count($pair) === 1): ?><td width="50%"></td><?php endif; ?>
      </tr>
      <?php endforeach; ?>
    </table>
  </td></tr>

  <!-- CTA -->
  <tr><td style="background:#ffffff;padding:16px 32px 30px;border-left:1px solid #e3e8f2;border-right:1px solid #e3e8f2;text-align:center;">
    <p style="margin:0 0 18px;font-size:15px;line-height:1.6;color:#374151;"><?= esc($L('Campaign.cta_text')) ?></p>
    <a href="<?= esc($ctaUrl, 'attr') ?>" style="display:inline-block;background:#2898D0;color:#ffffff;text-decoration:none;padding:14px 36px;border-radius:10px;font-size:15px;font-weight:700;"><?= esc($L('Landing.hero_cta')) ?></a>
    <p style="margin:18px 0 0;font-size:13px;color:#6b7280;">↩︎ <?= esc($L('Campaign.reply_hint')) ?></p>
    <p style="margin:16px 0 0;font-size:14px;color:#374151;">— Alin IT Services · <a href="mailto:support@alinitservices.com" style="color:#2898D0;text-decoration:none;">support@alinitservices.com</a></p>
  </td></tr>

  <!-- Footer -->
  <tr><td style="background:#f5f7fb;border:1px solid #e3e8f2;border-top:none;border-radius:0 0 16px 16px;padding:18px 32px;text-align:center;">
    <p style="margin:0;font-size:12px;color:#9ca3af;line-height:1.6;"><?= esc($L('Campaign.footer')) ?><br>
    &copy; <?= date('Y') ?> AITS — <a href="https://alinitservices.com" style="color:#2898D0;text-decoration:none;">alinitservices.com</a></p>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
