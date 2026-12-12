<?php /* Footer of the simple public pages (why-us, contact, services): links every service page for crawlers and visitors. */ ?>
<footer class="site-footer">
  <p>
    © <?= date('Y') ?> AITS — Alin IT Services &nbsp;·&nbsp;
    <a href="<?= locale_url() ?>">AitsAI ERP</a> &nbsp;·&nbsp;
    <a href="<?= locale_url('crm') ?>"><?= lang('Services.also_crm') ?></a> &nbsp;·&nbsp;
    <a href="<?= locale_url('custom-software') ?>"><?= lang('Nav.custom_software') ?></a> &nbsp;·&nbsp;
    <a href="<?= locale_url('why-us') ?>"><?= lang('Nav.why_us') ?></a> &nbsp;·&nbsp;
    <a href="<?= locale_url('contact') ?>"><?= lang('Nav.contact') ?></a> &nbsp;·&nbsp;
    <?= \App\Libraries\Company::phoneLinks() ?> &nbsp;·&nbsp;
    <a href="mailto:support@alinitservices.com">support@alinitservices.com</a> &nbsp;·&nbsp;
    <a href="<?= base_url('login') ?>"><?= lang('Nav.sign_in') ?></a>
  </p>
</footer>
