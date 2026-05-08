<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/../admin/auth.php';
require __DIR__ . '/../includes/format.php';
require __DIR__ . '/../includes/theme.php';
$isAdmin = admin_is_logged_in();

$slug = $_GET['slug'] ?? '';
$post = pt_load($slug);
if (!$post) { http_response_code(404); }

// Prev/next across published posts (newest-first list)
$prevPost = null; $nextPost = null;
if ($post && ($post['status'] ?? 'published') === 'published') {
  $published = array_values(array_filter(pt_all_posts(), fn($p) => ($p['status'] ?? 'published') === 'published'));
  foreach ($published as $i => $p) {
    if (($p['slug'] ?? '') === $slug) {
      if ($i > 0) $nextPost = $published[$i - 1];
      if ($i < count($published) - 1) $prevPost = $published[$i + 1];
      break;
    }
  }
}

$seoTitle = $post['seo_title']       ?? ($post['title'] ?? 'Not Found');
$seoDesc  = $post['seo_description'] ?? ($post['excerpt'] ?? '');
$canonical = $post['canonical_url']  ?? pt_canonical_url();
$ogImage  = $post['og_image']        ?? ($post['featured_image'] ?? '');
$keywords = $post['seo_keywords']    ?? implode(', ', $post['tags'] ?? []);
$noindex  = !empty($post['noindex']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($seoTitle) ?><?= $post ? ' — Prayers To' : '' ?></title>
  <meta name="description" content="<?= htmlspecialchars($seoDesc) ?>">
  <?php if ($keywords): ?><meta name="keywords" content="<?= htmlspecialchars($keywords) ?>"><?php endif; ?>
  <?php if ($noindex): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
  <link rel="canonical" href="<?= htmlspecialchars($canonical) ?>">
  <meta property="og:type" content="article">
  <meta property="og:title" content="<?= htmlspecialchars($seoTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($seoDesc) ?>">
  <meta property="og:url" content="<?= htmlspecialchars(pt_canonical_url()) ?>">
  <?php if ($ogImage): ?><meta property="og:image" content="<?= htmlspecialchars(pt_absolute_url($ogImage)) ?>"><?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<?php if ($isAdmin && $post): ?>
  <div class="admin-warning-banner">
    ✏️ Admin view —
    <a href="/admin/edit.php?slug=<?= urlencode($post['slug']) ?>">Edit this prayer</a> ·
    <a href="/admin/dashboard.php">Dashboard</a>
  </div>
<?php endif; ?>

<?php if (!$post): ?>
  <article class="article">
    <header class="article-header">
      <h1 class="article-title">Prayer Not Found</h1>
      <p class="article-lead">We couldn't find that prayer.</p>
    </header>
    <p style="text-align:center;"><a href="/prayer/" class="btn btn-primary">Browse all prayers</a></p>
  </article>
<?php else: ?>
  <article class="article">
    <header class="article-header">
      <div class="article-meta">
        <?= htmlspecialchars(pt_format_date($post['date'] ?? '')) ?>
        <?php if (!empty($post['author'])): ?> · By <?= htmlspecialchars($post['author']) ?><?php endif; ?>
      </div>
      <h1 class="article-title"><?= htmlspecialchars($post['title']) ?></h1>
      <?php if (!empty($post['excerpt'])): ?>
        <p class="article-lead"><?= htmlspecialchars($post['excerpt']) ?></p>
      <?php endif; ?>
    </header>

    <?php if (!empty($post['featured_image'])): ?>
      <div class="article-featured">
        <img src="<?= htmlspecialchars($post['featured_image']) ?>" alt="<?= htmlspecialchars($post['title']) ?>">
      </div>
    <?php endif; ?>

    <div class="article-body">
      <?= pt_safe_html($post['content_html'] ?? '') ?>
    </div>

    <?php if (!empty($post['tags'])): ?>
      <div style="margin-top:2rem;display:flex;flex-wrap:wrap;gap:0.4rem;">
        <?php foreach ($post['tags'] as $t): ?>
          <a class="tag-chip" href="/prayer/?tag=<?= urlencode($t) ?>" style="text-decoration:none;"><?= htmlspecialchars($t) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($prevPost || $nextPost): ?>
      <nav class="article-nav" aria-label="More prayers">
        <?php if ($prevPost): ?>
          <a href="<?= htmlspecialchars(pt_post_url($prevPost)) ?>">
            <small>← Older</small>
            <strong><?= htmlspecialchars($prevPost['title']) ?></strong>
          </a>
        <?php else: ?><span></span><?php endif; ?>
        <?php if ($nextPost): ?>
          <a href="<?= htmlspecialchars(pt_post_url($nextPost)) ?>" class="article-nav-next">
            <small>Newer →</small>
            <strong><?= htmlspecialchars($nextPost['title']) ?></strong>
          </a>
        <?php else: ?><span></span><?php endif; ?>
      </nav>
    <?php endif; ?>
  </article>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
