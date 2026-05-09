<?php
/**
 * WordPress → Prayers To importer.
 *
 * Pulls posts, pages, and media from the live WordPress REST API at
 * https://prayersto.com/wp-json/wp/v2/ and writes them into this repo
 * as JSON (posts/pages) and binary files (uploads).
 *
 * Usage (run from the project root):
 *   php scripts/wp-import.php --posts
 *   php scripts/wp-import.php --pages
 *   php scripts/wp-import.php --media
 *   php scripts/wp-import.php --posts --pages --media
 *
 * Optional flags:
 *   --base=https://prayersto.com    Override the source site URL.
 *   --dry-run                       Print actions, write nothing.
 *   --limit=10                      Stop after N items (debug).
 *
 * Idempotent — re-running overwrites existing JSON / images with the
 * latest version from WordPress.
 */

declare(strict_types=1);

const REPO_ROOT      = __DIR__ . '/..';
const POSTS_DIR      = REPO_ROOT . '/prayer/posts';
const PAGES_DIR      = REPO_ROOT . '/pages/data';
const UPLOADS_DIR    = REPO_ROOT . '/prayer/uploads';
const UPLOADS_URL    = '/prayer/uploads';
const CACHE_DIR      = REPO_ROOT . '/scripts/wp-import-cache';
const CATEGORIES_MAP = REPO_ROOT . '/scripts/wp-import-cache/categories.json';
const TAGS_MAP       = REPO_ROOT . '/scripts/wp-import-cache/tags.json';
const MEDIA_MAP      = REPO_ROOT . '/scripts/wp-import-cache/media.json';

// ── Args ────────────────────────────────────────────────────
$argvFlat = implode(' ', array_slice($argv, 1));
$opts = [
  'posts'   => preg_match('/--posts(\b|$)/', $argvFlat) === 1,
  'pages'   => preg_match('/--pages(\b|$)/', $argvFlat) === 1,
  'media'   => preg_match('/--media(\b|$)/', $argvFlat) === 1,
  'dryrun'  => preg_match('/--dry-run(\b|$)/', $argvFlat) === 1,
  'base'    => preg_match('/--base=([^\s]+)/', $argvFlat, $m) ? rtrim($m[1], '/') : 'https://prayersto.com',
  'limit'   => preg_match('/--limit=(\d+)/', $argvFlat, $m) ? (int)$m[1] : 0,
];

if (!$opts['posts'] && !$opts['pages'] && !$opts['media']) {
  fwrite(STDERR, "Usage: php scripts/wp-import.php [--posts] [--pages] [--media] [--dry-run] [--limit=N] [--base=URL]\n");
  exit(1);
}

@mkdir(POSTS_DIR,   0755, true);
@mkdir(PAGES_DIR,   0755, true);
@mkdir(UPLOADS_DIR, 0755, true);
@mkdir(CACHE_DIR,   0755, true);

$BASE = $opts['base'];
$GLOBALS['BASE'] = $BASE;
log_info("Source: $BASE");
log_info("Mode:   posts=" . b($opts['posts']) . " pages=" . b($opts['pages']) . " media=" . b($opts['media']) . ($opts['dryrun'] ? " [DRY-RUN]" : ''));

// ── Lookup tables (cats, tags, authors) — fetched on demand ──
$catsById = load_or_build_taxonomy($BASE, 'categories', CATEGORIES_MAP);
$tagsById = load_or_build_taxonomy($BASE, 'tags',       TAGS_MAP);

// ── Posts ──────────────────────────────────────────────────
if ($opts['posts']) {
  log_section('Importing posts');
  $count = 0;
  foreach (paginate("$BASE/wp-json/wp/v2/posts", '_embed=author') as $wp) {
    if ($opts['limit'] && $count >= $opts['limit']) break;
    $count++;
    write_post_json($wp, $catsById, $tagsById, false, $opts['dryrun']);
  }
  log_info("Imported $count post(s).");
}

