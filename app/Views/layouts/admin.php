<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>" data-bs-theme="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $title ?? 'Admin' ?> — AITS</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" />
  <!-- Font Awesome Brands only (WhatsApp, Stripe, etc.) -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/brands.min.css" rel="stylesheet" />
  <!-- DM Sans font -->
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="<?= base_url('/public/assets/css/admin.css') ?>" />
</head>
<body>

<div class="aits-shell">

  <!-- ═══ SIDEBAR ════════════════════════════════════════════ -->
  <aside class="sidebar" id="sidebar">

    <div class="sidebar-brand">
      <a href="<?= base_url('admin/dashboard') ?>" style="display:block;text-decoration:none;">
        <div style="background:#fff;border-radius:10px;padding:8px 14px;display:inline-flex;align-items:center;justify-content:center;width:100%;">
          <img src="<?= base_url('/public/assets/images/logo.png') ?>"
               alt="alin it SERVICES"
               style="height:40px;width:auto;object-fit:contain;display:block;margin:0 auto;">
        </div>
      </a>
      <small style="display:block;margin-top:4px;font-size:10px;opacity:.6;letter-spacing:.5px;text-transform:uppercase;text-align:center;"><?= lang('Admin.panel_name') ?></small>
    </div>

    <?php $isAdmin = session()->get('role') === 'admin'; ?>
    <nav class="sidebar-nav">

      <div class="nav-section-label"><?= lang('Admin.section_main') ?></div>
      <a href="<?= base_url('admin/dashboard') ?>" class="nav-item <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_dashboard') ?></span>
      </a>
      <?php if ($isAdmin): ?>
      <a href="<?= base_url('admin/visits') ?>" class="nav-item <?= ($activeNav ?? '') === 'visits' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_visits') ?></span>
      </a>
      <?php endif; ?>

      <div class="nav-section-label"><?= lang('Admin.section_catalogue') ?></div>
      <a href="<?= base_url('admin/products') ?>" class="nav-item <?= ($activeNav ?? '') === 'products' ? 'active' : '' ?>">
        <i class="bi bi-box-seam-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_products') ?></span>
      </a>
      <a href="<?= base_url('admin/module') ?>" class="nav-item <?= ($activeNav ?? '') === 'features' ? 'active' : '' ?>">
        <i class="bi bi-toggles"></i>
        <span class="nav-label"><?= lang('Admin.nav_features') ?></span>
      </a>

      <div class="nav-section-label"><?= lang('Admin.section_customers') ?></div>
      <?php if ($isAdmin): ?>
      <a href="<?= base_url('admin/customers') ?>" class="nav-item <?= ($activeNav ?? '') === 'customers' ? 'active' : '' ?>">
        <i class="bi bi-people-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_customers') ?></span>
      </a>
      <?php endif; ?>
      <a href="<?= base_url('admin/invoices') ?>" class="nav-item <?= ($activeNav ?? '') === 'invoices' ? 'active' : '' ?>">
        <i class="bi bi-receipt-cutoff"></i>
        <span class="nav-label"><?= lang('Admin.nav_invoices') ?></span>
      </a>
      <?php if ($isAdmin): ?>
      <?php
        $newLeads = 0;
        $unreadMessages = 0;
        try {
            $ldb = \Config\Database::connect();
            if ($ldb->tableExists('contact_requests')) {
                $newLeads = $ldb->table('contact_requests')->where('status', 'new')->countAllResults();
            }
            if ($ldb->tableExists('contact_messages')) {
                $unreadMessages = $ldb->table('contact_messages')->where('is_read', 0)->countAllResults();
            }
        } catch (\Throwable $e) {
        }
      ?>
      <a href="<?= base_url('admin/messages') ?>" class="nav-item <?= ($activeNav ?? '') === 'messages' ? 'active' : '' ?>">
        <i class="bi bi-envelope-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_messages') ?></span>
        <?php if ($unreadMessages > 0): ?>
          <span class="nav-badge"><?= $unreadMessages ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= base_url('admin/email-template') ?>" class="nav-item <?= ($activeNav ?? '') === 'email_template' ? 'active' : '' ?>">
        <i class="bi bi-envelope-paper-fill"></i>
        <span class="nav-label">Email template</span>
      </a>
      <a href="<?= base_url('admin/leads') ?>" class="nav-item <?= ($activeNav ?? '') === 'leads' ? 'active' : '' ?>">
        <i class="bi bi-inbox-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_leads') ?></span>
        <?php if ($newLeads > 0): ?>
          <span class="nav-badge"><?= $newLeads ?></span>
        <?php endif; ?>
      </a>
      <a href="<?= base_url('admin/support') ?>" class="nav-item <?= ($activeNav ?? '') === 'support' ? 'active' : '' ?>">
        <i class="bi bi-headset"></i>
        <span class="nav-label"><?= lang('Admin.nav_support') ?></span>
        <?php if (!empty($openTickets)): ?>
          <span class="nav-badge"><?= $openTickets ?></span>
        <?php endif; ?>
      </a>
      <?php endif; ?>

      <div class="nav-section-label"><?= lang('Admin.section_system') ?></div>
      <a href="<?= base_url('admin/profile') ?>" class="nav-item <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>">
        <i class="bi bi-person-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_profile') ?></span>
      </a>
      <?php if ($isAdmin): ?>
      <a href="<?= base_url('admin/members') ?>" class="nav-item <?= ($activeNav ?? '') === 'members' ? 'active' : '' ?>">
        <i class="bi bi-person-badge-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_members') ?></span>
      </a>
      <a href="<?= base_url('admin/settings') ?>" class="nav-item <?= ($activeNav ?? '') === 'settings' ? 'active' : '' ?>">
        <i class="bi bi-gear-fill"></i>
        <span class="nav-label"><?= lang('Admin.nav_settings') ?></span>
      </a>
      <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
      <a href="<?= base_url('admin/profile') ?>" class="admin-profile" style="text-decoration:none">
        <div class="avatar">
          <?= strtoupper(substr(session()->get('admin_name') ?? 'A', 0, 2)) ?>
        </div>
        <div class="admin-info">
          <div class="admin-name"><?= esc(session()->get('admin_name') ?? 'Admin') ?></div>
          <div class="admin-role"><?= session()->get('role') === 'member' ? lang('Admin.panel_role_member') : lang('Admin.panel_role') ?></div>
        </div>
      </a>
    </div>

    <div class="sidebar-toggle" id="sidebarToggle">
      <i class="bi bi-chevron-left" id="toggleIcon"></i>
    </div>

  </aside>

  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- ═══ MAIN AREA ══════════════════════════════════════════ -->
  <div class="main-area">

    <header class="topbar">
      <button class="topbar-btn d-md-none" id="mobileMenuBtn">
        <i class="bi bi-list"></i>
      </button>

      <nav class="topbar-breadcrumb d-none d-md-flex">
        <span>Admin</span>
        <i class="bi bi-chevron-right"></i>
        <span class="crumb-active"><?= esc($breadcrumb ?? ($title ?? 'Dashboard')) ?></span>
      </nav>

      <div class="topbar-right">
        <div class="topbar-search d-none d-sm-flex">
          <i class="bi bi-search"></i>
          <input type="text" placeholder="<?= lang('Admin.search_placeholder') ?>" />
        </div>

        <button class="topbar-btn" title="Notifications">
          <i class="bi bi-bell"></i>
          <?php if (!empty($openTickets)): ?>
            <span class="badge-dot"></span>
          <?php endif; ?>
        </button>

        <a href="<?= base_url('admin/logout') ?>" class="topbar-btn" title="Logout">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </header>

    <main class="page-content">
      <?= $this->renderSection('content') ?>
    </main>

  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('/public/assets/js/admin.js') ?>"></script>
</body>
</html>
