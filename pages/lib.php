<?php
// Page library — file-based JSON storage for static pages.

const PGS_PAGES_DIR = __DIR__ . '/data';

function pgs_all_pages(): array {
  $files = glob(PGS_PAGES_DIR . '/*.json') ?: [];
  $pages = [];
  foreach ($files as $f) {
    $p = pgs_load_raw($f);
    if ($p) $pages[] = $p;
  }
  usort($pages, fn($a, $b) => strcmp(($a['title'] ?? ''), ($b['title'] ?? '')));
  return $pages;
}

function pgs_load_raw(string $file): ?array {
  $json = @file_get_contents($file);
  if ($json === false) return null;
  $data = json_decode($json, true);
  return is_array($data) ? $data : null;
}

function pgs_load(string $slug): ?array {
  $file = PGS_PAGES_DIR . '/' . pgs_safe_slug($slug) . '.json';
  return file_exists($file) ? pgs_load_raw($file) : null;
}

function pgs_save(array $page): array {
  $slug = pgs_safe_slug($page['slug'] ?? '');
  if ($slug === '') throw new RuntimeException('Missing slug');
  $page['slug']       = $slug;
  $page['updated_at'] = date('c');
  if (empty($page['created_at'])) $page['created_at'] = $page['updated_at'];
  if (!isset($page['status']))    $page['status']     = 'published';
  $file = PGS_PAGES_DIR . '/' . $slug . '.json';
  file_put_contents($file, json_encode($page, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
  return $page;
}

function pgs_delete(string $slug): bool {
  $file = PGS_PAGES_DIR . '/' . pgs_safe_slug($slug) . '.json';
  return file_exists($file) ? unlink($file) : false;
}

function pgs_safe_slug(string $s): string {
  $s = strtolower(trim($s));
  $s = preg_replace('/[^a-z0-9\-]+/', '-', $s);
  $s = preg_replace('/-+/', '-', $s);
  return trim($s, '-');
}

function pgs_page_url(array $p): string {
  $slug = $p['slug'] ?? '';
  if ($slug === 'home') return '/';
  return '/' . rawurlencode($slug) . '/';
}
