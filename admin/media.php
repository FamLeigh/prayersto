<?php
require __DIR__ . '/auth.php';
admin_require_login();
require __DIR__ . '/../prayer/lib.php';

$flash = ''; $flashType = '';

// ── Upload handler ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed.'; $flashType = 'error';
  } else {
    $f = $_FILES['file'];
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      $flash = 'Upload failed (error ' . ($f['error'] ?? '?') . ').'; $flashType = 'error';
    } else {
      $allowed = ['jpg','jpeg','png','gif','webp','svg','mp3','m4a','pdf'];
      $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
      if (!in_array($ext, $allowed, true)) {
        $flash = 'File type not allowed.'; $flashType = 'error';
      } else {
        if (!is_dir(PT_UPLOADS_DIR)) @mkdir(PT_UPLOADS_DIR, 0755, true);
        $base = pt_safe_slug(pathinfo($f['name'], PATHINFO_FILENAME));
        if ($base === '') $base = 'file';
        $name = $base . '.' . $ext;
        $i = 2;
        while (file_exists(PT_UPLOADS_DIR . '/' . $name)) {
          $name = $base . '-' . $i . '.' . $ext; $i++;
        }
        if (move_uploaded_file($f['tmp_name'], PT_UPLOADS_DIR . '/' . $name)) {
          $flash = 'Uploaded ' . $name; $flashType = 'success';
        } else {
          $flash = 'Could not move uploaded file.'; $flashType = 'error';
        }
      }
    }
  }
}

// ── Delete handler ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_action'] ?? '') === 'delete') {
  if (!admin_verify_csrf($_POST['_csrf'] ?? null)) {
    $flash = 'Security check failed.'; $flashType = 'error';
  } else {
    $name = basename($_POST['file'] ?? '');
    $path = PT_UPLOADS_DIR . '/' . $name;
    if ($name !== '' && file_exists($path)) {
      @unlink($path);
      $flash = 'Deleted ' . $name; $flashType = 'success';
    }
  }
}

if (!is_dir(PT_UPLOADS_DIR)) @mkdir(PT_UPLOADS_DIR, 0755, true);
$files = glob(PT_UPLOADS_DIR . '/*') ?: [];
usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));

$pageTitle = 'Media';
$activeTab = 'media';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap admin-wrap-wide">
  <div class="admin-header">
    <div>
      <h1>Media</h1>
      <p style="color:var(--ink-soft);margin-top:.3rem;"><?= count($files) ?> file<?= count($files) === 1 ? '' : 's' ?></p>
    </div>
  </div>

  <?php if ($flash): ?><div class="flash flash-<?= $flashType ?>"><?= htmlspecialchars($flash) ?></div><?php endif; ?>

  <div class="edit-card">
    <h3>Upload</h3>
    <form method="post" enctype="multipart/form-data" style="display:flex;gap:0.6rem;align-items:center;flex-wrap:wrap;">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
      <input type="file" name="file" required>
      <button type="submit" class="btn btn-primary">Upload</button>
      <small style="color:var(--ink-soft);">jpg, png, webp, gif, svg, mp3, m4a, pdf</small>
    </form>
  </div>

  <?php if (!$files): ?>
    <p style="text-align:center;color:var(--ink-soft);padding:2rem 0;">No media yet.</p>
  <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem;">
      <?php foreach ($files as $f): ?>
        <?php
          $name = basename($f);
          $url  = PT_UPLOADS_URL . '/' . rawurlencode($name);
          $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
          $isImg = in_array($ext, ['jpg','jpeg','png','gif','webp','svg'], true);
        ?>
        <div class="edit-card" style="margin:0;padding:0.6rem;">
          <div style="aspect-ratio:1/1;background:#f3ead6;border-radius:4px;overflow:hidden;display:flex;align-items:center;justify-content:center;color:var(--ink-soft);">
            <?php if ($isImg): ?>
              <img src="<?= htmlspecialchars($url) ?>" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
              <strong style="font-family:var(--serif);font-size:1.5rem;">.<?= htmlspecialchars($ext) ?></strong>
            <?php endif; ?>
          </div>
          <div style="font-size:0.78rem;margin-top:0.4rem;word-break:break-all;"><?= htmlspecialchars($name) ?></div>
          <div style="display:flex;gap:0.4rem;margin-top:0.4rem;">
            <button type="button" class="btn btn-outline" style="padding:0.3rem 0.5rem;font-size:0.78rem;flex:1;" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($url) ?>'); this.textContent='Copied'; setTimeout(()=>{this.textContent='Copy URL'}, 1200);">Copy URL</button>
            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this file?');">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
              <input type="hidden" name="_action" value="delete">
              <input type="hidden" name="file" value="<?= htmlspecialchars($name) ?>">
              <button type="submit" class="btn btn-outline" style="padding:0.3rem 0.5rem;font-size:0.78rem;color:#7a1f2b;border-color:#f1c4ca;">×</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

</body></html>
