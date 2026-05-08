<?php
// Public-site nav. Render after <body>.
require_once __DIR__ . '/../admin/auth.php';
$navIsAdmin = admin_is_logged_in();
$root = '/';
?>
<header class="site-header">
  <div class="container site-header-inner">
    <a href="<?= $root ?>" class="site-brand">
      <span class="site-brand-mark" aria-hidden="true">
        <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 3v26"/>
          <path d="M9 9h14"/>
          <path d="M11 18c0-2.5 2.2-4 5-4s5 1.5 5 4-2.2 4-5 4"/>
        </svg>
      </span>
      <span class="site-brand-text">
        <strong>Prayers&nbsp;To</strong>
        <small>Catholic prayers, novenas &amp; devotions</small>
      </span>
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
      <a href="/novenas/">Novenas</a>
      <a href="/list-of-prayers-with-mother-mary/">Mother Mary</a>
      <a href="/list-of-prayers-to-the-holy-spirit/">Holy Spirit</a>
      <a href="/about-kevin-leigh/">Author</a>
      <?php if ($navIsAdmin): ?>
        <a href="/admin/dashboard.php" class="site-nav-admin">Admin</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
