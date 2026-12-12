<?php
/**
 * Service landing page (CRM, custom software) — texts in app/Language/{locale}/Services.php.
 * Vars: title, metaDesc, activeNav, p (text prefix: 'crm' | 'cs'), path (URL path), interest (contact form preset), serviceType
 */
$curLocale = service('request')->getLocale();
$pageUrl   = locale_url($path);
$t         = static fn (string $k) => lang('Services.' . $p . '_' . $k);
$jsonLd    = [
    '@context' => 'https://schema.org',
    '@graph'   => [
        [
            '@type'       => 'WebPage',
            '@id'         => $pageUrl . '#page',
            'url'         => $pageUrl,
            'name'        => $title,
            'description' => $metaDesc,
            'inLanguage'  => $curLocale,
            'isPartOf'    => ['@id' => 'https://alinitservices.com/#website'],
            'about'       => ['@id' => $pageUrl . '#service'],
        ],
        [
            '@type'       => 'Service',
            '@id'         => $pageUrl . '#service',
            'name'        => $t('badge'),
            'serviceType' => $serviceType,
            'description' => $metaDesc,
            'url'         => $pageUrl,
            'provider'    => [
                '@type' => 'Organization',
                '@id'   => 'https://alinitservices.com/#org',
                'name'  => 'Alin IT Services',
                'url'   => 'https://alinitservices.com/',
                'email' => 'support@alinitservices.com',
                'telephone' => \App\Libraries\Company::PHONE_E164,
            ],
            'areaServed'  => 'Europe',
            'hasOfferCatalog' => [
                '@type'           => 'OfferCatalog',
                'name'            => $t('feat_title'),
                'itemListElement' => array_map(static fn ($n) => [
                    '@type'       => 'Offer',
                    'itemOffered' => ['@type' => 'Service', 'name' => $t('f' . $n . '_t'), 'description' => $t('f' . $n . '_d')],
                ], range(1, 6)),
            ],
        ],
        [
            '@type'      => 'FAQPage',
            '@id'        => $pageUrl . '#faq',
            'inLanguage' => $curLocale,
            'mainEntity' => array_map(static fn ($n) => [
                '@type'          => 'Question',
                'name'           => $t('q' . $n),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $t('a' . $n)],
            ], range(1, 4)),
        ],
        [
            '@type'           => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => lang('Nav.home'), 'item' => locale_url()],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $t('badge'), 'item' => $pageUrl],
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
    /* ── FAQ + related ── */
    .faq-list { max-width: 820px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
    .faq-item { background: var(--white); border: 1px solid var(--border); border-radius: 14px; padding: 0 22px; }
    .faq-item summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 0; }
    .faq-item summary::-webkit-details-marker { display: none; }
    .faq-item summary h3 { font-size: 16px; font-weight: 700; margin: 0; }
    .faq-item summary i { color: var(--brand); font-size: 18px; transition: transform .2s; flex-shrink: 0; }
    .faq-item[open] summary i { transform: rotate(45deg); }
    .faq-item p { font-size: 14px; color: var(--muted); line-height: 1.7; margin: 0 0 18px; }
    .also-grid { max-width: 820px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
    .also-card { display: flex; align-items: center; gap: 12px; background: var(--white); border: 1px solid var(--border); border-radius: 12px; padding: 16px 18px; text-decoration: none; color: var(--text); font-weight: 600; font-size: 15px; transition: border-color .2s; }
    .also-card:hover { border-color: var(--brand); color: var(--brand); }
    .also-card i { color: var(--brand); font-size: 20px; }
  </style>
<?= view('partials/seo_head', ['jsonLd' => $jsonLd]) ?>
</head>
<body>

<?= view('partials/public_nav', ['activeNav' => $activeNav]) ?>

<main>
  <!-- ═══ HERO ══════════════════════════════════════════ -->
  <section class="page-hero">
    <div class="badge-tag"><?= $t('badge') ?></div>
    <h1><?= $t('h1') ?></h1>
    <p><?= $t('lead') ?></p>
    <div class="hero-btns" style="margin-top:28px;">
      <a href="<?= locale_url('contact') ?>?interest=<?= $interest ?>" class="btn-hero-primary"><i class="bi bi-send"></i> <?= lang('Services.btn_quote') ?></a>
    </div>
  </section>

  <!-- ═══ FEATURES ══════════════════════════════════════ -->
  <section class="section">
    <div class="section-header">
      <div class="section-tag"><?= $t('feat_tag') ?></div>
      <h2 class="section-title"><?= $t('feat_title') ?></h2>
      <p class="section-sub"><?= $t('feat_sub') ?></p>
    </div>
    <div class="why-grid">
      <?php foreach ($icons as $n => $icon): ?>
      <div class="why-card">
        <div class="why-icon"><i class="bi <?= $icon ?>"></i></div>
        <h3 class="why-title"><?= $t('f' . $n . '_t') ?></h3>
        <p class="why-text"><?= $t('f' . $n . '_d') ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ═══ WHY ═══════════════════════════════════════════ -->
  <section class="section section-white">
    <div class="section-header">
      <div class="section-tag"><?= $t('why_tag') ?></div>
      <h2 class="section-title"><?= $t('why_title') ?></h2>
    </div>
    <div class="process-list">
      <?php for ($n = 1; $n <= 4; $n++): ?>
      <div class="process-item">
        <div class="process-num"><?= $n ?></div>
        <div class="process-body">
          <h3><?= $t('y' . $n . '_t') ?></h3>
          <p><?= $t('y' . $n . '_d') ?></p>
        </div>
      </div>
      <?php endfor; ?>
    </div>
  </section>

  <!-- ═══ FAQ ═══════════════════════════════════════════ -->
  <section class="section" id="faq">
    <div class="section-header">
      <h2 class="section-title"><?= $t('faq_title') ?></h2>
    </div>
    <div class="faq-list">
      <?php for ($n = 1; $n <= 4; $n++): ?>
      <details class="faq-item"<?= $n === 1 ? ' open' : '' ?>>
        <summary><h3><?= $t('q' . $n) ?></h3><i class="bi bi-plus-lg" aria-hidden="true"></i></summary>
        <p><?= $t('a' . $n) ?></p>
      </details>
      <?php endfor; ?>
    </div>
  </section>

  <!-- ═══ RELATED ═══════════════════════════════════════ -->
  <section class="section section-white">
    <div class="section-header">
      <h2 class="section-title"><?= lang('Services.also_title') ?></h2>
    </div>
    <div class="also-grid">
      <?php foreach ([['', 'also_erp', 'bi-grid-3x3-gap'], ['crm', 'also_crm', 'bi-people'], ['custom-software', 'also_cs', 'bi-code-slash']] as [$href, $key, $icon]): if ($href === $path) continue; ?>
      <a class="also-card" href="<?= locale_url($href) ?>"><i class="bi <?= $icon ?>"></i> <?= lang('Services.' . $key) ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ═══ CTA ═══════════════════════════════════════════ -->
  <section class="cta-section">
    <h2><?= $t('cta_title') ?></h2>
    <p><?= $t('cta_text') ?></p>
    <div class="hero-btns">
      <a href="<?= locale_url('contact') ?>?interest=<?= $interest ?>" class="btn-hero-primary">
        <i class="bi bi-send"></i> <?= lang('Services.btn_quote') ?>
      </a>
      <?= \App\Libraries\Company::phoneLinks("\n      ", 'bi-telephone', 'btn-hero-secondary') ?>
      <a href="mailto:support@alinitservices.com" class="btn-hero-secondary">
        <i class="bi bi-envelope"></i> support@alinitservices.com
      </a>
    </div>
  </section>
</main>

<?= view('partials/public_footer') ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?= view('partials/tracking') ?>
</body>
</html>
