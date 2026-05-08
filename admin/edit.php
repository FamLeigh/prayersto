<?php
require __DIR__ . '/auth.php';
admin_require_login();
require __DIR__ . '/../prayer/lib.php';

$flash = '';
$flashType = '';
$slug = $_GET['slug'] ?? '';
$post = $slug !== '' ? pt_load($slug) : null;
$isNew = !$post;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed. Please try again.';
    $flashType = 'error';
  } elseif (($_POST['_action'] ?? '') === 'delete' && $post) {
    pt_delete($post['slug']);
    header('Location: index.php?deleted=' . urlencode($post['slug']));
    exit;
  } else {
    $newSlug = pt_safe_slug($_POST['slug'] ?? '');
    if ($newSlug === '') $newSlug = pt_safe_slug($_POST['title'] ?? '');
    if ($newSlug === '') {
      $flash = 'Slug or title is required.';
      $flashType = 'error';
    } else {
      $tags = array_values(array_filter(array_map('trim', preg_split('/,\s*/', $_POST['tags'] ?? ''))));
      $cats = array_values(array_filter(array_map('trim', preg_split('/,\s*/', $_POST['categories'] ?? ''))));
      $data = [
        'slug'            => $newSlug,
        'title'           => trim($_POST['title'] ?? ''),
        'date'            => $_POST['date'] ?? date('Y-m-d'),
        'author'          => trim($_POST['author'] ?? ''),
        'status'          => $_POST['status'] ?? 'published',
        'excerpt'         => trim($_POST['excerpt'] ?? ''),
        'featured_image'  => trim($_POST['featured_image'] ?? ''),
        'content_html'    => $_POST['content_html'] ?? '',
        'tags'            => $tags,
        'categories'      => $cats,
        'seo_title'       => trim($_POST['seo_title'] ?? ''),
        'seo_description' => trim($_POST['seo_description'] ?? ''),
        'seo_keywords'    => trim($_POST['seo_keywords'] ?? ''),
        'canonical_url'   => trim($_POST['canonical_url'] ?? ''),
        'noindex'         => !empty($_POST['noindex']),
        'created_at'      => $post['created_at'] ?? date('c'),
      ];
      if ($post && $newSlug !== $post['slug']) {
        pt_delete($post['slug']);
      }
      $saved = pt_save($data);
      header('Location: edit.php?slug=' . urlencode($saved['slug']) . '&saved=1');
      exit;
    }
  }
}

if (isset($_GET['saved']) && !$flash) { $flash = 'Saved.'; $flashType = 'success'; }

if (!$post) {
  $post = [
    'slug' => '', 'title' => '', 'date' => date('Y-m-d'),
    'author' => $me['name'] ?? '', 'status' => 'draft',
    'excerpt' => '', 'featured_image' => '', 'content_html' => '',
    'tags' => [], 'categories' => [],
    'seo_title' => '', 'seo_description' => '', 'seo_keywords' => '',
    'canonical_url' => '', 'noindex' => false,
  ];
}

