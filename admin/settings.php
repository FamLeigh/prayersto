<?php
require __DIR__ . '/auth.php';
admin_require_login();
admin_require_admin();

$flash = ''; $flashType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed.'; $flashType = 'error';
  } else {
    $cfg = admin_config();
    $cfg['site_name'] = trim($_POST['site_name'] ?? 'Prayers To');
    admin_save_config($cfg, false);
    $flash = 'Settings saved.'; $flashType = 'success';
  }
}

$cfg = admin_config();
$pageTitle = 'Settings';
$activeTab = 'settings';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap">
  <div class="admin-header"><h1>Settings</h1></div>

  <?php if ($flash): ?><div class="flash flash-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <form method="post" class="edit-card">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">

    <div class="form-field">
      <label for="site_name">Site name</label>
      <input type="text" id="site_name" name="site_name" value="<?= htmlspecialchars($cfg['site_name'] ?? 'Prayers To') ?>">
    </div>

    <button type="submit" class="btn btn-primary">Save</button>
  </form>
</div>

</body></html>
