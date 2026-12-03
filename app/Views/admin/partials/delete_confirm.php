<?php
/**
 * Delete confirmation modal + handler for any button with class "js-delete".
 * Button attributes: data-action="POST url", data-label="what is deleted".
 */
?>
<?= view('admin/partials/delete_modal') ?>
<script>
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-delete');
    if (!btn) return;
    e.preventDefault();
    document.getElementById('deleteForm').action = btn.dataset.action;
    document.getElementById('deleteLabel').textContent = btn.dataset.label;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteModal')).show();
  });
</script>
