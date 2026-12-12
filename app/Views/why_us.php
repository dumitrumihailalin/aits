<?php
/**
 * "Why us" — public page, texts in app/Language/{locale}/Pages.php.
 * Vars: title, metaDesc, activeNav
 */
$curLocale = service('request')->getLocale();
$pageUrl   = locale_url('why-us');
$jsonLd    = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'AboutPage',
            '@id'         => $pageUrl . '#page',
            'url'         => $pageUrl,
            'name'        => $title,
            'description' => $metaDesc,
            'inLanguage'  => $curLocale,
            'isPartOf'    => ['@id' => 'https://alinitservices.com/#website'],
            'about'       => ['@id' => 'https://alinitservices.com/#org'],
        ],
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => lang('Nav.home'), 'item' => locale_url()],
                ['@type' => 'ListItem', 'position' => 2, 'name' => lang('Nav.why_us'), 'item' => $pageUrl],
            ],
        ],
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= $curLocale ?>">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= esc($title) ?></title>
  <meta name="description" content="<?= esc($metaDesc) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <link rel="canonical" href="<?= $pageUrl ?>">
  <meta property="og:title"       content="<?= esc($title) ?>">
  <meta property="og:description" content="<?= esc($metaDesc) ?>">
  <meta property="og:type"        content="website">
  <meta property="og:url"         content="<?= $pageUrl ?>">
  <meta property="og:site_name"   content="AitsAI — Alin IT Services">
  <meta name="twitter:title"       content="<?= esc($title) ?>">
  <meta name="twitter:description" content="<?= esc($metaDesc) ?>">
