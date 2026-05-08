<?php
require __DIR__ . '/auth.php';
admin_require_login();
require __DIR__ . '/../pages/lib.php';

$pages = pgs_all_pages();
$pageTitle = 'Pages';
$activeTab = 'pages';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap admin-wrap-wide">
  <div class="admin-header">
    <div>
      <h1>Pages</h1>
      <p style="color:var(--ink-soft);margin-top:.3rem;"><?= count($pages) ?> page<?= count($pages) === 1 ? '' : 's' ?></p>
    </div>
    <a href="edit-page.php" class="btn btn-primary">+ New Page</a>
  </div>

  <?php if (!$pages): ?>
    <div style="text-align:center;padding:3rem;background:#fff;border-radius:6px;border:1px solid var(--rule);">
      <p style="color:var(--ink-soft);margin-bottom:1rem;">No pages yet.</p>
      <a href="edit-page.php" class="btn btn-primary">Create a page</a>
    </div>
  <?php else: ?>
    <table class="admin-table">
      <thead>
        <tr><th>Title</th><th>URL</th><th>Status</th><th>Updated</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($pages as $p): ?>
          <tr>
            <td><strong><?= htmlspecialchars($p['title']) ?></strong></td>
            <td><small style="color:var(--ink-soft);"><?= htmlspecialchars(pgs_page_url($p)) ?></small></td>
            <td><span class="status-<?= htmlspecialchars($p['status'] ?? 'published') ?>"><?= htmlspecialchars($p['status'] ?? 'published') ?></span></td>
            <td style="white-space:nowrap;color:var(--ink-soft);font-size:0.85rem;"><?= htmlspecialchars(substr($p['updated_at'] ?? '', 0, 10)) ?></td>
            <td style="text-align:right;white-space:nowrap;">
              <a href="<?= htmlspecialchars(pgs_page_url($p)) ?>" target="_blank" style="color:var(--ink-soft);margin-right:1rem;font-size:.85rem;">View ↗</a>
              <a href="edit-page.php?slug=<?= urlencode($p['slug']) ?>" style="color:var(--accent);font-weight:600;font-size:.85rem;">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

</body></html>
