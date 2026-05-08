<?php
require __DIR__ . '/auth.php';
admin_require_login();
admin_require_admin();

$pageTitle = 'Import from WordPress';
$activeTab = 'import';
include __DIR__ . '/_layout.php';
?>

<div class="admin-wrap">
  <div class="admin-header"><h1>Import from WordPress</h1></div>

  <div class="edit-card">
    <h3>The CLI importer</h3>
    <p>Migration from the old WordPress site is handled by a one-shot CLI script.
       It hits <code>https://prayersto.com/wp-json/wp/v2/</code>, downloads posts,
       pages, and media, and writes them as JSON files into this repo.</p>

    <p>Run from the project root:</p>

    <pre style="background:#2a2018;color:#d8c8a8;padding:1rem;border-radius:6px;overflow:auto;font-family:'SF Mono',Menlo,Consolas,monospace;font-size:0.85rem;line-height:1.5;">
# Posts (writes prayer/posts/&lt;slug&gt;.json)
php scripts/wp-import.php --posts

# Pages (writes pages/data/&lt;slug&gt;.json)
php scripts/wp-import.php --pages

# Media (downloads images into prayer/uploads/, rewrites URLs in saved posts/pages)
php scripts/wp-import.php --media

# Or all three at once:
php scripts/wp-import.php --posts --pages --media
</pre>

    <p style="color:var(--ink-soft);">The script is idempotent — re-running it will overwrite existing posts with the latest WordPress version, but won't delete anything.</p>
  </div>

  <div class="edit-card">
    <h3>One-time site rebuild plan</h3>
    <ol style="padding-left:1.2rem;line-height:1.8;">
      <li>Run <code>--posts</code>, <code>--pages</code>, <code>--media</code> in that order.</li>
      <li>Visit <a href="/prayer/" target="_blank">/prayer/</a> — verify the post list and a few posts render.</li>
      <li>Spot-check pages: <a href="/about-kevin-leigh/" target="_blank">/about-kevin-leigh/</a>, <a href="/contact/" target="_blank">/contact/</a>.</li>
      <li>If everything looks good locally, push to GitHub and deploy to Hostinger.</li>
    </ol>
  </div>
</div>

</body></html>