// ── Pages ──────────────────────────────────────────────────
// The bulk /pages endpoint occasionally 500s when one stale page in the
// list throws inside WP's shortcode pipeline. Workaround: fetch the slim
// list first (just IDs), then GET each page individually so a single
// broken page doesn't poison the whole import.
if ($opts['pages']) {
  log_section('Importing pages');
  $count = 0; $skipped = 0;
  $ids = [];
  foreach (paginate("$BASE/wp-json/wp/v2/pages", '_fields=id,slug,title') as $row) {
    if (isset($row['id'])) $ids[] = (int)$row['id'];
  }
  log_info('  page IDs: ' . count($ids));
  foreach ($ids as $id) {
    if ($opts['limit'] && $count >= $opts['limit']) break;
    $wp = http_get_json($BASE, "/wp-json/wp/v2/pages/$id?_embed=author");
    if (!$wp) {
      // Retry without _embed in case author embed is what's exploding.
      $wp = http_get_json($BASE, "/wp-json/wp/v2/pages/$id");
    }
    if (!$wp) { log_warn("  ✗ page $id failed; skipping"); $skipped++; continue; }
    $count++;
    write_post_json($wp, $catsById, $tagsById, true, $opts['dryrun']);
  }
  log_info("Imported $count page(s)" . ($skipped ? ", skipped $skipped" : '') . '.');
}

// ── Media ──────────────────────────────────────────────────
if ($opts['media']) {
  log_section('Downloading media + rewriting URLs in posts/pages');
  $mediaMap = file_exists(MEDIA_MAP) ? (json_decode(file_get_contents(MEDIA_MAP), true) ?: []) : [];
  $hostPattern = '#https?://(www\.)?' . preg_quote(parse_url($BASE, PHP_URL_HOST), '#') . '/wp-content/uploads/[^\s\'"<>)]+#i';

  // Pass 1: collect every image URL referenced in saved posts/pages.
  $allFiles = array_merge(
    glob(POSTS_DIR . '/*.json') ?: [],
    glob(PAGES_DIR . '/*.json') ?: [],
  );
  $found = [];
  foreach ($allFiles as $f) {
    $j = json_decode(file_get_contents($f), true);
    if (!$j) continue;
    $hay = ($j['featured_image'] ?? '') . "\n" . ($j['content_html'] ?? '');
    if (preg_match_all($hostPattern, $hay, $m)) {
      foreach ($m[0] as $u) $found[$u] = true;
    }
  }
  log_info('Unique image URLs referenced: ' . count($found));

  // Pass 2: download each into prayer/uploads/, build rewrite map.
  $rewrite = [];
  $i = 0; $total = count($found);
  foreach (array_keys($found) as $remoteUrl) {
    $i++;
    if (isset($mediaMap[$remoteUrl]) && file_exists(REPO_ROOT . $mediaMap[$remoteUrl])) {
      $rewrite[$remoteUrl] = $mediaMap[$remoteUrl];
      continue;
    }
    $path = parse_url($remoteUrl, PHP_URL_PATH) ?: '';
    $base = basename($path);
    $base = preg_replace('/[^A-Za-z0-9._-]/', '-', $base);
    if ($base === '' || $base === '.') $base = 'image-' . md5($remoteUrl) . '.jpg';
    $local = UPLOADS_DIR . '/' . $base;
    $idx = 2;
    // Avoid clobber when two source URLs share a basename
    while (file_exists($local) && (md5_file($local) !== fetch_md5($remoteUrl))) {
      $local = UPLOADS_DIR . '/' . pathinfo($base, PATHINFO_FILENAME) . '-' . $idx . '.' . pathinfo($base, PATHINFO_EXTENSION);
      $idx++;
    }
    log_info("[$i/$total] $remoteUrl → " . basename($local));
    if (!$opts['dryrun']) {
      $bytes = http_get_binary($remoteUrl);
      if ($bytes === null) { log_warn("  ✗ download failed"); continue; }
      file_put_contents($local, $bytes);
    }
    $publicUrl = UPLOADS_URL . '/' . basename($local);
    $rewrite[$remoteUrl] = $publicUrl;
    $mediaMap[$remoteUrl] = $publicUrl;
    if (!$opts['dryrun']) file_put_contents(MEDIA_MAP, json_encode($mediaMap, JSON_PRETTY_PRINT));
  }

  // Pass 3: rewrite the URLs in every saved JSON file.
  $rewritten = 0;
  foreach ($allFiles as $f) {
    $raw = file_get_contents($f);
    $new = strtr_safe($raw, $rewrite);
    if ($new !== $raw) {
      $rewritten++;
      log_info('  rewrote ' . basename($f));
      if (!$opts['dryrun']) file_put_contents($f, $new);
    }
  }
  log_info("Rewrote URLs in $rewritten file(s).");
}

