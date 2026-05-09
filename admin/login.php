<?php
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../includes/theme.php';

$error = '';
$ip    = $_SERVER['REMOTE_ADDR'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!empty($_POST['website'])) {
    admin_login_throttle_record_failure($ip);
    sleep(1);
    $error = 'Incorrect email or password.';
  } else {
    $locked = admin_login_locked_seconds($ip);
    if ($locked > 0) {
      $mins = (int) ceil($locked / 60);
      $error = "Too many failed attempts. Try again in {$mins} minute" . ($mins === 1 ? '' : 's') . '.';
    } else {
      sleep(1);
      $email = trim(strtolower($_POST['email'] ?? ''));
      $pass  = $_POST['password'] ?? '';
      if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        admin_login_throttle_record_failure($ip);
        $error = 'Incorrect email or password.';
      } else {
        $u = admin_user($email);
        if ($u && password_verify($pass, $u['password_hash'] ?? '')) {
          if (!admin_can_login($u)) {
            admin_login_throttle_record_failure($ip);
            $error = 'This account does not have permission to sign in.';
          } else {
            admin_login_throttle_clear($ip);
            session_regenerate_id(true);
            $_SESSION['admin_user'] = $email;
            unset($_SESSION['admin_redirect']);
            header('Location: dashboard.php');
            exit;
          }
        } else {
          admin_login_throttle_record_failure($ip);
          $error = 'Incorrect email or password.';
        }
      }
    }
  }
}

if (admin_is_logged_in()) { header('Location: dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — Prayers To Admin</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body class="login-body">

<div class="login-card">
  <a href="/" style="display:block;text-align:center;margin-bottom:1.2rem;">
    <img src="/prayer/uploads/prayersto-logo.png" alt="Prayers To" style="max-width:240px;height:auto;display:inline-block;">
  </a>
  <p class="login-sub">Admin sign-in</p>

  <?php if ($error): ?>
    <div class="login-alert error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if (admin_is_default_password()): ?>
    <div class="login-alert warning">
      Default password still active. Change it in Profile after sign-in.
    </div>
  <?php endif; ?>

  <form method="post" autocomplete="on">
    <input type="text" name="website" class="login-hp" tabindex="-1" autocomplete="off" aria-hidden="true">

    <div class="form-field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required autofocus
             autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false">
    </div>

    <div class="form-field">
      <label for="password" style="display:flex;justify-content:space-between;align-items:center;">
        <span>Password</span>
        <button type="button" id="toggle-pass" class="link-btn">Show</button>
      </label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <button type="submit" class="btn btn-primary btn-lg login-submit">Sign In</button>
  </form>

  <p class="login-footer"><a href="/">← Back to public site</a></p>
</div>

<script>
  const pass = document.getElementById('password');
  const toggle = document.getElementById('toggle-pass');
  toggle.addEventListener('click', () => {
    const isPass = pass.type === 'password';
    pass.type = isPass ? 'text' : 'password';
    toggle.textContent = isPass ? 'Hide' : 'Show';
  });
</script>
</body>
</html>
