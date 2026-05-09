<?php
// Public-site nav. Render after <body>.
require_once __DIR__ . '/../admin/auth.php';
$navIsAdmin = admin_is_logged_in();
$root = '/';
?>
<header class="site-header">
  <div class="container site-header-inner">
    <a href="<?= $root ?>" class="site-brand" aria-label="Prayers To — home">
      <img src="/prayer/uploads/prayersto-logo.png" alt="Prayers To" class="site-brand-logo">
    </a>

    <button type="button" class="site-nav-toggle" aria-label="Toggle menu" onclick="document.body.classList.toggle('site-nav-open')">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="3" y1="12" x2="21" y2="12"/>
        <line x1="3" y1="6"  x2="21" y2="6"/>
        <line x1="3" y1="18" x2="21" y2="18"/>
      </svg>
    </button>

    <nav class="site-nav" aria-label="Main">
      <a href="<?= $root ?>">Home</a>
      <a href="/prayer/">Book of Prayers</a>
      <a href="/#free-stuff">Free Stuff</a>
      <a href="/about-kevin-leigh/">Author</a>
      <?php if ($navIsAdmin): ?>
        <a href="/admin/dashboard.php" class="site-nav-admin">Admin</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
