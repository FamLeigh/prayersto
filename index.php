<?php
require __DIR__ . '/prayer/lib.php';
require __DIR__ . '/pages/lib.php';
require __DIR__ . '/includes/format.php';
require __DIR__ . '/includes/theme.php';

// If a /pages/data/home.json exists, use it as the homepage hero copy.
$home = pgs_load('home');
$heroTitle = $home['title']        ?? 'A Quiet Place for <em>Catholic Prayer</em>.';
$heroLead  = $home['excerpt']      ?? 'Novenas, prayers to Mother Mary, the Holy Spirit and the saints — written, read aloud, and gathered into a Book of Prayers.';

// Recent posts for the homepage grid (top 9)
$posts = array_filter(pt_all_posts(), fn($p) => ($p['status'] ?? 'published') === 'published');
$recent = array_slice($posts, 0, 9);

$pageTitle = 'Prayers To — Catholic Prayers, Novenas & Devotions';
$pageDesc  = 'A Catholic prayer resource by Kevin B. Leigh. Novenas, prayers to Mother Mary, the Holy Spirit, and the saints.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
  <link rel="canonical" href="<?= htmlspecialchars(pt_canonical_url('/')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDesc) ?>">
  <meta property="og:url" content="<?= htmlspecialchars(pt_canonical_url('/')) ?>">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body>
<?php include __DIR__ . '/includes/nav.php'; ?>

<section class="hero">
  <div class="container">
    <p class="section-eyebrow">Prayers To</p>
    <h1><?= $heroTitle /* allowed to contain <em> */ ?></h1>
    <span class="hero-ornament" aria-hidden="true"></span>
    <p class="lead"><?= htmlspecialchars($heroLead) ?></p>
    <p>
      <a href="/prayer/" class="btn btn-primary btn-lg">Read the Prayers</a>
      <a href="/book-of-prayers/" class="btn btn-outline btn-lg">The Book of Prayers</a>
    </p>
  </div>
</section>

<?php if (!empty($home['content_html'])): ?>
<section class="section section-light">
  <div class="container" style="max-width:44rem;">
    <div class="page-body">
      <?= pt_safe_html($home['content_html']) ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <p class="section-eyebrow">Recent</p>
    <h2 class="section-title">From the Book of Prayers</h2>

    <?php if (!$recent): ?>
      <p style="text-align:center;color:var(--ink-soft);">
        No posts yet. <a href="/admin/">Create the first one →</a>
      </p>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($recent as $p): ?>
          <a href="<?= htmlspecialchars(pt_post_url($p)) ?>" class="post-card">
            <?php if (!empty($p['featured_image'])): ?>
              <div class="post-card-image">
                <img src="<?= htmlspecialchars($p['featured_image']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" loading="lazy">
              </div>
            <?php endif; ?>
            <div class="post-card-body">
              <div class="post-card-meta"><?= htmlspecialchars(pt_format_date($p['date'] ?? '')) ?></div>
              <h3 class="post-card-title"><?= htmlspecialchars($p['title']) ?></h3>
              <p class="post-card-excerpt"><?= htmlspecialchars($p['excerpt'] ?? pt_excerpt($p['content_html'] ?? '', 160)) ?></p>
              <?php if (!empty($p['tags'])): ?>
                <div class="post-card-tags">
                  <?php foreach (array_slice($p['tags'], 0, 3) as $t): ?>
                    <span class="tag-chip"><?= htmlspecialchars($t) ?></span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
      <p style="text-align:center;margin-top:2rem;">
        <a href="/prayer/" class="btn btn-outline">Browse all prayers →</a>
      </p>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
