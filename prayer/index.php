<?php
require __DIR__ . '/lib.php';
require __DIR__ . '/../admin/auth.php';
require __DIR__ . '/../includes/format.php';
require __DIR__ . '/../includes/theme.php';
$isAdmin = admin_is_logged_in();

$posts = array_filter(pt_all_posts(), fn($p) => ($p['status'] ?? 'published') === 'published');

$filterTag = trim($_GET['tag'] ?? '');
$filterCat = trim($_GET['category'] ?? '');
if ($filterTag !== '') {
  $posts = array_filter($posts, fn($p) => !empty($p['tags']) && in_array($filterTag, $p['tags'], true));
}
if ($filterCat !== '') {
  $posts = array_filter($posts, fn($p) => !empty($p['categories']) && in_array($filterCat, $p['categories'], true));
}

$pageTitle = $filterTag ? "Tagged: $filterTag" : ($filterCat ? "Category: $filterCat" : 'Book of Prayers');
$pageDesc  = 'Catholic prayers, novenas, and devotions — to Mother Mary, the Holy Spirit, and the saints.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Prayers To</title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
  <link rel="canonical" href="<?= htmlspecialchars(pt_canonical_url()) ?>">
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/css/styles.css">
  <?= site_theme_style_tag() ?>
</head>
<body>
<?php include __DIR__ . '/../includes/nav.php'; ?>

<section class="hero">
  <div class="container">
    <p class="section-eyebrow">Prayers To</p>
    <h1>
      <?php if ($filterTag): ?>
        Tagged: <em><?= htmlspecialchars($filterTag) ?></em>
      <?php elseif ($filterCat): ?>
        <em><?= htmlspecialchars($filterCat) ?></em>
      <?php else: ?>
        The <em>Book of Prayers</em>
      <?php endif; ?>
    </h1>
    <span class="hero-ornament" aria-hidden="true"></span>
    <p class="lead"><?= htmlspecialchars($pageDesc) ?></p>
  </div>
</section>

<section class="section section-light">
  <div class="container">
    <div style="margin-bottom:1.5rem;">
      <input type="search" id="prayer-search" placeholder="Search prayers…" style="width:100%;max-width:32rem;padding:0.7rem 1rem;font-size:1rem;border:1px solid var(--rule);border-radius:6px;background:#fff;">
    </div>

    <?php if (!$posts): ?>
      <p style="text-align:center;color:var(--ink-soft);padding:3rem 0;">
        <?php if ($filterTag || $filterCat): ?>
          No prayers match this filter. <a href="/prayer/">View all →</a>
        <?php else: ?>
          No prayers yet.
        <?php endif; ?>
      </p>
    <?php else: ?>
      <div class="post-grid" id="prayer-grid">
        <?php foreach ($posts as $p): ?>
          <a href="<?= htmlspecialchars(pt_post_url($p)) ?>" class="post-card" data-haystack="<?= htmlspecialchars(strtolower(($p['title'] ?? '') . ' ' . ($p['excerpt'] ?? '') . ' ' . implode(' ', $p['tags'] ?? []) . ' ' . implode(' ', $p['categories'] ?? []))) ?>">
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
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script>
  (function () {
    var input = document.getElementById('prayer-search');
    var grid  = document.getElementById('prayer-grid');
    if (!input || !grid) return;
    var cards = Array.prototype.slice.call(grid.querySelectorAll('.post-card'));
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      cards.forEach(function (c) {
        c.style.display = (q === '' || c.dataset.haystack.indexOf(q) !== -1) ? '' : 'none';
      });
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { input.value = ''; input.dispatchEvent(new Event('input')); }
    });
  })();
</script>
</body>
</html>
