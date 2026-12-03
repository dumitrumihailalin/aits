<?php
/**
 * Social share image (Facebook, LinkedIn, WhatsApp, X).
 * Uses public/assets/images/og-image.jpg (1200×630) once it is uploaded,
 * otherwise falls back to the logo with a small card.
 */
$ogFile  = 'assets/images/og-image.jpg';
$hasOg   = is_file(FCPATH . $ogFile);
$ogImage = base_url('public/' . ($hasOg ? $ogFile : 'assets/images/logo.png'));
?>
  <meta property="og:image" content="<?= $ogImage ?>">
<?php if ($hasOg): ?>
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="AitsAI ERP — Alin IT Services">
  <meta name="twitter:card" content="summary_large_image">
<?php else: ?>
  <meta name="twitter:card" content="summary">
<?php endif; ?>
  <meta name="twitter:image" content="<?= $ogImage ?>">
