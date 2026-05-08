<?php
require __DIR__ . '/auth.php';
admin_require_login();
require __DIR__ . '/../prayer/lib.php';
require __DIR__ . '/../pages/lib.php';

$posts = pt_all_posts();
$pages = pgs_all_pages();
$published = array_filter($posts, fn($p) => ($p['status'] ?? 'published') === 'published');
$drafts    = array_filter($posts, fn($p) => ($p['status'] ?? 'published') === 'draft');

$pageTitle = 'Dashboard';
$activeTab = 'dashboard';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap admin-wrap-wide">
  <div class="admin-header">
    <div>
      <h1>Welcome back<?= !empty($me['name']) ? ', ' . htmlspecialchars(explode(' ', $me['name'])[0]) : '' ?></h1>
      <p style="color:var(--ink-soft);margin-top:.3rem;">Manage your prayer book — posts, pages, and media all live here.</p>
    </div>
    <div style="display:flex;gap:0.6rem;flex-wrap:wrap;">
      <a href="edit.php" class="btn btn-primary">+ New Post</a>
      <a href="edit-page.php" class="btn btn-outline">+ New Page</a>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1.2rem;margin-bottom:2rem;">
    <div class="edit-card" style="margin:0;">
      <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--ink-soft);">Posts</div>
      <div style="font-family:var(--serif);font-size:2.4rem;font-weight:600;line-height:1.1;"><?= count($posts) ?></div>
      <small style="color:var(--ink-soft);"><?= count($published) ?> published · <?= count($drafts) ?> draft<?= count($drafts) === 1 ? '' : 's' ?></small>
    </div>
    <div class="edit-card" style="margin:0;">
      <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--ink-soft);">Pages</div>
      <div style="font-family:var(--serif);font-size:2.4rem;font-weight:600;line-height:1.1;"><?= count($pages) ?></div>
      <small style="color:var(--ink-soft);">Static pages</small>
    </div>
    <div class="edit-card" style="margin:0;">
      <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.1em;color:var(--ink-soft);">Media</div>
      <?php $mediaFiles = glob(PT_UPLOADS_DIR . '/*') ?: []; ?>
      <div style="font-family:var(--serif);font-size:2.4rem;font-weight:600;line-height:1.1;"><?= count($mediaFiles) ?></div>
      <small style="color:var(--ink-soft);">Uploads</small>
    </div>
  </div>

  <div class="edit-grid">
    <div>
      <div class="edit-card">
        <h3>Recent posts</h3>
        <?php if (!$posts): ?>
          <p style="color:var(--ink-soft);">No posts yet. <a href="edit.php">Create your first post →</a></p>
        <?php else: ?>
          <table class="admin-table" style="box-shadow:none;border:0;">
            <tbody>
              <?php foreach (array_slice($posts, 0, 6) as $p): ?>
                <tr>
                  <td>
                    <a href="edit.php?slug=<?= urlencode($p['slug']) ?>" style="font-weight:600;text-decoration:none;color:var(--ink);"><?= htmlspecialchars($p['title']) ?></a><br>
                    <small style="color:var(--ink-soft);">/<?= htmlspecialchars($p['slug']) ?></small>
                  </td>
                  <td style="text-align:right;color:var(--ink-soft);font-size:0.85rem;white-space:nowrap;">
                    <?= htmlspecialchars($p['date'] ?? '') ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <p style="margin-top:0.7rem;"><a href="index.php">All posts →</a></p>
        <?php endif; ?>
      </div>
    </div>
    <div>
      <div class="edit-card">
        <h3>Quick links</h3>
        <ul style="margin:0;padding-left:1.1rem;line-height:2;">
          <li><a href="/" target="_blank">View site ↗</a></li>
          <li><a href="import.php">Import from WordPress</a></li>
          <li><a href="profile.php">Edit your profile</a></li>
          <li><a href="settings.php">Site settings</a></li>
        </ul>
      </div>
    </div>
  </div>
</div>

</body></html>
