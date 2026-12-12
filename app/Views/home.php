<?php
/**
 * Landing page — on-premise ERP + request form.
 * Vars: title, metaDesc, items (products/services), modules, usersEstimates
 */
$errors  = session()->getFlashdata('lead_errors') ?? [];
$success = session()->getFlashdata('lead_success');
$oldMods = (array) (old('modules') ?? []);
$fieldError = static fn (string $f) => isset($errors[$f]) ? '<span class="f-err">' . esc($errors[$f]) . '</span>' : '';
?>
<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php
  $ogLocales = ['ro' => 'ro_RO', 'en' => 'en_US', 'de' => 'de_DE', 'fr' => 'fr_FR', 'it' => 'it_IT', 'es' => 'es_ES', 'el' => 'el_GR', 'bg' => 'bg_BG', 'tr' => 'tr_TR'];
  $curLocale = service('request')->getLocale();
  $logoUrl   = base_url('public/assets/images/logo.png');
  $jsonLd = [
      '@context' => 'https://schema.org',
      '@graph'   => [
          [
              '@type' => 'Organization',
              '@id'   => 'https://alinitservices.com/#org',
              'name'  => 'Alin IT Services',
              'alternateName' => 'AITS',
              'url'   => 'https://alinitservices.com/',
              'logo'  => $logoUrl,
              'email' => 'support@alinitservices.com',
              'telephone' => \App\Libraries\Company::PHONE_E164,
          ],
          [
              '@type'      => 'WebSite',
              '@id'        => 'https://alinitservices.com/#website',
              'url'        => 'https://alinitservices.com/',
              'name'       => 'AitsAI — Alin IT Services',
              'inLanguage' => $curLocale,
              'publisher'  => ['@id' => 'https://alinitservices.com/#org'],
          ],
          [
              '@type'               => 'SoftwareApplication',
              'name'                => 'AitsAI',
              'applicationCategory' => 'BusinessApplication',
              'applicationSubCategory' => 'ERP',
              'operatingSystem'     => 'Web, Windows, Linux',
              'description'         => lang('Landing.meta_desc'),
              'url'                 => locale_url(),
              'inLanguage'          => $curLocale,
              'publisher'           => ['@id' => 'https://alinitservices.com/#org'],
              'featureList'         => array_map(static fn ($k) => lang('Landing.mod_' . $k), array_keys($modules)),
          ],
          [
              '@type'      => 'FAQPage',
              '@id'        => locale_url() . '#faq',
              'inLanguage' => $curLocale,
              'mainEntity' => array_map(static fn ($n) => [
                  '@type'          => 'Question',
                  'name'           => lang('Pages.faq' . $n . '_q'),
                  'acceptedAnswer' => ['@type' => 'Answer', 'text' => lang('Pages.faq' . $n . '_a')],
              ], range(1, 7)),
          ],
      ],
  ];
?>
  <title><?= esc($title) ?></title>
  <meta name="description" content="<?= esc($metaDesc) ?>">
  <meta name="keywords" content="<?= esc(lang('Landing.meta_keywords')) ?>">
  <meta name="robots" content="index, follow, max-image-preview:large">
  <meta name="author" content="Alin IT Services">
  <link rel="canonical" href="<?= locale_url() ?>">
  <meta property="og:site_name" content="AitsAI — Alin IT Services">
  <meta property="og:title" content="<?= esc($title) ?>">
  <meta property="og:description" content="<?= esc($metaDesc) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= locale_url() ?>">
<?= view('partials/og_image') ?>
  <meta property="og:locale" content="<?= $ogLocales[$curLocale] ?? 'en_US' ?>">
  <?php foreach ($ogLocales as $code => $ogl): if ($code !== $curLocale): ?>
  <meta property="og:locale:alternate" content="<?= $ogl ?>">
  <?php endif; endforeach; ?>
  <meta name="twitter:title" content="<?= esc($title) ?>">
  <meta name="twitter:description" content="<?= esc($metaDesc) ?>">
  <meta name="theme-color" content="#0b2540">
