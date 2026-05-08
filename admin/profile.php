<?php
require __DIR__ . '/auth.php';
admin_require_login();

$me = admin_current_user();
$flash = ''; $flashType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed.'; $flashType = 'error';
  } else {
    $email = $me['email'];
    $data = [
      'name'   => trim($_POST['name'] ?? ''),
      'bio'    => trim($_POST['bio'] ?? ''),
      'avatar' => trim($_POST['avatar'] ?? ''),
    ];
    $newPass = $_POST['new_password'] ?? '';
    $newPass2 = $_POST['new_password_confirm'] ?? '';
    if ($newPass !== '' || $newPass2 !== '') {
      if ($newPass !== $newPass2) {
        $flash = 'Passwords do not match.'; $flashType = 'error';
      } elseif (strlen($newPass) < 8) {
        $flash = 'Password must be at least 8 characters.'; $flashType = 'error';
      } else {
        $data['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
      }
    }
    if (!$flash) {
      admin_save_user($email, $data);
      $flash = 'Profile saved.'; $flashType = 'success';
      $me = admin_current_user();
    }
  }
}

$pageTitle = 'Profile';
$activeTab = '';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap">
  <div class="admin-header"><h1>Your profile</h1></div>

  <?php if ($flash): ?><div class="flash flash-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <form method="post" class="edit-card">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">

    <div class="form-field">
      <label>Email</label>
      <input type="email" value="<?= htmlspecialchars($me['email']) ?>" disabled>
    </div>
    <div class="form-field">
      <label for="name">Display name</label>
      <input type="text" id="name" name="name" value="<?= htmlspecialchars($me['name'] ?? '') ?>">
    </div>
    <div class="form-field">
      <label for="bio">Bio</label>
      <textarea id="bio" name="bio" rows="4"><?= htmlspecialchars($me['bio'] ?? '') ?></textarea>
    </div>
    <div class="form-field">
      <label for="avatar">Avatar URL</label>
      <input type="url" id="avatar" name="avatar" value="<?= htmlspecialchars($me['avatar'] ?? '') ?>" placeholder="/prayer/uploads/me.jpg">
    </div>

    <h3 style="font-family:var(--serif);margin-top:1.5rem;">Change password</h3>
    <div class="form-field">
      <label for="new_password">New password</label>
      <input type="password" id="new_password" name="new_password" autocomplete="new-password">
      <div class="form-help">Leave blank to keep your current password.</div>
    </div>
    <div class="form-field">
      <label for="new_password_confirm">Confirm new password</label>
      <input type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password">
    </div>

    <button type="submit" class="btn btn-primary">Save profile</button>
  </form>
</div>

</body></html>
