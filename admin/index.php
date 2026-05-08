<?php
require __DIR__ . '/auth.php';
admin_require_login();
require __DIR__ . '/../prayer/lib.php';

$posts = pt_all_posts();

$filterStatus = $_GET['status'] ?? '';
$filterTag    = $_GET['tag'] ?? '';
$q            = trim($_GET['q'] ?? '');

if ($filterStatus !== '') {
  $posts = array_filter($posts, fn($p) => ($p['status'] ?? 'published') === $filterStatus);
}
if ($filterTag !== '') {
  $posts = array_filter($posts, fn($p) => !empty($p['tags']) && in_array($filterTag, $p['tags'], true));
}
if ($q !== '') {
  $qLower = mb_strtolower($q);
  $posts = array_filter($posts, function ($p) use ($qLower) {
    $hay = mb_strtolower(($p['title'] ?? '') . ' ' . ($p['excerpt'] ?? '') . ' ' . implode(' ', $p['tags'] ?? []));
    return strpos($hay, $qLower) !== false;
  });
}

$allTags = [];
foreach (pt_all_posts() as $p) foreach (($p['tags'] ?? []) as $t) $allTags[$t] = true;
ksort($allTags);

$pageTitle = 'Posts';
$activeTab = 'posts';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap admin-wrap-wide">
  <div class="admin-header">
    <div>
      <h1>Posts</h1>
      <p style="color:var(--ink-soft);margin-top:.3rem;"><?= count($posts) ?> post<?= count($posts) === 1 ? '' : 's' ?><?= ($filterStatus || $filterTag || $q) ? ' (filtered)' : '' ?></p>
    </div>
    <a href="edit.php" class="btn btn-primary">+ New Post</a>
  </div>

  <form method="get" class="filter-bar">
    <input type="search" name="q" placeholder="Search titles, excerpts, tags…" value="<?= htmlspecialchars($q) ?>">
    <select name="status">
      <option value="">All statuses</option>
      <option value="published" <?= $filterStatus === 'published' ? 'selected' : '' ?>>Published</option>
      <option value="draft"     <?= $filterStatus === 'draft'     ? 'selected' : '' ?>>Draft</option>
    </select>
    <select name="tag">
      <option value="">All tags</option>
      <?php foreach (array_keys($allTags) as $t): ?>
        <option value="<?= htmlspecialchars($t) ?>" <?= $filterTag === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">Filter</button>
    <?php if ($filterStatus || $filterTag || $q): ?>
      <a href="index.php" style="color:var(--ink-soft);font-size:.85rem;">Clear</a>
    <?php endif; ?>
  </form>

  <?php if (!$posts): ?>
    <div style="text-align:center;padding:3rem;background:#fff;border-radius:6px;border:1px solid var(--rule);">
      <p style="color:var(--ink-soft);margin-bottom:1rem;">No posts match your filters.</p>
      <a href="edit.php" class="btn btn-primary">Create a post</a>
    </div>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr><th style="width:80px;"></th><th>Title</th><th>Tags</th><th>Date</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $p): ?>
          <tr>
            <td>
              <a href="edit.php?slug=<?= urlencode($p['slug']) ?>" class="post-row-thumb" aria-label="Edit <?= htmlspecialchars($p['title']) ?>">
                <?php if (!empty($p['featured_image'])): ?>
                  <img src="<?= htmlspecialchars($p['featured_image']) ?>" alt="" loading="lazy">
                <?php else: ?>—<?php endif; ?>
              </a>
            </td>
            <td>
              <strong><?= htmlspecialchars($p['title']) ?></strong><br>
              <small style="color:var(--ink-soft);">/<?= htmlspecialchars($p['slug']) ?></small>
            </td>
            <td>
              <?php if (!empty($p['tags'])): ?>
                <?php foreach (array_slice($p['tags'], 0, 3) as $t): ?>
                  <span class="tag-chip"><?= htmlspecialchars($t) ?></span>
                <?php endforeach; ?>
                <?php if (count($p['tags']) > 3): ?><small style="color:var(--ink-soft);">+<?= count($p['tags']) - 3 ?></small><?php endif; ?>
              <?php else: ?>
                <small style="color:var(--ink-soft);">—</small>
              <?php endif; ?>
            </td>
            <td style="white-space:nowrap;"><?= htmlspecialchars($p['date'] ?? '') ?></td>
            <td><span class="status-<?= htmlspecialchars($p['status'] ?? 'draft') ?>"><?= htmlspecialchars($p['status'] ?? 'draft') ?></span></td>
            <td style="text-align:right;white-space:nowrap;">
              <a href="/prayer/<?= urlencode($p['slug']) ?>/" target="_blank" style="color:var(--ink-soft);margin-right:1rem;font-size:.85rem;">View ↗</a>
              <a href="edit.php?slug=<?= urlencode($p['slug']) ?>" style="color:var(--accent);font-weight:600;font-size:.85rem;">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

</body></html>