log_info('Done.');

// ─── Helpers ─────────────────────────────────────────────────────────────────

function write_post_json(array $wp, array $catsById, array $tagsById, bool $isPage, bool $dryrun): void {
  $slug   = $wp['slug'] ?? '';
  if ($slug === '') return;
  $title  = trim(html_entity_decode((string)($wp['title']['rendered'] ?? ''), ENT_QUOTES, 'UTF-8'));
  $date   = isset($wp['date']) ? substr($wp['date'], 0, 10) : '';
  $status = ($wp['status'] ?? 'publish') === 'publish' ? 'published' : 'draft';
  $excerpt = trim(html_entity_decode(strip_tags((string)($wp['excerpt']['rendered'] ?? '')), ENT_QUOTES, 'UTF-8'));
  $contentHtml = (string)($wp['content']['rendered'] ?? '');

  $author = '';
  if (!empty($wp['_embedded']['author'][0]['name'])) $author = (string)$wp['_embedded']['author'][0]['name'];

  // Featured image (full-size variant if available)
  $featured = '';
  if (!empty($wp['_embedded']['wp:featuredmedia'][0]['source_url'])) {
    $featured = (string)$wp['_embedded']['wp:featuredmedia'][0]['source_url'];
  } elseif (!empty($wp['featured_media']) && (int)$wp['featured_media'] > 0) {
    // The /pages/ endpoint doesn't auto-embed featured media; fetch it directly.
    $mid = (int)$wp['featured_media'];
    $base = ($GLOBALS['BASE'] ?? '') ?: detect_base_from_link($wp);
    $m = http_get_json($base, "/wp-json/wp/v2/media/$mid");
    if ($m && !empty($m['source_url'])) $featured = (string)$m['source_url'];
  }

  $cats = [];
  foreach ($wp['categories'] ?? [] as $cid) {
    if (isset($catsById[$cid])) $cats[] = $catsById[$cid];
  }
  $tags = [];
  foreach ($wp['tags'] ?? [] as $tid) {
    if (isset($tagsById[$tid])) $tags[] = $tagsById[$tid];
  }

  // Convert any absolute old-site URLs to relative new-site paths so
  // imported content links into the rebuilt site, not back to WordPress.
  $excerpt     = rewrite_internal_urls($excerpt);
  $contentHtml = rewrite_internal_urls($contentHtml);

  $row = [
    'slug'            => $slug,
    'title'           => $title,
    'date'            => $date ?: date('Y-m-d'),
    'author'          => $author,
    'status'          => $status,
    'excerpt'         => $excerpt,
    'featured_image'  => $featured,
    'content_html'    => $contentHtml,
    'categories'      => array_values(array_unique($cats)),
    'tags'            => array_values(array_unique($tags)),
    'seo_title'       => '',
    'seo_description' => $excerpt,
    'seo_keywords'    => implode(', ', array_unique($tags)),
    'canonical_url'   => '',
    'noindex'         => false,
    'source_url'      => (string)($wp['link'] ?? ''),
    'wp_id'           => (int)($wp['id'] ?? 0),
    'created_at'      => date('c', strtotime((string)($wp['date'] ?? 'now'))),
    'updated_at'      => date('c', strtotime((string)($wp['modified'] ?? 'now'))),
  ];

  $dir = $isPage ? PAGES_DIR : POSTS_DIR;
  $out = $dir . '/' . $slug . '.json';
  log_info('  • ' . ($isPage ? 'page' : 'post') . " /$slug" . ($title ? "  — $title" : ''));
  if (!$dryrun) {
    file_put_contents($out, json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  }
}

/** Convert prayersto.com absolute URLs to relative new-site paths.
 *  Mirrors scripts/rewrite-internal-links.php so re-imports stay clean. */
function rewrite_internal_urls(string $haystack): string {
  return preg_replace_callback(
    '#https?://(?:www\.)?prayersto\.com(/[^\s\'"<>)]*)?#i',
    function ($m): string {
      $path = $m[1] ?? '/';
      if (preg_match('#^/wp-content/uploads/#', $path)) return $m[0];
      if (preg_match('#^/tag/([^/]+)/?$#', $path, $t))      return '/prayer/?tag='      . urlencode($t[1]);
      if (preg_match('#^/category/([^/]+)/?$#', $path, $t)) return '/prayer/?category=' . urlencode($t[1]);
      if (preg_match('#^/author/[^/]+/?$#', $path))         return '/about-kevin-leigh/';
      if (preg_match('#^/\d{4}(/\d{1,2}){0,2}/?$#', $path)) return '/';
      if (preg_match('#^/wp-(json|admin|login|content|includes)#i', $path)) return $m[0];
      return $path === '' ? '/' : $path;
    },
    $haystack
  );
}

function detect_base_from_link(array $wp): string {
  $link = (string)($wp['link'] ?? '');
  $h = parse_url($link, PHP_URL_HOST);
  $s = parse_url($link, PHP_URL_SCHEME) ?: 'https';
  return $h ? "$s://$h" : 'https://prayersto.com';
}

function load_or_build_taxonomy(string $base, string $tax, string $cacheFile): array {
  if (file_exists($cacheFile)) {
    $j = json_decode(file_get_contents($cacheFile), true);
    if (is_array($j)) return $j;
  }
  log_info("  fetching $tax taxonomy…");
  $byId = [];
  foreach (paginate("$base/wp-json/wp/v2/$tax") as $t) {
    if (isset($t['id'], $t['name'])) {
      $byId[(int)$t['id']] = (string)html_entity_decode($t['name'], ENT_QUOTES, 'UTF-8');
    }
  }
  file_put_contents($cacheFile, json_encode($byId, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
  return $byId;
}

function paginate(string $url, string $extraQuery = ''): \Generator {
  $page = 1;
  while (true) {
    $sep = strpos($url, '?') === false ? '?' : '&';
    $u = $url . $sep . 'per_page=50&page=' . $page . ($extraQuery ? '&' . $extraQuery : '');
    [$status, $body] = http_get_with_status($u);
    if ($status === 400 || $status === 404) break;       // out of range
    if ($status >= 400) {
      log_warn("HTTP $status on $u");
      break;
    }
    $rows = json_decode($body, true);
    if (!is_array($rows) || empty($rows)) break;
    foreach ($rows as $r) yield $r;
    if (count($rows) < 50) break;
    $page++;
  }
}

function http_get_with_status(string $url): array {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_USERAGENT      => 'PrayersTo-WP-Importer/1.0',
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT        => 90,
    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
  ]);
  $body = curl_exec($ch);
  $st   = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  unset($ch);
  return [$st, $body === false ? '' : (string)$body];
}

function http_get_json(string $base, string $path): ?array {
  $url = rtrim($base, '/') . '/' . ltrim($path, '/');
  [$st, $body] = http_get_with_status($url);
  if ($st >= 400) return null;
  $j = json_decode($body, true);
  return is_array($j) ? $j : null;
}

function http_get_binary(string $url): ?string {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_USERAGENT      => 'PrayersTo-WP-Importer/1.0',
    CURLOPT_CONNECTTIMEOUT => 15,
    CURLOPT_TIMEOUT        => 180,
  ]);
  $b = curl_exec($ch);
  $st = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
  unset($ch);
  if ($st >= 400 || $b === false) return null;
  return (string)$b;
}

function fetch_md5(string $url): string {
  // Cheap content-equality probe — only used to disambiguate same-name files.
  $b = http_get_binary($url);
  return $b === null ? '' : md5($b);
}

/** Multi-string replace that won't accidentally rewrite a substring of an
 *  already-rewritten URL. */
function strtr_safe(string $hay, array $map): string {
  if (!$map) return $hay;
  // Sort by descending length so longer URLs get replaced first.
  uksort($map, fn($a, $b) => strlen($b) - strlen($a));
  return strtr($hay, $map);
}

function log_section(string $s): void { fwrite(STDOUT, "\n── $s\n"); }
function log_info(string $s): void { fwrite(STDOUT, $s . "\n"); }
function log_warn(string $s): void { fwrite(STDERR, $s . "\n"); }
function b(bool $v): string { return $v ? 'yes' : 'no'; }