$pageTitle = $isNew ? 'New Post' : 'Edit: ' . ($post['title'] ?? '');
$activeTab = 'posts';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap admin-wrap-wide">
  <div class="admin-header">
    <div>
      <h1><?= $isNew ? 'New post' : 'Edit post' ?></h1>
      <?php if (!$isNew): ?>
        <p style="color:var(--ink-soft);margin-top:0.3rem;">
          <a href="/prayer/<?= urlencode($post['slug']) ?>/" target="_blank">/prayer/<?= htmlspecialchars($post['slug']) ?>/ ↗</a>
        </p>
      <?php endif; ?>
    </div>
    <a href="index.php" class="btn btn-outline">← All posts</a>
  </div>

  <?php if ($flash): ?>
    <div class="flash flash-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div>
  <?php endif; ?>

  <form method="post">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">

    <div class="edit-grid">
      <div>
        <div class="edit-card">
          <div class="form-field">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars($post['title']) ?>" required style="font-family:var(--serif);font-size:1.4rem;">
          </div>
          <div class="form-field">
            <label for="slug">Slug <small style="color:var(--ink-soft);font-weight:400;">— /prayer/<span id="slug-preview"><?= htmlspecialchars($post['slug']) ?></span>/</small></label>
            <input type="text" id="slug" name="slug" value="<?= htmlspecialchars($post['slug']) ?>" placeholder="(auto-generated from title)">
          </div>
          <div class="form-field">
            <label for="excerpt">Excerpt</label>
            <textarea id="excerpt" name="excerpt" rows="3" placeholder="A short summary shown on listings and as the meta description fallback…"><?= htmlspecialchars($post['excerpt']) ?></textarea>
          </div>
          <div class="form-field">
            <label for="content_html">Content (HTML)</label>
            <textarea id="content_html" name="content_html" class="editor-html" placeholder="<p>Write your prayer here…</p>"><?= htmlspecialchars($post['content_html']) ?></textarea>
            <div class="form-help">HTML is fine. Imported posts keep their original markup. Tip: paste prayer text and wrap with <code>&lt;p&gt;</code>.</div>
          </div>
        </div>

        <div class="edit-card">
          <h3>SEO</h3>
          <div class="form-field">
            <label for="seo_title">SEO title</label>
            <input type="text" id="seo_title" name="seo_title" value="<?= htmlspecialchars($post['seo_title']) ?>" placeholder="Defaults to the post title">
          </div>
          <div class="form-field">
            <label for="seo_description">Meta description</label>
            <textarea id="seo_description" name="seo_description" rows="2" placeholder="160 chars max — falls back to excerpt"><?= htmlspecialchars($post['seo_description']) ?></textarea>
          </div>
          <div class="form-field">
            <label for="seo_keywords">Keywords (comma-separated)</label>
            <input type="text" id="seo_keywords" name="seo_keywords" value="<?= htmlspecialchars($post['seo_keywords']) ?>">
          </div>
          <div class="form-field">
            <label for="canonical_url">Canonical URL</label>
            <input type="url" id="canonical_url" name="canonical_url" value="<?= htmlspecialchars($post['canonical_url']) ?>" placeholder="(optional — leave blank for self)">
          </div>
          <label style="display:flex;align-items:center;gap:0.5rem;font-size:0.9rem;">
            <input type="checkbox" name="noindex" value="1" <?= !empty($post['noindex']) ? 'checked' : '' ?>>
            Hide from search engines (noindex, nofollow)
          </label>
        </div>
      </div>

      <aside>
        <div class="edit-card">
          <h3>Publish</h3>
          <div class="form-field">
            <label for="status">Status</label>
            <select id="status" name="status">
              <option value="published" <?= ($post['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
              <option value="draft"     <?= ($post['status'] ?? '') === 'draft'     ? 'selected' : '' ?>>Draft</option>
            </select>
          </div>
          <div class="form-field">
            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="<?= htmlspecialchars(substr($post['date'] ?? '', 0, 10)) ?>">
          </div>
          <div class="form-field">
            <label for="author">Author</label>
            <input type="text" id="author" name="author" value="<?= htmlspecialchars($post['author']) ?>">
          </div>
          <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Save</button>
          <?php if (!$isNew): ?>
            <button type="submit" name="_action" value="delete" class="btn btn-outline" style="width:100%;margin-top:0.6rem;color:#7a1f2b;border-color:#f1c4ca;" onclick="return confirm('Delete this post? This cannot be undone.');">Delete</button>
          <?php endif; ?>
        </div>

        <div class="edit-card">
          <h3>Featured image</h3>
          <div class="form-field">
            <input type="url" id="featured_image" name="featured_image" value="<?= htmlspecialchars($post['featured_image']) ?>" placeholder="/prayer/uploads/file.jpg">
          </div>
          <?php if (!empty($post['featured_image'])): ?>
            <img src="<?= htmlspecialchars($post['featured_image']) ?>" alt="" style="width:100%;border-radius:4px;border:1px solid var(--rule);">
          <?php endif; ?>
          <p style="margin-top:0.6rem;"><a href="media.php" target="_blank" style="font-size:0.85rem;">Open Media Library →</a></p>
        </div>

        <div class="edit-card">
          <h3>Categories &amp; tags</h3>
          <div class="form-field">
            <label for="categories">Categories (comma-separated)</label>
            <input type="text" id="categories" name="categories" value="<?= htmlspecialchars(implode(', ', $post['categories'] ?? [])) ?>">
          </div>
          <div class="form-field">
            <label for="tags">Tags (comma-separated)</label>
            <input type="text" id="tags" name="tags" value="<?= htmlspecialchars(implode(', ', $post['tags'] ?? [])) ?>">
          </div>
        </div>
      </aside>
    </div>
  </form>
</div>

<script>
  // Live slug preview from title when slug is blank
  (function () {
    var title = document.getElementById('title');
    var slug  = document.getElementById('slug');
    var prev  = document.getElementById('slug-preview');
    function slugify(s) {
      return s.toLowerCase().trim()
        .replace(/[^a-z0-9-]+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
    }
    function update() {
      var s = slug.value || slugify(title.value);
      prev.textContent = s;
    }
    title.addEventListener('input', update);
    slug.addEventListener('input', update);
  })();
</script>

</body></html>
