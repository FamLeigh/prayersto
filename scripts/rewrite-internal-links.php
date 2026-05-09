<?php
/**
 * Walks every imported post and page JSON file and rewrites absolute
 * old-site URLs (https://prayersto.com/...) into relative new-site paths.
 *
 * Transformations:
 *   https://prayersto.com/tag/<slug>/        → /prayer/?tag=<slug>
 *   https://prayersto.com/category/<slug>/   → /prayer/?category=<slug>
 *   https://prayersto.com/author/<slug>/     → /about-kevin-leigh/
 *   https://prayersto.com/<year>/<m>/<d>/    → /
 *   https://prayersto.com/wp-content/...     → leave alone (media import owns these)
 *   https://prayersto.com/<anything-else>/   → /<anything-else>/
 *
 * Idempotent — safe to re-run. Updates content_html, featured_image,
 * canonical_url, and any other top-level URL string fields.
 *
 *   php scripts/rewrite-internal-links.php           # do it
 *   php scripts/rewrite-internal-links.php --dry-run # show what would change
 */

declare(strict_types=1);

const REPO_ROOT = __DIR__ . '/..';
const POSTS_DIR = REPO_ROOT . '/prayer/posts';
const PAGES_DIR = REPO_ROOT . '/pages/data';

$argvFlat = implode(' ', array_slice($argv, 1));
$DRY = preg_match('/--dry-run(\b|$)/', $argvFlat) === 1;

$files = array_merge(
  glob(POSTS_DIR . '/*.json') ?: [],
  glob(PAGES_DIR . '/*.json') ?: [],
);

$totalFiles = 0; $totalLinks = 0;

foreach ($files as $f) {
  $raw = file_get_contents($f);
  if ($raw === false) continue;
  $j = json_decode($raw, true);
  if (!is_array($j)) continue;

  $fileLinks = 0;
  $rewriter = function (string $haystack) use (&$fileLinks): string {
    return preg_replace_callback(
      '#https?://(?:www\.)?prayersto\.com(/[^\s\'"<>)]*)?#i',
      function ($m) use (&$fileLinks): string {
        $path = $m[1] ?? '/';
        // Leave wp-content/uploads alone — media import handles those.
        if (preg_match('#^/wp-content/uploads/#', $path)) return $m[0];
        $fileLinks++;
        // /tag/<slug>/   → /prayer/?tag=<slug>
        if (preg_match('#^/tag/([^/]+)/?$#', $path, $t)) {
          return '/prayer/?tag=' . urlencode($t[1]);
        }
        // /category/<slug>/  → /prayer/?category=<slug>
        if (preg_match('#^/category/([^/]+)/?$#', $path, $t)) {
          return '/prayer/?category=' . urlencode($t[1]);
        }
        // /author/<slug>/  → about page
        if (preg_match('#^/author/[^/]+/?$#', $path)) {
          return '/about-kevin-leigh/';
        }
        // /YYYY/MM/DD/  → home
        if (preg_match('#^/\d{4}(/\d{1,2}){0,2}/?$#', $path)) {
          return '/';
        }
        // Strip wp-json or wp-admin defensively
        if (preg_match('#^/wp-(json|admin|login|content|includes)#i', $path)) {
          return $m[0]; // leave external-looking — htaccess will 301
        }
        // Everything else: just relative path
        return $path === '' ? '/' : $path;
      },
      $haystack
    );
  };

  // Walk every string field and rewrite.
  $j = walk_strings($j, $rewriter);

  if ($fileLinks > 0) {
    $totalFiles++;
    $totalLinks += $fileLinks;
    $rel = ltrim(str_replace(REPO_ROOT, '', $f), '/');
    echo sprintf("  %-3d  %s\n", $fileLinks, $rel);
    if (!$DRY) {
      file_put_contents($f, json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
  }
}

echo "\n";
echo $DRY ? "[DRY-RUN] " : '';
echo "Rewrote $totalLinks link(s) across $totalFiles file(s).\n";

function walk_strings(mixed $node, callable $fn): mixed {
  if (is_string($node)) return $fn($node);
  if (is_array($node)) {
    foreach ($node as $k => $v) $node[$k] = walk_strings($v, $fn);
    return $node;
  }
  return $node;
}
