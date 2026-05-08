<?php
require __DIR__ . '/pages/lib.php';
require __DIR__ . '/admin/auth.php';
require __DIR__ . '/includes/format.php';
require __DIR__ . '/includes/theme.php';
$isAdmin = admin_is_logged_in();

$slug = $_GET['slug'] ?? '';
$page = pgs_load($slug);
if (!$page) { http_response_code(404); }

$seoTitle = $page['seo_title']       ?? ($page['title'] ?? 'Not Found');
$seoDesc  = $page['seo_description'] ?? ($page['excerpt'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($seoTitle) ?><?= $page ? ' — Prayers To' : '' ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDesc) ?>">
  <link rel="canonical" href="<?= htmlspecialchars(pt_canonical_url()) ?>">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>

<?php if ($isAdmin && $page): ?>
  <div class="admin-warning-banner">
    ✏️ Admin view —
    <a href="/admin/edit-page.php?slug=<?= urlencode($page['slug']) ?>">Edit this page</a> ·
    <a href="/admin/dashboard.php">Dashboard</a>
  </div>
<?php endif; ?>

<?php if (!$page): ?>
  <article class="page">
    <header class="page-header">
      <h1>Page Not Found</h1>
      <p style="color:var(--ink-soft);">We couldn't find that page.</p>
    </header>
    <p style="text-align:center;"><a href="/" class="btn btn-primary">Back to home</a></p>
  </article>
<?php else: ?>
  <article class="page">
    <header class="page-header">
      <h1><?= htmlspecialchars($page['title']) ?></h1>
      <?php if (!empty($page['excerpt'])): ?>
        <p style="font-family:var(--serif);font-style:italic;color:var(--ink-soft);font-size:1.2rem;">
          <?= htmlspecialchars($page['excerpt']) ?>
        </p>
      <?php endif; ?>
    </header>

    <?php if (!empty($page['featured_image'])): ?>
      <div style="margin-bottom:2rem;border-radius:6px;overflow:hidden;">
        <img src="<?= htmlspecialchars($page['featured_image']) ?>" alt="<?= htmlspecialchars($page['title']) ?>">
      </div>
    <?php endif; ?>

    <div class="page-body">
      <?= pt_safe_html($page['content_html'] ?? '') ?>
    </div>
  </article>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
