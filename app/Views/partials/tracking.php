<?php
/**
 * Google Ads / Google Analytics 4 tracking with Consent Mode v2 + cookie banner.
 * Include right before </body> on public pages:
 *   <?= view('partials/tracking', ['conversion' => 'lead' | 'contact' | null]) ?>
 *
 * Configured from .env (nothing is output while both IDs are empty):
 *   ads.id           = AW-XXXXXXXXX        Google Ads tag
 *   ads.leadLabel    = AbCdEf...           conversion label: ERP request form
 *   ads.contactLabel = GhIjKl...           conversion label: contact form
 *   ga.id            = G-XXXXXXXXXX        Google Analytics 4 (optional)
 *
 * Tags start with every storage "denied"; they switch to "granted" only after
 * the visitor clicks Accept (choice kept in localStorage).
 */
$adsId = trim((string) env('ads.id', ''));
$gaId  = trim((string) env('ga.id', ''));
if ($adsId === '' && $gaId === '') {
    return;
}

$labels = [
    'lead'    => trim((string) env('ads.leadLabel', '')),
    'contact' => trim((string) env('ads.contactLabel', '')),
];
$conversion = $conversion ?? null;
$sendTo     = ($adsId !== '' && $conversion && $labels[$conversion] !== '') ? $adsId . '/' . $labels[$conversion] : null;
$mainId     = $adsId !== '' ? $adsId : $gaId;
?>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  (function () {
    var choice = null;
    try { choice = localStorage.getItem('aits_consent'); } catch (e) {}
    var granted = choice === 'granted' ? 'granted' : 'denied';
    gtag('consent', 'default', {
      ad_storage: granted, ad_user_data: granted, ad_personalization: granted, analytics_storage: granted,
      wait_for_update: 500
    });
  })();
  gtag('js', new Date());
  <?php if ($adsId !== ''): ?>gtag('config', <?= json_encode($adsId) ?>);<?php endif; ?>
  <?php if ($gaId !== ''): ?>gtag('config', <?= json_encode($gaId) ?>);<?php endif; ?>
  <?php if ($sendTo): ?>gtag('event', 'conversion', { send_to: <?= json_encode($sendTo, JSON_UNESCAPED_SLASHES) ?> });<?php endif; ?>
  <?php if ($conversion && $gaId !== ''): ?>gtag('event', 'generate_lead', { form: <?= json_encode($conversion) ?> });<?php endif; ?>
</script>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($mainId, 'url') ?>"></script>

<div id="aitsConsent" role="dialog" aria-live="polite" aria-label="Cookies" hidden
     style="position:fixed;left:16px;right:16px;bottom:16px;z-index:9999;max-width:560px;margin:0 auto;background:#0b2540;color:#fff;border-radius:14px;padding:16px 18px;box-shadow:0 16px 40px rgba(0,0,0,.3);font:14px/1.5 'DM Sans',system-ui,sans-serif;">
  <div style="margin-bottom:12px;"><?= esc(lang('Landing.cookie_text')) ?></div>
  <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
    <button type="button" data-consent="denied" style="background:transparent;color:#fff;border:1px solid rgba(255,255,255,.35);border-radius:8px;padding:9px 16px;font:inherit;font-weight:600;cursor:pointer;"><?= esc(lang('Landing.cookie_reject')) ?></button>
    <button type="button" data-consent="granted" style="background:#2898D0;color:#fff;border:0;border-radius:8px;padding:9px 18px;font:inherit;font-weight:700;cursor:pointer;"><?= esc(lang('Landing.cookie_accept')) ?></button>
  </div>
</div>
<script>
  (function () {
    var box = document.getElementById('aitsConsent');
    var saved = null;
    try { saved = localStorage.getItem('aits_consent'); } catch (e) {}
    if (!saved) box.hidden = false;
    box.addEventListener('click', function (e) {
      var v = e.target.getAttribute('data-consent');
      if (!v) return;
      try { localStorage.setItem('aits_consent', v); } catch (err) {}
      gtag('consent', 'update', { ad_storage: v, ad_user_data: v, ad_personalization: v, analytics_storage: v });
      box.hidden = true;
    });
  })();
</script>
