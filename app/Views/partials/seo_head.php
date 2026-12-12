<?php
/**
 * Shared SEO tags for the public pages: hreflang alternates, search-engine
 * ownership verification and optional JSON-LD.
 *
 * Verification codes come from the server .env (nothing to change in code):
 *   google.siteVerification = <content of the Google Search Console meta tag>
 *   bing.siteVerification   = <content of the Bing Webmaster Tools meta tag>
 *
 * Vars (optional): jsonLd — array, printed as application/ld+json
 */
$googleVerify = trim((string) env('google.siteVerification', ''));
$bingVerify   = trim((string) env('bing.siteVerification', ''));
?>
<?php if ($googleVerify !== ''): ?>
  <meta name="google-site-verification" content="<?= esc($googleVerify) ?>">
<?php endif; ?>
<?php if ($bingVerify !== ''): ?>
  <meta name="msvalidate.01" content="<?= esc($bingVerify) ?>">
<?php endif; ?>
  <?= hreflang_tags() ?>
<?php if (! empty($jsonLd)): ?>
  <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php endif; ?>