<?= view('partials/seo_head', ['jsonLd' => $jsonLd]) ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --brand: #2898D0;
      --brand-dark: #1C6A92;
      --navy: #0b2540;
      --navy-2: #12365a;
      --body-bg: #f5f7fb;
      --white: #ffffff;
      --text: #111827;
      --muted: #5b6474;
      --border: #e3e8f2;
      --ok: #16a34a;
      --danger: #dc2626;
      --radius: 16px;
    }
    *, *::before, *::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { margin: 0; font-family: 'DM Sans', system-ui, sans-serif; background: var(--body-bg); color: var(--text); line-height: 1.6; -webkit-font-smoothing: antialiased; }
    img { max-width: 100%; display: block; }
    a { color: var(--brand); }
    h1, h2, h3 { line-height: 1.2; margin: 0; }
    .wrap { width: 100%; max-width: 1180px; margin: 0 auto; padding: 0 20px; }

    <?= view('partials/public_nav_css') ?>

    /* ── Buttons ── */
    .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 26px; border-radius: 10px; font-weight: 700; font-size: 15px; text-decoration: none; border: 0; cursor: pointer; font-family: inherit; transition: transform .15s, background .2s, box-shadow .2s; }
    .btn:active { transform: translateY(1px); }
    .btn-primary { background: var(--brand); color: #fff; box-shadow: 0 8px 24px rgba(40,152,208,.35); }
    .btn-primary:hover { background: var(--brand-dark); color: #fff; }
    .btn-ghost { background: rgba(255,255,255,.08); color: #fff; border: 1px solid rgba(255,255,255,.25); }
    .btn-ghost:hover { background: rgba(255,255,255,.16); color: #fff; }

    /* ── Hero ── */
    .hero { position: relative; overflow: hidden; background: radial-gradient(1200px 600px at 85% -10%, rgba(40,152,208,.45), transparent 60%), linear-gradient(160deg, var(--navy) 0%, var(--navy-2) 100%); color: #fff; padding: 72px 0 88px; }
    .hero::after { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,.04) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px); background-size: 48px 48px; pointer-events: none; mask-image: linear-gradient(to bottom, #000 30%, transparent); }
    .hero-grid { position: relative; z-index: 1; display: grid; grid-template-columns: 1.1fr .9fr; gap: 56px; align-items: center; }
    .hero-badge { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 600; margin-bottom: 22px; }
    .hero-badge .dot { width: 8px; height: 8px; border-radius: 50%; background: #4ade80; box-shadow: 0 0 0 4px rgba(74,222,128,.2); }
    .hero h1 { margin: 0 0 18px; }
    .hero .erp-name { display: block; font-size: clamp(48px, 8vw, 88px); font-weight: 800; letter-spacing: -2px; line-height: 1; margin-bottom: 16px; }
    .erp-name span, .hero-tagline span { background: linear-gradient(90deg, #7dd3fc, #2898D0); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .hero-tagline { display: block; font-size: clamp(22px, 2.8vw, 32px); font-weight: 700; line-height: 1.25; letter-spacing: -.5px; color: #fff; }
    .hero-sub { font-size: clamp(16px, 1.6vw, 19px); color: rgba(255,255,255,.78); max-width: 560px; margin: 0 0 30px; }
    .hero-ctas { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 34px; }
    .hero-points { list-style: none; padding: 0; margin: 0; display: flex; flex-wrap: wrap; gap: 10px 24px; font-size: 14px; color: rgba(255,255,255,.85); }
    .hero-points i { color: #4ade80; margin-right: 6px; }

    /* Dashboard mock */
    .mock { background: rgba(255,255,255,.96); color: var(--text); border-radius: 18px; padding: 18px; box-shadow: 0 30px 80px rgba(0,0,0,.35); transform: perspective(1200px) rotateY(-6deg) rotateX(2deg); }
    .mock-top { display: flex; align-items: center; gap: 6px; margin-bottom: 14px; }
    .mock-top span { width: 10px; height: 10px; border-radius: 50%; background: #e5e7eb; }
    .mock-top b { margin-left: 10px; font-size: 13px; color: var(--muted); font-weight: 600; }
    .mock-kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 14px; }
    .mock-kpi { background: var(--body-bg); border-radius: 12px; padding: 12px; }
    .mock-kpi small { display: block; font-size: 11px; color: var(--muted); }
    .mock-kpi strong { font-size: 18px; }
    .mock-kpi em { font-style: normal; font-size: 11px; color: var(--ok); font-weight: 700; }
    .mock-chart { display: flex; align-items: flex-end; gap: 8px; height: 130px; padding: 12px; background: var(--body-bg); border-radius: 12px; }
    .mock-chart div { flex: 1; border-radius: 6px 6px 2px 2px; background: linear-gradient(180deg, #7dd3fc, var(--brand)); animation: grow 1.2s ease-out both; transform-origin: bottom; }
    .mock-chart div:nth-child(even) { background: linear-gradient(180deg, #c7d2fe, #6366f1); }
    @keyframes grow { from { transform: scaleY(.1); } to { transform: scaleY(1); } }
    .mock-rows { margin-top: 14px; display: grid; gap: 8px; }
    .mock-row { display: flex; justify-content: space-between; align-items: center; font-size: 12px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 10px; }
    .mock-row .pill { font-size: 10px; font-weight: 700; padding: 2px 8px; border-radius: 999px; background: #dcfce7; color: #166534; }
    .mock-row .pill.wait { background: #fef3c7; color: #92400e; }

    /* ── Sections ── */
    .section { padding: 88px 0; }
    .section.alt { background: var(--white); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); }
    .section-head { text-align: center; max-width: 720px; margin: 0 auto 48px; }
    .tag { display: inline-block; font-size: 12px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: var(--brand); background: rgba(40,152,208,.1); padding: 6px 12px; border-radius: 999px; margin-bottom: 14px; }
    .section-head h2 { font-size: clamp(26px, 3.6vw, 40px); font-weight: 800; letter-spacing: -.5px; margin-bottom: 12px; }
    .section-head p { color: var(--muted); font-size: 17px; margin: 0; }

    .grid { display: grid; gap: 20px; }
    .grid-4 { grid-template-columns: repeat(4, 1fr); }
    .grid-3 { grid-template-columns: repeat(3, 1fr); }

    .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 26px; transition: transform .2s, box-shadow .2s, border-color .2s; }
    .card:hover { transform: translateY(-3px); box-shadow: 0 16px 40px rgba(15,40,80,.08); border-color: rgba(40,152,208,.4); }
    .ico { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 22px; color: var(--brand); background: rgba(40,152,208,.1); margin-bottom: 16px; }
    .card h3 { font-size: 18px; margin-bottom: 8px; }
    .card p { color: var(--muted); font-size: 15px; margin: 0; }

    /* Modules */
    .module { display: flex; gap: 16px; align-items: flex-start; }
    .module .ico { flex-shrink: 0; margin: 0; }
    .module h3 { font-size: 17px; }
    .incl { display: inline-flex; align-items: center; gap: 4px; margin-top: 10px; font-size: 12px; font-weight: 700; color: var(--ok); background: #dcfce7; padding: 3px 10px; border-radius: 999px; }

    /* Steps */
    .steps { counter-reset: step; }
    .step { position: relative; padding-top: 58px; }
    .step::before { counter-increment: step; content: counter(step, decimal-leading-zero); position: absolute; top: 22px; left: 26px; font-size: 28px; font-weight: 800; color: rgba(40,152,208,.35); }

    /* ── Request form ── */
    .req { background: linear-gradient(160deg, var(--navy) 0%, var(--navy-2) 100%); color: #fff; }
    .req-grid { display: grid; grid-template-columns: .85fr 1.15fr; gap: 48px; align-items: start; }
    .req-intro .tag { background: rgba(255,255,255,.12); color: #7dd3fc; }
    .req-intro h2 { font-size: clamp(28px, 3.6vw, 40px); font-weight: 800; margin-bottom: 14px; }
    .req-intro p { color: rgba(255,255,255,.78); font-size: 17px; }
    .req-list { list-style: none; padding: 0; margin: 28px 0 0; display: grid; gap: 16px; }
    .req-list li { display: flex; gap: 14px; align-items: flex-start; color: rgba(255,255,255,.9); }
    .req-list i { font-size: 20px; color: #7dd3fc; line-height: 1.3; }

    .form-card { background: var(--white); color: var(--text); border-radius: 20px; padding: 32px; box-shadow: 0 30px 80px rgba(0,0,0,.3); }
    .seg { display: grid; grid-template-columns: 1fr 1fr; background: var(--body-bg); border-radius: 12px; padding: 4px; margin-bottom: 22px; }
    .seg { position: relative; }
    .seg input { position: absolute; top: 0; left: 0; width: 1px; height: 1px; margin: 0; opacity: 0; pointer-events: none; }
    .seg label { text-align: center; padding: 11px; border-radius: 9px; font-weight: 600; font-size: 14px; cursor: pointer; color: var(--muted); transition: background .2s, color .2s; }
    .seg input:checked + label { background: var(--white); color: var(--brand); box-shadow: 0 2px 8px rgba(0,0,0,.08); }
    .seg input:focus-visible + label { outline: 2px solid var(--brand); }

    .fields { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .f { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .f.full { grid-column: 1 / -1; }
    .f label, .f .lbl { font-size: 13px; font-weight: 600; color: #374151; }
    .f label .opt { font-weight: 400; color: var(--muted); }
    .f input, .f select, .f textarea { width: 100%; font: inherit; font-size: 15px; padding: 12px 14px; border: 1px solid var(--border); border-radius: 10px; background: #fbfcfe; color: var(--text); transition: border-color .2s, box-shadow .2s; }
    .f textarea { resize: vertical; min-height: 130px; }
    .f input:focus, .f select:focus, .f textarea:focus { outline: none; border-color: var(--brand); box-shadow: 0 0 0 4px rgba(40,152,208,.15); background: #fff; }
    .f.has-err input, .f.has-err textarea { border-color: var(--danger); }
    .f-err { color: var(--danger); font-size: 12px; }
    .company-only[hidden] { display: none; }

    .chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .chip { position: relative; }
    .chip input { position: absolute; top: 0; left: 0; width: 1px; height: 1px; margin: 0; opacity: 0; pointer-events: none; }
    .chip span { display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border: 1px solid var(--border); border-radius: 999px; font-size: 13px; cursor: pointer; background: #fbfcfe; transition: all .15s; user-select: none; }
    .chip input:checked + span { background: rgba(40,152,208,.12); border-color: var(--brand); color: var(--brand-dark); font-weight: 600; }
    .chip input:focus-visible + span { outline: 2px solid var(--brand); }

    .gdpr { display: flex; gap: 10px; align-items: flex-start; font-size: 13px; color: var(--muted); }
    .gdpr input { margin-top: 3px; width: 18px; height: 18px; flex-shrink: 0; accent-color: var(--brand); }
    .hp { position: absolute !important; left: -9999px !important; width: 1px; height: 1px; overflow: hidden; }

    .form-foot { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-top: 22px; }
    .pow-status { font-size: 12px; color: var(--muted); display: inline-flex; align-items: center; gap: 6px; }
    .pow-status.ok { color: var(--ok); }
    .pow-status .spin { width: 12px; height: 12px; border: 2px solid var(--border); border-top-color: var(--brand); border-radius: 50%; animation: spin .8s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
    .btn[disabled] { opacity: .7; cursor: wait; }

    .alert { border-radius: 12px; padding: 14px 16px; font-size: 14px; margin-bottom: 20px; display: flex; gap: 10px; align-items: flex-start; }
    .alert i { font-size: 18px; line-height: 1.2; }
    .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .alert-err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .alert ul { margin: 4px 0 0; padding-left: 18px; }

    /* ── Products ── */
    .prod { display: flex; flex-direction: column; padding: 0; overflow: hidden; }
    .prod-media { height: 170px; background: var(--body-bg); display: grid; place-items: center; font-size: 42px; color: #fff; }
    .prod-media img { width: 100%; height: 100%; object-fit: cover; }
    .prod-body { padding: 22px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
    .prod-body p { flex: 1; }
    .prod-foot { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding-top: 12px; border-top: 1px solid var(--border); }
    .prod-price { font-weight: 800; font-size: 18px; }
    .prod-price small { font-weight: 500; font-size: 12px; color: var(--muted); }
    .prod-link { font-weight: 700; font-size: 14px; text-decoration: none; white-space: nowrap; }
    .center { text-align: center; margin-top: 36px; }
    .btn-outline { border: 1px solid var(--border); background: var(--white); color: var(--text); }
    .btn-outline:hover { border-color: var(--brand); color: var(--brand); }

    /* ── Footer ── */
    .foot { background: var(--navy); color: rgba(255,255,255,.7); padding: 48px 0 28px; font-size: 14px; }
    .foot-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 32px; margin-bottom: 32px; }
    .foot h4 { color: #fff; font-size: 14px; margin: 0 0 12px; }
    .foot a { color: rgba(255,255,255,.75); text-decoration: none; }
    .foot a:hover { color: #fff; }
    .foot ul { list-style: none; padding: 0; margin: 0; display: grid; gap: 8px; }
    .foot-logo { background: #fff; border-radius: 10px; padding: 8px 14px; display: inline-block; margin-bottom: 14px; }
    .foot-logo img { height: 34px; }
    .foot-bottom { border-top: 1px solid rgba(255,255,255,.12); padding-top: 20px; font-size: 13px; }

    /* ── Reveal on scroll ── */
    .reveal { opacity: 0; transform: translateY(18px); transition: opacity .6s ease, transform .6s ease; }
    .reveal.in { opacity: 1; transform: none; }
    @media (prefers-reduced-motion: reduce) { .reveal { opacity: 1; transform: none; transition: none; } .mock-chart div { animation: none; } html { scroll-behavior: auto; } }

    /* ── Responsive ── */
    @media (max-width: 1024px) {
      .grid-4 { grid-template-columns: repeat(2, 1fr); }
      .grid-3 { grid-template-columns: repeat(2, 1fr); }
      .hero-grid, .req-grid { grid-template-columns: 1fr; gap: 40px; }
      .mock { transform: none; max-width: 560px; }
    }
    @media (max-width: 640px) {
      .wrap { padding: 0 16px; }
      .hero { padding: 48px 0 56px; }
      .section { padding: 60px 0; }
      .section-head { margin-bottom: 32px; }
      .grid-4, .grid-3 { grid-template-columns: 1fr; }
      .fields { grid-template-columns: 1fr; }
      .form-card { padding: 22px 18px; border-radius: 16px; }
      .hero-ctas .btn { flex: 1 1 100%; }
      .form-foot .btn { width: 100%; }
      .mock-kpi strong { font-size: 15px; }
      .mock-chart { height: 100px; }
      .foot-grid { grid-template-columns: 1fr; gap: 24px; }
    }
    /* ── FAQ ── */
    .faq-list { max-width: 820px; margin: 0 auto; display: flex; flex-direction: column; gap: 12px; }
    .faq-item { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 0 22px; }
    .faq-item summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 18px 0; }
    .faq-item summary::-webkit-details-marker { display: none; }
    .faq-item summary h3 { font-size: 17px; font-weight: 700; margin: 0; }
    .faq-item summary i { color: var(--brand); font-size: 18px; transition: transform .2s; flex-shrink: 0; }
    .faq-item[open] summary i { transform: rotate(45deg); }
    .faq-item p { color: var(--muted); margin: 0 0 18px; }
  </style>
</head>
<body>

<?= view('partials/public_nav', ['activeNav' => 'home']) ?>

<main>

<!-- ═══ HERO ═══ -->
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <div class="hero-badge"><span class="dot"></span> <?= lang('Landing.hero_badge') ?></div>
      <h1>
        <span class="erp-name">Aits<span>AI</span></span>
        <span class="hero-tagline"><?= lang('Landing.hero_title') ?> <span><?= lang('Landing.hero_title_accent') ?></span></span>
      </h1>
      <p class="hero-sub"><?= lang('Landing.hero_subtitle') ?></p>
      <div class="hero-ctas">
        <a href="#request" class="btn btn-primary"><i class="bi bi-send"></i> <?= lang('Landing.hero_cta') ?></a>
        <a href="#modules" class="btn btn-ghost"><i class="bi bi-grid-3x3-gap"></i> <?= lang('Landing.hero_cta2') ?></a>
      </div>
      <ul class="hero-points">
        <li><i class="bi bi-check-circle-fill"></i><?= lang('Landing.hero_point1') ?></li>
        <li><i class="bi bi-check-circle-fill"></i><?= lang('Landing.hero_point2') ?></li>
        <li><i class="bi bi-check-circle-fill"></i><?= lang('Landing.hero_point3') ?></li>
      </ul>
    </div>

    <div class="mock" aria-hidden="true">
      <div class="mock-top"><span></span><span></span><span></span><b>AitsAI ERP</b></div>
      <div class="mock-kpis">
        <div class="mock-kpi"><small><?= lang('Landing.mock_sales') ?></small><strong>1.284k</strong> <em>+12%</em></div>
        <div class="mock-kpi"><small><?= lang('Landing.mock_orders') ?></small><strong>3.917</strong> <em>+8%</em></div>
        <div class="mock-kpi"><small><?= lang('Landing.mock_stock') ?></small><strong>98,6%</strong> <em>OK</em></div>
      </div>
      <div class="mock-chart">
        <?php foreach ([42, 58, 50, 72, 64, 80, 70, 92, 84, 96] as $i => $h): ?>
          <div style="height:<?= $h ?>%;animation-delay:<?= $i * 60 ?>ms"></div>
        <?php endforeach; ?>
      </div>
      <div class="mock-rows">
        <div class="mock-row"><span><i class="bi bi-arrow-repeat"></i> <?= lang('Landing.mod_db_sync') ?></span><span class="pill">Sync</span></div>
        <div class="mock-row"><span><i class="bi bi-hdd-stack"></i> <?= lang('Landing.mod_backup') ?></span><span class="pill">OK</span></div>
        <div class="mock-row"><span><i class="bi bi-robot"></i> <?= lang('Landing.mod_ai') ?></span><span class="pill wait">AI</span></div>
      </div>
    </div>
  </div>
</section>

<!-- ═══ WHY ON-PREMISE ═══ -->
<section class="section" id="why">
  <div class="wrap">
    <header class="section-head reveal">
      <span class="tag"><?= lang('Landing.why_tag') ?></span>
      <h2><?= lang('Landing.why_title') ?></h2>
      <p><?= lang('Landing.why_subtitle') ?></p>
    </header>
    <div class="grid grid-4">
      <?php foreach ([['bi-shield-lock', 1], ['bi-wifi-off', 2], ['bi-cash-coin', 3], ['bi-sliders', 4]] as [$icon, $n]): ?>
      <article class="card reveal">
        <div class="ico"><i class="bi <?= $icon ?>"></i></div>
        <h3><?= lang('Landing.why' . $n . '_t') ?></h3>
        <p><?= lang('Landing.why' . $n . '_d') ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ MODULES ═══ -->
<section class="section alt" id="modules">
  <div class="wrap">
    <header class="section-head reveal">
      <span class="tag"><?= lang('Landing.mod_tag') ?></span>
      <h2><?= lang('Landing.mod_title') ?></h2>
      <p><?= lang('Landing.mod_subtitle') ?></p>
    </header>
    <div class="grid grid-3">
      <?php foreach ($modules as $key => $icon): ?>
      <article class="card module reveal">
        <div class="ico"><i class="bi <?= $icon ?>"></i></div>
        <div>
          <h3><?= lang('Landing.mod_' . $key) ?></h3>
          <p><?= lang('Landing.mod_' . $key . '_d') ?></p>
          <span class="incl"><i class="bi bi-check2"></i> <?= lang('Landing.mod_included') ?></span>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ HOW WE WORK ═══ -->
<section class="section" id="how">
  <div class="wrap">
    <header class="section-head reveal">
      <span class="tag"><?= lang('Landing.steps_tag') ?></span>
      <h2><?= lang('Landing.steps_title') ?></h2>
    </header>
    <div class="grid grid-4 steps">
      <?php for ($n = 1; $n <= 4; $n++): ?>
      <article class="card step reveal">
        <h3><?= lang('Landing.step' . $n . '_t') ?></h3>
        <p><?= lang('Landing.step' . $n . '_d') ?></p>
      </article>
      <?php endfor; ?>
    </div>
  </div>
</section>

<!-- ═══ REQUEST FORM ═══ -->
<section class="section req" id="request">
  <div class="wrap req-grid">
    <div class="req-intro">
      <span class="tag"><?= lang('Landing.form_tag') ?></span>
      <h2><?= lang('Landing.form_title') ?></h2>
      <p><?= lang('Landing.form_subtitle') ?></p>
      <ul class="req-list">
        <li><i class="bi bi-clock-history"></i><span><?= lang('Landing.form_side1') ?></span></li>
        <li><i class="bi bi-person-check"></i><span><?= lang('Landing.form_side2') ?></span></li>
        <li><i class="bi bi-chat-dots"></i><span><?= lang('Landing.form_side3') ?></span></li>
      </ul>
    </div>

    <div class="form-card">
      <?php if ($success): ?>
        <div class="alert alert-ok" role="status"><i class="bi bi-check-circle-fill"></i><div><?= $success ?></div></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-err" role="alert">
          <i class="bi bi-exclamation-triangle-fill"></i>
          <div><strong><?= lang('Landing.err_title') ?></strong>
            <ul><?php foreach ($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= locale_url('request') ?>" id="leadForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="pow" id="powField" value="">
        <div class="hp" aria-hidden="true">
          <label for="website">Website</label>
          <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
        </div>

        <input type="hidden" name="type" value="company">

        <div class="fields">
          <div class="f company-only <?= isset($errors['company_name']) ? 'has-err' : '' ?>">
            <label for="company_name"><?= lang('Landing.f_company') ?> *</label>
            <input type="text" id="company_name" name="company_name" required maxlength="150" autocomplete="organization" value="<?= esc(old('company_name') ?? '') ?>">
            <?= $fieldError('company_name') ?>
          </div>
          <div class="f company-only">
            <label for="cui"><?= lang('Landing.f_cui') ?> <span class="opt">(<?= lang('Landing.f_optional') ?>)</span></label>
            <input type="text" id="cui" name="cui" maxlength="30" value="<?= esc(old('cui') ?? '') ?>">
          </div>

          <div class="f full <?= isset($errors['contact_name']) ? 'has-err' : '' ?>">
            <label for="contact_name"><?= lang('Landing.f_name') ?> *</label>
            <input type="text" id="contact_name" name="contact_name" required maxlength="100" autocomplete="name" value="<?= esc(old('contact_name') ?? '') ?>">
            <?= $fieldError('contact_name') ?>
          </div>

          <div class="f <?= isset($errors['email']) || isset($errors['contact']) ? 'has-err' : '' ?>">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="190" autocomplete="email" inputmode="email" value="<?= esc(old('email') ?? '') ?>">
            <?= $fieldError('email') ?>
          </div>
          <div class="f <?= isset($errors['phone']) || isset($errors['contact']) ? 'has-err' : '' ?>">
            <label for="phone"><?= lang('Landing.f_phone') ?></label>
            <input type="tel" id="phone" name="phone" maxlength="30" autocomplete="tel" inputmode="tel" value="<?= esc(old('phone') ?? '') ?>">
            <?= $fieldError('phone') ?>
          </div>
          <div class="f full" style="margin-top:-8px;"><small style="color:var(--muted);font-size:12px;"><?= lang('Landing.f_contact_hint') ?></small></div>

          <div class="f <?= isset($errors['city']) ? 'has-err' : '' ?>">
            <label for="city"><?= lang('Landing.f_city') ?> *</label>
            <input type="text" id="city" name="city" required maxlength="100" autocomplete="address-level2" value="<?= esc(old('city') ?? '') ?>">
            <?= $fieldError('city') ?>
          </div>
          <div class="f">
            <label for="country"><?= lang('Landing.f_country') ?></label>
            <input type="text" id="country" name="country" maxlength="100" autocomplete="country-name" value="<?= esc(old('country') ?? '') ?>">
          </div>

          <div class="f full">
            <span class="lbl"><?= lang('Landing.f_modules') ?> <span class="opt" style="font-weight:400;color:var(--muted);">(<?= lang('Landing.f_optional') ?>)</span></span>
            <div class="chips">
              <?php foreach ($modules as $key => $icon): ?>
                <label class="chip">
                  <input type="checkbox" name="modules[]" value="<?= $key ?>" <?= in_array($key, $oldMods, true) ? 'checked' : '' ?>>
                  <span><i class="bi <?= $icon ?>"></i> <?= lang('Landing.mod_' . $key) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="f full">
            <label for="users_estimate"><?= lang('Landing.f_users') ?></label>
            <select id="users_estimate" name="users_estimate">
              <option value=""><?= lang('Landing.f_users_ph') ?></option>
              <?php foreach ($usersEstimates as $u): ?>
                <option value="<?= $u ?>" <?= old('users_estimate') === $u ? 'selected' : '' ?>><?= $u ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="f full <?= isset($errors['message']) ? 'has-err' : '' ?>">
            <label for="message"><?= lang('Landing.f_message') ?> *</label>
            <textarea id="message" name="message" required minlength="10" maxlength="5000" placeholder="<?= esc(lang('Landing.f_message_ph')) ?>"><?= esc(old('message') ?? '') ?></textarea>
            <?= $fieldError('message') ?>
          </div>

          <div class="f full">
            <label class="gdpr">
              <input type="checkbox" name="gdpr" value="1" required <?= old('gdpr') ? 'checked' : '' ?>>
              <span><?= lang('Landing.f_gdpr') ?></span>
            </label>
            <?= $fieldError('gdpr') ?>
          </div>
        </div>

        <div class="form-foot">
          <span class="pow-status" id="powStatus"><span class="spin"></span> <?= lang('Landing.f_checking') ?></span>
          <button type="submit" class="btn btn-primary" id="leadSubmit"><i class="bi bi-send"></i> <?= lang('Landing.f_submit') ?></button>
        </div>
      </form>
    </div>
  </div>
</section>

<!-- ═══ FAQ ═══ -->
<section class="section alt" id="faq">
  <div class="wrap">
    <header class="section-head reveal">
      <span class="tag"><?= lang('Pages.faq_tag') ?></span>
      <h2><?= lang('Pages.faq_title') ?></h2>
    </header>
    <div class="faq-list">
      <?php for ($n = 1; $n <= 7; $n++): ?>
      <details class="faq-item reveal"<?= $n === 1 ? ' open' : '' ?>>
        <summary><h3><?= lang('Pages.faq' . $n . '_q') ?></h3><i class="bi bi-plus-lg" aria-hidden="true"></i></summary>
        <p><?= lang('Pages.faq' . $n . '_a') ?></p>
      </details>
      <?php endfor; ?>
    </div>
  </div>
</section>

<?php if (! empty($items)): ?>
<!-- ═══ PRODUCTS / SERVICES ═══ -->
<section class="section" id="products">
  <div class="wrap">
    <header class="section-head reveal">
      <span class="tag"><?= lang('Landing.prod_tag') ?></span>
      <h2><?= lang('Landing.prod_title') ?></h2>
      <p><?= lang('Landing.prod_subtitle') ?></p>
    </header>
    <div class="grid grid-3">
      <?php foreach ($items as $p): $url = locale_url('products/' . \App\Models\ProductModel::urlSlug($p)); $price = (float) ($p['base_price'] ?? $p['price'] ?? 0); ?>
      <article class="card prod reveal">
        <a class="prod-media" href="<?= $url ?>" style="background:<?= esc($p['color'] ?: '#2898D0') ?>" tabindex="-1" aria-hidden="true">
          <?php if (! empty($p['primary_image'])): ?>
            <img src="<?= base_url('uploads/products/' . $p['id'] . '/thumb/' . $p['primary_image']['filename']) ?>" alt="<?= esc($p['name']) ?>" loading="lazy">
          <?php else: ?>
            <i class="<?= esc($p['icon'] ?: 'bi bi-box') ?>"></i>
          <?php endif; ?>
        </a>
        <div class="prod-body">
          <h3><?= esc($p['name']) ?></h3>
          <p><?= esc($p['short_description'] ?: mb_strimwidth(strip_tags((string) $p['description']), 0, 160, '…')) ?></p>
          <div class="prod-foot">
            <span class="prod-price">
              <?php if ($price > 0): ?>
                $<?= number_format($price, 0) ?> <small>/ <?= esc($p['price_label']) ?></small>
              <?php else: ?>
                <small><?= lang('Landing.prod_on_request') ?></small>
              <?php endif; ?>
            </span>
            <a class="prod-link" href="<?= $url ?>"><?= lang('Landing.prod_view') ?> <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

</main>

<!-- ═══ FOOTER ═══ -->
<footer class="foot">
  <div class="wrap">
    <div class="foot-grid">
      <div>
        <span class="foot-logo"><img src="<?= base_url('/public/assets/images/logo.png') ?>" alt="AITS — Alin IT Services"></span>
        <p style="margin:0;max-width:340px;"><?= lang('Landing.footer_about') ?></p>
      </div>
      <div>
        <h4><?= lang('Landing.footer_nav') ?></h4>
        <ul>
          <li><a href="#modules"><?= lang('Landing.hero_cta2') ?></a></li>
          <li><a href="<?= locale_url('crm') ?>"><?= lang('Services.also_crm') ?></a></li>
          <li><a href="<?= locale_url('custom-software') ?>"><?= lang('Services.also_cs') ?></a></li>
          <li><a href="#faq"><?= lang('Pages.faq_tag') ?></a></li>
          <li><a href="<?= locale_url('why-us') ?>"><?= lang('Nav.why_us') ?></a></li>
          <li><a href="#request"><?= lang('Landing.hero_cta') ?></a></li>
        </ul>
      </div>
      <div>
        <h4><?= lang('Nav.contact') ?></h4>
        <ul>
          <li><a href="mailto:support@alinitservices.com"><i class="bi bi-envelope"></i> support@alinitservices.com</a></li>
          <?php foreach (\App\Libraries\Company::PHONES as $tel): ?>
          <li><a href="tel:<?= $tel ?>"><i class="bi bi-telephone"></i> <?= \App\Libraries\Company::phoneDisplay($tel) ?></a></li>
          <?php endforeach; ?>
          <li><a href="<?= base_url('login') ?>"><i class="bi bi-person"></i> <?= lang('Nav.sign_in') ?></a></li>
        </ul>
      </div>
    </div>
    <div class="foot-bottom">© <?= date('Y') ?> AITS — Alin IT Services. <?= lang('Landing.footer_rights') ?></div>
  </div>
</footer>

<script>
/* ── Reveal on scroll ── */
(function () {
  var els = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window)) { els.forEach(function (e) { e.classList.add('in'); }); return; }
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, { rootMargin: '0px 0px -40px 0px' });
  els.forEach(function (e) { io.observe(e); });
})();

</script>
<?= view('partials/pow_script', ['formId' => 'leadForm', 'fieldId' => 'powField', 'statusId' => 'powStatus', 'buttonId' => 'leadSubmit']) ?>
<?= view('partials/tracking', ['conversion' => session()->getFlashdata('lead_conv') ? 'lead' : null]) ?>
</body>
</html>
