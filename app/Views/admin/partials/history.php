<?php
/**
 * Created-by + edit history card.
 * Expects: $history (Activity::history), $creator (?string), optional $createdAt.
 */
$labels = [
    'created'        => ['Created', 'bi-plus-circle', '#16a34a'],
    'updated'        => ['Edited', 'bi-pencil', '#2898D0'],
    'deleted'        => ['Deleted', 'bi-trash', '#dc2626'],
    'status'         => ['Status changed', 'bi-arrow-repeat', '#d97706'],
    'paid'           => ['Marked as paid', 'bi-check-circle', '#16a34a'],
    'unpaid'         => ['Marked as unpaid', 'bi-arrow-counterclockwise', '#d97706'],
    'reply'          => ['Replied', 'bi-chat-left-text', '#2898D0'],
    'closed'         => ['Closed', 'bi-lock', '#6b7280'],
    'image_added'    => ['Image added', 'bi-image', '#2898D0'],
    'image_deleted'  => ['Image removed', 'bi-image', '#dc2626'],
    'feature_added'  => ['Feature added', 'bi-toggles', '#16a34a'],
    'feature_edited' => ['Feature edited', 'bi-toggles', '#2898D0'],
    'feature_deleted'=> ['Feature removed', 'bi-toggles', '#dc2626'],
];
$fmt = static function ($v): string {
    if ($v === null || $v === '') {
        return '—';
    }
    $v = (string) $v;

    return mb_strlen($v) > 80 ? mb_substr($v, 0, 80) . '…' : $v;
};
$people = \App\Libraries\Activity::members($history);
?>
<div class="card border-0 shadow-sm rounded-3 mb-3">
  <div class="card-body p-4">
    <h6 style="font-weight:700;margin-bottom:14px;"><i class="bi bi-clock-history me-1"></i> History</h6>

    <div style="font-size:13px;margin-bottom:12px;">
      <span style="color:var(--text-muted);">Created by</span>
      <strong><?= esc($creator ?? 'Unknown') ?></strong>
      <?php if (! empty($createdAt)): ?>
        <span style="color:var(--text-muted);">· <?= date('M d, Y H:i', strtotime($createdAt)) ?></span>
      <?php endif; ?>
    </div>

    <?php if ($people): ?>
      <div class="d-flex flex-wrap gap-1 mb-3">
        <?php foreach ($people as $p): ?>
          <span class="badge rounded-pill" style="background:rgba(40,152,208,.12);color:#2898D0;font-weight:500;"
                title="<?= (int) $p['actions'] ?> action(s), last <?= esc($p['last']) ?>">
            <i class="bi bi-person"></i> <?= esc($p['name']) ?> · <?= (int) $p['actions'] ?>
          </span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (empty($history)): ?>
      <div style="font-size:13px;color:var(--text-muted);">No changes recorded yet.</div>
    <?php else: ?>
      <div style="max-height:420px;overflow-y:auto;">
        <?php foreach ($history as $h): [$label, $icon, $color] = $labels[$h['action']] ?? [ucfirst($h['action']), 'bi-dot', '#6b7280']; ?>
          <div style="border-left:2px solid <?= $color ?>;padding:2px 0 10px 12px;margin-left:4px;">
            <div style="font-size:13px;">
              <i class="bi <?= $icon ?>" style="color:<?= $color ?>;"></i>
              <strong><?= esc($label) ?></strong> by <?= esc($h['who']) ?>
            </div>
            <div style="font-size:11px;color:var(--text-muted);"><?= date('M d, Y H:i', strtotime($h['created_at'])) ?></div>
            <?php if (! empty($h['changes'])): ?>
              <ul style="font-size:12px;margin:4px 0 0;padding-left:16px;color:var(--text-muted);">
                <?php foreach ($h['changes'] as $field => $change): ?>
                  <li>
                    <span style="font-weight:600;"><?= esc(str_replace('_', ' ', (string) $field)) ?>:</span>
                    <?php if (is_array($change) && array_key_exists(0, $change) && array_key_exists(1, $change)): ?>
                      <span style="text-decoration:line-through;opacity:.7;"><?= esc($fmt($change[0])) ?></span>
                      → <?= esc($fmt($change[1])) ?>
                    <?php else: ?>
                      <?= esc($fmt(is_array($change) ? json_encode($change) : $change)) ?>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
