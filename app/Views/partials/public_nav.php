<?php
/**
 * Public site navbar — include via: <?= view('partials/public_nav', ['activeNav' => 'products']) ?>
 * activeNav: 'home' | 'products' | 'why-us' | 'contact'
 */
$active        = $activeNav ?? '';
$currentLocale = service('request')->getLocale();
$locales = [
    'en' => ['flag' => '🇬🇧', 'code' => 'EN'],
    'tr' => ['flag' => '🇹🇷', 'code' => 'TR'],
    'it' => ['flag' => '🇮🇹', 'code' => 'IT'],
    'es' => ['flag' => '🇪🇸', 'code' => 'ES'],
    'el' => ['flag' => '🇬🇷', 'code' => 'EL'],
    'fr' => ['flag' => '🇫🇷', 'code' => 'FR'],
    'bg' => ['flag' => '🇧🇬', 'code' => 'BG'],
    'de' => ['flag' => '🇩🇪', 'code' => 'DE'],
    'ro' => ['flag' => '🇷🇴', 'code' => 'RO'],
];
?>
<style>
  .lang-select {
    border: 1px solid var(--border, #e5eaf5);
    border-radius: 8px;
    padding: 6px 10px;
    font-size: 13px;
    font-weight: 600;
    color: var(--text, #111827);
    background: var(--white, #fff);
    cursor: pointer;
    outline: none;
    font-family: 'DM Sans', sans-serif;
    transition: border-color .2s;
    margin-left: 4px;
  }
  .lang-select:hover,
  .lang-select:focus { border-color: var(--brand, #2898D0); }
  @media (max-width: 768px) {
    .lang-select { width: 100%; margin: 8px 0 0; }
    .lang-switcher-form { width: 100%; }
  }
</style>

<header class="site-header">
<nav class="site-nav" id="siteNav" aria-label="Main navigation">
  <a href="<?= locale_url() ?>" class="nav-brand" style="font-size:26px;font-weight:800;text-decoration:none;font-family:'DM Sans', sans-serif;letter-spacing:-0.5px;display:inline-flex;">
  <img src="<?= base_url('/public/assets/images/logo.png') ?>" alt="Logo" style="height:50px;margin-right:8px;">
</a>

  <button class="hamburger" id="hamburger" aria-label="Menu" aria-expanded="false">
    <span></span><span></span><span></span>
  </button>

  <div class="nav-links" id="navLinks" role="list">
    <a href="<?= locale_url() ?>"        class="nav-link-item <?= $active === 'home'     ? 'nav-active' : '' ?>"><?= lang('Nav.home') ?></a>
    <a href="<?= locale_url('crm') ?>"      class="nav-link-item <?= $active === 'crm'      ? 'nav-active' : '' ?>"><?= lang('Nav.crm') ?></a>
    <a href="<?= locale_url('custom-software') ?>" class="nav-link-item <?= $active === 'custom-software' ? 'nav-active' : '' ?>"><?= lang('Nav.custom_software') ?></a>
    <a href="<?= locale_url('why-us') ?>"   class="nav-link-item <?= $active === 'why-us'   ? 'nav-active' : '' ?>"><?= lang('Nav.why_us') ?></a>
    <a href="<?= locale_url('contact') ?>"  class="nav-link-item <?= $active === 'contact'   ? 'nav-active' : '' ?>"><?= lang('Nav.contact') ?></a>

    <div class="nav-auth">
      <?php if (session()->get('isLoggedIn')): ?>
        <a href="<?= base_url('dashboard') ?>" class="btn-nav-login"><?= lang('Nav.dashboard') ?></a>
        <a href="<?= base_url('logout') ?>"    class="btn-nav-register"><?= lang('Nav.logout') ?></a>
      <?php else: ?>
        <a href="<?= base_url('login') ?>"    class="btn-nav-login"><?= lang('Nav.sign_in') ?></a>
        <a href="<?= base_url('register') ?>" class="btn-nav-register"><?= lang('Nav.get_started') ?></a>
      <?php endif; ?>
    </div>

    <div class="lang-switcher-form">
      <select class="lang-select"
              aria-label="<?= lang('Nav.language') ?>"
              onchange="window.location.href = this.value">
        <?php foreach ($locales as $code => $info): ?>
          <option value="<?= esc(locale_switch_url($code)) ?>" <?= $currentLocale === $code ? 'selected' : '' ?>>
            <?= $info['flag'] ?> <?= $info['code'] ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
</nav>
</header>

<script>
(function(){
  var btn  = document.getElementById('hamburger');
  var menu = document.getElementById('navLinks');
  if (!btn || !menu) return;
  btn.addEventListener('click', function(){
    var open = menu.classList.toggle('open');
    btn.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open);
  });
  document.addEventListener('click', function(e){
    if (!btn.contains(e.target) && !menu.contains(e.target)) {
      menu.classList.remove('open');
      btn.classList.remove('open');
      btn.setAttribute('aria-expanded', 'false');
    }
  });
})();
</script>
