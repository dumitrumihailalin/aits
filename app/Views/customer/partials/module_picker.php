<?php
/**
 * Module catalogue the customer picks from (dashboard + /modules).
 * Needs $catalog and $owned from \App\Libraries\Subscriptions.
 */
$padded ??= true; // false when embedded inside a page that already pads its content
?>
<style>
        .group-title { display:flex; align-items:center; gap:12px; margin:8px 0 14px; }
        .group-icon { width:40px; height:40px; border-radius:11px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:19px; }
        .group-title h2 { font-size:17px; font-weight:700; color:#111827; margin:0; }
        .module-card {
            background:#fff; border:2px solid #e5eaf5; border-radius:14px; padding:18px 18px 16px;
            cursor:pointer; transition:border-color .15s, box-shadow .15s; position:relative; display:block; height:100%;
        }
        .module-card:hover { border-color:#93c5fd; box-shadow:0 4px 16px rgba(40,152,208,.08); }
        .module-card.selected { border-color:#2898D0; box-shadow:0 4px 16px rgba(40,152,208,.15); }
        .module-card.locked { cursor:default; }
        .module-card.owned { border-color:#86efac; background:#f7fef9; }
        .module-card.unpriced { background:#fafbfd; }
        .module-card.unpriced .module-check { opacity:.35; }
        .module-check { position:absolute; top:16px; right:16px; width:22px; height:22px; accent-color:#2898D0; cursor:pointer; }
        .module-name { font-size:15px; font-weight:700; color:#111827; margin:0 30px 4px 0; }
        .module-desc { font-size:13px; color:#6b7280; line-height:1.5; margin-bottom:12px; min-height:20px; }
        .module-price { font-size:20px; font-weight:700; color:#2898D0; }
        .module-price small { font-size:13px; font-weight:400; color:#6b7280; }
        .badge-soft { display:inline-block; font-size:11px; font-weight:600; padding:3px 10px; border-radius:20px; margin-top:8px; }
        .b-core { background:#e0f2fe; color:#0369a1; }
        .b-active { background:#dcfce7; color:#16a34a; }
        .b-pending { background:#fef3c7; color:#92400e; }
        .summary-card { background:#fff; border:2px solid #2898D0; border-radius:16px; padding:22px 24px; max-width:560px; margin-left:auto; box-shadow:0 6px 24px rgba(40,152,208,.12); }
        .summary-card h3 { font-size:16px; font-weight:700; color:#111827; margin:0 0 12px; }
        .summary-table { width:100%; font-size:14px; margin-bottom:8px; }
        .summary-table td { padding:6px 0; border-bottom:1px dashed #e5eaf5; color:#374151; }
        .summary-row { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:8px 0; font-size:14px; color:#374151; }
        .summary-row.total-row { border-top:2px solid #e5eaf5; margin-top:4px; padding-top:12px; }
        .summary-row.total-row strong { font-size:24px; color:#2898D0; }
        .summary-note { font-size:12.5px; color:#92400e; background:#fef3c7; border-radius:8px; padding:8px 12px; margin-top:6px; }
        .save-bar {
            background:#fff; border-top:1px solid #e5eaf5; padding:16px 28px; display:flex; align-items:center;
            justify-content:flex-end; gap:16px; position:sticky; bottom:0; z-index:5; flex-wrap:wrap;
        }
        .save-bar .total { font-size:14px; color:#6b7280; }
        .save-bar .total strong { font-size:20px; color:#111827; margin-left:6px; }
</style>

    <!-- Flash messages -->
    <?php foreach (['success' => ['#dcfce7', '#86efac', '#166534', 'bi-check-circle-fill'], 'error' => ['#fee2e2', '#fca5a5', '#991b1b', 'bi-exclamation-triangle-fill']] as $type => [$bg, $border, $color, $icon]): ?>
        <?php if ($msg = session()->getFlashdata($type)): ?>
        <div style="<?= $padded ? 'margin:20px 28px 0;' : 'margin:0 0 16px;' ?>">
            <div style="background:<?= $bg ?>;border:1px solid <?= $border ?>;color:<?= $color ?>;border-radius:10px;padding:12px 18px;font-size:14px;font-weight:500;">
                <i class="bi <?= $icon ?> me-2"></i><?= esc($msg) ?>
            </div>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php
        $money    = static fn ($v) => '$' . number_format((float) $v, 2);
        $per      = static fn ($m) => lang('Customer.subs_month');
        $newCount = 0;
    ?>
    <form action="<?= base_url('modules/subscribe') ?>" method="POST" id="modulesForm">
        <?= csrf_field() ?>
        <input type="hidden" name="back" value="<?= esc(uri_string(), 'attr') ?>">
        <div class="<?= $padded ? 'content' : '' ?>">
            <p style="font-size:14px;color:#6b7280;margin:0 0 22px;max-width:820px;"><?= lang('Customer.subs_hint') ?></p>

            <?php if ($catalog === []): ?>
                <div class="text-center text-muted py-5"><i class="bi bi-box-seam" style="font-size:40px;"></i><p class="mt-2"><?= lang('Customer.subs_none') ?></p></div>
            <?php endif; ?>

            <?php foreach ($catalog as $group): $p = $group['product']; ?>
            <div class="group-title">
                <div class="group-icon" style="background:<?= esc($p['color'] ?: '#2898D0', 'attr') ?>"><i class="bi <?= esc($p['icon'] ?: 'bi-box-seam', 'attr') ?>"></i></div>
                <h2><?= esc($p['name']) ?></h2>
            </div>
            <div class="row g-3 mb-4">
                <?php foreach ($group['modules'] as $m):
                    $own     = $owned[$m['id']] ?? null;
                    $active  = $own && $own['status'] === \App\Libraries\Subscriptions::ACTIVE;
                    $pending = $own && ! $active;
                    $priced  = $m['priced'];
                    $core    = $m['is_core'];
                    $checked = $own || $core;
                    $locked  = $own || $core;
                    if (! $own) { $newCount++; }
                ?>
                <div class="col-sm-6 col-xl-4">
                    <label class="module-card <?= $checked ? 'selected' : '' ?> <?= $locked ? 'locked' : '' ?> <?= $active ? 'owned' : '' ?> ">
                        <input type="checkbox" class="module-check" name="modules[]" value="<?= esc($m['id'], 'attr') ?>"
                               data-price="<?= (float) $m['price'] ?>" data-new="<?= $own ? 0 : 1 ?>" data-name="<?= esc($m['label'], 'attr') ?>"
                               <?= $checked ? 'checked' : '' ?> <?= $locked ? 'disabled' : '' ?>>
                        <div class="module-name"><?= esc($m['label']) ?></div>
                        <div class="module-desc"><?= esc(mb_strimwidth($m['label_desc'], 0, 160, '…')) ?></div>
                        <?php if ($priced): ?>
                        <div class="module-price"><?= $money($m['price']) ?> <small><?= $per($m) ?></small></div>
                        <?php else: ?>
                        <div class="module-price" style="font-size:15px;color:#6b7280;"><?= lang('Customer.subs_price_soon') ?></div>
                        <?php endif; ?>
                        <?php if ($active): ?>
                            <span class="badge-soft b-active"><i class="bi bi-check-circle-fill me-1"></i><?= lang('Customer.subs_active_until', [date('d.m.Y', strtotime($own['expires_at']))]) ?></span>
                        <?php elseif ($pending): ?>
                            <span class="badge-soft b-pending"><i class="bi bi-hourglass-split me-1"></i><?= lang('Customer.subs_pending') ?></span>
                            <?php if (! empty($own['invoice_id'])): ?>
                                <a href="<?= base_url('invoices/' . $own['invoice_id']) ?>" class="ms-1" style="font-size:12px;"><?= lang('Customer.subs_view_invoice') ?></a>
                            <?php endif; ?>
                        <?php elseif ($core): ?>
                            <span class="badge-soft b-core" title="<?= esc(lang('Customer.subs_core_note'), 'attr') ?>"><i class="bi bi-shield-lock-fill me-1"></i><?= lang('Customer.subs_core') ?></span>
                        <?php endif; ?>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($catalog !== []): ?>
        <div class="<?= $padded ? 'content pt-0' : 'pt-2' ?>">
          <div class="summary-card">
            <?php if ($newCount === 0): ?>
              <div class="text-muted"><?= lang('Customer.subs_all_owned') ?></div>
            <?php else: ?>
              <h3><i class="bi bi-receipt me-2"></i><?= lang('Customer.subs_summary') ?></h3>
              <table class="summary-table" id="summaryLines"></table>
              <div class="summary-row">
                <span><?= lang('Customer.subs_monthly_subtotal') ?></span>
                <strong id="monthly">$0.00</strong>
              </div>
              <div class="summary-row">
                <label for="months"><?= lang('Customer.subs_period') ?></label>
                <select name="months" id="months" class="form-select form-select-sm" style="width:auto;">
                  <?php foreach (\App\Libraries\Subscriptions::PERIODS as $mo): ?>
                    <option value="<?= $mo ?>"><?= $mo === 1 ? lang('Customer.subs_1month') : lang('Customer.subs_months', [$mo]) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="summary-row total-row">
                <span><?= lang('Customer.subs_total_period') ?></span>
                <strong id="grandTotal">$0.00</strong>
              </div>
              <div class="summary-note" id="unpricedNote" style="display:none;"><i class="bi bi-info-circle me-1"></i><?= lang('Customer.subs_unpriced_note') ?></div>
              <div class="form-check mt-3" style="font-size:13.5px;">
                <input class="form-check-input" type="checkbox" name="agree" value="1" id="agreeOrder" required>
                <label class="form-check-label" for="agreeOrder"><?= lang('Customer.subs_agree') ?></label>
              </div>
              <button type="submit" class="btn btn-primary w-100 mt-3 py-2" id="subscribeBtn"><i class="bi bi-arrow-repeat me-2"></i><?= lang('Customer.subs_button') ?></button>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
    </form>

<script>
(function () {
    var boxes = document.querySelectorAll('.module-check');
    var soon = <?= json_encode(lang('Customer.subs_price_soon')) ?>;
    var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
    var money = function (v) { return '$' + v.toFixed(2); };
    function refresh() {
        var sum = 0, any = false, unpriced = false, rows = '';
        boxes.forEach(function (cb) {
            cb.closest('.module-card').classList.toggle('selected', cb.checked);
            if (!cb.checked || cb.dataset.new !== '1') return;
            var p = parseFloat(cb.dataset.price) || 0;
            any = true; sum += p; if (p <= 0) unpriced = true;
            rows += '<tr><td>' + esc(cb.dataset.name) + '</td><td class="text-end">' + (p > 0 ? money(p) : '<span class="text-muted">' + esc(soon) + '</span>') + '</td></tr>';
        });
        var months = parseInt((document.getElementById('months') || {}).value || '1', 10);
        var set = function (id, html) { var el = document.getElementById(id); if (el) el.innerHTML = html; };
        set('summaryLines', rows);
        set('monthly', money(sum));
        set('grandTotal', money(sum * months) + (unpriced ? ' +' : ''));
        var note = document.getElementById('unpricedNote'); if (note) note.style.display = unpriced ? '' : 'none';
        var b = document.getElementById('subscribeBtn'); if (b) b.disabled = !any;
    }
    boxes.forEach(function (cb) { cb.addEventListener('change', refresh); });
    var sel = document.getElementById('months'); if (sel) sel.addEventListener('change', refresh);
    refresh();
})();
</script>