<?= view('partials/og_image') ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --brand:      #2898D0;
      --brand-dark: #1C6A92;
      --body-bg:    #f0f2f5;
      --white:      #ffffff;
      --text:       #111827;
      --muted:      #6b7280;
      --border:     #e5eaf5;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body { font-family: 'DM Sans', sans-serif; background: var(--body-bg); color: var(--text); margin: 0; }

    /* ── Navbar ── */
    .site-nav { background: var(--white); border-bottom: 1px solid var(--border); padding: 0 32px; height: 64px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 200; }
    .nav-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; flex-shrink: 0; }
    .brand-icon { width: 36px; height: 36px; background: var(--brand); border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; }
    .brand-name { font-size: 18px; font-weight: 700; color: var(--text); }
    .brand-sub  { font-size: 10px; color: var(--muted); letter-spacing: .8px; text-transform: uppercase; }
    .nav-links  { display: flex; align-items: center; gap: 4px; }
    .nav-auth   { display: flex; align-items: center; gap: 8px; margin-left: 8px; }
    .nav-link-item { padding: 8px 14px; border-radius: 8px; font-size: 14px; font-weight: 500; color: var(--muted); text-decoration: none; transition: all .2s; }
    .nav-link-item:hover { background: var(--body-bg); color: var(--text); }
    .nav-link-item.nav-active { color: var(--brand); font-weight: 600; }
    .btn-nav-login    { padding: 8px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; border: 1px solid var(--border); color: var(--text); text-decoration: none; background: var(--white); transition: all .2s; }
    .btn-nav-login:hover { border-color: var(--brand); color: var(--brand); }
    .btn-nav-register { padding: 8px 18px; border-radius: 8px; font-size: 14px; font-weight: 600; background: var(--brand); color: #fff; text-decoration: none; transition: background .2s; }
    .btn-nav-register:hover { background: var(--brand-dark); color: #fff; }
    .hamburger { display: none; flex-direction: column; justify-content: center; gap: 5px; cursor: pointer; padding: 6px; border: none; background: none; border-radius: 6px; }
    .hamburger span { display: block; width: 22px; height: 2px; background: var(--text); border-radius: 2px; transition: transform .3s, opacity .3s; }
    .hamburger.open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
    .hamburger.open span:nth-child(2) { opacity: 0; }
    .hamburger.open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

    /* ── Page hero ── */
    .page-hero { background: var(--brand); padding: 64px 32px; text-align: center; }
    .page-hero .badge-tag { display: inline-block; background: rgba(255,255,255,.15); color: #fff; font-size: 12px; font-weight: 600; padding: 5px 16px; border-radius: 20px; margin-bottom: 16px; }
    .page-hero h1 { font-size: clamp(26px, 4vw, 42px); font-weight: 700; color: #fff; margin-bottom: 12px; line-height: 1.2; }
    .page-hero p  { font-size: 16px; color: rgba(255,255,255,.8); max-width: 520px; margin: 0 auto; line-height: 1.7; }

    /* ── Section ── */
    .section { padding: 64px 32px; }
    .section-white { background: var(--white); border-bottom: 1px solid var(--border); }
    .section-header { text-align: center; margin-bottom: 48px; }
    .section-tag   { display: inline-block; background: #e8f0fe; color: var(--brand); font-size: 12px; font-weight: 600; padding: 5px 14px; border-radius: 20px; margin-bottom: 12px; }
    .section-title { font-size: 28px; font-weight: 700; color: var(--text); margin-bottom: 10px; }
    .section-sub   { font-size: 15px; color: var(--muted); max-width: 500px; margin: 0 auto; line-height: 1.7; }

    /* ── Why cards ── */
    .why-grid { max-width: 1000px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px; }
    .why-card { background: var(--white); border: 1px solid var(--border); border-radius: 14px; padding: 28px 24px; transition: transform .2s, box-shadow .2s; }
    .why-card:hover { transform: translateY(-3px); box-shadow: 0 8px 32px rgba(0,0,0,.07); }
    .why-icon { width: 52px; height: 52px; background: #e8f0fe; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: var(--brand); margin-bottom: 16px; }
    .why-title { font-size: 15px; font-weight: 700; margin-bottom: 8px; }
    .why-text  { font-size: 13px; color: var(--muted); line-height: 1.7; }

    /* ── Process ── */
    .process-list { max-width: 720px; margin: 0 auto; display: flex; flex-direction: column; gap: 0; }
    .process-item { display: flex; gap: 24px; align-items: flex-start; position: relative; padding-bottom: 36px; }
    .process-item:last-child { padding-bottom: 0; }
    .process-item:not(:last-child)::before { content: ''; position: absolute; left: 20px; top: 44px; bottom: 0; width: 2px; background: var(--border); }
    .process-num { width: 40px; height: 40px; background: var(--brand); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 15px; flex-shrink: 0; }
    .process-body h3 { font-size: 16px; font-weight: 700; margin-bottom: 6px; margin-top: 8px; }
    .process-body p  { font-size: 14px; color: var(--muted); line-height: 1.6; margin: 0; }

    /* ── Stats ── */
    .stats-row { max-width: 800px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 24px; }
    .stat-box  { text-align: center; }
    .stat-num  { font-size: 36px; font-weight: 700; color: var(--brand); }
    .stat-lbl  { font-size: 13px; color: var(--muted); margin-top: 4px; }

    /* ── CTA ── */
    .cta-section { background: var(--brand); padding: 64px 32px; text-align: center; }
    .cta-section h2 { font-size: 28px; font-weight: 700; color: #fff; margin-bottom: 12px; }
    .cta-section p  { font-size: 15px; color: rgba(255,255,255,.8); margin-bottom: 28px; }
    .hero-btns { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
    .btn-hero-primary   { background: #fff; color: var(--brand); padding: 13px 28px; border-radius: 8px; font-size: 15px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: background .2s; }
    .btn-hero-primary:hover { background: #e8f0fe; color: var(--brand); }
    .btn-hero-secondary { background: rgba(255,255,255,.15); color: #fff; border: 1px solid rgba(255,255,255,.3); padding: 13px 28px; border-radius: 8px; font-size: 15px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: background .2s; }
    .btn-hero-secondary:hover { background: rgba(255,255,255,.25); color: #fff; }

    /* ── Footer ── */
    .site-footer { background: var(--white); border-top: 1px solid var(--border); padding: 24px 32px; text-align: center; }
    .site-footer p { font-size: 13px; color: var(--muted); margin: 0; }
    .site-footer a { color: var(--brand); text-decoration: none; }

    /* ── Responsive ── */
    @media (max-width: 768px) {
      .site-nav { padding: 0 16px; height: 58px; }
      .hamburger { display: flex; }
      .nav-links { display: none; flex-direction: column; align-items: stretch; position: absolute; top: 58px; left: 0; right: 0; background: var(--white); border-bottom: 1px solid var(--border); padding: 12px 16px 16px; gap: 2px; box-shadow: 0 8px 24px rgba(0,0,0,.08); }
      .nav-links.open { display: flex; }
      .nav-auth { flex-direction: column; align-items: stretch; margin-left: 0; margin-top: 8px; padding-top: 10px; border-top: 1px solid var(--border); gap: 8px; }
      .nav-link-item { padding: 10px 14px; }
      .btn-nav-login, .btn-nav-register { text-align: center; padding: 11px 18px; }
      .page-hero { padding: 48px 16px; }
      .section { padding: 48px 16px; }
    }
  </style>
<?= view('partials/seo_head', ['jsonLd' => $jsonLd]) ?>
</head>
<body>

<?= view('partials/public_nav', ['activeNav' => $activeNav]) ?>

<main>
  <!-- ═══ HERO ══════════════════════════════════════════ -->
  <section class="page-hero">
    <div class="badge-tag"><?= lang('Pages.why_badge') ?></div>
    <h1><?= lang('Pages.why_h1') ?></h1>
    <p><?= lang('Pages.why_lead') ?></p>
  </section>

  <!-- ═══ KEY BENEFITS ══════════════════════════════════ -->
  <section class="section">
    <div class="section-header">
      <div class="section-tag"><?= lang('Pages.why_tag') ?></div>
      <h2 class="section-title"><?= lang('Pages.why_title') ?></h2>
      <p class="section-sub"><?= lang('Pages.why_sub') ?></p>
    </div>
    <div class="why-grid">
      <?php foreach ([1 => 'bi-shield-lock', 2 => 'bi-wifi-off', 3 => 'bi-sliders', 4 => 'bi-grid-3x3-gap', 5 => 'bi-headset', 6 => 'bi-receipt'] as $n => $icon): ?>
      <div class="why-card">
        <div class="why-icon"><i class="bi <?= $icon ?>"></i></div>
        <h3 class="why-title"><?= lang('Pages.w' . $n . '_t') ?></h3>
        <p class="why-text"><?= lang('Pages.w' . $n . '_d') ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ═══ FACTS ═══════════════════════════════════════════ -->
  <section class="section section-white" aria-label="<?= esc(lang('Pages.facts_title')) ?>">
    <div class="section-header">
      <div class="section-tag"><?= lang('Pages.facts_tag') ?></div>
      <h2 class="section-title"><?= lang('Pages.facts_title') ?></h2>
    </div>
    <div class="stats-row">
      <?php foreach ([1 => '18', 2 => '1', 3 => '≤ 1', 4 => '100%'] as $n => $num): ?>
      <div class="stat-box"><div class="stat-num"><?= $num ?></div><div class="stat-lbl"><?= lang('Pages.fact' . $n . '_l') ?></div></div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ═══ HOW IT WORKS ══════════════════════════════════ -->
  <section class="section" aria-label="<?= esc(lang('Pages.proc_title')) ?>">
    <div class="section-header">
      <div class="section-tag"><?= lang('Pages.proc_tag') ?></div>
      <h2 class="section-title"><?= lang('Pages.proc_title') ?></h2>
    </div>
    <div class="process-list">
      <?php for ($n = 1; $n <= 4; $n++): ?>
      <div class="process-item">
        <div class="process-num"><?= $n ?></div>
        <div class="process-body">
          <h3><?= lang('Pages.p' . $n . '_t') ?></h3>
          <p><?= lang('Pages.p' . $n . '_d') ?></p>
        </div>
      </div>
      <?php endfor; ?>
    </div>
  </section>

  <!-- ═══ CTA ═══════════════════════════════════════════ -->
  <section class="cta-section">
    <h2><?= lang('Pages.cta_title') ?></h2>
    <p><?= lang('Pages.cta_text') ?></p>
    <div class="hero-btns">
      <a href="<?= locale_url() ?>#request" class="btn-hero-primary">
        <i class="bi bi-send"></i> <?= lang('Pages.cta_btn1') ?>
      </a>
      <a href="<?= locale_url('contact') ?>" class="btn-hero-secondary">
        <i class="bi bi-chat-dots"></i> <?= lang('Pages.cta_btn2') ?>
      </a>
    </div>
  </section>
</main>

<?= view('partials/public_footer') ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= view('partials/tracking') ?>
</body>
</html>
