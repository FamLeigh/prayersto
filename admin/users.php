<?php
require __DIR__ . '/auth.php';
admin_require_login();
admin_require_admin();

$flash = ''; $flashType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed.'; $flashType = 'error';
  } else {
    $action = $_POST['_action'] ?? '';
    if ($action === 'add') {
      $email = trim(strtolower($_POST['email'] ?? ''));
      $name  = trim($_POST['name'] ?? '');
      $role  = $_POST['role'] ?? 'admin';
      $pass  = $_POST['password'] ?? '';
      if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $flash = 'Invalid email.'; $flashType = 'error';
      } elseif (admin_user($email)) {
        $flash = 'A user with that email already exists.'; $flashType = 'error';
      } elseif (strlen($pass) < 8) {
        $flash = 'Password must be at least 8 characters.'; $flashType = 'error';
      } else {
        admin_save_user($email, [
          'name' => $name,
          'role' => $role,
          'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
        ]);
        $flash = "Added $email."; $flashType = 'success';
      }
    } elseif ($action === 'delete') {
      $email = $_POST['email'] ?? '';
      if ($email && $email !== ($me['email'] ?? '')) {
        if (admin_delete_user($email)) {
          $flash = "Deleted $email."; $flashType = 'success';
        } else {
          $flash = "Could not delete $email."; $flashType = 'error';
        }
      } else {
        $flash = "You can't delete yourself."; $flashType = 'error';
      }
    } elseif ($action === 'update_role') {
      $email = $_POST['email'] ?? '';
      $role  = $_POST['role'] ?? 'admin';
      if (admin_user($email)) {
        admin_save_user($email, ['role' => $role]);
        $flash = "Updated role for $email."; $flashType = 'success';
      }
    }
  }
}

$users = admin_users();
$pageTitle = 'Users';
$activeTab = 'users';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap">
  <div class="admin-header"><h1>Users</h1></div>

  <?php if ($flash): ?><div class="flash flash-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <table class="admin-table">
    <thead><tr><th>Email</th><th>Name</th><th>Role</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($users as $email => $u): ?>
        <tr>
          <td>
            <strong><?= htmlspecialchars($email) ?></strong>
            <?php if ($email === ($me['email'] ?? '')): ?> <small style="color:var(--ink-soft);">(you)</small><?php endif; ?>
          </td>
          <td><?= htmlspecialchars($u['name'] ?? '') ?></td>
          <td>
            <form method="post" style="display:flex;gap:0.4rem;align-items:center;">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
              <input type="hidden" name="_action" value="update_role">
              <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
              <select name="role" onchange="this.form.submit();" style="padding:0.3rem 0.5rem;font-size:0.85rem;">
                <?php foreach (admin_roles() as $rk => $rl): ?>
                  <option value="<?= $rk ?>" <?= ($u['role'] ?? 'admin') === $rk ? 'selected' : '' ?>><?= htmlspecialchars($rl) ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </td>
          <td style="text-align:right;">
            <?php if ($email !== ($me['email'] ?? '')): ?>
              <form method="post" style="display:inline;" onsubmit="return confirm('Delete <?= htmlspecialchars($email) ?>?');">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                <input type="hidden" name="_action" value="delete">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <button type="submit" class="btn btn-outline" style="padding:0.3rem 0.6rem;font-size:0.8rem;color:#7a1f2b;border-color:#f1c4ca;">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="edit-card" style="margin-top:1.5rem;">
    <h3>Add a user</h3>
    <form method="post">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
      <input type="hidden" name="_action" value="add">
      <div class="form-field"><label for="u_email">Email</label><input type="email" id="u_email" name="email" required></div>
      <div class="form-field"><label for="u_name">Name</label><input type="text" id="u_name" name="name"></div>
      <div class="form-field">
        <label for="u_role">Role</label>
        <select id="u_role" name="role">
          <?php foreach (admin_roles() as $rk => $rl): ?>
            <option value="<?= $rk ?>"><?= htmlspecialchars($rl) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field"><label for="u_pass">Password</label><input type="password" id="u_pass" name="password" required minlength="8"></div>
      <button type="submit" class="btn btn-primary">Add user</button>
    </form>
  </div>
</div>

</body></html>
