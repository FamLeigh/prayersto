<?php
// Shared admin layout. Include AFTER requiring auth.php and admin_require_login().
$activeTab = $activeTab ?? '';
$pageTitle = $pageTitle ?? 'Admin';
$me        = admin_current_user();
$myName    = $me && !empty($me['name']) ? $me['name'] : ($me['email'] ?? '');
$myAvatar  = $me['avatar'] ?? '';
$myInitial = strtoupper(substr($myName ?: 'A', 0, 1));
$isAdmin   = admin_current_role() === 'admin';
require_once __DIR__ . '/../includes/theme.php';

function admin_nav_icon(string $name): string {
  $c = 'width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';
  switch ($name) {
    case 'dashboard': return "<svg $c><rect x='3' y='3' width='7' height='7'/><rect x='14' y='3' width='7' height='7'/><rect x='14' y='14' width='7' height='7'/><rect x='3' y='14' width='7' height='7'/></svg>";
    case 'posts':     return "<svg $c><path d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'/><polyline points='14 2 14 8 20 8'/><line x1='16' y1='13' x2='8' y2='13'/><line x1='16' y1='17' x2='8' y2='17'/></svg>";
    case 'pages':     return "<svg $c><rect x='4' y='3' width='16' height='18' rx='2'/><line x1='8' y1='8' x2='16' y2='8'/><line x1='8' y1='12' x2='16' y2='12'/><line x1='8' y1='16' x2='12' y2='16'/></svg>";
    case 'media':     return "<svg $c><rect x='3' y='3' width='18' height='18' rx='2' ry='2'/><circle cx='8.5' cy='8.5' r='1.5'/><polyline points='21 15 16 10 5 21'/></svg>";
    case 'import':    return "<svg $c><path d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'/><polyline points='7 10 12 15 17 10'/><line x1='12' y1='15' x2='12' y2='3'/></svg>";
    case 'users':     return "<svg $c><path d='M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2'/><circle cx='9' cy='7' r='4'/><path d='M23 21v-2a4 4 0 0 0-3-3.87'/><path d='M16 3.13a4 4 0 0 1 0 7.75'/></svg>";
    case 'settings':  return "<svg $c><circle cx='12' cy='12' r='3'/><path d='M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z'/></svg>";
    case 'external':  return "<svg $c><path d='M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6'/><polyline points='15 3 21 3 21 9'/><line x1='10' y1='14' x2='21' y2='3'/></svg>";
    case 'sidebar-toggle': return "<svg $c><rect x='3' y='3' width='18' height='18' rx='2'/><line x1='9' y1='3' x2='9' y2='21'/></svg>";
    case 'menu':      return "<svg $c><line x1='3' y1='12' x2='21' y2='12'/><line x1='3' y1='6' x2='21' y2='6'/><line x1='3' y1='18' x2='21' y2='18'/></svg>";
  }
  return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Prayers To Admin</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
  <script>
    (function () {
      try {
        if (localStorage.getItem('adminNavCollapsed') === '1') {
          document.documentElement.dataset.navCollapsed = '1';
        }
      } catch (_) {}
    })();
  </script>
  <style>
    html[data-nav-collapsed="1"] body.admin-shell { padding-left: var(--admin-nav-w-collapsed); }
    html[data-nav-collapsed="1"] body.admin-shell .admin-nav { width: var(--admin-nav-w-collapsed); }
  </style>
</head>
<body class="admin-shell">

<div class="admin-mobile-topbar">
  <button type="button" aria-label="Open menu" onclick="adminNavMobileOpen();"><?= admin_nav_icon('menu') ?></button>
  <strong><?= htmlspecialchars($pageTitle) ?></strong>
  <span style="width:28px;"></span>
</div>

<nav class="admin-nav" id="admin-nav" aria-label="Admin navigation">
  <div class="admin-nav-inner">

    <div class="admin-nav-brand">
      <span class="admin-nav-mark" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 3v26"/><path d="M9 9h14"/>
        </svg>
      </span>
      <span class="admin-nav-brand-text">Prayers To</span>
      <button type="button" class="admin-nav-toggle" id="admin-nav-toggle" aria-label="Collapse sidebar" title="Collapse sidebar">
        <?= admin_nav_icon('sidebar-toggle') ?>
      </button>
    </div>

    <div class="admin-nav-links">
      <a href="/" target="_blank" title="Open the public site in a new tab"><?= admin_nav_icon('external') ?><span class="nav-label">View Site</span></a>
      <a href="dashboard.php" class="<?= $activeTab === 'dashboard' ? 'active' : '' ?>"><?= admin_nav_icon('dashboard') ?><span class="nav-label">Dashboard</span></a>
      <a href="index.php"     class="<?= $activeTab === 'posts'     ? 'active' : '' ?>"><?= admin_nav_icon('posts') ?><span class="nav-label">Posts</span></a>
      <a href="pages.php"     class="<?= $activeTab === 'pages'     ? 'active' : '' ?>"><?= admin_nav_icon('pages') ?><span class="nav-label">Pages</span></a>
      <a href="media.php"     class="<?= $activeTab === 'media'     ? 'active' : '' ?>"><?= admin_nav_icon('media') ?><span class="nav-label">Media</span></a>

      <?php if ($isAdmin): ?>
        <div class="admin-nav-group-label">Admin</div>
        <a href="import.php"   class="<?= $activeTab === 'import'   ? 'active' : '' ?>"><?= admin_nav_icon('import') ?><span class="nav-label">Import</span></a>
        <a href="users.php"    class="<?= $activeTab === 'users'    ? 'active' : '' ?>"><?= admin_nav_icon('users') ?><span class="nav-label">Users</span></a>
        <a href="settings.php" class="<?= $activeTab === 'settings' ? 'active' : '' ?>"><?= admin_nav_icon('settings') ?><span class="nav-label">Settings</span></a>
      <?php endif; ?>
    </div>

    <div class="admin-nav-bottom">
      <div style="position:relative;">
        <button type="button" class="nav-user-btn" onclick="document.getElementById('nav-user-dropdown').classList.toggle('open');">
          <?php if ($myAvatar): ?>
            <img src="<?= htmlspecialchars($myAvatar) ?>" alt="" style="width:32px;height:32px;border-radius:999px;object-fit:cover;flex:0 0 auto;">
          <?php else: ?>
            <span class="nav-user-avatar-initial"><?= htmlspecialchars($myInitial) ?></span>
          <?php endif; ?>
          <span class="nav-user-name"><?= htmlspecialchars($myName) ?></span>
          <svg class="nav-user-caret" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="nav-user-dropdown" id="nav-user-dropdown">
          <div class="nav-user-dropdown-head">
            <strong><?= htmlspecialchars($myName) ?></strong>
            <small><?= htmlspecialchars($me['email'] ?? '') ?></small>
          </div>
          <a href="profile.php">Edit Profile</a>
          <?php if ($isAdmin): ?><a href="users.php">Manage Users</a><?php endif; ?>
          <hr>
          <a href="logout.php">Log Out</a>
        </div>
      </div>
    </div>

  </div>
</nav>
<div class="admin-nav-overlay" onclick="adminNavMobileClose();"></div>

<script>
  (function () {
    var nav = document.getElementById('admin-nav');
    var body = document.body;
    var toggle = document.getElementById('admin-nav-toggle');
    try {
      if (localStorage.getItem('adminNavCollapsed') === '1') {
        nav.classList.add('collapsed');
        body.classList.add('nav-collapsed');
      }
    } catch (_) {}
    toggle.addEventListener('click', function () {
      var collapsed = nav.classList.toggle('collapsed');
      body.classList.toggle('nav-collapsed', collapsed);
      try { localStorage.setItem('adminNavCollapsed', collapsed ? '1' : '0'); } catch (_) {}
    });
    window.adminNavMobileOpen  = function () { nav.classList.add('mobile-open'); };
    window.adminNavMobileClose = function () { nav.classList.remove('mobile-open'); };
    document.addEventListener('click', function (e) {
      var dd = document.getElementById('nav-user-dropdown');
      var btn = document.querySelector('.nav-user-btn');
      if (!dd || !btn) return;
      if (!dd.contains(e.target) && !btn.contains(e.target)) dd.classList.remove('open');
    });
  })();
</script>

<?php if (admin_is_default_password()): ?>
  <div class="admin-warning-banner">
    <strong>⚠ A user still has the default password.</strong> Change it in <a href="profile.php">Profile →</a>
  </div>
<?php endif; ?>
