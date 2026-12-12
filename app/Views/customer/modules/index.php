<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> — AITS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; }
        .btn-primary { --bs-btn-bg:#2898D0; --bs-btn-border-color:#2898D0; --bs-btn-hover-bg:#1C6A92; --bs-btn-hover-border-color:#1C6A92; --bs-btn-active-bg:#1C6A92; --bs-btn-active-border-color:#1C6A92; }
        .text-primary { color:#2898D0 !important; }
        .bg-primary { background-color:#2898D0 !important; }

        #sidebar {
            width: 250px; min-height: 100vh; background: #2898D0;
            position: fixed; top: 0; left: 0; z-index: 100; transition: all 0.3s;
        }
        #sidebar .sidebar-brand { padding: 20px 24px; border-bottom: 1px solid rgba(255,255,255,.15); }
        #sidebar .sidebar-brand span { font-size: 20px; font-weight: 700; color: #fff; }
        #sidebar .sidebar-brand small { font-size: 10px; color: rgba(255,255,255,.6); text-transform: uppercase; letter-spacing: 1px; display: block; }
        #sidebar .nav-link { color: rgba(255,255,255,.75); padding: 10px 24px; border-radius: 0; font-size: 14px; display: flex; align-items: center; gap: 10px; }
        #sidebar .nav-link:hover, #sidebar .nav-link.active { color: #fff; background: rgba(255,255,255,.15); }
        #sidebar .nav-link i { font-size: 16px; }

        #main { margin-left: 250px; min-height: 100vh; display: flex; flex-direction: column; }

        #topbar {
            background: #fff; border-bottom: 1px solid #e5eaf5; padding: 12px 28px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 99;
        }
        #topbar .page-title { font-size: 16px; font-weight: 600; color: #111827; margin: 0; }
        #topbar .avatar { width: 36px; height: 36px; background: #2898D0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 14px; font-weight: 700; }

        .content { padding: 28px; flex: 1; }

        @media (max-width: 768px) {
            #sidebar { left: -250px; }
            #sidebar.show { left: 0; }
            #main { margin-left: 0; }
        }
    </style>
</head>
<body>

<?php $cartCount = model('App\Models\CartModel')->getCount((string) session()->get('user_id')); ?>

<div id="sidebarOverlay" onclick="toggleSidebar()"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:99;"></div>

<?= view('partials/customer_sidebar', ['activeNav' => 'modules', 'cartCount' => $cartCount]) ?>

<!-- Main -->
<div id="main">
    <div id="topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn btn-sm d-md-none" onclick="toggleSidebar()">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="page-title"><?= lang('Customer.page_modules') ?></h1>
        </div>
        <div class="d-flex align-items-center gap-3">
            <div class="avatar"><?= strtoupper(substr(session()->get('name') ?? 'C', 0, 1)) ?></div>
            <div>
                <div style="font-size:14px;font-weight:600;color:#111827;"><?= esc(session()->get('name') ?? 'Customer') ?></div>
            </div>
        </div>
    </div>

    <?= view('customer/partials/module_picker', ['catalog' => $catalog, 'owned' => $owned]) ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar() {
    const s = document.getElementById('sidebar');
    const o = document.getElementById('sidebarOverlay');
    s.classList.toggle('show');
    o.style.display = s.classList.contains('show') ? 'block' : 'none';
}
</script>
</body>
</html>
