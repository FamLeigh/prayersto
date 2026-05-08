<?php
require __DIR__ . '/auth.php';
admin_require_login();
require __DIR__ . '/../pages/lib.php';

$flash = ''; $flashType = '';
$slug = $_GET['slug'] ?? '';
$page = $slug !== '' ? pgs_load($slug) : null;
$isNew = !$page;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed.'; $flashType = 'error';
  } elseif (($_POST['_action'] ?? '') === 'delete' && $page) {
    pgs_delete($page['slug']);
    header('Location: pages.php?deleted=' . urlencode($page['slug']));
    exit;
  } else {
    $newSlug = pgs_safe_slug($_POST['slug'] ?? '');
    if ($newSlug === '') $newSlug = pgs_safe_slug($_POST['title'] ?? '');
    if ($newSlug === '') {
      $flash = 'Slug or title is required.'; $flashType = 'error';
    } else {
      $data = [
        'slug'            => $newSlug,
        'title'           => trim($_POST['title'] ?? ''),
        'status'          => $_POST['status'] ?? 'published',
        'excerpt'         => trim($_POST['excerpt'] ?? ''),
        'featured_image'  => trim($_POST['featured_image'] ?? ''),
        'content_html'    => $_POST['content_html'] ?? '',
        'seo_title'       => trim($_POST['seo_title'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        'created_at'      => $page['created_at'] ?? date('c'),
      ];
      if ($page && $newSlug !== $page['slug']) pgs_delete($page['slug']);
      $saved = pgs_save($data);
      header('Location: edit-page.php?slug=' . urlencode($saved['slug']) . '&saved=1');
      exit;
    }
  }
}

if (isset($_GET['saved']) && !$flash) { $flash = 'Saved.'; $flashType = 'success'; }

if (!$page) {
  $page = ['slug'=>'', 'title'=>'', 'status'=>'published', 'excerpt'=>'',
           'featured_image'=>'', 'content_html'=>'',
           'seo_title'=>'', 'seo_description'=>''];
}

$pageTitle = $isNew ? 'New Page' : 'Edit: ' . ($page['title'] ?? '');
$activeTab = 'pages';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap admin-wrap-wide">
  <div class="admin-header">
    <div>
      <h1><?= $isNew ? 'New page' : 'Edit page' ?></h1>
      <?php if (!$isNew): ?>
        <p style="color:var(--ink-soft);margin-top:0.3rem;">
          <a href="<?= htmlspecialchars(pgs_page_url($page)) ?>" target="_blank"><?= htmlspecialchars(pgs_page_url($page)) ?> ↗</a>
        </p>
      <?php endif; ?>
    </div>
    <a href="pages.php" class="btn btn-outline">← All pages</a>
  </div>

  <?php if ($flash): ?><div class="flash flash-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <form method="post">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">

    <div class="edit-grid">
      <div>
        <div class="edit-card">
          <div class="form-field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars($page['title']) ?>" required style="font-family:var(--serif);font-size:1.4rem;">
          </div>
          <div class="form-field">
            <label for="slug">Slug</label>
            <input type="text" id="slug" name="slug" value="<?= htmlspecialchars($page['slug']) ?>" placeholder="(auto-generated)">
            <div class="form-help">Use <code>home</code> for the homepage page (its content renders below the hero on /).</div>
          </div>
          <div class="form-field">
            <label for="excerpt">Subtitle / lead</label>
            <textarea id="excerpt" name="excerpt" rows="2"><?= htmlspecialchars($page['excerpt']) ?></textarea>
          </div>
          <div class="form-field">
            <label for="content_html">Content (HTML)</label>
            <textarea id="content_html" name="content_html" class="editor-html"><?= htmlspecialchars($page['content_html']) ?></textarea>
          </div>
        </div>

        <div class="edit-card">
          <h3>SEO</h3>
          <div class="form-field">
            <label for="seo_title">SEO title</label>
            <input type="text" id="seo_title" name="seo_title" value="<?= htmlspecialchars($page['seo_title']) ?>">
          </div>
          <div class="form-field">
            <label for="seo_description">Meta description</label>
            <textarea id="seo_description" name="seo_description" rows="2"><?= htmlspecialchars($page['seo_description']) ?></textarea>
          </div>
        </div>
      </div>

      <aside>
        <div class="edit-card">
          <h3>Publish</h3>
          <div class="form-field">
            <label for="status">Status</label>
            <select id="status" name="status">
              <option value="published" <?= ($page['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
              <option value="draft"     <?= ($page['status'] ?? '') === 'draft'     ? 'selected' : '' ?>>Draft</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save</button>
          <?php if (!$isNew): ?>
            <button type="submit" name="_action" value="delete" class="btn btn-outline" style="width:100%;margin-top:0.6rem;color:#7a1f2b;border-color:#f1c4ca;" onclick="return confirm('Delete this page?');">Delete</button>
          <?php endif; ?>
        </div>

        <div class="edit-card">
          <h3>Featured image</h3>
          <div class="form-field">
            <input type="url" id="featured_image" name="featured_image" value="<?= htmlspecialchars($page['featured_image']) ?>">
          </div>
          <?php if (!empty($page['featured_image'])): ?>
            <img src="<?= htmlspecialchars($page['featured_image']) ?>" alt="" style="width:100%;border-radius:4px;border:1px solid var(--rule);">
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </form>
</div>

</body></html>
